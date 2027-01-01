<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Without a user: a search. With a user: numbers, the settings to change, blocks and the trash.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Usercheck\HtmlView $this */
$return = Factory::getApplication()->getInput()->getBase64('return', '');
$report = $this->report;
$text   = fn (string $key): string => $this->escape(Text::_('COM_UDDEIM_USERCHECK_' . $key));
?>
<?php if (!$report) : ?>
<div class="uim-page">
    <form action="index.php" method="get" class="uim-card uim-lookup" id="uddeim-usercheck-form">
        <h2><label for="uddeim-usercheck-user"><?php echo $text('SEARCH'); ?></label></h2>
        <div class="input-group">
            <input type="text" class="form-control" id="uddeim-usercheck-user" name="user" value="<?php echo $this->escape($this->search); ?>" autocomplete="off" required>
            <button type="submit" class="btn btn-primary"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_ACTION_OPEN')); ?></button>
        </div>
        <input type="hidden" name="option" value="com_uddeim">
        <input type="hidden" name="view" value="usercheck">
        <?php if ($return !== '') : ?>
            <input type="hidden" name="return" value="<?php echo $this->escape($return); ?>">
        <?php endif; ?>
    </form>
    <?php if ($this->search !== '') : ?>
        <div class="uim-notice" role="alert"><span class="icon-warning" aria-hidden="true"></span><span><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_NOT_FOUND', $this->search)); ?></span></div>
    <?php endif; ?>
    <p><?php echo $text('EXP'); ?></p>
    <p><a href="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=usersettings')); ?>"><?php echo $text('BY_NAME'); ?></a></p>
</div>
    <?php return; ?>
<?php endif; ?>
<?php
$account  = $report['account'];
$messages = $report['messages'];
$settings = $report['settings'][0] ?? null;
$config   = $this->config;
$name     = $account ? $account->name : Text::sprintf('COM_UDDEIM_USERCHECK_DELETED_ID', $report['id']);
$here     = ReturnUrl::keep('index.php?option=com_uddeim&view=usercheck&userid=' . $report['id']);
$never    = Text::_('COM_UDDEIM_USERCHECK_NEVER');
$users    = fn (array $blocks): string => $blocks
    ? implode(', ', array_map(fn (object $block): string => $this->userLink((int) $block->id, $block->username), $blocks))
        . (isset($report['inactive']['blocks']) ? '<small>' . $text('INACTIVE') . '</small>' : '')
    : $text('NOBODY');
$figures = [
    'INBOX'   => [$messages->inbox, $messages->unread ? Text::sprintf('COM_UDDEIM_USERCHECK_UNREAD', $messages->unread) : ''],
    'OUTBOX'  => [$messages->outbox, ''],
    'ARCHIVE' => [$messages->archive, ''],
    'TRASH'   => [$messages->receivedTrash + $messages->sentTrash, ''],
];
// Values are HTML.
$details = [
    'MAILBOX' => [
        'LIMIT'         => $this->escape($report['limit'] ? Text::sprintf('COM_UDDEIM_USERCHECK_LIMIT_OF', ...$report['limit']) . ' (' . Text::_('COM_UDDEIM_USERCHECK_LIMIT_' . $report['limit'][2]) . ')' : Text::_('COM_UDDEIM_USERCHECK_LIMIT_NONE')),
        'HELD_RECEIVED' => $this->number($messages->receivedHeld),
        'HELD_SENT'     => $this->number($messages->sentHeld),
        'LASTOPENED'    => $this->escape($this->dateTime($settings->remindersent ?? 0) ?: $never),
        'LASTSENT'      => $this->escape($this->dateTime($settings->lastsent ?? 0) ?: $never),
    ],
    'CONTACTS' => [
        'BLOCKED'  => $users($report['blocked']),
        'BLOCKERS' => $users($report['blockers']),
        'LISTS'    => (string) $report['lists'][0],
    ],
];
$groups = ['notifications' => ['bell', 'popup' => 'popup', 'status' => 'notification'], 'access' => ['user-shield', 'public' => 'public', 'mailboxlimit' => 'mailboxlimit'],
    'automatic' => ['reply-all', 'autoresponder' => 'autoresponder', 'autoforward' => 'autoforward']];
?>
<div class="uim-page">
    <section class="uim-card uim-head" id="uddeim-usercheck-account">
        <?php echo $this->avatar($name, 'large'); ?>
        <div>
            <h2><?php echo $this->escape($name); ?></h2>
            <?php if ($account) : ?>
                <p><?php echo $this->escape($account->username . ' · ID ' . (int) $account->id . ' · '
                    . Text::sprintf('COM_UDDEIM_USERCHECK_LASTVISIT', $account->lastvisitDate ? HTMLHelper::_('date', $account->lastvisitDate, Text::_('DATE_FORMAT_LC5')) : $never)); ?></p>
            <?php else : ?>
                <p><?php echo $text('ACCOUNT_DELETED_EXP'); ?></p>
            <?php endif; ?>
        </div>
        <span class="uim-chips">
            <?php echo $account && $account->block ? $this->chip(Text::_('COM_UDDEIM_USERCHECK_ACCOUNT_DISABLED'), 'warn') : ''; ?>
            <?php echo $account && !$settings ? $this->chip(Text::_('COM_UDDEIM_USERCHECK_FOLLOWS_DEFAULT'), 'plain') : ''; ?>
        </span>
    </section>

    <?php if ($report['findings']) : ?>
        <section class="uim-notice" id="uddeim-usercheck-findings" aria-label="<?php echo $text('ATTENTION'); ?>">
            <span class="icon-warning" aria-hidden="true"></span>
            <ul>
                <?php foreach ($report['findings'] as $key => $number) : ?>
                    <li><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_FOUND_' . $key, $number)); ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <div class="uim-numbers" id="uddeim-usercheck-messages">
        <?php foreach ($figures as $key => [$number, $note]) : ?>
            <div class="uim-card"><strong><?php echo $this->number($number); ?></strong><span><?php echo $text($key), $note === '' ? '' : ' (' . $this->escape($note) . ')'; ?></span></div>
        <?php endforeach; ?>
    </div>

    <?php if ($this->form) : ?>
        <?php
        HTMLHelper::_('behavior.formvalidator');
        HTMLHelper::_('behavior.keepalive');
        $this->getDocument()->getWebAssetManager()->useScript('showon');
        ?>
        <form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim')); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
            <?php foreach ($groups as $group => $inactive) : ?>
                <section class="uim-group" id="uddeim-usercheck-<?php echo $group; ?>">
                    <div class="uim-heading">
                        <span class="fas fa-<?php echo $inactive[0]; ?>" aria-hidden="true"></span>
                        <div><h3><?php echo $text('GROUP_' . strtoupper($group)); ?></h3><p><?php echo $text('GROUP_' . strtoupper($group) . '_DESC'); ?></p></div>
                    </div>
                    <?php foreach ($this->form->getFieldset($group) as $field) : ?>
                        <?php $short = $field->fieldname; $showon = (string) $this->form->getFieldAttribute($short, 'showon'); ?>
                        <div class="uim-row<?php echo $showon !== '' ? ' uim-wide' : ''; ?>"<?php echo $showon !== '' ? ' data-showon="' . $this->escape(json_encode(FormHelper::parseShowOnConditions($showon, 'jform'))) . '"' : ''; ?>>
                            <div class="uim-text">
                                <?php echo $field->label; ?>
                                <?php if ($field->description) : ?>
                                    <div class="uim-help" id="<?php echo $field->id; ?>-desc"><?php echo $this->escape(Text::_($field->description)); ?></div>
                                <?php endif; ?>
                                <?php if (isset($inactive[$short], $report['inactive'][$inactive[$short]])) : ?>
                                    <div class="uim-help"><span class="icon-info-circle" aria-hidden="true"></span> <?php echo $text('INACTIVE'); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="uim-control"><div class="uim-field"><?php echo $field->input; ?></div></div>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
            <input type="hidden" name="task" value="">
            <input type="hidden" name="userid" value="<?php echo $report['id']; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    <?php endif; ?>

    <div class="uim-half">
        <?php foreach ($details as $card => $rows) : ?>
            <section class="uim-card uim-panel-card" id="uddeim-usercheck-<?php echo strtolower($card); ?>">
                <h2><?php echo $text($card); ?></h2>
                <dl class="uim-facts">
                    <?php foreach ($rows as $key => $value) : ?>
                        <div><dt><?php echo $text($key); ?></dt><dd><?php echo $value; ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endforeach; ?>
    </div>

    <?php if ($report['trash'] && $account) : ?>
        <form class="uim-card uim-panel-card" id="uddeim-usercheck-trash" method="post" action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim')); ?>">
            <h2><?php echo $text('RESTORE_TITLE'); ?></h2>
            <p class="uim-muted"><?php echo $text('RESTORE_EXP'); ?></p>
            <?php $old = 0; ?>
            <?php foreach ($report['trash'] as $day => $numbers) : ?>
                <?php $old += $numbers->old; ?>
                <label class="uim-choice">
                    <input type="checkbox" class="form-check-input" name="days[]" value="<?php echo $day; ?>">
                    <span>
                        <?php echo $this->escape(HTMLHelper::_('date', $day * 86400, Text::_('DATE_FORMAT_LC1'), null)); ?>
                        <small><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_RESTORE_NUMBERS', $numbers->received, $numbers->sent)); ?></small>
                        <?php if ($numbers->old) : ?>
                            <small><span class="icon-warning" aria-hidden="true"></span> <?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_RESTORE_OLD', $numbers->old)); ?></small>
                        <?php endif; ?>
                    </span>
                </label>
            <?php endforeach; ?>
            <?php if ($old) : ?>
                <p class="uim-muted"><?php echo $text('RESTORE_OLD_EXP'); ?></p>
            <?php endif; ?>
            <?php if ($config->inboxlimit && $report['limit'] && $report['limit'][0] + $messages->receivedTrash > $report['limit'][1]) : ?>
                <p class="uim-notice"><span class="icon-warning" aria-hidden="true"></span> <span><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_RESTORE_LIMIT', ...$report['limit'])); ?></span></p>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?php echo $text('RESTORE_BUTTON'); ?></button>
            <input type="hidden" name="task" value="usercheck.restore">
            <input type="hidden" name="userid" value="<?php echo $report['id']; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    <?php endif; ?>
</div>
