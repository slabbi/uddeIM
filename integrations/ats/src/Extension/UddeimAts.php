<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Ats\UddeimAts\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\Ats\UddeimAts\Helper\Notices;

/**
 * Akeeba Ticket System with uddeIM: notices in the inbox about new tickets and replies.
 */
final class UddeimAts extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onATSPost' => 'announcePost'];
    }

    /** After a fault the ticket system goes on, so that a post is never lost. The reason is in the log of Joomla. */
    public function announcePost(EventInterface $event): void
    {
        // The internal notes of the support staff come with the same event, but without a post. Nobody gets a notice about them.
        $post   = $event->getArgument('post');
        $ticket = $event->getArgument('ticket');

        if (!$post || !$ticket || !$event->getArgument('new')) {
            return;
        }

        try {
            $api = $this->getApi();

            if ($api) {
                (new Notices($api, $this->params))->send($post, $ticket);
            }
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_ats_uddeim_ats');
            }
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

        return $api && method_exists($api, 'sendNotices') ? $api : null;
    }
}
