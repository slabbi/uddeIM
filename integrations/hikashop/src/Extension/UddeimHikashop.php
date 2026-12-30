<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimHikashop\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\System\UddeimHikashop\Helper\Notices;
use Uddeim\Plugin\System\UddeimHikashop\Helper\Shop;

/**
 * HikaShop with uddeIM: a button at each product to ask the shop a question, and notices about orders in the inbox.
 */
final class UddeimHikashop extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const REFERENCE = 'hikashop:';

    public static function getSubscribedEvents(): array
    {
        return [
            'onHikashopBeforeDisplayView' => 'addButton',
            'onUddeimGetReference'        => 'describeProduct',
            'onAfterOrderCreate'          => 'announceOrder',
            'onAfterOrderUpdate'          => 'announceStatus',
        ];
    }

    /** HikaShop shows the texts in "extraData" at fixed places of the product page. */
    public function addButton(EventInterface $event): void
    {
        $view = $event->getArgument(0);

        if (
            !$this->params->get('button', 1) || !$this->getApplication()->isClient('site') || !\is_object($view)
            || $view->getName() !== 'product' || $view->getLayout() !== 'show' || empty($view->element->product_id)
        ) {
            return;
        }

        $this->guard(function () use ($view): void {
            // For a variant, the page is the page of the main product.
            $button = $this->createButton((int) ($view->element->main->product_id ?? $view->element->product_id));

            if ($button !== '') {
                $view->element->extraData ??= new \stdClass();
                $view->element->extraData->rightEnd   = (array) ($view->element->extraData->rightEnd ?? []);
                $view->element->extraData->rightEnd[] = $button;
                // The layout "show_reversed" of HikaShop 6.8.6 reads leftEnd when rightEnd has a text, and stops if there is none.
                $view->element->extraData->leftEnd ??= [];
            }
        });
    }

    /** The product that a private message is about. */
    public function describeProduct(EventInterface $event): void
    {
        if (!preg_match('/\A' . self::REFERENCE . '(\d+)\z/', (string) $event->getArgument('reference'), $match)) {
            return;
        }

        $this->guard(function () use ($event, $match): void {
            $name = Shop::load() ? $this->getShop()->getProductName((int) $match[1]) : '';

            if ($name !== '') {
                $event->setArgument('title', $name);
                $event->setArgument('link', 'index.php?option=com_hikashop&view=product&layout=show&cid=' . (int) $match[1]);
            }
        });
    }

    public function announceOrder(EventInterface $event): void
    {
        $order = $event->getArgument(0);

        if ($this->params->get('new_orders', 1) && $this->isSale($order)) {
            $this->notify(static fn (Notices $notices) => $notices->sendNewOrder($order));
        }
    }

    public function announceStatus(EventInterface $event): void
    {
        $order = $event->getArgument(0);
        $when  = $this->params->get('status_changes', 'hikashop');

        if (
            $when === 'never' || !$this->isSale($order) || empty($order->order_status)
            || $order->order_status === ($order->old->order_status ?? '')
            // The second argument tells whether HikaShop sends an e-mail to the customer.
            || ($when === 'hikashop' && !$event->getArgument(1))
        ) {
            return;
        }

        $this->notify(static fn (Notices $notices) => $notices->sendStatus($order));
    }

    /** HikaShop and its extensions also store other things as an order, for example the part of one seller. */
    private function isSale(mixed $order): bool
    {
        return \is_object($order) && !empty($order->order_id) && ($order->order_type ?? $order->old->order_type ?? 'sale') === 'sale';
    }

    private function notify(callable $send): void
    {
        $this->guard(function () use ($send): void {
            $api = $this->getApi();

            if ($api) {
                $send(new Notices($api, $this->params, $this->getShop()));
            }
        });
    }

    private function createButton(int $productId): string
    {
        $api       = $this->getApi();
        $user      = $this->getApplication()->getIdentity();
        $contactId = (int) $this->params->get('shop_user');

        if (!$api || !$user || $user->guest || !$contactId || $contactId === (int) $user->id) {
            return '';
        }

        $contact = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($contactId);

        // For the other reasons the form tells the user why. Without the button, a user would know about being blocked.
        if (
            !$contact->id || $contact->block
            || (!$api->canSendMessage($user->id, $contactId, $reason) && \in_array($reason, ['banned', 'group'], true))
        ) {
            return '';
        }

        $display    = (string) $this->params->get('display', 'window');
        $attributes = $display === 'link' ? '' : $api->getQuickMessageAttributes($contactId, $display);
        $link       = $api->getLinkToCompose($contactId);
        $name       = $this->getShop()->getProductName($productId);

        if ($name !== '') {
            $about = self::REFERENCE . $productId;
            $link .= '&about=' . $about;

            if ($attributes !== '') {
                $attributes .= ' data-uddeim-quick-about="' . $about . '" data-uddeim-quick-about-title="'
                    . htmlspecialchars(\uddeIMstripTags($name), ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        $link = Route::_($link);
        $this->loadLanguage('plg_system_uddeim_hikashop', \dirname(__DIR__, 2));
        ob_start();

        try {
            include PluginHelper::getLayoutPath('system', 'uddeim_hikashop');

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function getShop(): Shop
    {
        return new Shop($this->getDatabase());
    }

    /** The API of uddeIM, or null if uddeIM is disabled or older than this plugin. */
    private function getApi(): ?\uddeIMAPI
    {
        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return null;
        }

        $component = $this->getApplication()->bootComponent('com_uddeim');
        $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

        return $api && method_exists($api, 'sendNotice') ? $api : null;
    }

    /** After a fault HikaShop goes on, so that an order is never lost. The reason is in the log of Joomla. */
    private function guard(callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_system_uddeim_hikashop');
            }
        }
    }
}
