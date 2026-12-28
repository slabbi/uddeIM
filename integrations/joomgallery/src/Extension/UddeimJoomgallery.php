<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJoomgallery\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\System\UddeimJoomgallery\Helper\Images;

/**
 * JoomGallery with uddeIM: a button at each image to write to its owner.
 */
final class UddeimJoomgallery extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const REFERENCE = 'joomgallery:';

    private ?Images $images = null;

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterCleanModuleList' => 'addButton',
            'onUddeimGetReference'   => 'describeImage',
        ];
    }

    /** The page of an image has module positions, so the button is a module that only exists on that page. */
    public function addButton(EventInterface $event): void
    {
        $app   = $this->getApplication();
        $input = $app->getInput();

        if (
            !$app->isClient('site') || $input->getCmd('option') !== 'com_joomgallery' || $input->getCmd('view') !== 'image'
            || !$app->getDocument() instanceof HtmlDocument
        ) {
            return;
        }

        $this->guard(function () use ($event, $input): void {
            $button = $this->createButton($input->getInt('id'));

            if ($button === '') {
                return;
            }

            $modules   = $event->getArgument('modules');
            $modules[] = (object) [
                'id'              => 0,
                'title'           => 'uddeIM',
                'module'          => 'mod_custom',
                'name'            => 'custom',
                'position'        => (string) $this->params->get('position', 'jg_image_before_info'),
                'content'         => $button,
                'contentRendered' => true,
                'showtitle'       => 0,
                'params'          => '{}',
                'menuid'          => 0,
                'style'           => null,
            ];
            $event->setArgument('modules', $modules);
        });
    }

    /** The image that a private message is about. */
    public function describeImage(EventInterface $event): void
    {
        if (!preg_match('/\A' . self::REFERENCE . '(\d+)\z/', (string) $event->getArgument('reference'), $match)) {
            return;
        }

        $this->guard(function () use ($event, $match): void {
            $image = ComponentHelper::isEnabled('com_joomgallery') ? $this->getImages()->find((int) $match[1]) : null;

            if ($image && $this->getImages()->mayRead($image, $this->getApplication()->getIdentity())) {
                $event->setArgument('title', (string) $image->title);
                $event->setArgument('link', Images::getLink((int) $image->id));
            }
        });
    }

    private function createButton(int $imageId): string
    {
        $api   = $this->getApi();
        $image = $api ? $this->getImages()->find($imageId) : null;
        $user  = $this->getApplication()->getIdentity();

        if (!$image || !$user || $user->guest || !$this->showsOwner($imageId)) {
            return '';
        }

        $ownerId = (int) $image->created_by;
        $owner   = $ownerId ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($ownerId) : null;

        // For the other reasons the form tells the user why. Without the button, a user would know about being blocked.
        if (
            !$owner?->id || $owner->block || $ownerId === (int) $user->id
            || (!$api->canSendMessage($user->id, $ownerId, $reason) && \in_array($reason, ['banned', 'group'], true))
        ) {
            return '';
        }

        $display    = (string) $this->params->get('display', 'window');
        $attributes = $display === 'link' ? '' : $api->getQuickMessageAttributes($ownerId, $display);
        $link       = $api->getLinkToCompose($ownerId);

        // An image behind a password has a button, but its title stays out of the message.
        if ($this->getImages()->mayRead($image, $user)) {
            $about = self::REFERENCE . $imageId;
            $link .= '&about=' . $about;

            if ($attributes !== '') {
                $attributes .= ' data-uddeim-quick-about="' . $about . '" data-uddeim-quick-about-title="'
                    . htmlspecialchars((string) $image->title, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        $link = Route::_($link);
        $this->loadLanguage('plg_system_uddeim_joomgallery', \dirname(__DIR__, 2));
        ob_start();

        try {
            include PluginHelper::getLayoutPath('system', 'uddeim_joomgallery');

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    /** The button must not tell that there is an owner when the settings of JoomGallery hide the owner. */
    private function showsOwner(int $imageId): bool
    {
        $gallery = $this->getApplication()->bootComponent('com_joomgallery');
        $gallery->createConfig('com_joomgallery.image', $imageId);

        return (bool) $gallery->getConfig()->get('jg_detail_view_show_created_by', 1);
    }

    private function getImages(): Images
    {
        return $this->images ??= new Images($this->getDatabase());
    }

    /** The API of uddeIM, or null if uddeIM is disabled or older than this plugin. */
    private function getApi(): ?\uddeIMAPI
    {
        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return null;
        }

        $component = $this->getApplication()->bootComponent('com_uddeim');
        $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

        return $api && method_exists($api, 'getQuickMessageAttributes') ? $api : null;
    }

    /** After a fault the page of JoomGallery goes on without the button, the reason is in the log of Joomla. */
    private function guard(callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_system_uddeim_joomgallery');
            }
        }
    }
}
