<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Statistics;

defined('_JEXEC') or die;

use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Message statistics and the reminder ("forget me not") preview. */
class HtmlView extends LegacyHtmlView
{
    /** @var array<string, int> */
    public $counts = [];

    /** @var object[] reminders due now */
    public $remindersNow = [];

    /** @var object[] reminders due within 7 days */
    public $remindersSoon = [];

    /** @var int reminder interval in seconds */
    public $interval = 0;

    /** @var int user time zone offset for uddeDate() */
    public $timezone = 0;

    protected function prepare(array $legacy): void
    {
        /** @var \Uddeim\Component\Uddeim\Administrator\Model\StatisticsModel $model */
        $model = $this->getModel();
        $config = $legacy['config'];

        $this->counts        = $model->getCounts($config);
        $this->remindersNow  = $model->getReminders($config);
        $this->remindersSoon = $model->getReminders($config, 7);
        $this->interval      = (int) $config->longwaitingdays * 86400;
        $this->timezone      = uddeIMgetUserTZ();
    }

    protected function pageTitle(): string
    {
        return rtrim(_UDDEADM_STATISTICS, ': ');
    }

    protected function pageIcon(): string
    {
        return 'chart';
    }

    /** Back goes to the Maintenance page, where statistics are opened. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(_UDDEADM_UDDEIM . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::link('index.php?option=com_uddeim&view=maintenance', 'JTOOLBAR_BACK', 'arrow-left');
    }
}
