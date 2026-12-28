<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Usercheck\HtmlView $this */
$return = Factory::getApplication()->getInput()->getBase64('return', '');
$report = $this->report;
?>
<form action="index.php" method="get" class="row g-2 align-items-end mb-3" id="uddeim-usercheck-form">
    <div class="col-12 col-md-5 col-lg-4">
        <label class="form-label" for="uddeim-usercheck-user"><?php echo $this->escape(Text::_('COM_UDDEIM_USERCHECK_SEARCH')); ?></label>
        <input type="text" class="form-control" id="uddeim-usercheck-user" name="user" value="<?php echo $this->escape($this->search); ?>" autocomplete="off" required>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-primary"><?php echo $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_CHECK')); ?></button>
        <input type="hidden" name="option" value="com_uddeim">
        <input type="hidden" name="view" value="usercheck">
        <?php if ($return !== '') : ?>
            <input type="hidden" name="return" value="<?php echo $this->escape($return); ?>">
        <?php endif; ?>
    </div>
</form>
<?php if (!$report) : ?>
    <?php if ($this->search !== '') : ?>
        <div class="alert alert-warning"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_NOT_FOUND', $this->search)); ?></div>
    <?php endif; ?>
    <p><?php echo $this->escape(Text::_('COM_UDDEIM_USERCHECK_EXP')); ?></p>
    <?php return; ?>
<?php endif; ?>
<?php
$account  = $report['account'];
$messages = $report['messages'];
$settings = $report['settings'][0] ?? null;
$config   = $this->config;

$text  = fn (string $key): string => $this->escape(Text::_('COM_UDDEIM_USERCHECK_' . $key));
$yesNo = fn ($value): string => $this->escape(Text::_($value ? 'JYES' : 'JNO'));
// uddeIM stores the time in its own time zone setting.
$date  = fn ($time): string => $time ? $this->escape(uddeDate((int) $time, $config, uddeIMgetUserTZ())) : $text('NEVER');
// What the user chose is shown, also when the settings of uddeIM do not offer the function.
$inactive = fn (string $name, $chosen): string => $chosen && isset($report['inactive'][$name])
    ? '<div class="small text-body-secondary">' . $text('INACTIVE') . '</div>'
    : '';
$users = fn (array $blocks): string => $blocks
    ? implode(', ', array_map(fn (object $block): string => $this->userLink((int) $block->id, $block->username), $blocks)) . $inactive('blocks', true)
    : $text('NOBODY');

$notify = [
    0  => Text::_('COM_UDDEIM_ADM_USERSET_NONOTIFICATION'),
    1  => Text::_('COM_UDDEIM_ADM_USERSET_ALWAYS'),
    2  => Text::_('COM_UDDEIM_ADM_USERSET_WHENOFFLINE'),
    10 => Text::_('COM_UDDEIM_ADM_USERSET_ALWAYSEXCEPT'),
    20 => Text::_('COM_UDDEIM_ADM_USERSET_WHENOFFLINEEXCEPT'),
];
// Without settings of their own, these are what the user gets.
$status       = (int) ($settings ? $settings->status : $config->notifydefault);
$popup        = $settings ? $settings->popup : $config->popupdefault;
$public       = $settings ? $settings->public : $config->pubfrontenddefault;
$moderated    = $settings ? $settings->moderated : $config->modnewusers && $account && uddeIMisReggedOnly(uddeIMgetGID((int) $account->id), $config);
$notification = $notify[$status] ?? Text::_('COM_UDDEIM_ADM_USERSET_UNKNOWN');

$forward = $yesNo(0);
if ($settings && $settings->autoforward) {
    $forward = sprintf($text('FORWARD_TO'), $this->userLink((int) $settings->autoforwardid, $settings->forwardname)) . $inactive('autoforward', true);
}

$here    = ReturnUrl::keep('index.php?option=com_uddeim&view=usercheck&userid=' . $report['id']);
$mailbox = [
    'INBOX'          => $messages->inbox . ($messages->unread ? ' (' . Text::sprintf('COM_UDDEIM_USERCHECK_UNREAD', $messages->unread) . ')' : ''),
    'ARCHIVE'        => $messages->archive,
    'OUTBOX'         => $messages->outbox,
    'TRASH_RECEIVED' => $messages->receivedTrash,
    'TRASH_SENT'     => $messages->sentTrash,
    'HELD_RECEIVED'  => $messages->receivedHeld,
    'HELD_SENT'      => $messages->sentHeld,
    'LIMIT'          => $report['limit'] ? Text::sprintf('COM_UDDEIM_USERCHECK_LIMIT_OF', ...$report['limit']) : Text::_('COM_UDDEIM_USERCHECK_LIMIT_NONE'),
];

// Values are HTML from here on.
$cards = [
    'MESSAGES' => array_map(fn ($value): string => $this->escape((string) $value), $mailbox),
    'SETTINGS' => [
        'NOTIFICATION'  => $this->escape($notification) . $inactive('notification', $status),
        'POPUP'         => $yesNo($popup) . $inactive('popup', $popup),
        'PUBLIC'        => $yesNo($public) . $inactive('public', $public),
        'AUTORESPONDER' => $yesNo($settings->autoresponder ?? 0) . $inactive('autoresponder', $settings->autoresponder ?? 0),
        'AUTOFORWARD'   => $forward,
        'MODERATED'     => $yesNo($moderated),
        'LOCKED'        => $yesNo($settings->locked ?? 0),
        'LASTOPENED'    => $date($settings->remindersent ?? 0),
        'LASTSENT'      => $date($settings->lastsent ?? 0),
    ],
    'CONTACTS' => [
        'BLOCKED'  => $users($report['blocked']),
        'BLOCKERS' => $users($report['blockers']),
        'LISTS'    => (string) $report['lists'][0],
    ],
];
?>
<div class="card mb-3" id="uddeim-usercheck-account">
    <div class="card-body">
        <h2 class="card-title h4">
            <?php echo $this->escape($account ? $account->name : Text::sprintf('COM_UDDEIM_USERCHECK_DELETED_ID', $report['id'])); ?>
            <?php if (!$account) : ?>
                <span class="badge bg-danger"><?php echo $text('ACCOUNT_DELETED'); ?></span>
            <?php elseif ($account->block) : ?>
                <span class="badge bg-warning text-dark"><?php echo $text('ACCOUNT_DISABLED'); ?></span>
            <?php endif; ?>
        </h2>
        <?php if ($account) : ?>
            <p class="mb-0 text-body-secondary">
                <?php echo $this->escape($account->username), ' &middot; #', (int) $account->id, ' &middot; ',
                    $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_LASTVISIT', $account->lastvisitDate ? HTMLHelper::_('date', $account->lastvisitDate, Text::_('DATE_FORMAT_LC2')) : Text::_('COM_UDDEIM_USERCHECK_NEVER'))); ?>
            </p>
        <?php else : ?>
            <p class="mb-0"><?php echo $text('ACCOUNT_DELETED_EXP'); ?></p>
        <?php endif; ?>
    </div>
</div>

<?php if ($report['findings']) : ?>
    <div class="alert alert-warning" id="uddeim-usercheck-findings">
        <h2 class="alert-heading h5"><?php echo $text('ATTENTION'); ?></h2>
        <ul class="mb-0">
            <?php foreach ($report['findings'] as $key => $number) : ?>
                <li><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_FOUND_' . $key, $number)); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php elseif ($account) : ?>
    <div class="alert alert-success" id="uddeim-usercheck-findings"><?php echo $text('FOUND_NOTHING'); ?></div>
<?php endif; ?>

<div class="row">
    <?php foreach ($cards as $card => $rows) : ?>
        <div class="col-12 col-lg-6 mb-3">
            <section class="card h-100" id="uddeim-usercheck-<?php echo strtolower($card); ?>">
                <div class="card-body">
                    <h2 class="card-title h5"><?php echo $text($card); ?></h2>
                    <?php if ($card === 'SETTINGS' && !$settings) : ?>
                        <p><?php echo $text('SETTINGS_DEFAULT'); ?></p>
                    <?php endif; ?>
                    <dl class="row mb-0">
                        <?php foreach ($rows as $key => $value) : ?>
                            <dt class="col-7 fw-normal"><?php echo $text($key); ?></dt>
                            <dd class="col-5 mb-1"><?php echo $value; ?></dd>
                        <?php endforeach; ?>
                    </dl>
                    <?php if ($card === 'SETTINGS' && $settings && $account) : ?>
                        <a class="btn btn-primary mt-3" href="<?php echo Route::_(ReturnUrl::from('index.php?option=com_uddeim&task=emn.edit&id=' . (int) $settings->id, $here)); ?>"><?php echo $text('EDIT'); ?></a>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($report['trash'] && $account) : ?>
<section class="card mb-3" id="uddeim-usercheck-trash">
    <form class="card-body" method="post" action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim')); ?>">
        <h2 class="card-title h5" id="uddeim-usercheck-trash-title"><?php echo $text('RESTORE_TITLE'); ?></h2>
        <p><?php echo $text('RESTORE_EXP'); ?></p>
        <div class="table-responsive position-relative">
            <table class="table align-middle" aria-labelledby="uddeim-usercheck-trash-title">
                <thead>
                    <tr>
                        <td class="w-1"></td>
                        <th scope="col"><?php echo $text('RESTORE_DAY'); ?></th>
                        <th scope="col" class="text-end"><?php echo $text('RESTORE_RECEIVED'); ?></th>
                        <th scope="col" class="text-end"><?php echo $text('RESTORE_SENT'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $old = 0; ?>
                    <?php foreach ($report['trash'] as $day => $numbers) : ?>
                        <?php $old += $numbers->old; ?>
                        <tr>
                            <td><input type="checkbox" class="form-check-input" name="days[]" value="<?php echo $day; ?>" id="uddeim-trash-<?php echo $day; ?>"></td>
                            <th scope="row" class="fw-normal">
                                <label for="uddeim-trash-<?php echo $day; ?>"><?php echo $this->escape(HTMLHelper::_('date', $day * 86400, Text::_('DATE_FORMAT_LC1'), null)); ?></label>
                                <?php if ($numbers->old) : ?>
                                    <div class="small"><span class="icon-warning text-warning" aria-hidden="true"></span> <?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_RESTORE_OLD', $numbers->old)); ?></div>
                                <?php endif; ?>
                            </th>
                            <td class="text-end"><?php echo $numbers->received; ?></td>
                            <td class="text-end"><?php echo $numbers->sent; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($old) : ?>
            <p><?php echo $text('RESTORE_OLD_EXP'); ?></p>
        <?php endif; ?>
        <?php if ($config->inboxlimit && $report['limit'] && $report['limit'][0] + $messages->receivedTrash > $report['limit'][1]) : ?>
            <p><span class="icon-warning text-warning" aria-hidden="true"></span> <?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERCHECK_RESTORE_LIMIT', ...$report['limit'])); ?></p>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?php echo $text('RESTORE_BUTTON'); ?></button>
        <input type="hidden" name="task" value="usercheck.restore">
        <input type="hidden" name="userid" value="<?php echo $report['id']; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</section>
<?php endif; ?>
