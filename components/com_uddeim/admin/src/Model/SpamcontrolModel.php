<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

/**
 * Spam control: messages reported by users (#__uddeim_spam), and the two
 * actions on a report, remove the report or delete the reported message.
 */
class SpamcontrolModel extends ListModel
{
    /** Copies of one message are sent at most this many seconds before or after the reported one. */
    private const COPY_WINDOW = 86400;

    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['search', 'username', 'name', 'a.id', 'a.datum', 'a.reported'];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.id', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.username');
        $id .= ':' . $this->getState('filter.name');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        $query->select($db->quoteName(['a.id', 'a.mid', 'a.datum', 'a.reported', 'a.fromid', 'a.toid', 'a.message']))
            ->select($db->quoteName(['b.totrashoutbox', 'b.totrash', 'b.publicname', 'b.publicemail', 'b.cryptmode'],
                ['trashoutbox', 'trashinbox', 'publicname', 'publicemail', 'cryptmode']))
            ->select($db->quoteName(['ufrom.name', 'ufrom.username', 'uto.name', 'uto.username'],
                ['fromname', 'fromusername', 'toname', 'tousername']))
            ->from($db->quoteName('#__uddeim_spam', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'ufrom'), $db->quoteName('a.fromid') . ' = ' . $db->quoteName('ufrom.id'))
            ->join('LEFT', $db->quoteName('#__users', 'uto'), $db->quoteName('a.toid') . ' = ' . $db->quoteName('uto.id'))
            ->join('LEFT', $db->quoteName('#__uddeim', 'b'), $db->quoteName('a.mid') . ' = ' . $db->quoteName('b.id'));

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $rid = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :rid')->bind(':rid', $rid, ParameterType::INTEGER);
            } else {
                $like  = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
                $parts = [];

                foreach (['ufrom.name', 'ufrom.username', 'uto.name', 'uto.username', 'b.publicname', 'b.publicemail'] as $n => $column) {
                    $parts[] = $db->quoteName($column) . ' LIKE :search' . $n;
                    $query->bind(':search' . $n, $like);
                }

                $query->where('(' . implode(' OR ', $parts) . ')');
            }
        }

        // First letter of the sender's username or name, as in the original filters.
        foreach (['username', 'name'] as $column) {
            $letter = (string) $this->getState('filter.' . $column);

            if (preg_match('/^[a-z]$/D', $letter)) {
                $prefix = $letter . '%';
                $query->where($db->quoteName('ufrom.' . $column) . ' LIKE :' . $column . 'letter')
                    ->bind(':' . $column . 'letter', $prefix);
            }
        }

        $ordering  = $this->getState('list.ordering', 'a.id');
        $direction = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        if (!\in_array($ordering, ['a.id', 'a.datum', 'a.reported'], true)) {
            $ordering = 'a.id';
        }

        $query->order($db->quoteName($ordering) . ' ' . $direction);

        return $query;
    }

    /**
     * Only ids of existing reports, each once.
     *
     * @param  array  $ids  Posted report ids
     *
     * @return int[]
     */
    public function reportIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));

        if (!$ids) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('id'), $ids);

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * Remove reports; the reported messages stay.
     *
     * @param  int[]  $ids  Report ids
     *
     * @return int  Number of removed reports
     */
    public function removeReports(array $ids): int
    {
        if (!$ids) {
            return 0;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('id'), array_map('intval', $ids));
        $db->setQuery($query)->execute();

        return (int) $db->getAffectedRows();
    }

    /**
     * Delete the reported messages and their reports, as the original
     * "Delete message" did.
     *
     * @param  int[]  $ids  Report ids
     *
     * @return int  Number of deleted messages
     */
    public function deleteMessages(array $ids): int
    {
        if (!$ids) {
            return 0;
        }

        $db    = $this->getDatabase();
        $ids   = array_map('intval', $ids);
        $query = $db->getQuery(true)
            ->select($db->quoteName('mid'))
            ->from($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('id'), $ids);
        $mids = array_values(array_unique(array_filter(array_map('intval', $db->setQuery($query)->loadColumn()))));

        $deleted = 0;

        if ($mids) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__uddeim'))
                ->whereIn($db->quoteName('id'), $mids);
            $db->setQuery($query)->execute();
            $deleted = (int) $db->getAffectedRows();
        }

        $this->removeReports($ids);

        return $deleted;
    }

    /**
     * Delete the reported message for everyone who received it, with the
     * reports of all copies.
     *
     * @param  int[]   $ids     Report ids
     * @param  object  $config  uddeIM configuration
     *
     * @return int[]  Number of recipients and number of removed reports
     */
    public function deleteForEveryone(array $ids, $config): array
    {
        if (!$ids) {
            return [0, 0];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('mid'))
            ->from($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('id'), array_map('intval', $ids));

        $messages   = [];
        $recipients = 0;

        foreach ($this->findCopies($db->setQuery($query)->loadColumn(), $config) as $copies) {
            // Two selected reports can be about the same message.
            if (array_diff($copies['ids'], $messages)) {
                $messages    = array_merge($messages, $copies['ids']);
                $recipients += $copies['recipients'];
            }
        }

        $reports = $this->removeReports($ids);

        foreach (array_chunk(array_unique($messages), 500) as $chunk) {
            foreach (['#__uddeim' => 'id', '#__uddeim_spam' => 'mid'] as $table => $column) {
                $query = $db->getQuery(true)->delete($db->quoteName($table))->whereIn($db->quoteName($column), $chunk);
                $db->setQuery($query)->execute();

                if ($table === '#__uddeim_spam') {
                    $reports += (int) $db->getAffectedRows();
                }
            }
        }

        return [$recipients, $reports];
    }

    /**
     * The copies of a message. uddeIM stores one row per recipient without a
     * common number, so copies are recognised by the same sender and exactly
     * the same text within one day. Automatically forwarded copies and the
     * sender's "copy to me" have one extra line with the name of the recipient.
     *
     * AES encryption with a password gives every copy a different text, so
     * only the message itself is returned. System messages are never matched.
     *
     * @param  int[]   $mids    Message ids
     * @param  object  $config  uddeIM configuration
     *
     * @return array  Per message id: 'ids' of all copies and the number of 'recipients'
     */
    public function findCopies(array $mids, $config): array
    {
        $mids = array_values(array_unique(array_filter(array_map('intval', $mids))));

        if (!$mids) {
            return [];
        }

        $db      = $this->getDatabase();
        $columns = $db->quoteName(['id', 'fromid', 'toid', 'message', 'datum', 'systemflag', 'cryptmode', 'crypthash', 'publicname', 'publicemail']);
        $query   = $db->getQuery(true)->select($columns)->from($db->quoteName('#__uddeim'))->whereIn($db->quoteName('id'), $mids);
        $found   = [];
        $senders = [];

        foreach ($db->setQuery($query)->loadObjectList() as $message) {
            $senders[(int) $message->fromid][] = $message;
        }

        foreach ($senders as $fromid => $messages) {
            $dates = array_map('intval', array_column($messages, 'datum'));
            $first = min($dates) - self::COPY_WINDOW;
            $last  = max($dates) + self::COPY_WINDOW;
            $query = $db->getQuery(true)
                ->select($columns)
                ->from($db->quoteName('#__uddeim'))
                ->where($db->quoteName('fromid') . ' = :fromid')
                ->where($db->quoteName('datum') . ' BETWEEN :first AND :last')
                ->where($db->quoteName('systemflag') . ' <> 1')
                ->bind(':fromid', $fromid, ParameterType::INTEGER)
                ->bind(':first', $first, ParameterType::INTEGER)
                ->bind(':last', $last, ParameterType::INTEGER);
            $rows  = $db->setQuery($query)->loadObjectList();
            $names = $this->recipientNames(array_column($rows, 'toid'));

            foreach ($rows as $row) {
                $row->plain = $this->comparableText($row, $config);
            }

            foreach ($messages as $message) {
                $message->plain = $this->comparableText($message, $config);
                $copies = (int) $message->systemflag === 1 ? [] : $this->matchCopies($message, $rows, $names);
                $toids  = [(int) $message->toid];

                foreach ($copies as $copy) {
                    // systemflag 2 is the sender's own "copy to me"
                    if ((int) $copy->systemflag !== 2) {
                        $toids[] = (int) $copy->toid;
                    }
                }

                $found[(int) $message->id] = [
                    'ids'        => array_values(array_unique(array_merge([(int) $message->id], array_map('intval', array_column($copies, 'id'))))),
                    'recipients' => \count(array_unique($toids)),
                ];
            }
        }

        return $found;
    }

    /** The copies of one message among the messages of the same sender. */
    private function matchCopies(object $message, array $rows, array $names): array
    {
        // A guest has no user id. Without an e-mail address only the same moment is certain.
        $guest  = (int) $message->fromid === 0;
        $window = $guest && (string) $message->publicemail === '' ? 0 : self::COPY_WINDOW;
        $rows   = array_filter($rows, static fn ($row) => abs((int) $row->datum - (int) $message->datum) <= $window
            && (int) $row->cryptmode === (int) $message->cryptmode
            && (string) $row->crypthash === (string) $message->crypthash
            && (!$guest || ((string) $row->publicname === (string) $message->publicname && (string) $row->publicemail === (string) $message->publicemail)));

        $isCopyOf = static function (string $text, string $original, int $toid) use ($names): bool {
            if (!str_starts_with($text, $original)
                || !preg_match('/^\n\n(?:\[i\])?\(([^\n]+)\)(?:\[\/i\])?$/D', substr($text, \strlen($original)), $line)) {
                return false;
            }

            foreach ($names[$toid] ?? [] as $name) {
                if (str_ends_with(stripslashes($line[1]), ' ' . $name)) {
                    return true;
                }
            }

            return false;
        };

        // The reported message can itself be a forwarded copy.
        $text = $message->plain;

        foreach ($rows as $row) {
            if ($isCopyOf($message->plain, $row->plain, (int) $row->toid)) {
                $text = $row->plain;
                break;
            }
        }

        $originals = array_filter($rows, static fn ($row) => $row->plain === $text);
        $toids     = array_unique(array_map('intval', array_column($originals, 'toid')));

        return array_filter($rows, static function ($row) use ($text, $toids, $isCopyOf) {
            if ($row->plain === $text) {
                return true;
            }

            foreach ($toids as $toid) {
                if ($isCopyOf($row->plain, $text, $toid)) {
                    return true;
                }
            }

            return false;
        });
    }

    /** The text to compare; a message with a password stays as it is stored. */
    private function comparableText(object $row, $config): string
    {
        $text = uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $config->cryptkey, $success);

        return $success ? (string) $text : (string) $row->message;
    }

    /** Name and username per user id; the extra line has one of them. */
    private function recipientNames(array $toids): array
    {
        $db    = $this->getDatabase();
        $names = [];

        foreach (array_chunk(array_values(array_unique(array_map('intval', $toids))), 500) as $chunk) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'name', 'username']))
                ->from($db->quoteName('#__users'))
                ->whereIn($db->quoteName('id'), $chunk);

            foreach ($db->setQuery($query)->loadObjectList() as $user) {
                $names[(int) $user->id] = [stripslashes($user->name), stripslashes($user->username)];
            }
        }

        return $names;
    }
}
