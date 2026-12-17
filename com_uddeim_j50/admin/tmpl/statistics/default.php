<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Statistics\HtmlView $this */

$label = static fn (string $constant): string => rtrim(constant($constant), ': ');
$date  = fn (int $time): string => uddeDate($time, $this->config, $this->timezone);

$reminderTable = function (array $rows, string $caption) use ($label, $date): void {
    ?>
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="card-title h5"><?php echo $this->escape($caption); ?></h2>
            <?php if (!$rows) : ?>
                <p class="mb-0 text-body-secondary"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
            <?php else : ?>
            <div class="table-responsive">
                <table class="table table-striped table-sm mb-0">
                    <caption class="visually-hidden"><?php echo $this->escape($caption); ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?php echo $label('_UDDEADM_MAINTENANCE_NO'); ?></th>
                            <th scope="col"><?php echo $label('_UDDEADM_MAINTENANCE_USERID'); ?></th>
                            <th scope="col"><?php echo $label('_UDDEADM_MAINTENANCE_TONAME'); ?></th>
                            <th scope="col"><?php echo $label('_UDDEADM_MAINTENANCE_MID'); ?></th>
                            <th scope="col"><?php echo $label('_UDDEADM_MAINTENANCE_WRITTEN'); ?></th>
                            <th scope="col"><?php echo $label('_UDDEADM_MAINTENANCE_TIMER'); ?></th>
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
                            <td><?php echo $this->escape($date((int) $row->remindersent) . ' / ' . $date((int) $row->remindersent + $this->interval)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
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
                    <dt class="col-sm-8 fw-normal"><?php echo $label($constant); ?></dt>
                    <dd class="col-sm-4 text-end mb-1"><?php echo (int) $value; ?></dd>
                <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <?php $reminderTable($this->remindersNow, rtrim(sprintf(_UDDEADM_MAINTENANCE_HEAD1, (int) $this->config->longwaitingdays), ': ')); ?>
        <?php $reminderTable($this->remindersSoon, rtrim(sprintf(_UDDEADM_MAINTENANCE_HEAD2, 7), ': ')); ?>
    </div>
</div>
