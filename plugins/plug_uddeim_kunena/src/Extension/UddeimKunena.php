<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Kunena\UddeimKunena\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\EventInterface;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\Kunena\UddeimKunena\Helper\ForumNotices;
use Uddeim\Plugin\Kunena\UddeimKunena\Helper\PrivateMessages;

/**
 * Tells the Kunena forum to use uddeIM for private messages.
 */
final class UddeimKunena extends CMSPlugin implements SubscriberInterface
{
    /**
     * Kunena uses the first answer. The priority puts this plugin before other plugins for private
     * messages, also before the older plugin "Kunena - UddeIM Integration" that came with Kunena.
     */
    public static function getSubscribedEvents(): array
    {
        return ['onKunenaGetPrivate' => ['usePrivateMessages', Priority::HIGH]];
    }

    public function usePrivateMessages(EventInterface $event): void
    {
        // Without uddeIM, the forum still works.
        try {
            $api = $this->getApi();
        } catch (\Throwable $e) {
            $api = null;

            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_kunena_uddeim_kunena');
            }
        }

        if (!$api) {
            return;
        }

        $private = new PrivateMessages(
            $api,
            (string) $this->params->get('display', 'inline'),
            new ForumNotices($api, $this->params)
        );

        if (method_exists($event, 'setPrivate')) {
            $event->setPrivate($private);
        } else {
            // Kunena 6
            $event->setArgument('result', [...(array) $event->getArgument('result', []), $private]);
        }

        $event->stopPropagation();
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
}
