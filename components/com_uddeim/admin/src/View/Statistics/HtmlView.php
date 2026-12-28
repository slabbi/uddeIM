<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Statistics;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Administrator\Helper\StatisticsChoice;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** The statistics: every administrator chooses the parts and the period. Parts that are off are not counted either. */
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

    /** @var StatisticsChoice What this administrator wants to see */
    public $choice;

    /** @var array<string, array> Part of the page => its figures for the period, see FiguresModel */
    public $figures = [];

    /** @var string[] First and last day of the period, Y-m-d */
    public $period = [];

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

        $app = Factory::getApplication();

        $this->choice = StatisticsChoice::load((int) $app->getIdentity()->id);

        if ($this->choice->only(['totals', 'stored'])) {
            $this->counts = $model->getCounts($config);
        }

        if ($this->choice->shows('reminders')) {
            $this->remindersNow  = $model->getReminders($config);
            $this->remindersSoon = $model->getReminders($config, 7);
            $this->interval      = (int) $config->longwaitingdays * 86400;
        }

        /** @var \Uddeim\Component\Uddeim\Administrator\Model\FiguresModel $figures */
        $figures = $app->bootComponent('com_uddeim')->getMVCFactory()->createModel('Figures', 'Administrator', ['ignore_request' => true]);
        $figures->setPeriod($this->choice, $config);
        $this->period = $figures->getPeriod();

        foreach ($this->choice->only([...StatisticsChoice::IN_PERIOD, 'functions']) as $part) {
            $this->figures[$part] = $figures->{'get' . ucfirst($part)}();
        }

        if ($this->choice->shows('list')) {
            $this->items      = $model->getItems() ?: [];
            $this->pagination = $model->getPagination();
            $this->state      = $model->getState();
            $this->filterForm = $model->getFilterForm();
        }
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
