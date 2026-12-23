<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */

$report = $this->report;
// Legacy strings carry HTML and trailing colons; show them as plain text.
$plain = static fn (string $text): string => trim(rtrim(trim(strip_tags($text)), ':'));
$here = ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance&layout=check');
$userLink = fn (int $id, string $text): string => '<a href="' . Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . $id, $here)) . '">' . $this->escape($text) . '</a>';

$badge = fn (string $text, string $class): string => '<span class="badge ' . $class . '">' . $this->escape($text) . '</span>';
$found = static fn (int $count): string => $count
    ? $badge(Text::sprintf('COM_UDDEIM_CHECK_FOUND', $count), 'bg-warning text-dark')
    : $badge(Text::_('COM_UDDEIM_CHECK_OK'), 'bg-success');

// Every check: the name is COM_UDDEIM_CHECK_<key>, the explanation COM_UDDEIM_CHECK_<key>_EXP.
$checks = [];

foreach ($report['checks'] as $key => $count) {
    $checks[strtoupper($key)] = $found($count);

    // Messages that others still have are not a problem, so they only show when there are any.
    if ($key === 'mailbox' && $report['others']) {
        $checks['OTHERS'] = $badge(Text::sprintf('COM_UDDEIM_CHECK_FOUND', $report['others']), 'bg-info');
    }
}

// Repairs to choose from: number found. Deleting messages of others is never selected at first.
$repairs = array_filter($report['checks'] + ['others' => $report['others']]);

$checks['EMOJI'] = match ($this->unicodeCount) {
    0       => $found(0),
    null    => $badge(Text::_('COM_UDDEIM_CHECK_UNKNOWN'), 'bg-warning text-dark'),
    default => $badge(Text::_('COM_UDDEIM_CHECK_UPDATE'), 'bg-warning text-dark'),
};
// Repair does not convert the database: that has its own button.
$todo = $report['todo'] || $this->unicodeCount !== 0;

if ($repairs) {
    // The dialog lists what is selected. Without a selection there is nothing to confirm.
    $this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
        document.addEventListener('DOMContentLoaded', () => {
            const button = document.querySelector('[data-bs-target="#uddeim-maintenance-repair"]');
            const warning = document.getElementById('uddeim-repair-others-warning');
            const checks = [...document.querySelectorAll('#uddeim-checks input[name="repair[]"]')].map((box) => ({
                box,
                only: document.querySelector(`input[name="only[${box.value}]"]`),
                users: [...document.querySelectorAll(`#uddeim-checks input[data-check="${box.value}"]`)],
            }));
            const show = () => {
                document.getElementById('uddeim-repair-list').replaceChildren(...checks.filter((check) => check.box.checked).map(({ box, users }) => {
                    const item = document.createElement('li');
                    item.textContent = box.indeterminate ? box.dataset.some.replace('{n}', users.filter((user) => user.checked).length) : box.dataset.all;
                    return item;
                }));
                button.disabled = !checks.some((check) => check.box.checked);
            };
            checks.forEach(({ box, only, users }) => {
                // Everyone found, also the users that are not shown.
                let everyone = box.checked;
                const update = () => {
                    const chosen = users.filter((user) => user.checked);
                    const some = chosen.length > 0 && !everyone;
                    box.indeterminate = some;
                    if (only) {
                        // Empty means everyone.
                        only.value = some ? chosen.map((user) => user.value).join(',') : '';
                    }
                    if (box.value === 'others') {
                        warning.hidden = !box.checked;
                        warning.textContent = warning.dataset.text.replace('{n}', some ? chosen.reduce((sum, user) => sum + Number(user.dataset.number), 0) : warning.dataset.number);
                    }
                    show();
                };
                box.addEventListener('change', () => {
                    everyone = box.checked;
                    users.forEach((user) => { user.checked = box.checked; });
                    update();
                });
                users.forEach((user) => user.addEventListener('change', () => {
                    box.checked = users.some((other) => other.checked);
                    everyone = users.length === Number(box.dataset.total) && users.every((other) => other.checked);
                    update();
                }));
                update();
            });
        });
        JS);
}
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
                        <?php if ($repairs) : ?>
                            <th scope="col" class="w-1"><?php echo Text::_('COM_UDDEIM_MAINTENANCE_REPAIR'); ?></th>
                        <?php endif; ?>
                        <th scope="col"><?php echo Text::_('COM_UDDEIM_CHECK_COL_CHECK'); ?></th>
                        <th scope="col" class="w-25"><?php echo Text::_('COM_UDDEIM_CHECK_COL_RESULT'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checks as $key => $result) : ?>
                        <?php $name = strtolower($key); ?>
                        <tr>
                            <?php if ($repairs) : ?>
                                <td class="text-center">
                                    <?php if (isset($repairs[$name])) : ?>
                                        <input type="checkbox" class="form-check-input" id="uddeim-repair-<?php echo $name; ?>" form="uddeim-maintenance-repair-form" name="repair[]" value="<?php echo $name; ?>"
                                            autocomplete="off" data-total="<?php echo $report['found'][$name]->total ?? 0; ?>" data-all="<?php echo $this->escape(Text::_('COM_UDDEIM_CHECK_' . $key) . ': ' . $repairs[$name]); ?>"
                                            data-some="<?php echo $this->escape(Text::sprintf('COM_UDDEIM_REPAIR_SOME', Text::_('COM_UDDEIM_CHECK_' . $key), '{n}', $report['found'][$name]->total ?? 0)); ?>"<?php echo $name === 'others' ? '' : ' checked'; ?>>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <th scope="row"><?php echo isset($repairs[$name]) ? '<label for="uddeim-repair-' . $name . '">' . Text::_('COM_UDDEIM_CHECK_' . $key) . '</label>' : Text::_('COM_UDDEIM_CHECK_' . $key); ?>
                                <div class="small fw-normal text-body-secondary"><?php echo Text::_('COM_UDDEIM_CHECK_' . $key . '_EXP'); ?></div>
                                <?php $list = $report['found'][$name] ?? null; ?>
                                <?php if ($list && $list->users) : ?>
                                    <details class="small fw-normal mt-1 mb-0" id="uddeim-users-<?php echo $name; ?>">
                                        <summary class="mb-0"><span class="icon-users" aria-hidden="true"></span> <?php echo $this->escape(Text::sprintf('COM_UDDEIM_CHECK_SHOW_USERS', $list->total)); ?></summary>
                                        <?php if ($list->total > \count($list->users)) : ?>
                                            <p class="my-1"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_CHECK_MORE_USERS', \count($list->users))); ?></p>
                                        <?php endif; ?>
                                        <input type="hidden" name="only[<?php echo $name; ?>]" value="" form="uddeim-maintenance-repair-form" autocomplete="off">
                                        <ul class="list-unstyled overflow-auto mt-1 mb-0" style="max-height: 20rem" tabindex="0" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_CHECK_' . $key)); ?>">
                                            <?php foreach ($list->users as $user) : ?>
                                                <?php $label = $user->username ?? ($user->id ? Text::sprintf('COM_UDDEIM_USERCHECK_DELETED_ID', $user->id) : Text::_('COM_UDDEIM_CHECK_VISITOR')); ?>
                                                <li class="d-flex align-items-center gap-2 p-1">
                                                    <input type="checkbox" class="form-check-input m-0" data-check="<?php echo $name; ?>" data-number="<?php echo $user->number; ?>" value="<?php echo $user->id; ?>"
                                                        autocomplete="off" aria-label="<?php echo $this->escape($label); ?>"<?php echo $name === 'others' ? '' : ' checked'; ?>>
                                                    <?php echo $user->id ? $userLink($user->id, $label) : $this->escape($label); ?>
                                                    <?php if (\in_array($name, ['mailbox', 'others', 'dates'], true)) : ?>
                                                        <span class="text-body-secondary"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_CHECK_N_MESSAGES', $user->number)); ?></span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </details>
                                <?php endif; ?></th>
                            <td><?php echo $result; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($repairs || $this->unicodeCount > 0) : ?>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <?php if ($repairs) : ?>
                    <?php echo $this->confirmButton(
                        'maintenance.repair',
                        'COM_UDDEIM_MAINTENANCE_REPAIR',
                        'COM_UDDEIM_MAINTENANCE_DATABASE_HEAD',
                        '<p>' . $this->escape(Text::_('COM_UDDEIM_REPAIR_CONFIRM')) . '</p><ul id="uddeim-repair-list"></ul>'
                            . '<div class="alert alert-warning" id="uddeim-repair-others-warning" data-number="' . $report['others'] . '" data-text="' . $this->escape(Text::sprintf('COM_UDDEIM_REPAIR_OTHERS_WARNING', '{n}')) . '" hidden></div>'
                            . '<p>' . $this->escape(Text::_('COM_UDDEIM_REPAIR_BACKUP')) . '</p>',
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
