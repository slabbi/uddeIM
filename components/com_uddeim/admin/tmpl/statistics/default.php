<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\StatisticsModel;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Statistics\HtmlView $this */

$label = static fn (string $key): string => rtrim(Text::_($key), ': ');
// These count every message sent in the period, also when it was deleted later.
$sent  = [
    'COM_UDDEIM_ADM_MAINTENANCE_ALLDAYS' => 'COM_UDDEIM_STATISTICS_SENT_TOTAL',
    'COM_UDDEIM_ADM_MAINTENANCE_7DAYS'   => 'COM_UDDEIM_STATISTICS_SENT_7DAYS',
    'COM_UDDEIM_ADM_MAINTENANCE_30DAYS'  => 'COM_UDDEIM_STATISTICS_SENT_30DAYS',
    'COM_UDDEIM_ADM_MAINTENANCE_365DAYS' => 'COM_UDDEIM_STATISTICS_SENT_365DAYS',
];
$date  = fn (int $time): string => uddeDate($time, $this->config, $this->timezone);

$here  = ReturnUrl::keep('index.php?option=com_uddeim&view=statistics');
$columns = [];

foreach (StatisticsModel::MAILBOXES as $column) {
    $columns[$column] = 'COM_UDDEIM_STATISTICS_' . strtoupper($column);
}

$sort = fn (string $title, string $column): string => HTMLHelper::_(
    'searchtools.sort',
    $this->escape($title),
    $column,
    $this->state->get('list.direction'),
    $this->state->get('list.ordering')
);

// With many users, a complete list would be several megabytes.
$reminderTable = function (array $rows, string $caption) use ($label, $date): void {
    $total = \count($rows);
    $rows  = \array_slice($rows, 0, 50);
    ?>
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="card-title h5"><?php echo $this->escape($caption); ?></h2>
            <?php if (!$rows) : ?>
                <p class="mb-0 text-body-secondary"><?php echo Text::_('COM_UDDEIM_STATISTICS_NO_REMINDERS'); ?></p>
            <?php else : ?>
            <div class="table-responsive">
                <table class="table table-striped table-sm mb-0">
                    <caption class="visually-hidden"><?php echo $this->escape($caption); ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?php echo $label('COM_UDDEIM_ADM_MAINTENANCE_NO'); ?></th>
                            <th scope="col"><?php echo $label('COM_UDDEIM_ADM_MAINTENANCE_USERID'); ?></th>
                            <th scope="col"><?php echo $label('COM_UDDEIM_ADM_MAINTENANCE_TONAME'); ?></th>
                            <th scope="col"><?php echo $label('COM_UDDEIM_ADM_MAINTENANCE_MID'); ?></th>
                            <th scope="col"><?php echo $label('COM_UDDEIM_ADM_MAINTENANCE_WRITTEN'); ?></th>
                            <th scope="col"><?php echo $label('COM_UDDEIM_ADM_MAINTENANCE_TIMER'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $i => $row) : ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo (int) $row->toid; ?></td>
                            <td><?php echo $this->escape($row->name); ?></td>
                            <td><?php echo (int) $row->mid; ?></td>
                            <td><?php echo $this->escape($date((int) $row->datum)); ?></td>
                            <td><?php echo $this->escape(($row->remindersent ? $date((int) $row->remindersent) : '-') . ' / ' . $date((int) ($row->remindersent ?: $row->datum) + $this->interval)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total > \count($rows)) : ?>
                <p class="mt-2 mb-0 text-body-secondary"><?php echo Text::sprintf('COM_UDDEIM_STATISTICS_FIRST_REMINDERS', \count($rows), $total); ?></p>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php
};
?>
<div class="row">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?php echo $this->escape($this->pageTitle()); ?></h2>
                <dl class="row mb-0">
                <?php foreach ($this->counts as $constant => $value) : ?>
                    <dt class="col-9 fw-normal"><?php echo isset($sent[$constant]) ? Text::_($sent[$constant]) : $label($constant); ?></dt>
                    <dd class="col-3 text-end mb-1"><?php echo (int) $value; ?></dd>
                <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <?php $reminderTable($this->remindersNow, rtrim(sprintf(Text::_('COM_UDDEIM_ADM_MAINTENANCE_HEAD1'), (int) $this->config->longwaitingdays), ': ')); ?>
        <?php $reminderTable($this->remindersSoon, rtrim(sprintf(Text::_('COM_UDDEIM_ADM_MAINTENANCE_HEAD2'), 7), ': ')); ?>
    </div>
</div>

<?php // The anchor brings the list back into view after searching, sorting or changing the page. ?>
<form action="<?php echo Route::_($here); ?>#uddeim-per-user" method="post" name="adminForm" id="adminForm">
    <div class="card mb-3" id="uddeim-per-user">
        <div class="card-body">
            <h2 class="card-title h5"><?php echo Text::_('COM_UDDEIM_MAINTENANCE_PER_USER'); ?></h2>
            <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
            <?php if (!$this->items) : ?>
                <p class="mb-0 text-body-secondary"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
            <?php else : ?>
            <div class="table-responsive">
                <table class="table table-striped table-sm">
                    <caption class="visually-hidden"><?php echo Text::_('COM_UDDEIM_MAINTENANCE_PER_USER'); ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?php echo $sort($label('COM_UDDEIM_ADM_MAINTENANCE_USERID'), 'u.id'); ?></th>
                            <th scope="col"><?php echo $sort(Text::_('JGLOBAL_USERNAME'), 'u.username'); ?></th>
                            <?php foreach ($columns as $column => $text) : ?>
                                <th scope="col" class="text-end"><?php echo $sort(Text::_($text), $column); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($this->items as $row) : ?>
                        <tr>
                            <td><?php echo (int) $row->id; ?></td>
                            <td><a href="<?php echo Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . (int) $row->id, $here)); ?>"><?php echo $this->escape($row->username); ?></a></td>
                            <?php foreach (array_keys($columns) as $column) : ?>
                                <td class="text-end"><?php echo (int) $row->$column; ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php echo $this->pagination->getListFooter(); ?>
            <?php endif; ?>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
