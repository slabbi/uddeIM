<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Kunena\UddeimKunena\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Kunena\Forum\Libraries\Access\KunenaAccess;
use Kunena\Forum\Libraries\Factory\KunenaFactory;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessage;
use Kunena\Forum\Libraries\Integration\KunenaActivity;
use Kunena\Forum\Libraries\User\KunenaUserHelper;
use Uddeim\Component\Uddeim\Site\Service\Fault;

/**
 * Notices of the forum with Kunena 7. It does not offer notices to the extension for private messages, as Kunena 8 does, but it
 * tells every activity integration about new posts and thanks. Other integrations, such as Community Builder, stay in use.
 */
final class ForumActivity extends KunenaActivity
{
    /** Tasks that publish an existing post again, in another place or from the trash. That is no news. */
    private const NO_NEWS = ['move', 'undelete', 'restore', 'restore_posts'];

    /** As in Kunena 8. */
    private const MAX_MENTIONS = 10;

    /** The constructor of Kunena looks for integrations, this is one. */
    public function __construct(private ForumNotices $notices)
    {
    }

    /** A new topic, also when a moderator approves it. */
    public function onAfterPost(KunenaMessage $message): void
    {
        $this->guard(fn () => $this->announce($message));
    }

    /** A new reply, also when a moderator approves it. */
    public function onAfterReply(KunenaMessage $message): void
    {
        $this->guard(fn () => $this->announce($message));
    }

    public function onAfterThankyou(int $actor, int $target, KunenaMessage $message): void
    {
        $this->guard(fn () => $this->notices->send($message, 'thanks', [$target], $actor));
    }

    /** The users whom the author mentions, without the quotes and the parts that not every reader sees. */
    public static function getMentionedUserIds(string $text): array
    {
        do {
            // The innermost block first
            $text = preg_replace('~\[(quote|hide|confidential|private|code)(?:[= ][^\]]*)?\](?:(?!\[\1[= \]]).)*?\[/\1\]~is', '', $text, -1, $count) ?? '';
        } while ($count);

        preg_match_all('~\[mention userid=["\']?(\d+)~i', $text, $matches);

        return \array_slice(array_values(array_unique(array_map('intval', $matches[1]))), 0, self::MAX_MENTIONS);
    }

    private function announce(KunenaMessage $message): void
    {
        $task = explode('.', (string) Factory::getApplication()->getInput()->getCmd('task', ''));

        if (\in_array(end($task), self::NO_NEWS, true)) {
            return;
        }

        $told = $this->notices->send($message, 'mention', self::getMentionedUserIds((string) $message->message));

        // One notice for each user: a mention says more than a reply.
        foreach ($this->getRecipients($message) as $type => $userIds) {
            $this->notices->send($message, $type, array_diff($userIds, $told));
        }
    }

    /**
     * The users who get an e-mail about this post, by the same settings of Kunena, also when the forum sends no e-mails.
     *
     * @return int[][] by type of notice
     */
    private function getRecipients(KunenaMessage $message): array
    {
        $config = KunenaFactory::getConfig();
        $type   = 0;

        if ($config->allowSubscriptions) {
            if ($config->categorySubscriptions !== 'disabled' && (!$message->parent || $config->categorySubscriptions === 'post')) {
                $type |= KunenaAccess::CATEGORY_SUBSCRIPTION;
            }
            if ($config->topicSubscriptions !== 'disabled' && $message->parent) {
                $type |= KunenaAccess::TOPIC_SUBSCRIPTION;
            }
        }

        $users = KunenaAccess::getInstance()->getSubscribers(
            $message->catid,
            $message->thread,
            $type,
            $config->mailModerators >= 1,
            $config->mailAdministrators >= 1,
            [(int) KunenaUserHelper::getMyself()->userid, (int) $message->userid]
        );
        $recipients = ['subscription' => [], 'moderation' => []];

        foreach ($users as $user) {
            $recipients[$user->subscription ? 'subscription' : 'moderation'][] = (int) $user->id;
        }

        return $recipients;
    }

    /** After a fault the forum goes on, the reason is in the log of Joomla. */
    private function guard(callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_kunena_uddeim_kunena');
            }
        }
    }
}
