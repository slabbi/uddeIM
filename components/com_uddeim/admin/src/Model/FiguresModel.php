<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\QueryInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Helper\StatisticsChoice;

/**
 * The figures of the page Statistics about a period. Read-only.
 * Days and hours are in the time zone of the administrator. Only messages that are still in the database count.
 */
class FiguresModel extends BaseDatabaseModel
{
    /** Kinds of files => extensions. */
    private const FILE_TYPES = [
        'IMAGES'    => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp', 'svg', 'heic', 'tif', 'tiff'],
        'PDF'       => ['pdf'],
        'DOCUMENTS' => ['doc', 'docx', 'odt', 'rtf', 'txt', 'xls', 'xlsx', 'ods', 'csv', 'ppt', 'pptx', 'odp'],
        'ARCHIVES'  => ['zip', 'rar', '7z', 'gz', 'tar'],
    ];

    private object $config;

    private \DateTimeZone $zone;

    /** Seconds that uddeIM adds to the time of a message, see uddetime(). */
    private int $offset;

    /** First and last day, at 0:00. */
    private \DateTimeImmutable $first;

    private \DateTimeImmutable $last;

    public function setPeriod(StatisticsChoice $choice, object $config): void
    {
        $this->config = $config;
        $this->zone   = Factory::getApplication()->getIdentity()->getTimezone();
        $this->offset = (int) ((float) $config->timezone * 3600);
        $today        = new \DateTimeImmutable('today', $this->zone);
        $this->last   = $today;
        $this->first  = $today->modify('-' . (max(1, (int) $choice->period) - 1) . ' days');

        if ($choice->period === 'custom') {
            $this->last  = $choice->to === '' ? $today : new \DateTimeImmutable($choice->to, $this->zone);
            $this->first = $choice->from === '' ? min($this->oldest() ?? $this->last, $this->last) : new \DateTimeImmutable($choice->from, $this->zone);
        } elseif ($choice->period === 'all') {
            $this->first = min($this->oldest() ?? $today, $today);
        }

        // Only one date given, and it is after today.
        if ($this->first > $this->last) {
            $this->last = $this->first;
        }
    }

    /** @return string[]  First and last day, Y-m-d */
    public function getPeriod(): array
    {
        return [$this->first->format('Y-m-d'), $this->last->format('Y-m-d')];
    }

    /**
     * Sent messages for the chart.
     *
     * @return array{unit: string, numbers: array<string, int>}  DAYS, MONTHS or YEARS; first day (Y-m-d) => number
     */
    public function getSent(): array
    {
        $length = (int) $this->first->diff($this->last)->days + 1;
        [$unit, $format, $step] = match (true) {
            $length <= 92   => ['DAYS', 'Y-m-d', '+1 day'],
            $length <= 1127 => ['MONTHS', 'Y-m-01', 'first day of next month'],
            default         => ['YEARS', 'Y-01-01', 'first day of january next year'],
        };
        $numbers = [];

        for ($day = $this->first; $day <= $this->last; $day = $day->modify($step)) {
            $numbers[$day->format($format)] = 0;
        }

        // A step from the middle of a month or year can pass the last one.
        $numbers += [$this->last->format($format) => 0];

        foreach ($this->perDay() as $date => $number) {
            $numbers[(new \DateTimeImmutable($date))->format($format)] += $number;
        }

        return ['unit' => $unit, 'numbers' => $numbers];
    }

    /** @return array{days: int[], hours: int[]}  Messages per day of the week (0 = Sunday) and per hour (0 to 23) */
    public function getBusy(): array
    {
        $days = array_fill(0, 7, 0);

        foreach ($this->perDay() as $date => $number) {
            $days[(int) date('w', strtotime($date))] += $number;
        }

        $db    = $this->getDatabase();
        $hour  = 'MOD(FLOOR(' . $this->localTime() . ' / 3600), 24)';
        $query = $db->getQuery(true)
            ->select([$hour . ' AS ' . $db->quoteName('hour'), 'COUNT(*) AS ' . $db->quoteName('number')])
            ->from($db->quoteName('#__uddeim'))
            ->group($hour);

        $hours = array_map('intval', $db->setQuery($this->inPeriod($query))->loadAssocList('hour', 'number')) + array_fill(0, 24, 0);
        ksort($hours);

        return ['days' => $days, 'hours' => $hours];
    }

    /** @return array{fromid: object[], toid: object[]}  Users with the most messages: id, name, username, number */
    public function getTop(int $limit = 5): array
    {
        $db  = $this->getDatabase();
        $top = [];

        foreach (['fromid', 'toid'] as $column) {
            // Count first, then add the names: much faster with many users.
            $counts = $this->inPeriod($db->getQuery(true)
                ->select([$db->quoteName($column, 'userid'), 'COUNT(*) AS ' . $db->quoteName('number')])
                ->from($db->quoteName('#__uddeim'))
                ->where($db->quoteName($column) . ' > 0')
                ->group($db->quoteName($column)));
            $query = $db->getQuery(true)
                ->select($db->quoteName(['u.id', 'u.name', 'u.username', 'm.number']))
                ->from('(' . $counts . ') AS ' . $db->quoteName('m'))
                ->join('INNER', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('m.userid'))
                ->order([$db->quoteName('m.number') . ' DESC', $db->quoteName('u.id') . ' ASC']);
            $top[$column] = $db->setQuery($query, 0, $limit)->loadObjectList();
        }

        return $top;
    }

    /** @return array<string, int>  Delivered messages that the recipient did not trash: read, and unread by age */
    public function getRead(): array
    {
        $db   = $this->getDatabase();
        $now  = time() + $this->offset;
        $read = $db->quoteName('toread') . ' = 1';
        $age  = $db->quoteName('datum');
        $sum  = static fn (string $condition, string $name): string => 'COALESCE(SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName($name);

        $query = $db->getQuery(true)
            ->select([
                $sum($read, 'READ'),
                $sum('NOT ' . $read . ' AND ' . $age . ' >= ' . ($now - 7 * 86400), 'UNREAD_7'),
                $sum('NOT ' . $read . ' AND ' . $age . ' < ' . ($now - 7 * 86400) . ' AND ' . $age . ' >= ' . ($now - 30 * 86400), 'UNREAD_30'),
                $sum('NOT ' . $read . ' AND ' . $age . ' < ' . ($now - 30 * 86400), 'UNREAD_OLD'),
            ])
            ->from($db->quoteName('#__uddeim'))
            ->where([$db->quoteName('delayed') . ' = 0', $db->quoteName('totrash') . ' = 0']);

        return array_map('intval', $db->setQuery($this->inPeriod($query))->loadAssoc());
    }

    /** @return array<string, int>  SENDERS, RECIPIENTS, BY_USERS, BY_VISITORS, BY_SYSTEM */
    public function getWriters(): array
    {
        $db    = $this->getDatabase();
        $from  = $db->quoteName('fromid');
        $to    = $db->quoteName('toid');
        $sum   = static fn (string $condition, string $name): string => 'COALESCE(SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName($name);
        $query = $db->getQuery(true)
            ->select([
                'COUNT(DISTINCT CASE WHEN ' . $from . ' > 0 THEN ' . $from . ' END) AS ' . $db->quoteName('SENDERS'),
                'COUNT(DISTINCT CASE WHEN ' . $to . ' > 0 THEN ' . $to . ' END) AS ' . $db->quoteName('RECIPIENTS'),
                $sum($from . ' > 0', 'BY_USERS'),
                $sum($from . ' = 0 AND ' . $db->quoteName('systemflag') . ' = 0', 'BY_VISITORS'),
                $sum($from . ' = 0 AND ' . $db->quoteName('systemflag') . ' <> 0', 'BY_SYSTEM'),
            ])
            ->from($db->quoteName('#__uddeim'));

        return array_map('intval', $db->setQuery($this->inPeriod($query))->loadAssoc());
    }

    /** @return array{number: int, bytes: int, types: array<string, int>}  Files that are on the server; one file for several recipients counts once */
    public function getFiles(): array
    {
        $db    = $this->getDatabase();
        $files = $this->inPeriod($db->getQuery(true)
            ->select(['MIN(' . $db->quoteName('filename') . ') AS ' . $db->quoteName('filename'), 'MAX(' . $db->quoteName('size') . ') AS ' . $db->quoteName('size')])
            ->from($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' <> ' . Attachments::PENDING)
            ->group($db->quoteName('fileid')));
        $type  = 'LOWER(SUBSTRING_INDEX(' . $db->quoteName('f.filename') . ", '.', -1))";
        $query = $db->getQuery(true)
            ->select([$type . ' AS ' . $db->quoteName('type'), 'COUNT(*) AS ' . $db->quoteName('number'), 'SUM(' . $db->quoteName('f.size') . ') AS ' . $db->quoteName('bytes')])
            ->from('(' . $files . ') AS ' . $db->quoteName('f'))
            ->group($type);
        $result = ['number' => 0, 'bytes' => 0, 'types' => array_fill_keys([...array_keys(self::FILE_TYPES), 'OTHER'], 0)];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $kind = 'OTHER';

            foreach (self::FILE_TYPES as $name => $extensions) {
                if (\in_array($row->type, $extensions, true)) {
                    $kind = $name;
                }
            }

            $result['types'][$kind] += (int) $row->number;
            $result['number']       += (int) $row->number;
            $result['bytes']        += (int) $row->bytes;
        }

        return $result;
    }

    /** @return array<string, int>  Stored reason => reports in the period, most first */
    public function getReports(): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('reason'), 'COUNT(*) AS ' . $db->quoteName('number')])
            ->from($db->quoteName('#__uddeim_spam'))
            ->group($db->quoteName('reason'))
            ->order([$db->quoteName('number') . ' DESC', $db->quoteName('reason') . ' ASC']);

        return array_map('intval', $db->setQuery($this->inPeriod($query, 'reported'))->loadAssocList('reason', 'number'));
    }

    /** @return array<string, int>  USERS = all users; functions that the settings allow => users who have it on. Users without settings follow the defaults */
    public function getFunctions(): array
    {
        $db        = $this->getDatabase();
        $functions = array_filter([
            'NOTIFICATION'  => $this->config->allowemailnotify ? [$db->quoteName('e.status') . ' > 0', (int) $this->config->notifydefault > 0] : null,
            'POPUP'         => $this->config->allowpopup ? [$db->quoteName('e.popup') . ' > 0', (int) $this->config->popupdefault > 0] : null,
            'PUBLIC'        => $this->config->pubfrontend ? [$db->quoteName('e.public') . ' > 0', (int) $this->config->pubfrontenddefault > 0] : null,
            'AUTORESPONDER' => $this->config->autoresponder ? [$db->quoteName('e.autoresponder') . ' > 0', false] : null,
            'AUTOFORWARD'   => $this->config->autoforward ? [$db->quoteName('e.autoforward') . ' > 0', false] : null,
        ]);

        if (!$functions) {
            return [];
        }

        $query = $db->getQuery(true)
            ->select('COUNT(*) AS ' . $db->quoteName('USERS'))
            ->from($db->quoteName('#__users', 'u'))
            ->join('LEFT', $db->quoteName('#__uddeim_emn', 'e'), $db->quoteName('e.userid') . ' = ' . $db->quoteName('u.id'));

        foreach ($functions as $name => [$condition, $default]) {
            $query->select('COALESCE(SUM(CASE WHEN ' . $condition . ' THEN 1 WHEN ' . $db->quoteName('e.id') . ' IS NULL THEN ' . (int) $default . ' ELSE 0 END), 0) AS ' . $db->quoteName($name));
        }

        return array_map('intval', $db->setQuery($query)->loadAssoc());
    }

    /** @var array<string, int>|null */
    private ?array $perDay = null;

    /** @return array<string, int>  Y-m-d => number, only days with messages */
    private function perDay(): array
    {
        if ($this->perDay === null) {
            $db    = $this->getDatabase();
            $day   = 'FLOOR(' . $this->localTime() . ' / 86400)';
            $query = $db->getQuery(true)
                ->select([$day . ' AS ' . $db->quoteName('day'), 'COUNT(*) AS ' . $db->quoteName('number')])
                ->from($db->quoteName('#__uddeim'))
                ->group($day);
            $this->perDay = [];

            foreach ($db->setQuery($this->inPeriod($query))->loadObjectList() as $row) {
                $this->perDay[gmdate('Y-m-d', (int) $row->day * 86400)] = (int) $row->number;
            }
        }

        return $this->perDay;
    }

    /** SQL: the clock of the administrator at the time of a message, as seconds. Summer time makes several parts. */
    private function localTime(): string
    {
        $datum = $this->getDatabase()->quoteName('datum');
        $parts = $this->zone->getTransitions($this->first->getTimestamp(), $this->last->modify('+1 day')->getTimestamp())
            ?: [['offset' => $this->zone->getOffset($this->first)]];
        $shift = (string) ((int) $parts[0]['offset'] - $this->offset);

        if (\count($parts) > 1) {
            $cases = '';

            foreach (array_reverse(\array_slice($parts, 1)) as $part) {
                $cases .= ' WHEN ' . $datum . ' >= ' . ((int) $part['ts'] + $this->offset) . ' THEN ' . ((int) $part['offset'] - $this->offset);
            }

            $shift = 'CASE' . $cases . ' ELSE ' . $shift . ' END';
        }

        return '(' . $datum . ' + (' . $shift . '))';
    }

    private function inPeriod(QueryInterface $query, string $column = 'datum'): QueryInterface
    {
        $column = $this->getDatabase()->quoteName($column);

        return $query->where([
            $column . ' >= ' . ($this->first->getTimestamp() + $this->offset),
            $column . ' < ' . ($this->last->modify('+1 day')->getTimestamp() + $this->offset),
        ]);
    }

    /** The day of the oldest message. */
    private function oldest(): ?\DateTimeImmutable
    {
        $db   = $this->getDatabase();
        $time = (int) $db->setQuery($db->getQuery(true)->select('MIN(' . $db->quoteName('datum') . ')')->from($db->quoteName('#__uddeim'))->where($db->quoteName('datum') . ' > 0'))->loadResult();

        return $time ? (new \DateTimeImmutable('@' . ($time - $this->offset)))->setTimezone($this->zone)->setTime(0, 0) : null;
    }
}
