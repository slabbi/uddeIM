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

$text     = fn (string $key): string => $this->escape(Text::_('COM_UDDEIM_STATISTICS_' . $key));
$here     = ReturnUrl::keep('index.php?option=com_uddeim&view=statistics');
$userLink = fn (int $id, string $html): string => '<a class="uim-person" href="' . Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . $id, $here)) . '">' . $html . '</a>';
$count    = fn (string $name): int => (int) ($this->counts['COM_UDDEIM_ADM_MAINTENANCE_' . $name] ?? 0);

// These count every message sent in the period, also when it was deleted later.
$figures = ['7DAYS' => 'LAST_7', '30DAYS' => 'LAST_30', '365DAYS' => 'LAST_365', 'ALLDAYS' => 'EVER'];
$stored  = [
    'IN_USE'       => $count('COUNT') - $count('COUNT_RECIPIENT') - $count('COUNT_SENDER') + $count('COUNT_TRASH'),
    'BY_RECIPIENT' => $count('COUNT_RECIPIENT') - $count('COUNT_TRASH'),
    'BY_SENDER'    => $count('COUNT_SENDER') - $count('COUNT_TRASH'),
    'BY_BOTH'      => $count('COUNT_TRASH'),
];
$date = static fn (string $format): \Closure => static fn (string $day): string => HTMLHelper::_('date', $day, Text::_($format), null);
$charts = [
    'days'   => [$date('COM_UDDEIM_DASHBOARD_DAY'), Text::_('COM_UDDEIM_DASHBOARD_PERIOD_TODAY')],
    'months' => [$date('COM_UDDEIM_STATISTICS_MONTH'), Text::_('COM_UDDEIM_STATISTICS_THIS_MONTH')],
];
$reminders = ['now' => $this->remindersNow, 'soon' => $this->remindersSoon];
$columns   = [];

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
?>
<div class="uim-page">
    <div class="uim-numbers">
        <?php foreach ($figures as $name => $key) : ?>
            <div class="uim-card"><strong><?php echo $this->number($count($name)); ?></strong><span><?php echo $text($key); ?></span></div>
        <?php endforeach; ?>
    </div>

    <?php // The choice shows one of two parts, in the style sheet: no script needed. ?>
    <section class="uim-card uim-panel-card uim-switch" aria-labelledby="uddeim-statistics-chart">
        <div class="uim-panel-head">
            <h2 id="uddeim-statistics-chart"><?php echo $text('SENT'); ?></h2>
            <fieldset class="uim-segments">
                <legend class="visually-hidden"><?php echo $text('PERIOD'); ?></legend>
                <?php foreach (array_keys($charts) as $n => $chart) : ?>
                    <label><input type="radio" name="uddeim-chart" autocomplete="off"<?php echo $n ? '' : ' checked'; ?>><span><?php echo $text('CHART_' . strtoupper($chart)); ?></span></label>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <?php foreach ($charts as $chart => [$name, $end]) : ?>
            <?php $numbers = $this->charts[$chart]; $highest = max($numbers); $dates = array_keys($numbers); ?>
            <div>
                <p class="uim-muted"><?php echo $this->escape($highest ? Text::sprintf('COM_UDDEIM_STATISTICS_BUSIEST_' . strtoupper($chart), $name(array_search($highest, $numbers, true)), $this->number($highest)) : Text::_('COM_UDDEIM_STATISTICS_NO_MESSAGES')); ?></p>
                <div class="uim-bars" aria-hidden="true">
                    <?php foreach ($numbers as $day => $number) : ?>
                        <span style="height: <?php echo round($number / max(1, $highest) * 100, 1); ?>%" title="<?php echo $this->escape($name($day) . ': ' . $this->number($number)); ?>"></span>
                    <?php endforeach; ?>
                </div>
                <div class="uim-axis" aria-hidden="true"><span><?php echo $this->escape($name($dates[0])); ?></span><span><?php echo $this->escape($end); ?></span></div>
                <table class="visually-hidden">
                    <caption><?php echo $text('CHART_' . strtoupper($chart)); ?></caption>
                    <?php foreach ($numbers as $day => $number) : ?>
                        <tr><th scope="row"><?php echo $this->escape($name($day)); ?></th><td><?php echo $number; ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endforeach; ?>
        <p class="uim-note"><?php echo $text('CHART_NOTE'); ?></p>
    </section>

    <div class="uim-half">
        <section class="uim-card uim-panel-card">
            <h2><?php echo $text('STORED'); ?></h2>
            <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_STORED_MESSAGES', $this->number($count('COUNT')))
                . (isset($this->counts['COM_UDDEIM_ADM_MAINTENANCE_COUNTFILES']) ? '. ' . Text::sprintf('COM_UDDEIM_STATISTICS_STORED_FILES', $this->number($count('COUNTFILESDISTINCT')), $this->number($count('COUNTFILES'))) : '')); ?></p>
            <dl class="uim-levels">
                <?php foreach ($stored as $key => $number) : ?>
                    <div><dt><?php echo $text($key); ?></dt><dd><?php echo $this->number($number); ?></dd><span aria-hidden="true" style="--uim-size: <?php echo round($number / max(1, $count('COUNT')) * 100, 1); ?>%"></span></div>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="uim-card uim-panel-card uim-switch">
            <div class="uim-panel-head">
                <h2><?php echo $text('REMINDERS'); ?></h2>
                <fieldset class="uim-segments">
                    <legend class="visually-hidden"><?php echo $text('REMINDERS'); ?></legend>
                    <?php foreach (array_keys($reminders) as $n => $when) : ?>
                        <label><input type="radio" name="uddeim-reminders" autocomplete="off"<?php echo $n ? '' : ' checked'; ?>><span><?php echo $text('REMINDERS_' . strtoupper($when)); ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
            </div>
            <?php foreach ($reminders as $when => $rows) : ?>
                <?php $total = \count($rows); $rows = \array_slice($rows, 0, 50); // With many users, a complete list would be several megabytes. ?>
                <div>
                    <p class="uim-muted"><?php echo $rows
                        ? $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_REMINDERS_' . strtoupper($when) . '_EXP', (int) $this->config->longwaitingdays))
                        : $text('NO_REMINDERS'); ?></p>
                    <?php if ($rows) : ?>
                        <ul class="uim-people" tabindex="0" aria-label="<?php echo $text('REMINDERS'); ?>">
                            <?php foreach ($rows as $row) : ?>
                                <?php $info = Text::sprintf('COM_UDDEIM_STATISTICS_OLDEST_UNREAD', $this->dateTime($row->datum))
                                    . ' · ' . Text::sprintf('COM_UDDEIM_STATISTICS_REMINDER_FROM', $this->dateTime((int) ($row->remindersent ?: $row->datum) + $this->interval)); ?>
                                <li><?php echo $userLink((int) $row->toid, $this->avatar((string) $row->name, 'small') . '<span><strong>' . $this->escape($row->name) . '</strong><small>' . $this->escape($info) . '</small></span>'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($total > \count($rows)) : ?>
                        <p class="uim-note"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_FIRST_REMINDERS', \count($rows), $total)); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    </div>

    <?php // The anchor brings the list back into view after searching, sorting or changing the page. ?>
    <form action="<?php echo Route::_($here); ?>#uddeim-per-user" method="post" name="adminForm" id="adminForm">
        <section class="uim-card uim-panel-card" id="uddeim-per-user">
            <h2><?php echo $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PER_USER')); ?></h2>
            <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
            <?php if (!$this->items) : ?>
                <p class="uim-muted"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
            <?php else : ?>
                <div class="table-responsive position-relative">
                    <table class="uim-table uim-figures-table">
                        <caption class="visually-hidden"><?php echo $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PER_USER')); ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?php echo $sort(Text::_('COM_UDDEIM_ADM_USERSET_NAME'), 'u.name'); ?></th>
                                <?php foreach ($columns as $column => $key) : ?>
                                    <th scope="col" class="uim-number"><?php echo $sort(Text::_($key), $column); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($this->items as $row) : ?>
                            <tr>
                                <th scope="row"><?php echo $userLink((int) $row->id, '<span><strong>' . $this->escape($row->name) . '</strong><small>' . $this->escape($row->username . ' · ID ' . (int) $row->id) . '</small></span>'); ?></th>
                                <?php foreach (array_keys($columns) as $column) : ?>
                                    <td class="uim-number<?php echo (int) $row->$column ? '' : ' uim-muted'; ?>"><?php echo $this->number((int) $row->$column); ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php echo $this->pagination->getListFooter(); ?>
            <?php endif; ?>
        </section>
        <input type="hidden" name="task" value="">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
