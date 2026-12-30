<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */

$report   = $this->report;
$here     = ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance&layout=check');
$userLink = fn (int $id, string $text): string => '<a class="text-decoration-underline" href="' . Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . $id, $here)) . '">' . $this->escape($text) . '</a>';
$text     = fn (string $key): string => $this->escape(Text::_('COM_UDDEIM_CHECK_' . $key));

// Repairs to choose from: number found. Messages that others still have are not a
// problem, so they come last and deleting them is never selected at first.
$repairs = array_filter($report['checks'] + ['others' => $report['others']]);
$fine    = array_keys(array_diff_key($report['checks'], $repairs));

if ($this->unicodeCount === 0) {
    $fine[] = 'emoji';
}

// Repair does not convert the database: that has its own button.
$todo = $report['todo'] || $this->unicodeCount !== 0;

if ($repairs) {
    // The dialog lists what is selected. Without a selection there is nothing to confirm.
    $this->getDocument()->getWebAssetManager()->useScript('com_uddeim.admin-check');
}
?>
<div class="uim-page">
    <section class="uim-card uim-head">
        <span class="uim-round <?php echo $todo ? 'uim-alert' : 'uim-fine'; ?>"><span class="icon-<?php echo $todo ? 'wrench' : 'check'; ?>" aria-hidden="true"></span></span>
        <div>
            <h2><?php echo $this->escape(Text::_($todo ? 'COM_UDDEIM_MAINTENANCE_TODO' : 'COM_UDDEIM_MAINTENANCE_FINE')); ?></h2>
            <p><?php echo $this->escape(Text::_($todo ? 'COM_UDDEIM_CHECK_INTRO' : 'COM_UDDEIM_MAINTENANCE_FINE_DESC')); ?></p>
        </div>
    </section>

    <?php if ($repairs) : ?>
        <section class="uim-card uim-panel-card" id="uddeim-checks">
            <h2><?php echo $text('REPAIRABLE'); ?></h2>
            <p class="uim-muted"><?php echo $text('REPAIRABLE_EXP'); ?></p>
            <?php foreach ($repairs as $name => $number) : ?>
                <?php $key = strtoupper($name); $list = $report['found'][$name] ?? null; $checked = $name === 'others' ? '' : ' checked'; ?>
                <div class="uim-repair">
                    <label class="uim-choice">
                        <input type="checkbox" class="form-check-input" id="uddeim-repair-<?php echo $name; ?>" form="uddeim-maintenance-repair-form" name="repair[]" value="<?php echo $name; ?>"
                            autocomplete="off" data-total="<?php echo $list->total ?? 0; ?>" data-all="<?php echo $this->escape(Text::_('COM_UDDEIM_CHECK_' . $key) . ': ' . $number); ?>"
                            data-some="<?php echo $this->escape(Text::sprintf('COM_UDDEIM_REPAIR_SOME', Text::_('COM_UDDEIM_CHECK_' . $key), '{n}', $list->total ?? 0)); ?>"<?php echo $checked; ?>>
                        <span><strong><?php echo $text($key); ?></strong><small><?php echo $text($key . '_EXP'); ?></small></span>
                        <?php echo $this->chip(Text::sprintf('COM_UDDEIM_CHECK_FOUND', $number), $name === 'others' ? 'plain' : 'warn'); ?>
                    </label>
                    <?php if ($list && $list->users) : ?>
                        <details id="uddeim-users-<?php echo $name; ?>"<?php echo $list->total <= 10 && $name !== 'others' ? ' open' : ''; ?>>
                            <summary><?php echo $this->escape(Text::sprintf('COM_UDDEIM_CHECK_SHOW_USERS', $list->total)); ?></summary>
                            <?php if ($list->total > \count($list->users)) : ?>
                                <p><?php echo $this->escape(Text::sprintf('COM_UDDEIM_CHECK_MORE_USERS', \count($list->users))); ?></p>
                            <?php endif; ?>
                            <input type="hidden" name="only[<?php echo $name; ?>]" value="" form="uddeim-maintenance-repair-form" autocomplete="off">
                            <ul class="uim-people" tabindex="0" aria-label="<?php echo $text($key); ?>">
                                <?php foreach ($list->users as $user) : ?>
                                    <?php
                                    $label = $user->username ?? Text::_($user->id ? 'COM_UDDEIM_DELETEDUSER' : 'COM_UDDEIM_CHECK_VISITOR');
                                    $info  = array_filter([
                                        $user->id ? 'ID ' . $user->id : '',
                                        \in_array($name, ['mailbox', 'others', 'dates'], true) ? Text::sprintf('COM_UDDEIM_CHECK_N_MESSAGES', $user->number) : '',
                                    ]);
                                    ?>
                                    <li>
                                        <input type="checkbox" class="form-check-input" data-check="<?php echo $name; ?>" data-number="<?php echo $user->number; ?>" value="<?php echo $user->id; ?>"
                                            autocomplete="off" aria-label="<?php echo $this->escape($label . ($user->id ? ', ID ' . $user->id : '')); ?>"<?php echo $checked; ?>>
                                        <span><?php echo $user->id ? $userLink($user->id, $label) : $this->escape($label); ?> <small><?php echo $this->escape(implode(' · ', $info)); ?></small></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="uim-actions">
                <?php echo $this->confirmButton(
                    'maintenance.repair',
                    'COM_UDDEIM_MAINTENANCE_REPAIR',
                    'COM_UDDEIM_MAINTENANCE_DATABASE_HEAD',
                    '<p>' . $this->escape(Text::_('COM_UDDEIM_REPAIR_CONFIRM')) . '</p><ul id="uddeim-repair-list"></ul>'
                        . '<div class="alert alert-warning" id="uddeim-repair-others-warning" data-number="' . $report['others'] . '" data-text="' . $this->escape(Text::sprintf('COM_UDDEIM_REPAIR_OTHERS_WARNING', '{n}')) . '" hidden></div>'
                        . '<p>' . $this->escape(Text::_('COM_UDDEIM_REPAIR_BACKUP')) . '</p>',
                    'COM_UDDEIM_MAINTENANCE_REPAIR_NOW',
                    open: 'btn-primary'
                ); ?>
                <small><?php echo $text('BACKUP'); ?></small>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($this->unicodeCount !== 0) : ?>
        <section class="uim-card uim-panel-card">
            <h2><?php echo $text('EMOJI'); ?> <?php echo $this->chip(Text::_($this->unicodeCount === null ? 'COM_UDDEIM_CHECK_UNKNOWN' : 'COM_UDDEIM_CHECK_UPDATE'), 'warn'); ?></h2>
            <p class="uim-muted"><?php echo $text('EMOJI_EXP'); ?></p>
            <?php if ($this->unicodeCount > 0) : ?>
                <?php echo $this->confirmButton(
                    'maintenance.unicode',
                    'COM_UDDEIM_CHECK_EMOJI_UPDATE',
                    'COM_UDDEIM_UNICODE_TITLE',
                    '<p>' . $this->escape(Text::_('COM_UDDEIM_UNICODE_PENDING')) . '</p><p>' . $this->escape(Text::_('COM_UDDEIM_UNICODE_EFFECT')) . '</p><p>'
                        . $this->escape(Text::_('COM_UDDEIM_UNICODE_ONLINE')) . '</p><p>' . $this->escape(Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $this->unicodeCount)) . '</p>',
                    'COM_UDDEIM_UNICODE_CONVERT',
                    'btn-primary',
                    ['confirm_unicode' => '1']
                ); ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($fine) : ?>
        <section class="uim-card uim-panel-card">
            <details<?php echo $todo ? '' : ' open'; ?>>
                <summary><?php echo $this->escape(Text::sprintf('COM_UDDEIM_CHECK_N_FINE', \count($fine))); ?></summary>
                <ul class="uim-fine-list">
                    <?php foreach ($fine as $name) : ?>
                        <li><span class="icon-check" aria-hidden="true"></span><span><?php echo $text(strtoupper($name)); ?><small><?php echo $text(strtoupper($name) . '_EXP'); ?></small></span></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        </section>
    <?php endif; ?>
</div>
