<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */

$report = $this->report;
// Legacy strings carry HTML and trailing colons; show them as plain text.
$plain = static fn (string $text): string => trim(rtrim(trim(strip_tags($text)), ':'));
$head  = static fn (string $text): string => trim(explode(':', strip_tags($text), 2)[0]);
// "not found (from/to/settings/blocker/blocked):" gives the column header.
preg_match('/^(.*?)\((.*)\)/', $plain(_UDDEADM_MAINTENANCE_NOTFOUND), $notFound);
$notFoundColumns = str_replace('/', ' / ', $notFound[2] ?? '');

$badge = fn (string $text, string $class): string => '<span class="badge ' . $class . '">' . $this->escape($text) . '</span>';
$found = static fn (int $count): string => $count
    ? $badge(Text::sprintf('COM_UDDEIM_CHECK_FOUND', $count), 'bg-warning text-dark')
    : $badge(Text::_('COM_UDDEIM_CHECK_OK'), 'bg-success');

// Every check: the name is COM_UDDEIM_CHECK_<key>, the explanation COM_UDDEIM_CHECK_<key>_EXP.
$checks = [];

foreach ($report['checks'] as $key => $count) {
    $checks[strtoupper($key)] = $found($count);
}

$checks['EMOJI'] = match ($this->unicodeCount) {
    0       => $found(0),
    null    => $badge(Text::_('COM_UDDEIM_CHECK_UNKNOWN'), 'bg-warning text-dark'),
    default => $badge(Text::_('COM_UDDEIM_CHECK_UPDATE'), 'bg-warning text-dark'),
};
// Repair does not convert the database: that has its own button.
$todo = $report['todo'] || $report['reported'] || $this->unicodeCount !== 0;
?>
<div class="alert <?php echo $todo ? 'alert-warning' : 'alert-success'; ?>">
    <?php echo $this->escape($plain($todo ? _UDDEADM_MAINTENANCE_JOBTODO : _UDDEADM_MAINTENANCE_NOTHINGTODO)); ?>
</div>

<section class="card mb-3">
    <div class="card-body">
        <h2 class="card-title h5" id="uddeim-checks-title"><?php echo Text::_('COM_UDDEIM_CHECK_TITLE'); ?></h2>
        <div class="table-responsive position-relative">
            <table class="table align-middle mb-0" id="uddeim-checks" aria-labelledby="uddeim-checks-title">
                <thead>
                    <tr>
                        <th scope="col"><?php echo Text::_('COM_UDDEIM_CHECK_COL_CHECK'); ?></th>
                        <th scope="col" class="w-25"><?php echo Text::_('COM_UDDEIM_CHECK_COL_RESULT'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checks as $key => $result) : ?>
                        <tr>
                            <th scope="row"><?php echo Text::_('COM_UDDEIM_CHECK_' . $key); ?>
                                <div class="small fw-normal text-body-secondary"><?php echo Text::_('COM_UDDEIM_CHECK_' . $key . '_EXP'); ?></div>
                                <?php if (!empty($report['names'][strtolower($key)])) : ?>
                                    <div class="small fw-normal"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_CHECK_NAMES', $report['names'][strtolower($key)])); ?></div>
                                <?php endif; ?></th>
                            <td><?php echo $result; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($report['reported']) : ?>
            <p class="mt-3 mb-0"><?php echo Text::_('COM_UDDEIM_CHECK_REPORTED'); ?></p>
        <?php endif; ?>
        <?php if ($report['todo'] || $this->unicodeCount > 0) : ?>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <?php if ($report['todo']) : ?>
                    <?php echo $this->confirmButton(
                        'maintenance.repair',
                        'COM_UDDEIM_MAINTENANCE_REPAIR',
                        'COM_UDDEIM_MAINTENANCE_DATABASE_HEAD',
                        '<p>' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_REPAIR_CONFIRM')) . '</p>',
                        'COM_UDDEIM_MAINTENANCE_REPAIR_NOW'
                    ); ?>
                <?php endif; ?>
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
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="row">
    <?php if ($report['orphans']) : ?>
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?php echo Text::_('COM_UDDEIM_MAINTENANCE_ORPHANS_TITLE'); ?></h2>
                <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th scope="col"><?php echo $this->escape($plain(_UDDEADM_MAINTENANCE_USERID)); ?></th>
                            <th scope="col"><?php echo $this->escape($notFoundColumns); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($report['orphans'] as $o) : ?>
                        <tr>
                            <td>#<?php echo (int) $o->id; ?></td>
                            <td><?php echo (int) $o->sent, ' / ', (int) $o->received, ' / ', (int) $o->settings, ' / ', (int) $o->blocker, ' / ', (int) $o->blocked; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <div class="<?php echo $report['orphans'] ? 'col-lg-7' : 'col-12'; ?>">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?php echo Text::_('COM_UDDEIM_MAINTENANCE_PER_USER'); ?></h2>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th scope="col"><?php echo $this->escape($plain(_UDDEADM_MAINTENANCE_USERID)); ?></th>
                                <th scope="col"><?php echo Text::_('JGLOBAL_USERNAME'); ?></th>
                                <th scope="col" class="text-end"><?php echo $this->escape($head(_UDDEADM_MAINTENANCE_MC3)); ?></th>
                                <th scope="col" class="text-end"><?php echo $this->escape($head(_UDDEADM_MAINTENANCE_MC4)); ?></th>
                                <th scope="col" class="text-end"><?php echo $this->escape($head(_UDDEADM_MAINTENANCE_MC5)); ?></th>
                                <th scope="col" class="text-end"><?php echo $this->escape($head(_UDDEADM_MAINTENANCE_MC6)); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($report['users'] as $u) : ?>
                            <tr>
                                <td>#<?php echo (int) $u->id; ?></td>
                                <td><?php echo $this->escape($u->username); ?></td>
                                <td class="text-end"><?php echo (int) $u->inbox; ?></td>
                                <td class="text-end"><?php echo (int) $u->inboxTrashed; ?></td>
                                <td class="text-end"><?php echo (int) $u->outbox; ?></td>
                                <td class="text-end"><?php echo (int) $u->outboxTrashed; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <ul class="small text-body-secondary mb-0">
                    <?php foreach ([_UDDEADM_MAINTENANCE_MC3, _UDDEADM_MAINTENANCE_MC4, _UDDEADM_MAINTENANCE_MC5, _UDDEADM_MAINTENANCE_MC6] as $legend) : ?>
                        <li><?php echo $this->escape($plain($legend)); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
