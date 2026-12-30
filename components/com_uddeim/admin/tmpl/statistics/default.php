<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Helper\StatisticsChoice;
use Uddeim\Component\Uddeim\Administrator\Model\StatisticsModel;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Statistics\HtmlView $this */

$text     = fn (string $key): string => $this->escape(Text::_('COM_UDDEIM_STATISTICS_' . $key));
$here     = ReturnUrl::keep('index.php?option=com_uddeim&view=statistics');
$userLink = fn (int $id, string $html): string => '<a class="uim-person" href="' . Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . $id, $here)) . '">' . $html . '</a>';
$count    = fn (string $name): int => (int) ($this->counts['COM_UDDEIM_ADM_MAINTENANCE_' . $name] ?? 0);

// Only EVER includes the messages that are erased, see StatisticsModel::getCounts().
$figures = ['7DAYS' => 'LAST_7', '30DAYS' => 'LAST_30', '365DAYS' => 'LAST_365', 'ALLDAYS' => 'EVER'];
$stored  = [
    'IN_USE'       => $count('COUNT') - $count('COUNT_RECIPIENT') - $count('COUNT_SENDER') + $count('COUNT_TRASH'),
    'BY_RECIPIENT' => $count('COUNT_RECIPIENT') - $count('COUNT_TRASH'),
    'BY_SENDER'    => $count('COUNT_SENDER') - $count('COUNT_TRASH'),
    'BY_BOTH'      => $count('COUNT_TRASH'),
];
$date   = static fn (string $day, string $format): string => HTMLHelper::_('date', $day, Text::_($format), null);
$shows  = fn (string $part): bool => $this->choice->shows($part);
$open   = Factory::getApplication()->getInput()->getCmd('open', '');
$period = $this->choice->period;
$titles = array_combine(array_keys(StatisticsChoice::PARTS), array_map(static fn (string $part): string => match ($part) {
    'sent', 'stored', 'reminders' => Text::_('COM_UDDEIM_STATISTICS_' . strtoupper($part)),
    'list'  => Text::_('COM_UDDEIM_MAINTENANCE_PER_USER'),
    default => Text::_('COM_UDDEIM_STATISTICS_PART_' . strtoupper($part)),
}, array_keys(StatisticsChoice::PARTS)));

// Bars with a name and a number: [name, number]. Without $total, the longest bar is the highest number.
$levels = function (array $rows, int $total = 0): string {
    $total = max(1, $total ?: max([0, ...array_column($rows, 1)]));
    $html  = '';

    foreach ($rows as [$name, $number]) {
        $html .= '<div><dt>' . $this->escape($name) . '</dt><dd>' . $this->number($number) . '</dd><span aria-hidden="true" style="--uim-size: ' . round($number / $total * 100, 1) . '%' . ($number ? '' : '; width: 0') . '"></span></div>';
    }

    return '<dl class="uim-levels">' . $html . '</dl>';
};

// Columns, with a table for screen readers. $rows: [name, number].
$bars = function (array $rows, string $caption, array $axis): string {
    $highest = max(1, ...array_column($rows, 1));
    $columns = $table = '';

    foreach ($rows as [$name, $number]) {
        $columns .= '<span style="height: ' . round($number / $highest * 100, 1) . '%" title="' . $this->escape($name . ': ' . $this->number($number)) . '"></span>';
        $table   .= '<tr><th scope="row">' . $this->escape($name) . '</th><td>' . (int) $number . '</td></tr>';
    }

    return '<div class="uim-bars" aria-hidden="true">' . $columns . '</div>'
        . '<div class="uim-axis" aria-hidden="true"><span>' . implode('</span><span>', array_map([$this, 'escape'], $axis)) . '</span></div>'
        . '<table class="visually-hidden"><caption>' . $this->escape($caption) . '</caption>' . $table . '</table>';
};

// The choice in the head shows one of the two parts below it, in the style sheet: no script needed.
$switch = function (string $name, string $title, array $options): string {
    $html = '';

    foreach (array_values($options) as $n => $option) {
        $html .= '<label><input type="radio" name="uddeim-' . $name . '" autocomplete="off"' . ($n ? '' : ' checked') . '><span>' . $this->escape($option) . '</span></label>';
    }

    return '<div class="uim-panel-head"><h2>' . $this->escape($title) . '</h2><fieldset class="uim-segments"><legend class="visually-hidden">' . $this->escape($title) . '</legend>' . $html . '</fieldset></div>';
};
$none = '<p class="uim-muted">' . $text('NO_MESSAGES') . '</p>';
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
    <form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&task=statistics.choose')); ?>" method="post" id="uddeim-choice" class="uim-parts">
        <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_PARTS_SHOWN', \count($this->choice->parts), \count($titles))); ?></p>
        <details<?php echo isset($titles[$open]) ? ' open' : ''; ?>>
            <summary class="btn btn-outline-primary"><span class="icon-options" aria-hidden="true"></span> <?php echo $text('CHOOSE_PARTS'); ?></summary>
            <div class="uim-card uim-panel-card">
                <p class="uim-muted"><?php echo $text('CHOOSE_PARTS_DESC'); ?></p>
                <div class="uim-part-list">
                    <?php foreach ($titles as $part => $title) : ?>
                        <label class="form-check form-switch">
                            <span><strong><?php echo $this->escape($title); ?></strong><small><?php echo $text('PART_' . strtoupper($part) . '_DESC'); ?></small></span>
                            <input class="form-check-input" type="checkbox" role="switch" name="parts[]" value="<?php echo $part; ?>" autocomplete="off"<?php echo ($shows($part) ? ' checked' : '') . ($open === $part ? ' autofocus' : ''); ?>
                                onchange="this.form.elements.open.value = this.value; this.form.submit();">
                        </label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" name="standard" value="1" class="btn btn-secondary"><?php echo $text('STANDARD'); ?></button>
            </div>
        </details>
        <?php if (!$this->choice->only(StatisticsChoice::IN_PERIOD)) : ?>
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="from" value="<?php echo $this->choice->from; ?>">
            <input type="hidden" name="to" value="<?php echo $this->choice->to; ?>">
        <?php endif; ?>
        <input type="hidden" name="open" value="">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>

    <?php if (!$this->choice->parts) : ?>
        <p class="uim-card uim-panel-card"><?php echo $text('NOTHING'); ?></p>
    <?php endif; ?>

    <?php if ($shows('totals')) : ?>
    <div class="uim-numbers">
        <?php foreach ($figures as $name => $key) : ?>
            <div class="uim-card"><strong><?php echo $this->number($count($name)); ?></strong><span><?php echo $text($key); ?></span></div>
        <?php endforeach; ?>
    </div>
    <p class="uim-muted"><?php echo $text('TOTALS_NOTE'); ?></p>
    <?php endif; ?>

    <?php if ($this->choice->only(StatisticsChoice::IN_PERIOD)) : ?>
        <div class="uim-period">
            <div>
                <h2><?php echo $text('PERIOD'); ?></h2>
                <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_FROM_TO', $date($this->period[0], 'DATE_FORMAT_LC3'), $date($this->period[1], 'DATE_FORMAT_LC3'))) . '. ' . $text('CHART_NOTE'); ?></p>
            </div>
            <div class="uim-period-choice">
                <select form="uddeim-choice" name="period" class="form-select" autocomplete="off" aria-label="<?php echo $text('PERIOD'); ?>"<?php echo $open === 'period' ? ' autofocus' : ''; ?>
                    onchange="if (this.value !== 'custom') { this.form.elements.open.value = 'period'; this.form.submit(); }">
                    <?php foreach (StatisticsChoice::PERIODS as $value) : ?>
                        <option value="<?php echo $value; ?>"<?php echo $value === $period ? ' selected' : ''; ?>><?php echo $text('PERIOD_' . strtoupper($value)); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="uim-dates">
                    <?php foreach (['from' => $this->period[0], 'to' => $this->period[1]] as $name => $day) : ?>
                        <label><?php echo $text(strtoupper($name)); ?> <input form="uddeim-choice" type="date" name="<?php echo $name; ?>" class="form-control" autocomplete="off" value="<?php echo $day; ?>"></label>
                    <?php endforeach; ?>
                    <button form="uddeim-choice" type="submit" class="btn btn-primary"><?php echo Text::_('JSHOW'); ?></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($shows('sent')) : ?>
        <?php
        ['unit' => $unit, 'numbers' => $numbers] = $this->figures['sent'];
        $highest = max($numbers);
        $format  = ['DAYS' => 'COM_UDDEIM_DASHBOARD_DAY', 'MONTHS' => 'COM_UDDEIM_STATISTICS_MONTH', 'YEARS' => 'Y'][$unit];
        $rows    = array_map(static fn (string $day, int $number): array => [$date($day, $format), $number], array_keys($numbers), $numbers);
        ?>
        <section class="uim-card uim-panel-card uim-sent">
            <h2><?php echo $this->escape($titles['sent']); ?></h2>
            <?php if ($highest) : ?>
                <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_SENT_TOTAL', $this->number(array_sum($numbers))) . '. ' . Text::sprintf('COM_UDDEIM_STATISTICS_BUSIEST_' . $unit, $date(array_search($highest, $numbers, true), $format), $this->number($highest))); ?></p>
                <?php echo $bars($rows, $titles['sent'], array_unique([$rows[0][0], end($rows)[0]])); ?>
            <?php else : ?>
                <?php echo $none; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($this->choice->only(array_diff(StatisticsChoice::IN_PERIOD, ['sent']))) : ?>
    <div class="uim-half">
        <?php if ($shows('busy')) : ?>
            <?php
            $names = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY'];
            $first = Factory::getApplication()->getLanguage()->getFirstDay();
            $days  = $hours = [];

            for ($n = $first; $n < $first + 7; $n++) {
                $days[] = [Text::_($names[$n % 7]), $this->figures['busy']['days'][$n % 7]];
            }

            foreach ($this->figures['busy']['hours'] as $hour => $number) {
                $hours[] = [Text::sprintf('COM_UDDEIM_STATISTICS_HOURS', $hour, $hour + 1), $number];
            }

            $busiest = static fn (array $rows): string => $rows[array_search(max(array_column($rows, 1)), array_column($rows, 1), true)][0];
            ?>
            <section class="uim-card uim-panel-card uim-switch">
                <?php echo $switch('busy', $titles['busy'], [Text::_('COM_UDDEIM_STATISTICS_PER_WEEKDAY'), Text::_('COM_UDDEIM_STATISTICS_PER_HOUR')]); ?>
                <?php foreach (['days' => $days, 'hours' => $hours] as $kind => $rows) : ?>
                    <div>
                        <?php if (!array_sum(array_column($rows, 1))) : ?>
                            <?php echo $none; ?>
                        <?php else : ?>
                            <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_MOST_MESSAGES', $busiest($rows))); ?></p>
                            <?php echo $kind === 'days' ? $levels($rows) : $bars($rows, $titles['busy'], ['0:00', '12:00', '24:00']); ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($shows('top')) : ?>
            <section class="uim-card uim-panel-card uim-switch">
                <?php echo $switch('top', $titles['top'], [Text::_('COM_UDDEIM_STATISTICS_SENDING'), Text::_('COM_UDDEIM_STATISTICS_RECEIVING')]); ?>
                <?php foreach (['fromid', 'toid'] as $column) : ?>
                    <div>
                        <?php if (!$this->figures['top'][$column]) : ?>
                            <?php echo $none; ?>
                        <?php else : ?>
                            <ol class="uim-people uim-ranking">
                                <?php foreach ($this->figures['top'][$column] as $row) : ?>
                                    <li><?php echo $userLink((int) $row->id, $this->avatar((string) $row->name, 'small') . '<span><strong>' . $this->escape($row->name) . '</strong><small>' . $this->escape($row->username . ' · ID ' . (int) $row->id) . '</small></span>'); ?>
                                        <strong><?php echo $this->number((int) $row->number); ?></strong><span class="visually-hidden"><?php echo $text('MESSAGES'); ?></span></li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($shows('read')) : ?>
            <?php $total = array_sum($this->figures['read']); ?>
            <section class="uim-card uim-panel-card">
                <h2><?php echo $this->escape($titles['read']); ?></h2>
                <?php if ($total) : ?>
                    <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_READ_PERCENT', (int) floor($this->figures['read']['READ'] / $total * 100))); ?></p>
                    <?php echo $levels(array_map(static fn (string $key, int $number): array => [Text::_('COM_UDDEIM_STATISTICS_' . $key), $number], array_keys($this->figures['read']), $this->figures['read']), $total); ?>
                <?php else : ?>
                    <?php echo $none; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($shows('writers')) : ?>
            <section class="uim-card uim-panel-card">
                <h2><?php echo $this->escape($titles['writers']); ?></h2>
                <dl class="uim-facts">
                    <?php foreach ($this->figures['writers'] as $key => $number) : ?>
                        <?php if ($number || $key !== 'BY_SYSTEM') : ?>
                            <div><dt><?php echo $text($key); ?></dt><dd><?php echo $this->number($number); ?></dd></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endif; ?>

        <?php if ($shows('files')) : ?>
            <?php $files = $this->figures['files']; ?>
            <section class="uim-card uim-panel-card">
                <h2><?php echo $this->escape($titles['files']); ?></h2>
                <?php if ($files['number']) : ?>
                    <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_FILES_TOTAL', $this->number($files['number']), HTMLHelper::_('number.bytes', $files['bytes']))); ?></p>
                    <?php echo $levels(array_map(static fn (string $key, int $number): array => [Text::_('COM_UDDEIM_STATISTICS_FILES_' . $key), $number], array_keys($files['types']), $files['types']), $files['number']); ?>
                <?php else : ?>
                    <p class="uim-muted"><?php echo $text('NO_FILES'); ?></p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($shows('reports')) : ?>
            <?php
            $rows = [];

            foreach ($this->figures['reports'] as $reason => $number) {
                $rows[] = [(string) $reason === Reports::AUTOMATIC ? Text::_('COM_UDDEIM_STATISTICS_AUTOMATIC') : Reports::reasonText((string) $reason), $number];
            }

            // The site can have many reasons of its own.
            if (\count($rows) > 8) {
                $rows = [...\array_slice($rows, 0, 7), [Text::_('COM_UDDEIM_STATISTICS_OTHER_REASONS'), array_sum(array_column(\array_slice($rows, 7), 1))]];
            }
            ?>
            <section class="uim-card uim-panel-card">
                <h2><?php echo $this->escape($titles['reports']); ?></h2>
                <?php echo $rows ? $levels($rows) : '<p class="uim-muted">' . $text('NO_REPORTS') . '</p>'; ?>
            </section>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($this->choice->only(['stored', 'reminders', 'functions'])) : ?>
    <h2 class="uim-now"><?php echo $text('NOW'); ?></h2>
    <div class="uim-half">
        <?php if ($shows('stored')) : ?>
        <section class="uim-card uim-panel-card">
            <h2><?php echo $text('STORED'); ?></h2>
            <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_STORED_MESSAGES', $this->number($count('COUNT')))
                . (isset($this->counts['COM_UDDEIM_ADM_MAINTENANCE_COUNTFILES']) ? '. ' . Text::sprintf('COM_UDDEIM_STATISTICS_STORED_FILES', $this->number($count('COUNTFILESDISTINCT')), $this->number($count('COUNTFILES'))) : '')); ?></p>
            <?php echo $levels(array_map(static fn (string $key, int $number): array => [Text::_('COM_UDDEIM_STATISTICS_' . $key), $number], array_keys($stored), $stored), $count('COUNT')); ?>
        </section>
        <?php endif; ?>

        <?php if ($shows('reminders')) : ?>
        <section class="uim-card uim-panel-card uim-switch">
            <?php echo $switch('reminders', $titles['reminders'], [Text::_('COM_UDDEIM_STATISTICS_REMINDERS_NOW'), Text::_('COM_UDDEIM_STATISTICS_REMINDERS_SOON')]); ?>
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
        <?php endif; ?>

        <?php if ($shows('functions')) : ?>
            <?php $functions = $this->figures['functions']; $users = $functions['USERS'] ?? 0; unset($functions['USERS']); ?>
            <section class="uim-card uim-panel-card">
                <h2><?php echo $this->escape($titles['functions']); ?></h2>
                <?php if ($functions) : ?>
                    <p class="uim-muted"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_STATISTICS_OF_USERS', $this->number($users))); ?></p>
                    <?php echo $levels(array_map(static fn (string $key, int $number): array => [Text::_('COM_UDDEIM_STATISTICS_USES_' . $key), $number], array_keys($functions), $functions), $users); ?>
                <?php else : ?>
                    <p class="uim-muted"><?php echo $text('NO_FUNCTIONS'); ?></p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($shows('list')) : ?>
    <?php // The anchor brings the list back into view after searching, sorting or changing the page. ?>
    <form action="<?php echo Route::_($here); ?>#uddeim-per-user" method="post" name="adminForm" id="adminForm">
        <section class="uim-card uim-panel-card" id="uddeim-per-user">
            <h2><?php echo $this->escape($titles['list']); ?></h2>
            <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
            <?php if (!$this->items) : ?>
                <p class="uim-muted"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
            <?php else : ?>
                <div class="table-responsive position-relative">
                    <table class="uim-table uim-figures-table">
                        <caption class="visually-hidden"><?php echo $this->escape($titles['list']); ?></caption>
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
    <?php endif; ?>
</div>
