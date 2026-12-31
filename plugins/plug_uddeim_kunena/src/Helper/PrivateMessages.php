<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Kunena\UddeimKunena\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Kunena\Forum\Libraries\Factory\KunenaFactory;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessage;
use Kunena\Forum\Libraries\Icons\KunenaIcons;
use Kunena\Forum\Libraries\Integration\KunenaPrivate;
use Kunena\Forum\Libraries\User\KunenaUserHelper;
use Uddeim\Component\Uddeim\Site\Service\Fault;

/**
 * The links to uddeIM in the forum. Kunena calls these methods from its pages.
 */
class PrivateMessages extends KunenaPrivate
{
    /** @var array<int, bool> can the user write to these members? */
    private array $recipients = [];

    /** @param string $display inline, window or link: what happens after a click on "write a message" */
    public function __construct(private \uddeIMAPI $api, private string $display, private ForumNotices $notices)
    {
    }

    public function getUnreadCount(int $userid): int
    {
        return (int) $this->ask(fn () => $this->api->getInboxUnreadMessages($userid), 0);
    }

    /** The number of unread messages in the forum includes the notices, so this link always shows them. */
    public function getInboxURL()
    {
        return Route::_($this->api->getLinkToBox('inboxall'));
    }

    public function getInboxLink(string $text)
    {
        return '<a href="' . $this->getInboxURL() . '" rel="follow">' . ($text ?: Text::_('COM_KUNENA_PMS_INBOX')) . '</a>';
    }

    /**
     * Kunena 8 calls this for each notice of the forum, also when its own plugin "Kunena - Inbox" is off. For Kunena 7, see ForumActivity.
     *
     * @param string $type subscription, moderation, follow, mention, thanks or report
     * @param string $text what the user wrote in a report (since Kunena 8.0 RC2)
     * @param mixed  $more a later Kunena can add parameters. Without this, PHP stops the whole forum when it does.
     *
     * @return int[] the users who get no e-mail from the forum
     */
    public function notify(KunenaMessage $message, string $type, array $userids, int $senderId = 0, string $text = '', mixed ...$more): array
    {
        $told  = [];
        $asked = $userids;

        // Kunena leaves out a mentioned user who already hears about the new post. A mention says more than a reply,
        // but not to the moderators of a post that waits for approval. They hear about the mention after the approval.
        if (!($type === 'moderation' && $message->hold) && \in_array($type, ['subscription', 'moderation', 'follow'], true)) {
            $mentioned = array_intersect($userids, ForumActivity::getMentionedUserIds((string) $message->message));
            $told = $mentioned ? $this->ask(fn () => $this->notices->send($message, 'mention', $mentioned, $senderId), []) : [];
            $userids = array_diff($userids, $told);
        }

        $sent = $this->ask(fn () => $this->notices->send($message, $type, $userids, $senderId, $text), []);

        // Without e-mail, the notice is the report. Kunena then tells the user that the report was sent.
        $config = KunenaFactory::getConfig();

        if ($type === 'report' && !($config->reportMail && $config->sendEmails && $config->email)) {
            return $sent;
        }

        return $this->ask(fn () => $this->notices->getUsersWithoutEmail($message, $type, $asked, array_merge($told, $sent)), []);
    }

    /** Kunena 8.0 RC2 asks this for a mention in an anonymous post, because notify() does not know who wrote the post. */
    public function isBlocked(int $userid, int $author): bool
    {
        return (bool) $this->ask(fn () => $this->notices->getUsersWhoBlock($author, [$userid]), []);
    }

    /** The button next to a post. The version of Kunena has a quote too many, which breaks the attributes of the link. */
    public function showIcon(int $userid): string
    {
        $url = $this->getURL($userid);

        if ($url === '' || (int) Factory::getApplication()->getIdentity()?->id === $userid) {
            return '';
        }

        $class = KunenaFactory::getTemplate()->params->get('topicicontype') === 'svg' ? 'btn btn-outline-primary btn-sm' : 'btn btn-small';
        $label = htmlspecialchars(Text::_('COM_KUNENA_PM_WRITE'), ENT_QUOTES, 'UTF-8');

        return '<a class="' . $class . '" href="' . $url . '" aria-label="' . $label . '"' . $this->getOnClick($userid) . '>' . KunenaIcons::pm() . '</a>';
    }

    /** Link to the form for a message, or nothing if this user cannot get messages. Kunena then shows no button. */
    protected function getURL(int $userid): string
    {
        if ($userid <= 0 || !Factory::getApplication()->getIdentity()?->id) {
            return '';
        }

        // Kunena has already loaded the authors of a page.
        $user = KunenaUserHelper::get($userid);

        return $user->exists() && !$user->isBlocked() && $this->canWriteTo($userid) ? Route::_($this->api->getLinkToCompose($userid)) : '';
    }

    /** Is there any point in a link? For the other reasons the form tells the user why. */
    private function canWriteTo(int $userid): bool
    {
        $myId = (int) Factory::getApplication()->getIdentity()?->id;

        return $this->recipients[$userid] ??= (bool) $this->ask(
            fn () => (int) $this->api->canShowMessageLink($myId, $userid),
            1
        );
    }

    /** Kunena puts this text in the tag of the link. */
    protected function getOnClick(int $userid): string
    {
        $attributes = $this->display === 'link' ? '' : $this->ask(fn () => $this->api->getQuickMessageAttributes($userid, $this->display), '');

        // The form comes below the whole post or profile, not in the narrow column with the link.
        return $attributes === '' ? '' : $attributes . ' data-uddeim-quick-place=".message, .agora-profile-summary, .row"';
    }

    /** The answer of uddeIM. After a fault the forum goes on with the default, the reason is in the log of Joomla. */
    private function ask(callable $question, int|string|array $default): int|string|array
    {
        try {
            return $question();
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_kunena_uddeim_kunena');
            }

            return $default;
        }
    }
}
