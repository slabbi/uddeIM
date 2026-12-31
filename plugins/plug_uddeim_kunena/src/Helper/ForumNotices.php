<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Kunena\UddeimKunena\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Kunena\Forum\Libraries\Forum\KunenaForum;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessage;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessageHelper;
use Kunena\Forum\Libraries\User\KunenaUserHelper;

/**
 * Puts the notices of the forum in the inbox of uddeIM: a mention, a thank you, a reply in a topic that the user follows.
 * Kunena 8 (see PrivateMessages) or ForumActivity chooses who gets a notice, each user is checked again here.
 */
final class ForumNotices
{
    /** The sender in the inbox. The same for all languages, so that uddeIM recognises earlier notices. */
    private const SENDER = 'Forum';

    private const TYPES = ['mention', 'thanks', 'subscription', 'follow', 'moderation', 'report'];

    /** The part of a report that is kept, as in the inbox of Kunena. The database refuses a message that is much longer. */
    private const MAX_WRITTEN = 10000;

    /** @var Language[] */
    private array $languages = [];

    /** @var array<int, bool> do these users want the e-mail of Kunena as well? See getReaders(). */
    private array $emailChoices = [];

    public function __construct(private \uddeIMAPI $api, private Registry $params)
    {
    }

    /**
     * @param int[] $userIds  the users who should know
     * @param int   $senderId the user who caused the notice, 0 = the author of the forum post
     * @param string $written  what this user wrote in a report
     *
     * @return int[] the users with a notice in their inbox
     */
    public function send(KunenaMessage $message, string $type, array $userIds, int $senderId = 0, string $written = ''): array
    {
        // An older uddeIM has no notices.
        if (
            !$this->params->get('notices', 1) || !\in_array($type, self::TYPES, true)
            || !\in_array($type, (array) $this->params->get('notice_types') ?: self::TYPES, true)
            || !method_exists($this->api, 'sendNotices')
        ) {
            return [];
        }

        $causedBy = $senderId ?: (int) $message->userid;
        // An anonymous post has no user, only the name that everybody sees.
        $name  = $causedBy ? KunenaUserHelper::get($causedBy)->getName('', false) : (string) $message->name;
        $topic = $message->getTopic();
        // Without a menu item: Kunena finds the page, also after the menu has changed.
        $address = Uri::root() . 'index.php?option=com_kunena&view=topic&catid=' . (int) $message->catid . '&id=' . (int) $message->thread;
        $link    = $address . '&mesid=' . (int) $message->id . '#' . (int) $message->id;
        $hours   = 24 * max(0, (int) $this->params->get('notice_days', 30));
        // One unread notice is enough for more replies in a topic, or more thanks for a post.
        $once  = match ($type) {
            'thanks'                 => $link,
            'subscription', 'follow' => $address . '&mesid=',
            default                  => '',
        };
        $key   = strtoupper($type) . ($type === 'subscription' && !$message->parent ? '_TOPIC' : '');
        $byLanguage  = [];
        $isPublished = (int) $message->getCategory()->published === 1;

        foreach ($this->getReaders(array_diff($userIds, [$causedBy]), $type) as $userId => $tag) {
            // Kunena has just checked all users who follow the topic or category together. For many users, once more takes long.
            // But Kunena 7 does not look if the category is published.
            if (($type === 'subscription' && $isPublished) || self::mayRead($message, $userId)) {
                $byLanguage[$tag][] = $userId;
            }
        }

        // As in the inbox of Kunena 8: a blocked user stops mentions and thanks, not a subscription or the work of a moderator.
        $isBlockable = \in_array($type, ['mention', 'thanks'], true) && $causedBy && !KunenaUserHelper::get($causedBy)->isModerator();

        $sent = [];

        foreach ($byLanguage as $tag => $ids) {
            $language = $this->getLanguage($tag);
            $text     = \sprintf(
                $language->_('PLG_KUNENA_UDDEIM_KUNENA_NOTICE_' . $key),
                self::plain($name),
                // uddeIM has no subjects. The topic comes first, so that the list of messages shows it.
                '[b]' . self::plain((string) $topic->subject) . '[/b]'
            ) . ($written === '' ? '' : "\n\n" . strtr(mb_substr($written, 0, self::MAX_WRITTEN), '[]', '()')) . "\n\n[topurl=" . $link . ']' . $language->_('PLG_KUNENA_UDDEIM_KUNENA_NOTICE_OPEN') . '[/topurl]';
            $sent     = array_merge($sent, $this->api->sendNotices($ids, self::SENDER, $text, $isBlockable ? $causedBy : 0, $hours, $once, self::isPostVisible(...)));
        }

        return $sent;
    }

    /**
     * The users who get no e-mail from Kunena 8, by the same rules as in its own inbox. The others keep the e-mail,
     * also when they have no notice, for example because their mailbox is full.
     *
     * @param int[] $userIds  the users whom Kunena wants to send an e-mail
     * @param int[] $told     those of them who have a notice, see send()
     *
     * @return int[]
     */
    public function getUsersWithoutEmail(KunenaMessage $message, string $type, array $userIds, array $told): array
    {
        $ids = array_filter(array_unique($told), fn (int $id): bool => !($this->emailChoices[$id] ?? true));

        // Nobody hears about a mention by a user whom he blocked.
        if ($type === 'mention' && $this->params->get('notices', 1)) {
            $ids = array_merge($ids, $this->getUsersWhoBlock((int) $message->userid, array_diff($userIds, $told)));
        }

        return array_values($ids);
    }

    /**
     * A moderator of the forum cannot be blocked there.
     *
     * @return int[]
     */
    public function getUsersWhoBlock(int $authorId, array $userIds): array
    {
        $userIds = array_filter(array_map('intval', $userIds));

        if (!$authorId || !$userIds || !$this->api->getConfiguration()->blocksystem || KunenaUserHelper::get($authorId)->isModerator()) {
            return [];
        }

        $database = Factory::getContainer()->get(DatabaseInterface::class);
        $query    = $database->getQuery(true)
            ->select($database->quoteName('blocker'))
            ->from($database->quoteName('#__uddeim_blocks'))
            ->where($database->quoteName('blocked') . ' = ' . $authorId)
            ->whereIn($database->quoteName('blocker'), $userIds);

        return array_map('intval', $database->setQuery($query)->loadColumn());
    }

    /**
     * The users who want this kind of notice, by their settings of uddeIM. A post can mention a deleted user, who is left out:
     * Kunena stops with an error when it looks for the rights of this user.
     *
     * @return array<int, string> the language of each user
     */
    private function getReaders(array $userIds, string $type): array
    {
        $database = Factory::getContainer()->get(DatabaseInterface::class);
        $default  = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $readers  = [];

        foreach (array_chunk(array_filter(array_unique(array_map('intval', $userIds))), 500) as $ids) {
            $query = $database->getQuery(true)
                ->select($database->quoteName(['u.id', 'u.params', 'e.forumnotices', 'e.forumnoticesoff']))
                ->from($database->quoteName('#__users', 'u'))
                ->leftJoin($database->quoteName('#__uddeim_emn', 'e'), $database->quoteName('e.userid') . ' = ' . $database->quoteName('u.id'))
                ->whereIn($database->quoteName('u.id'), $ids);

            foreach ($database->setQuery($query)->loadObjectList() as $user) {
                // Without a row the user has not changed the settings.
                if ((int) ($user->forumnotices ?? 1) === 1 && !\in_array($type, explode(',', (string) $user->forumnoticesoff), true)) {
                    $params = new Registry($user->params);
                    $readers[(int) $user->id] = $params->get('language') ?: $default;
                    // The same place as in the plugin "Kunena - Inbox", so a site can change from one inbox to the other.
                    $this->emailChoices[(int) $user->id] = (int) $params->get('kunena_inbox_email', $this->params->get('email_default', 1)) === 1;
                }
            }
        }

        return $readers;
    }

    /** Kunena keeps the rights of other users in the session of the user who writes, also after the rights change. Look again. */
    private static function mayRead(KunenaMessage $message, int $userId): bool
    {
        $app = Factory::getApplication();

        if (method_exists($app, 'setUserState')) {
            $app->setUserState('com_kunena.user' . $userId . '_read', null);
        }

        $user = KunenaUserHelper::get($userId);

        // Kunena 7 answers isAuthorised() for every user with the categories of the first user in the request.
        return isset($user->getAllowedCategories()[(int) $message->catid]) && $message->isAuthorised('read', $user);
    }

    /** The user has these posts on the screen, so the notices about them are no longer news. */
    public function markAsRead(int $userId, array $messageIds): void
    {
        // An older uddeIM does not have this.
        if (method_exists($this->api, 'markNoticesAsRead')) {
            // The end of the link of a notice, see send(). The rest changes when a topic moves to another category.
            $this->api->markNoticesAsRead($userId, self::SENDER, array_map(static fn (int $id): string => '&mesid=' . $id . '#' . $id . ']', $messageIds));
        }
    }

    /** Does the notice lead to a post that is still there? If not, the user has to hear about the next reply. */
    private static function isPostVisible(string $notice): bool
    {
        return preg_match('/&mesid=(\d+)#/', $notice, $post)
            && KunenaMessageHelper::get((int) $post[1])->exists()
            && (int) KunenaMessageHelper::get((int) $post[1])->hold === KunenaForum::PUBLISHED;
    }

    /** A name or title on one line, without BB code. */
    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($text, '[]', '()')));
    }

    /** The language of the reader, not of the user who writes in the forum. */
    private function getLanguage(string $tag): Language
    {
        if (!isset($this->languages[$tag])) {
            $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            // English first, for a language without a translation.
            foreach (array_unique(['en-GB', $tag]) as $name) {
                $language->load('plg_kunena_uddeim_kunena', \dirname(__DIR__, 2), $name, true, false);
            }
            $this->languages[$tag] = $language;
        }

        return $this->languages[$tag];
    }
}
