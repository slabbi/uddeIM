<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJcomments\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\System\UddeimJcomments\Helper\Comments;
use Uddeim\Plugin\System\UddeimJcomments\Helper\Notices;

/**
 * JComments with uddeIM: a notice in the inbox when someone replies to a comment.
 */
final class UddeimJcomments extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /** JComments calls these events only while its setting for plugins is on, which is the default. */
    public static function getSubscribedEvents(): array
    {
        return [
            'onJCommentsCommentAfterAdd'     => 'announceComment',
            'onJCommentsCommentAfterPublish' => 'announceComment',      // also after unpublishing
        ];
    }

    /** After a fault JComments goes on, so that a comment is never lost. The reason is in the log of Joomla. */
    public function announceComment(EventInterface $event): void
    {
        try {
            $id  = (int) ($event->getArguments()[0]->id ?? 0);
            $api = $id ? $this->getApi() : null;

            if (!$api) {
                return;
            }

            // Read it again, because JComments can have changed the text of the object for the page.
            $comment = (new Comments($this->getDatabase()))->get($id);

            if ($comment) {
                (new Notices($api, $this->params, (int) $this->getApplication()->getIdentity()?->id))->send($comment);
            }
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_system_uddeim_jcomments');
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

        return $api && method_exists($api, 'sendNotice') ? $api : null;
    }
}
