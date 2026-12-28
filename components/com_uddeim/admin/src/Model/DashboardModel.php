<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;

/** Numbers and choices for the uddeIM start page. */
class DashboardModel extends BaseDatabaseModel
{
    /** The uddeIM settings, read once. */
    private ?object $config = null;

    /** Messages that wait for approval. */
    public function getHeldCount(): int
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('delayed') . ' <> 0');

        return (int) $db->setQuery($query)->loadResult();
    }

    /** When the oldest message that waits for approval was sent, or null when there is none. */
    public function getOldestHeld(): ?\DateTimeInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('MIN(' . $db->quoteName('datum') . ')')
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('delayed') . ' <> 0');
        $sent  = (int) $db->setQuery($query)->loadResult();

        return $sent ? $this->localDate($sent - $this->getClockOffset()) : null;
    }

    /**
     * The number of stored messages per day, in the time zone of the administrator.
     *
     * @param   int  $days  Number of days, today included
     *
     * @return  array<string, int>  Date (Y-m-d) => number, the oldest day first
     */
    public function getMessagesPerDay(int $days): array
    {
        $first  = $this->localDate(time())->setTime(0, 0)->modify('-' . ($days - 1) . ' days');
        $offset = $this->getClockOffset();
        $result = [];

        for ($day = 0; $day < $days; $day++) {
            $result[$first->modify('+' . $day . ' days')->format('Y-m-d')] = 0;
        }

        // Per quarter of an hour: that fits every time zone and the change to summer time.
        $db    = $this->getDatabase();
        $slot  = 'FLOOR((' . $db->quoteName('datum') . ' - ' . $offset . ') / 900)';
        $query = $db->getQuery(true)
            ->select([$slot . ' AS ' . $db->quoteName('slot'), 'COUNT(*) AS ' . $db->quoteName('number')])
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('datum') . ' >= ' . ($first->getTimestamp() + $offset))
            ->group($slot);

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $date = $this->localDate((int) $row->slot * 900)->format('Y-m-d');

            if (isset($result[$date])) {
                $result[$date] += (int) $row->number;
            }
        }

        return $result;
    }

    /**
     * The number of stored messages per month, in the time zone of the administrator.
     *
     * @param   int  $months  Number of months, this month included
     *
     * @return  array<string, int>  First day of the month (Y-m-d) => number, the oldest month first
     */
    public function getMessagesPerMonth(int $months): array
    {
        $today  = $this->localDate(time())->setTime(0, 0);
        $first  = $today->modify('first day of this month')->modify('-' . ($months - 1) . ' months');
        $days   = (int) $first->setTimezone(new \DateTimeZone('UTC'))->diff($today)->days + 2;
        $result = [];

        foreach ($this->getMessagesPerDay($days) as $date => $number) {
            $month = substr($date, 0, 8) . '01';

            if ($month >= $first->format('Y-m-d')) {
                $result[$month] = ($result[$month] ?? 0) + $number;
            }
        }

        return $result;
    }

    /** When the scheduled task last cleaned up the messages, or null when it did not work. */
    public function getLastCleanup(): ?\DateTimeInterface
    {
        /** @var MaintenanceModel $model */
        $model = $this->getMVCFactory()->createModel('Maintenance', 'Administrator', ['ignore_request' => true]);
        $sched = $model->getScheduledTasks();
        $last  = null;

        foreach ($sched['plugin'] === 1 ? $sched['tasks']['messages'] : [] as $task) {
            if ((int) $task->state === 1 && $task->last_execution && (int) $task->last_exit_code === 0) {
                $last = max($last ?? '', $task->last_execution);
            }
        }

        return $last ? $this->localDate((new \DateTimeImmutable($last, new \DateTimeZone('UTC')))->getTimestamp()) : null;
    }

    /** Reported messages that are not handled yet. */
    public function getReportedCount(): int
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__uddeim_spam'))
            ->where($db->quoteName('status') . ' <> ' . Reports::STATUS_HANDLED);

        return (int) $db->setQuery($query)->loadResult();
    }

    /** True when the settings leave the clean-up to a scheduled task that is not there. */
    public function isCleanupStopped(): bool
    {
        /** @var MaintenanceModel $model */
        $model = $this->getMVCFactory()->createModel('Maintenance', 'Administrator', ['ignore_request' => true]);

        return $model->isCleanupStopped($this->getConfig());
    }

    /** True when a supported source exists and no import has already been ruled out. */
    public function isImportAvailable(): bool
    {
        if ((int) $this->getConfig()->pmsimportdone > 1) {
            return false;
        }

        /** @var ImportModel $model */
        $model = $this->getMVCFactory()->createModel('Import', 'Administrator', ['ignore_request' => true]);

        return $model->getSources() !== [];
    }

    /** A time in the time zone of the administrator. */
    private function localDate(int $time): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@' . $time))->setTimezone(Factory::getApplication()->getIdentity()->getTimezone());
    }

    /** Seconds that uddeIM adds to the time of a message: the setting "Adjust timezone", see uddetime(). */
    private function getClockOffset(): int
    {
        return (int) ((float) $this->getConfig()->timezone * 3600);
    }

    /** The uddeIM settings. */
    public function getConfig(): object
    {
        if ($this->config !== null) {
            return $this->config;
        }

        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/ConfigDefaults.php';
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/DatabaseConfigReader.php';

        $defaults = new \UddeimConfigDefaults();

        return $this->config = (new \DatabaseConfigReader($this->getDatabase(), $defaults))->read($defaults);
    }
}
