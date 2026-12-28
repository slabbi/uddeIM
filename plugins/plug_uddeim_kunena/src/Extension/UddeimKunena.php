<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Kunena\UddeimKunena\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\EventInterface;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;
use Kunena\Forum\Libraries\Integration\KunenaPrivate;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\Kunena\UddeimKunena\Helper\ForumActivity;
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
        return [
            'onKunenaGetPrivate'  => ['usePrivateMessages', Priority::HIGH],
            'onKunenaGetActivity' => 'followActivity',
        ];
    }

    public function usePrivateMessages(EventInterface $event): void
    {
        $api = $this->findApi();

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

    /** Kunena 7: be told about new posts and thanks, next to the other integrations. Kunena 8 has notify() for this. */
    public function followActivity(EventInterface $event): void
    {
        // Kunena 6 has an event without addResult().
        if (method_exists(KunenaPrivate::class, 'notify') || !method_exists($event, 'addResult') || !$this->params->get('notices', 1)) {
            return;
        }

        $api = $this->findApi();

        if ($api) {
            $event->addResult(new ForumActivity(new ForumNotices($api, $this->params)));
        }
    }

    /** Without uddeIM, the forum still works. */
    private function findApi(): ?\uddeIMAPI
    {
        try {
            return $this->getApi();
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_kunena_uddeim_kunena');
            }

            return null;
        }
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
