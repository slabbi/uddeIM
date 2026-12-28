<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;

/** Numbers and choices for the uddeIM start page. */
class DashboardModel extends BaseDatabaseModel
{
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

    /** The uddeIM settings. */
    private function getConfig(): object
    {
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/ConfigDefaults.php';
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/DatabaseConfigReader.php';

        $defaults = new \UddeimConfigDefaults();

        return (new \DatabaseConfigReader($this->getDatabase(), $defaults))->read($defaults);
    }
}
