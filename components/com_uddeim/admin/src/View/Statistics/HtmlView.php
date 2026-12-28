<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Statistics;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Message statistics, the reminder ("forget me not") preview and the messages per user. */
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

    /** @var array<string, int>[] Charts: "days" and "months", each date (Y-m-d) => number of messages */
    public $charts = [];

    /** @var object[] messages per user, one page */
    public $items = [];

    /** @var \Joomla\CMS\Pagination\Pagination */
    public $pagination;

    /** @var \Joomla\CMS\Form\Form|null */
    public $filterForm;

    /** @var array */
    public $activeFilters = [];

    /** @var \Joomla\Registry\Registry */
    public $state;

    protected function prepare(array $legacy): void
    {
        /** @var \Uddeim\Component\Uddeim\Administrator\Model\StatisticsModel $model */
        $model = $this->getModel();
        $config = $legacy['config'];

        $this->counts        = $model->getCounts($config);
        $this->remindersNow  = $model->getReminders($config);
        $this->remindersSoon = $model->getReminders($config, 7);
        $this->interval      = (int) $config->longwaitingdays * 86400;

        /** @var \Uddeim\Component\Uddeim\Administrator\Model\DashboardModel $dashboard */
        $dashboard    = Factory::getApplication()->bootComponent('com_uddeim')->getMVCFactory()->createModel('Dashboard', 'Administrator', ['ignore_request' => true]);
        $this->charts = ['days' => $dashboard->getMessagesPerDay(30), 'months' => $dashboard->getMessagesPerMonth(12)];

        $this->items      = $model->getItems() ?: [];
        $this->pagination = $model->getPagination();
        $this->state      = $model->getState();
        $this->filterForm = $model->getFilterForm();
    }

    protected function pageTitle(): string
    {
        return rtrim(Text::_('COM_UDDEIM_ADM_STATISTICS'), ': ');
    }

    protected function pageIcon(): string
    {
        return 'chart';
    }
}
