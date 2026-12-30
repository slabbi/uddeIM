<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Ats\UddeimAts\Helper;

defined('_JEXEC') or die;

use Akeeba\Component\ATS\Administrator\Helper\Permissions;
use Akeeba\Component\ATS\Administrator\Table\PostTable;
use Akeeba\Component\ATS\Administrator\Table\TicketTable;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Registry\Registry;

/**
 * Puts notices about a new post in the inbox of uddeIM: for the customer and for the support staff.
 * They do not have the text of the post, because a ticket can contain passwords and other private data.
 */
final class Notices
{
    /** The sender in the inbox. The same for all languages, so that uddeIM recognises earlier notices. */
    private const SENDER = 'Helpdesk';

    /** @var array<string, Language> */
    private array $languages = [];

    public function __construct(private \uddeIMAPI $api, private Registry $params)
    {
    }

    public function send(PostTable $post, TicketTable $ticket): void
    {
        $authorId = (int) $post->created_by;

        // Posts that the ticket system writes itself, for example after a change of the ticket.
        if ($authorId <= 0) {
            return;
        }

        $ownerId = (int) $ticket->created_by;
        $catId   = (int) $ticket->catid;
        $isNew   = $this->isFirstPost($post);
        $users   = [];

        // A user who is owner and support staff gets one notice, the one for the owner.
        if ($this->params->get('staff', 1) && ($authorId === $ownerId || !Permissions::isManager($catId, $authorId))) {
            $users = array_fill_keys($this->getStaff($ticket), $isNew ? 'NEW' : 'REPLY');
        }

        // Only the support staff can see an unpublished post or ticket.
        if ($this->params->get('customer', 1) && $post->enabled && $ticket->enabled) {
            $users = [$ownerId => $isNew ? 'FOR_YOU' : 'REPLY']
                + array_fill_keys(array_map('intval', Permissions::getInvited((int) $ticket->id)), 'REPLY')
                + $users;
        }

        unset($users[0], $users[$authorId]);
        $this->store($users, $post, $ticket);
    }

    /** @param array<int, string> $users the text for each user */
    private function store(array $users, PostTable $post, TicketTable $ticket): void
    {
        $factory = Factory::getContainer()->get(UserFactoryInterface::class);
        $address = Route::link('site', 'index.php?option=com_ats&view=ticket&id=' . (int) $ticket->id . '&catid=' . (int) $ticket->catid, false, Route::TLS_IGNORE, true);
        $link    = '[topurl=' . strtr($address, ['[' => '%5B', ']' => '%5D']) . '#p';
        $notices = [];

        foreach ($users as $userId => $key) {
            $user = $factory->loadUserById($userId);

            if ($user->id && Permissions::canAccessCategory((int) $ticket->catid, $user)) {
                $notices[$this->getText($key, $post, $ticket, $link, $this->getLanguage($user))][] = $userId;
            }
        }

        // One unread notice for each ticket is enough: it leads to all new posts.
        foreach ($notices as $text => $userIds) {
            $this->api->sendNotices(
                $userIds,
                self::SENDER,
                (string) $text,
                (int) $post->created_by,
                24 * max(0, (int) $this->params->get('notice_days', 30)),
                $link
            );
        }
    }

    /** uddeIM has no subjects. The title of the ticket comes first, so that the list of messages shows it. */
    private function getText(string $key, PostTable $post, TicketTable $ticket, string $link, Language $language): string
    {
        $name = self::plain((string) \uddeIMgetNameFromID((int) $post->created_by, $this->api->getConfiguration()));

        return \sprintf(
            $language->_('PLG_ATS_UDDEIM_ATS_' . $key),
            '[b]' . self::plain((string) $ticket->title) . '[/b]',
            $name !== '' ? $name : $language->_('PLG_ATS_UDDEIM_ATS_GUEST')
        ) . "\n\n" . $link . (int) $post->id . ']' . $language->_('PLG_ATS_UDDEIM_ATS_OPEN') . '[/topurl]';
    }

    /**
     * The support staff that also gets the e-mails about this ticket, see EmailSending::sendPostEmails() of the ticket system.
     *
     * @return int[]
     */
    private function getStaff(TicketTable $ticket): array
    {
        $staff    = array_map('intval', array_keys(Permissions::getManagers((int) $ticket->catid)));
        $assigned = (int) $ticket->assigned_to;

        if ($assigned > 0 && ComponentHelper::getParams('com_ats')->get('assigned_noemail', 0)) {
            $staff = array_intersect($staff, [$assigned]);
        }

        $params = $this->getCategoryParams((int) $ticket->catid);
        $notify = (array) $params->get('notify_managers', []);

        if ($notify && !\in_array('all', $notify, true)) {
            $staff = array_intersect($staff, array_map('intval', $notify));
        }

        return array_diff($staff, array_map('intval', (array) $params->get('exclude_managers', [])));
    }

    /** Read directly: the categories of Joomla are only those that the current user may see. */
    private function getCategoryParams(int $catId): Registry
    {
        $db    = \uddeIMgetDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('id') . ' = ' . $catId);

        return new Registry($db->setQuery($query)->loadResult() ?: '{}');
    }

    private function isFirstPost(PostTable $post): bool
    {
        $db    = \uddeIMgetDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__ats_posts'))
            ->where($db->quoteName('ticket_id') . ' = ' . (int) $post->ticket_id)
            ->where($db->quoteName('id') . ' < ' . (int) $post->id);

        return !$db->setQuery($query)->loadResult();
    }

    /** A text on one line, without BB code. */
    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($text, '[]', '()')));
    }

    /** The language of the reader, not of the user who writes the post. */
    private function getLanguage(User $user): Language
    {
        $tag = $user->getParam('language') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');

        if (!isset($this->languages[$tag])) {
            $this->languages[$tag] = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);

            // English first, for a language without a translation.
            foreach (array_unique(['en-GB', $tag]) as $name) {
                $this->languages[$tag]->load('plg_ats_uddeim_ats', \dirname(__DIR__, 2), $name, true, false);
            }
        }

        return $this->languages[$tag];
    }
}
