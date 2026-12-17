<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Same columns as the former legacy page; filters and pagination are Joomla's.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Usersettings\HtmlView $this */
HTMLHelper::_('behavior.multiselect');

$config = $this->config;
$statusText = static function ($value): string {
    switch ((int) $value) {
        case 0:  return _UDDEADM_USERSET_NONOTIFICATION;
        case 1:  return _UDDEADM_USERSET_ALWAYS;
        case 2:  return _UDDEADM_USERSET_WHENOFFLINE;
        case 10: return _UDDEADM_USERSET_ALWAYSEXCEPT;
        case 20: return _UDDEADM_USERSET_WHENOFFLINEEXCEPT;
        default: return _UDDEADM_USERSET_UNKNOWN;
    }
};
$tick = static function ($value, bool $default = false): string {
    ob_start();
    uddeIMshowTick($value, $default);

    return (string) ob_get_clean();
};
// A switch for one row: selects the row's checkbox and submits the task.
$toggle = static function (int $i, string $task, string $content): string {
    return '<button type="button" class="btn btn-link p-0 align-baseline" style="font-size:inherit" onclick="return Joomla.listItemTask(\'cb' . $i . '\',\'usersettings.' . $task . '\')">' . $content . '</button>';
};
// Autoresponder and autoforward are still edited on legacy pages (see the two forms at the end).
$edit = static function (string $form, $id, string $content): string {
    return '<button type="submit" class="btn btn-link p-0 align-baseline" style="font-size:inherit" form="' . $form . '" name="id" value="' . (int) $id . '">' . $content . '</button>';
};
$date = static function ($value): string {
    if ($value === null) {
        return '---';
    }

    return $value ? date('Y-m-d H:i:s', $value + (3600 * uddeIMgetUserTZ())) : '-';
};
$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
?>
<form action="<?php echo Route::_('index.php?option=com_uddeim&view=usersettings'); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this, 'options' => ['filtersHidden' => false]]); ?>

    <table class="table table-sm adminlist" id="uddeimUsersettingsList">
        <thead>
            <tr>
                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                <th scope="col">UID</th>
                <th scope="col">ID</th>
                <th scope="col"><?php echo _UDDEADM_USERSET_USERNAME; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_NAME; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_NOTIFICATION; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_POPUP; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_PUBLIC; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_AUTOR; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_AUTOF; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_MODERATE; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_LOCKED; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_LASTACCESS; ?></th>
                <th scope="col"><?php echo _UDDEADM_USERSET_LASTSENT; ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->items as $i => $row) : ?>
            <?php $hasSettings = $row->id !== null; ?>
            <tr class="row<?php echo $i % 2; ?>">
                <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $row->uid, false, 'uddeid'); ?></td>
                <td><?php echo (int) $row->uid; ?></td>
                <td><?php echo $hasSettings ? (int) $row->id : '-'; ?></td>
                <td><?php echo $e($row->username); ?></td>
                <td><?php echo $e($row->name); ?></td>
                <td><?php echo $hasSettings ? $toggle($i, 'status', $statusText($row->status)) : '(' . $statusText($config->notifydefault) . ')'; ?></td>
                <td><?php echo $hasSettings ? $toggle($i, 'popup', $tick($row->popup)) : $tick($config->popupdefault, true); ?></td>
                <td><?php echo $hasSettings ? $toggle($i, 'public', $tick($row->public)) : $tick($config->pubfrontenddefault, true); ?></td>
                <td><?php echo $hasSettings ? $edit('uddeimEditAutoresponder', $row->id, $tick($row->autoresponder)) : $tick(0, true); ?></td>
                <td><?php echo $hasSettings ? $edit('uddeimEditAutoforward', $row->id, $tick($row->autoforward)) : $tick(0, true); ?></td>
                <td><?php echo $hasSettings ? $toggle($i, 'moderated', $tick($row->moderated)) : $tick(0, true); ?></td>
                <td><?php echo $hasSettings ? $toggle($i, 'locked', $tick($row->locked)) : $tick(0, true); ?></td>
                <td><?php echo $date($row->remindersent); ?></td>
                <td><?php echo $date($row->lastsent); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php echo $this->pagination->getListFooter(); ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php // The legacy toolbar actions check that option is posted. ?>
    <input type="hidden" name="option" value="com_uddeim">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php foreach (['uddeimEditAutoresponder' => 'editautoresponder', 'uddeimEditAutoforward' => 'editautoforward'] as $formId => $formTask) : ?>
<form action="index.php" method="post" id="<?php echo $formId; ?>">
    <input type="hidden" name="option" value="com_uddeim">
    <input type="hidden" name="task" value="<?php echo $formTask; ?>">
    <input type="hidden" name="act" value="">
    <input type="hidden" name="boxchecked" value="0">
    <input type="hidden" name="hidemainmenu" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php endforeach; ?>
