<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimHikashop\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Registry\Registry;

/**
 * Puts notices about orders in the inbox of uddeIM: for the contact person of the shop and for the customer.
 */
final class Notices
{
    /** The sender in the inbox. The same for all languages, so that uddeIM recognises earlier notices. */
    private const SENDER = 'HikaShop';

    public function __construct(private \uddeIMAPI $api, private Registry $params, private Shop $shop)
    {
    }

    public function sendNewOrder(object $order): void
    {
        $contact = $this->getUser((int) $this->params->get('shop_user'));

        if (!$contact) {
            return;
        }

        $language = $this->getLanguage($contact);
        $customer = $this->getUser($this->shop->getUserId((int) ($order->order_user_id ?? 0)));
        $price    = hikashop_get('class.currency')->format($order->order_full_price ?? 0, (int) $order->order_currency_id);
        $this->send(
            $contact,
            $language,
            \sprintf(
                $language->_('PLG_SYSTEM_UDDEIM_HIKASHOP_NEW_ORDER'),
                self::getNumber($order),
                $customer ? self::plain($customer->name) : $language->_('PLG_SYSTEM_UDDEIM_HIKASHOP_GUEST'),
                self::plain(html_entity_decode(strip_tags((string) $price), ENT_QUOTES, 'UTF-8'))
            ),
            'administrator/index.php?option=com_hikashop&ctrl=order&task=edit&order_id=' . (int) $order->order_id
        );
    }

    public function sendStatus(object $order): void
    {
        $customer = $this->getUser($this->shop->getUserId((int) ($order->order_user_id ?? $order->old->order_user_id ?? 0)));

        if (!$customer) {
            return;
        }

        $language = $this->getLanguage($customer);
        // The same status can come back on another day, but uddeIM does not store the same text twice.
        $date = Factory::getDate('now', $customer->getParam('timezone', Factory::getApplication()->get('offset', 'UTC')))->format('Y-m-d H:i', true);
        $this->send(
            $customer,
            $language,
            \sprintf(
                $language->_('PLG_SYSTEM_UDDEIM_HIKASHOP_STATUS'),
                self::getNumber($order),
                self::plain($this->shop->getStatusName((string) $order->order_status, $language))
            ) . ' (' . $date . ')',
            'index.php?option=com_hikashop&ctrl=order&task=show&order_id=' . (int) $order->order_id
        );
    }

    private function send(User $user, Language $language, string $text, string $address): void
    {
        // Nobody is named as the cause: an order is too important to miss, also from a user who is blocked in uddeIM.
        $this->api->sendNotice(
            (int) $user->id,
            self::SENDER,
            $text . "\n\n[topurl=" . Uri::root() . $address . ']' . $language->_('PLG_SYSTEM_UDDEIM_HIKASHOP_OPEN') . '[/topurl]',
            0,
            24 * max(0, (int) $this->params->get('notice_days', 30))
        );
    }

    private function getUser(int $id): ?User
    {
        $user = $id ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($id) : null;

        return $user?->id ? $user : null;
    }

    /** uddeIM has no subjects. The number of the order comes first, so that the list of messages shows it. */
    private static function getNumber(object $order): string
    {
        return '[b]' . self::plain((string) ($order->order_number ?? $order->old->order_number ?? $order->order_id)) . '[/b]';
    }

    /** A name on one line, without BB code. */
    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($text, '[]', '()')));
    }

    /** The language of the reader, not of the user who causes the notice. */
    private function getLanguage(User $user): Language
    {
        $tag      = $user->getParam('language') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);

        // English first, for a language without a translation.
        foreach (array_unique(['en-GB', $tag]) as $name) {
            $language->load('com_hikashop', JPATH_SITE, $name, true, false);
            $language->load('plg_system_uddeim_hikashop', \dirname(__DIR__, 2), $name, true, false);
        }

        return $language;
    }
}
