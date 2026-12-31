<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;

/**
 * Messages reported by users (#__uddeim_spam), and the actions on a report:
 * change its status, remove it, or delete the reported message.
 */
class ReportsModel extends ListModel
{
    /** Copies of one message are sent at most this many seconds before or after the reported one. */
    private const COPY_WINDOW = 86400;

    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['search', 'status', 'reason', 'username', 'name', 'a.id', 'a.datum', 'a.reported', 'a.status'];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.id', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);

        // Start with the new reports; '' is the tab with all reports.
        if ($this->state->get('filter.status') === null) {
            $this->setState('filter.status', (string) Reports::STATUS_NEW);
        }
    }

    /** @return int[] Status => number of reports */
    public function getStatusCounts(): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('status'), 'COUNT(*) AS ' . $db->quoteName('number')])
            ->from($db->quoteName('#__uddeim_spam'))
            ->group($db->quoteName('status'));

        return array_map('intval', $db->setQuery($query)->loadAssocList('status', 'number'));
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.status');
        $id .= ':' . $this->getState('filter.reason');
        $id .= ':' . $this->getState('filter.username');
        $id .= ':' . $this->getState('filter.name');

        return parent::getStoreId($id);
    }

    /** Add the site's own reasons to the filter, also those that are no longer in the settings. */
    public function getFilterForm($data = [], $loadData = true)
    {
        $form = parent::getFilterForm($data, $loadData);

        if ($form) {
            $db    = $this->getDatabase();
            $query = $db->getQuery(true)
                ->select('DISTINCT ' . $db->quoteName('reason'))
                ->from($db->quoteName('#__uddeim_spam'))
                ->where($db->quoteName('reason') . ' <> ' . $db->quote(''))
                ->whereNotIn($db->quoteName('reason'), [...Reports::REASONS, Reports::AUTOMATIC], ParameterType::STRING)
                ->order($db->quoteName('reason'));
            $field = $form->getField('reason', 'filter');

            foreach ($db->setQuery($query)->loadColumn() as $reason) {
                $field->addOption(htmlspecialchars($reason, ENT_QUOTES, 'UTF-8'), ['value' => $reason]);
            }
        }

        return $form;
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        $query->select($db->quoteName(['a.id', 'a.mid', 'a.datum', 'a.reported', 'a.fromid', 'a.toid', 'a.message', 'a.reason', 'a.signals', 'a.status', 'a.changed']))
            ->select($db->quoteName(['b.totrashoutbox', 'b.totrash', 'b.publicname', 'b.publicemail', 'b.cryptmode', 'b.delayed'],
                ['trashoutbox', 'trashinbox', 'publicname', 'publicemail', 'cryptmode', 'delayed']))
            ->select($db->quoteName(['ufrom.name', 'ufrom.username', 'uto.name', 'uto.username', 'uadmin.name'],
                ['fromname', 'fromusername', 'toname', 'tousername', 'changedname']))
            ->from($db->quoteName('#__uddeim_spam', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'ufrom'), $db->quoteName('a.fromid') . ' = ' . $db->quoteName('ufrom.id'))
            ->join('LEFT', $db->quoteName('#__users', 'uto'), $db->quoteName('a.toid') . ' = ' . $db->quoteName('uto.id'))
            ->join('LEFT', $db->quoteName('#__users', 'uadmin'), $db->quoteName('a.changedby') . ' = ' . $db->quoteName('uadmin.id'))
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

        $status = $this->getState('filter.status');

        if (is_numeric($status)) {
            $status = (int) $status;
            $query->where($db->quoteName('a.status') . ' = :status')->bind(':status', $status, ParameterType::INTEGER);
        }

        $reason = (string) $this->getState('filter.reason');

        if ($reason !== '') {
            $query->where($db->quoteName('a.reason') . ' = :reason')->bind(':reason', $reason);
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

        if (!\in_array($ordering, ['a.id', 'a.datum', 'a.reported', 'a.status'], true)) {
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
     * The held messages among these reports.
     *
     * @param  int[]  $ids  Report ids
     *
     * @return int[]  Message ids
     */
    public function heldMessages(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('b.id'))
            ->from($db->quoteName('#__uddeim_spam', 'a'))
            ->join('INNER', $db->quoteName('#__uddeim', 'b'), $db->quoteName('a.mid') . ' = ' . $db->quoteName('b.id'))
            ->whereIn($db->quoteName('a.id'), array_map('intval', $ids))
            ->where($db->quoteName('b.delayed') . ' <> 0');

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * Change the status of reports.
     *
     * @param  int[]   $ids     Report ids
     * @param  int     $status  One of the statuses in Helper\Reports
     * @param  int     $userId  The administrator who does this
     * @param  object  $config  uddeIM configuration
     *
     * @return int  Number of reports that got another status
     */
    public function setStatus(array $ids, int $status, int $userId, object $config): int
    {
        if (!$ids) {
            return 0;
        }

        $db    = $this->getDatabase();
        $now   = (int) uddetime($config->timezone);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim_spam'))
            ->set([$db->quoteName('status') . ' = :status', $db->quoteName('changed') . ' = :now', $db->quoteName('changedby') . ' = :userid'])
            ->whereIn($db->quoteName('id'), array_map('intval', $ids))
            ->where($db->quoteName('status') . ' <> :current')
            ->bind(':status', $status, ParameterType::INTEGER)
            ->bind(':now', $now, ParameterType::INTEGER)
            ->bind(':userid', $userId, ParameterType::INTEGER)
            ->bind(':current', $status, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        return (int) $db->getAffectedRows();
    }

    /**
     * The attachments of reported messages.
     *
     * @param  int[]  $mids  Message ids
     *
     * @return array  Per message id the rows of #__uddeim_attachments
     */
    public function getAttachments(array $mids): array
    {
        $mids = array_values(array_unique(array_filter(array_map('intval', $mids))));

        if (!$mids) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'mid', 'filename', 'size']))
            ->from($db->quoteName('#__uddeim_attachments'))
            ->whereIn($db->quoteName('mid'), $mids)
            ->order($db->quoteName('id'));
        $files = [];

        foreach ($db->setQuery($query)->loadObjectList() as $file) {
            $files[(int) $file->mid][] = $file;
        }

        return $files;
    }

    /** An attachment that the administrator may open: its message is reported and has no password. Otherwise null. */
    public function getAttachment(int $id, object $config): ?object
    {
        $db       = $this->getDatabase();
        $reported = $db->getQuery(true)->select($db->quoteName('mid'))->from($db->quoteName('#__uddeim_spam'));

        if (!$config->showheldtext) {
            $reported->where($db->quoteName('reason') . ' <> ' . $db->quote(Reports::AUTOMATIC));
        }

        $query    = $db->getQuery(true)
            ->select($db->quoteName(['a.filename', 'a.tempname', 'b.cryptmode', 'b.fromid']))
            ->from($db->quoteName('#__uddeim_attachments', 'a'))
            ->join('INNER', $db->quoteName('#__uddeim', 'b'), $db->quoteName('a.mid') . ' = ' . $db->quoteName('b.id'))
            ->where($db->quoteName('a.id') . ' = :id')
            ->where($db->quoteName('a.mid') . ' IN (' . $reported . ')')
            ->bind(':id', $id, ParameterType::INTEGER);
        $file = $db->setQuery($query)->loadObject();

        return $file && Reports::isReadable($file->cryptmode) ? $file : null;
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
