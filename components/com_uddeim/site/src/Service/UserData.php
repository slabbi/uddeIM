<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * What uddeIM stores about a user or a guest: removes it after an account is deleted or for a privacy request,
 * and collects it for a privacy request or for the user. Messages stay in the mailboxes of other users.
 */
final class UserData
{
    public function __construct(private DatabaseInterface $db)
    {
    }

    /** Settings, blocks and contact lists of the user, and the user in those of others. */
    public function removeSettings(int $userId): void
    {
        $db = $this->db;

        foreach ([['#__uddeim_emn', 'userid'], ['#__uddeim_blocks', 'blocker'], ['#__uddeim_blocks', 'blocked'], ['#__uddeim_userlists', 'userid']] as [$table, $column]) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName($table))
                ->where($db->quoteName($column) . ' = :userid')
                ->bind(':userid', $userId, ParameterType::INTEGER);

            // A list for other users too stays in use without its owner.
            if ($table === '#__uddeim_userlists') {
                $query->where($db->quoteName('global') . ' = 0');
            }

            $db->setQuery($query)->execute();
        }

        // What uddeIM and its plugins keep in the profile, such as the choices for the page Statistics and the chat window.
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__user_profiles'))
            ->where([$db->quoteName('user_id') . ' = :userid', '(' . $db->quoteName('profile_key') . ' LIKE ' . $db->quote('uddeim.%')
                . ' OR ' . $db->quoteName('profile_key') . ' LIKE ' . $db->quote('uddeim\_chat.%') . ')'])
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        $this->removeReferences($userId);
    }

    /** The user in the forwarding and the contact lists of others. */
    private function removeReferences(int $userId): void
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim_emn'))
            ->set([$db->quoteName('autoforward') . ' = 0', $db->quoteName('autoforwardid') . ' = 0'])
            ->where($db->quoteName('autoforwardid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        // The members of a list are stored as "1,2,3".
        $like  = '%' . $userId . '%';
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'userids']))
            ->from($db->quoteName('#__uddeim_userlists'))
            ->where($db->quoteName('userids') . ' LIKE :userid')
            ->bind(':userid', $like);

        foreach ($db->setQuery($query)->loadObjectList() as $list) {
            $members = explode(',', $list->userids);
            $left    = array_filter($members, static fn (string $id): bool => (int) $id !== $userId);

            if (\count($left) !== \count($members)) {
                $list->userids = implode(',', $left);
                $db->updateObject('#__uddeim_userlists', $list, 'id');
            }
        }
    }

    /**
     * Empty the mailbox of the user. A message has one record for the sender and
     * the recipient, so only the side of this user goes to the trash, with an old
     * date. The normal clean-up deletes the record when the other side is in the
     * trash too. Messages that no other user has are deleted now.
     */
    public function emptyMailbox(int $userId): void
    {
        $db = $this->db;

        foreach ([['toid', 'fromid', 'totrash', 'totrashdate'], ['fromid', 'toid', 'totrashoutbox', 'totrashdateoutbox']] as [$own, $other, $flag, $date]) {
            $users = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__users'));
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__uddeim'))
                ->where([
                    $db->quoteName($own) . ' = :userid',
                    '(' . $db->quoteName($other) . ' = ' . $db->quoteName($own) . ' OR ' . $db->quoteName($other) . ' NOT IN (' . $users . '))',
                ])
                ->bind(':userid', $userId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            $query = $db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->set([$db->quoteName($flag) . ' = 1', $db->quoteName($date) . ' = 1'])
                ->where($db->quoteName($own) . ' = :userid')
                ->bind(':userid', $userId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
        }

        // Reports made by the user have a copy of messages from this mailbox.
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_spam'))
            ->where($db->quoteName('toid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }

    /** The name and e-mail address of a guest. The messages stay with the member, but no longer tell who wrote them. */
    public function removeGuest(string $email): void
    {
        if ($email === '') {
            return;
        }

        $db    = $this->db;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim'))
            ->set([$db->quoteName('publicname') . ' = ' . $db->quote(''), $db->quoteName('publicemail') . ' = ' . $db->quote('')])
            ->where('LOWER(' . $db->quoteName('publicemail') . ') = LOWER(:email)')
            ->bind(':email', $email);
        $db->setQuery($query)->execute();
    }

    /**
     * The messages that this user or guest sent and received, oldest first, with the files as names.
     * Messages to the user that still wait for approval are left out: the user cannot see them either.
     *
     * @param int   $userId 0 for a guest
     * @param int[] $ids    only these messages, empty for all
     * @param int[] $period only from the first until the second time, as in the column datum, empty for all
     *
     * @return iterable<object>
     */
    public function getMessages(int $userId, string $email, array $ids = [], array $period = []): iterable
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName('m.id'))
            ->from($db->quoteName('#__uddeim', 'm'))
            ->order($db->quoteName(['m.datum', 'm.id']));
        $where = [];

        if ($userId) {
            $where[] = $db->quoteName('m.fromid') . ' = :sender';
            $where[] = '(' . $db->quoteName('m.toid') . ' = :recipient AND ' . $db->quoteName('m.delayed') . ' = 0)';
            $query->bind([':sender', ':recipient'], $userId, ParameterType::INTEGER);
        }

        if ($email !== '') {
            // Written as a guest, or an answer to a guest.
            $where[] = '(LOWER(' . $db->quoteName('m.publicemail') . ') = LOWER(:email) AND ('
                . $db->quoteName('m.fromid') . ' = 0 OR (' . $db->quoteName('m.toid') . ' = 0 AND ' . $db->quoteName('m.delayed') . ' = 0)))';
            $query->bind(':email', $email);
        }

        if (!$where) {
            return;
        }

        if ($ids) {
            $query->whereIn($db->quoteName('m.id'), $ids);
        }

        if ($period) {
            $query->where($db->quoteName('m.datum') . ' >= :start AND ' . $db->quoteName('m.datum') . ' < :end')
                ->bind(':start', $period[0], ParameterType::INTEGER)
                ->bind(':end', $period[1], ParameterType::INTEGER);
        }

        $found = $db->setQuery($query->where('(' . implode(' OR ', $where) . ')'))->loadColumn();

        // The texts of a large mailbox do not fit in the memory all at once.
        foreach (array_chunk(array_map('intval', $found), 500) as $part) {
            $files = $this->getFileNames($part);
            $query = $db->getQuery(true)
                ->select($db->quoteName(['m.id', 'm.fromid', 'm.toid', 'm.message', 'm.datum', 'm.toread', 'm.archived', 'm.totrash', 'm.totrashoutbox']))
                ->select($db->quoteName(['m.systemflag', 'm.systemmessage', 'm.cryptmode', 'm.crypthash', 'm.publicname', 'm.publicemail']))
                ->select($db->quoteName(['f.name', 'f.username', 't.name', 't.username'], ['fromname', 'fromusername', 'toname', 'tousername']))
                ->from($db->quoteName('#__uddeim', 'm'))
                ->join('LEFT', $db->quoteName('#__users', 'f'), $db->quoteName('f.id') . ' = ' . $db->quoteName('m.fromid'))
                ->join('LEFT', $db->quoteName('#__users', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('m.toid'))
                ->whereIn($db->quoteName('m.id'), $part)
                ->order($db->quoteName(['m.datum', 'm.id']));

            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $row->files = $files[(int) $row->id] ?? [];
                yield $row;
            }
        }
    }

    /** The time of the oldest message that this user sent or received, as in the column datum, 0 without messages. */
    public function getFirstMessageTime(int $userId): int
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select('MIN(' . $db->quoteName('datum') . ')')
            ->from($db->quoteName('#__uddeim'))
            ->where('(' . $db->quoteName('fromid') . ' = :sender OR ' . $db->quoteName('toid') . ' = :recipient)')
            ->bind([':sender', ':recipient'], $userId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult();
    }

    /** @return array<int, string[]> per message the names of the attached files */
    private function getFileNames(array $messageIds): array
    {
        $db    = $this->db;
        $names = [];
        $query = $db->getQuery(true)
            ->select($db->quoteName(['mid', 'filename']))
            ->from($db->quoteName('#__uddeim_attachments'))
            ->whereIn($db->quoteName('mid'), $messageIds)
            ->order($db->quoteName('id'));

        foreach ($db->setQuery($query)->loadObjectList() as $file) {
            $names[(int) $file->mid][] = $file->filename;
        }

        return $names;
    }

    /** The settings of the user in uddeIM, or null for the default settings. */
    public function getSettings(int $userId): ?array
    {
        return $this->getRows('#__uddeim_emn', 'userid', $userId)[0] ?? null;
    }

    /** @return array<int, array{name: string, description: string, members: string[]}> the contact lists of the user */
    public function getContactLists(int $userId): array
    {
        return array_map(fn (array $list): array => [
            'name'        => (string) $list['name'],
            'description' => (string) $list['description'],
            'members'     => $this->getUsernames(array_filter(array_map('intval', explode(',', (string) $list['userids'])))),
        ], $this->getRows('#__uddeim_userlists', 'userid', $userId));
    }

    /** @return string[] the usernames of the people whom the user blocks. Who blocks the user stays a secret. */
    public function getBlockedUsers(int $userId): array
    {
        return $this->getUsernames(array_map('intval', array_column($this->getRows('#__uddeim_blocks', 'blocker', $userId), 'blocked')));
    }

    /** @return array[] the messages that the user reported. That someone reported the user stays a secret. */
    public function getReports(int $userId): array
    {
        return $this->getRows('#__uddeim_spam', 'toid', $userId);
    }

    private function getRows(string $table, string $column, int $userId): array
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName($table))
            ->where($db->quoteName($column) . ' = :userid')
            ->order($db->quoteName('id'))
            ->bind(':userid', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList() ?: [];
    }

    /** @return string[] */
    private function getUsernames(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName('username'))
            ->from($db->quoteName('#__users'))
            ->whereIn($db->quoteName('id'), $ids)
            ->order($db->quoteName('username'));

        return $db->setQuery($query)->loadColumn();
    }
}
