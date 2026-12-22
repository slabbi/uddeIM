<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */

$report = $this->report;
// Legacy strings carry HTML and trailing colons; show them as plain text.
$plain = static fn (string $text): string => trim(rtrim(trim(strip_tags($text)), ':'));
$head  = static fn (string $text): string => trim(explode(':', strip_tags($text), 2)[0]);
// "not found (from/to/settings/blocker/blocked):" gives the column header.
preg_match('/^(.*?)\((.*)\)/', $plain(_UDDEADM_MAINTENANCE_NOTFOUND), $notFound);
$notFoundColumns = str_replace('/', ' / ', $notFound[2] ?? '');
?>
<div class="alert <?php echo $report['todo'] ? 'alert-warning' : 'alert-success'; ?>">
    <?php echo $this->escape($plain($report['todo'] ? _UDDEADM_MAINTENANCE_JOBTODO : _UDDEADM_MAINTENANCE_NOTHINGTODO)); ?>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?php echo Text::_('COM_UDDEIM_MAINTENANCE_ORPHANS_TITLE'); ?></h2>
                <?php if (!$report['orphans']) : ?>
                    <p class="mb-0 text-body-secondary"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
                <?php else : ?>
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
                <?php endif; ?>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-9 fw-normal"><?php echo $this->escape($plain(_UDDEADM_MAINTENANCE_D1)); ?></dt>
                    <dd class="col-3 text-end mb-1"><?php echo (int) $report['datesIn'], ' / ', (int) $report['datesOut']; ?></dd>
                    <dt class="col-9 fw-normal"><?php echo $this->escape($plain(_UDDEADM_MAINTENANCE_F1)); ?></dt>
                    <dd class="col-3 text-end mb-1"><?php echo (int) $report['files']; ?></dd>
                </dl>
            </div>
        </div>
        <?php if ($report['todo']) : ?>
        <form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim')); ?>" method="post" class="mb-3"
            onsubmit="return confirm(<?php echo $this->escape(json_encode(Text::_('COM_UDDEIM_MAINTENANCE_REPAIR_CONFIRM'))); ?>);">
            <input type="hidden" name="task" value="maintenance.repair">
            <?php echo HTMLHelper::_('form.token'); ?>
            <button type="submit" class="btn btn-warning"><?php echo Text::_('COM_UDDEIM_MAINTENANCE_REPAIR'); ?></button>
        </form>
        <?php endif; ?>
    </div>
    <div class="col-lg-7">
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
