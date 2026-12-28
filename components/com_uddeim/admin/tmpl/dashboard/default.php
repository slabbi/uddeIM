<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Dashboard\HtmlView $this */
$day     = static fn (string $date): string => HTMLHelper::_('date', $date, Text::_('COM_UDDEIM_DASHBOARD_DAY'), null);
$highest = max(1, ...array_values($this->days));
$figures = ['TODAY' => array_sum(\array_slice($this->days, -1)), 'WEEK' => array_sum(\array_slice($this->days, -7)), 'MONTH' => array_sum($this->days)];
$dates   = array_keys($this->days);
?>
<div class="uim-dashboard">
    <header class="uim-card uim-head uim-brand">
        <img src="<?php echo $this->escape($this->logoUrl); ?>" alt="" width="84" height="84">
        <div><h2>uddeIM</h2><p><?php echo $this->escape(Text::_('COM_UDDEIM_ABOUT_TAGLINE')); ?></p></div>
        <?php if ($this->version !== '') : ?>
            <span class="uim-chip"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_ABOUT_VERSION_N', $this->version)); ?></span>
        <?php endif; ?>
    </header>

    <div class="uim-top">
        <section class="uim-card" aria-labelledby="uddeim-dashboard-tasks">
            <h2 id="uddeim-dashboard-tasks"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_TASKS')); ?></h2>
            <ul class="uim-todo">
                <?php foreach ($this->tasks as $task) : ?>
                    <li>
                        <span class="uim-round<?php echo $task['type'] !== '' ? ' uim-' . $task['type'] : ''; ?>">
                            <?php if ($task['badge'] !== '') : ?>
                                <?php echo $this->escape($task['badge']); ?>
                            <?php else : ?>
                                <span class="icon-<?php echo $task['icon']; ?>" aria-hidden="true"></span>
                            <?php endif; ?>
                        </span>
                        <div>
                            <strong><?php echo $this->escape($task['title']); ?></strong>
                            <small><?php echo $this->escape($task['text']); ?></small>
                        </div>
                        <?php if ($task['link'] !== '') : ?>
                            <a class="btn btn-secondary" href="<?php echo $this->escape($task['link']); ?>"><?php echo $this->escape($task['action']); ?><span class="visually-hidden">: <?php echo $this->escape($task['title']); ?></span></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="uim-card uim-chart" aria-labelledby="uddeim-dashboard-chart">
            <h2 id="uddeim-dashboard-chart"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_DASHBOARD_CHART', \count($this->days))); ?></h2>
            <div class="uim-figures">
                <?php foreach ($figures as $period => $number) : ?>
                    <div><strong><?php echo $number; ?></strong><span><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_PERIOD_' . $period)); ?></span></div>
                <?php endforeach; ?>
            </div>
            <div class="uim-bars" aria-hidden="true">
                <?php foreach ($this->days as $date => $number) : ?>
                    <span style="height: <?php echo round($number / $highest * 100, 1); ?>%" title="<?php echo $this->escape($day($date) . ': ' . $number); ?>"></span>
                <?php endforeach; ?>
            </div>
            <div class="uim-axis"><span><?php echo $this->escape($day($dates[0])); ?></span><span><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_PERIOD_TODAY')); ?></span></div>
            <p class="uim-note"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_CHART_NOTE')); ?></p>
        </section>
    </div>

    <form class="uim-card uim-lookup" action="index.php" method="get">
        <h2><label for="uddeim-dashboard-search"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_FIND')); ?></label></h2>
        <div class="uim-search">
            <span class="icon-search" aria-hidden="true"></span>
            <input type="search" class="form-control" id="uddeim-dashboard-search" name="search" required placeholder="<?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_FIND_HINT')); ?>">
        </div>
        <input type="hidden" name="option" value="com_uddeim">
        <input type="hidden" name="view" value="settings">
    </form>

    <nav class="uim-pages" aria-label="uddeIM">
        <?php foreach ($this->pages as $page) : ?>
            <a class="uim-card" href="<?php echo $this->escape($page['link']); ?>">
                <span class="icon-<?php echo $page['icon']; ?>" aria-hidden="true"></span>
                <span><strong><?php echo $this->escape($page['title']); ?></strong><small><?php echo $this->escape($page['text']); ?></small></span>
            </a>
        <?php endforeach; ?>
    </nav>
</div>
