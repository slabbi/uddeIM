<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Same data as the former legacy page; filters and pagination are Joomla's.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\UsersettingsModel;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Usersettings\HtmlView $this */
HTMLHelper::_('behavior.multiselect');
HTMLHelper::_('bootstrap.dropdown', '.dropdown-toggle');

$config = $this->config;
$statusText = static function ($value): string {
    switch ((int) $value) {
        case 0:  return Text::_('COM_UDDEIM_ADM_USERSET_NONOTIFICATION');
        case 1:  return Text::_('COM_UDDEIM_ADM_USERSET_ALWAYS');
        case 2:  return Text::_('COM_UDDEIM_ADM_USERSET_WHENOFFLINE');
        case 10: return Text::_('COM_UDDEIM_ADM_USERSET_ALWAYSEXCEPT');
        case 20: return Text::_('COM_UDDEIM_ADM_USERSET_WHENOFFLINEEXCEPT');
        default: return Text::_('COM_UDDEIM_ADM_USERSET_UNKNOWN');
    }
};
// Joomla's own yes/no icon; faded when the user has no settings yet and the site default applies.
$tick = static function ($value, bool $default = false): string {
    return '<span class="tbody-icon' . ($default ? ' opacity-50' : '') . '"><span class="icon-' . ($value ? 'publish' : 'unpublish') . '" aria-hidden="true"></span></span>'
        . '<span class="visually-hidden">' . ($value ? Text::_('COM_UDDEIM_ADM_USERSET_YES') : Text::_('COM_UDDEIM_ADM_USERSET_NO')) . '</span>';
};
// A switch for one row: selects the row's checkbox and submits the task.
$toggle = static function (int $i, string $task, string $content): string {
    return '<button type="button" class="btn btn-link p-0 align-baseline text-start" title="' . htmlspecialchars(Text::_('COM_UDDEIM_USERSET_HELP_CLICK'), ENT_QUOTES, 'UTF-8') . '" onclick="return Joomla.listItemTask(\'cb' . $i . '\',\'usersettings.' . $task . '\')">' . $content . '</button>';
};
// Notification has more than two choices: a menu that shows them all and marks the current one.
// The fixed position keeps the menu from being cut off by the scrolling table.
// The padding opens it upwards when Joomla's bar at the bottom of a phone screen would cover it.
$statusMenu = static function (int $i, $current, string $name) use ($statusText): string {
    $e    = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $html = '<div class="dropdown"><button type="button" class="btn btn-sm btn-secondary dropdown-toggle text-wrap text-start" data-bs-toggle="dropdown" data-bs-popper-config=\'{"strategy":"fixed","modifiers":[{"name":"flip","options":{"padding":70}},{"name":"offset","options":{"offset":[0,2]}}]}\' aria-expanded="false">'
        . '<span class="visually-hidden">' . $e(Text::_('COM_UDDEIM_ADM_USERSET_NOTIFICATION') . ', ' . $name . ': ') . '</span>' . $e($statusText($current)) . '</button><ul class="dropdown-menu">';

    foreach (UsersettingsModel::STATUS_VALUES as $value) {
        $active = (int) $value === (int) $current;
        $html .= '<li><button type="button" class="dropdown-item' . ($active ? ' active' : '') . '"' . ($active ? ' aria-current="true"' : '')
            . ' onclick="this.form.elements.status_value.value=\'' . $value . '\';return Joomla.listItemTask(\'cb' . $i . '\',\'usersettings.status\')">'
            . $e($statusText($value)) . '</button></li>';
    }

    return $html . '</ul></div>';
};
// Autoresponder and autoforward open the edit form of the row.
$edit = static function (string $titleKey, $id, string $content): string {
    $url = Route::_(ReturnUrl::from('index.php?option=com_uddeim&task=emn.edit&id=' . (int) $id, ReturnUrl::keep('index.php?option=com_uddeim&view=usersettings')));

    return '<a href="' . $url . '" title="' . htmlspecialchars(Text::_($titleKey), ENT_QUOTES, 'UTF-8') . '">' . $content . '</a>';
};
$date = static function ($value) use ($config): string {
    if ($value === null) {
        return '-';
    }

    return $value ? uddeIMlocalDate($value, $config)->format('Y-m-d H:i:s') : '-';
};
$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
?>
<form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=usersettings')); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <details class="mb-3">
        <summary><?php echo $e(Text::_('COM_UDDEIM_USERSET_HELP_TITLE')); ?></summary>
        <dl class="row small mt-2 mb-0">
        <?php foreach ([
            'COM_UDDEIM_ADM_USERSET_NOTIFICATION' => 'NOTIFICATION', 'COM_UDDEIM_ADM_USERSET_POPUP' => 'POPUP',
            'COM_UDDEIM_ADM_USERSET_PUBLIC' => 'PUBLIC', 'COM_UDDEIM_ADM_USERSET_AUTOR' => 'AUTOR', 'COM_UDDEIM_ADM_USERSET_AUTOF' => 'AUTOF',
            'COM_UDDEIM_ADM_USERSET_MODERATE' => 'MODERATE', 'COM_UDDEIM_ADM_USERSET_LOCKED' => 'LOCKED',
        ] as $column => $key) : ?>
            <dt class="col-sm-2"><?php echo Text::_($column); ?></dt>
            <dd class="col-sm-10"><?php echo $e(Text::_('COM_UDDEIM_USERSET_HELP_' . $key)); ?></dd>
        <?php endforeach; ?>
        </dl>
        <p class="small mb-1"><?php echo $e(Text::sprintf('COM_UDDEIM_USERSET_HELP_DATES', Text::_('COM_UDDEIM_ADM_USERSET_LASTACCESS'), Text::_('COM_UDDEIM_ADM_USERSET_LASTSENT'))); ?></p>
        <p class="small mb-0"><?php echo $e(Text::sprintf('COM_UDDEIM_USERSET_HELP_DEFAULTS', Text::_('COM_UDDEIM_TOOLBAR_CREATESETTINGS'))); ?></p>
    </details>

    <div class="table-responsive position-relative">
    <table class="table table-sm table-striped" id="uddeimUsersettingsList">
        <caption class="visually-hidden"><?php echo $e($this->pageTitle()); ?></caption>
        <thead>
            <tr>
                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                <th scope="col" class="d-none d-md-table-cell">UID</th>
                <th scope="col"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_NAME'); ?></th>
                <th scope="col"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_NOTIFICATION'); ?></th>
                <th scope="col" class="text-center"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_POPUP'); ?></th>
                <th scope="col" class="text-center"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_PUBLIC'); ?></th>
                <th scope="col" class="text-center"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_AUTOR'); ?></th>
                <th scope="col" class="text-center"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_AUTOF'); ?></th>
                <th scope="col" class="text-center"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_MODERATE'); ?></th>
                <th scope="col" class="text-center"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_LOCKED'); ?></th>
                <th scope="col" class="d-none d-lg-table-cell"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_LASTACCESS'); ?></th>
                <th scope="col" class="d-none d-lg-table-cell"><?php echo Text::_('COM_UDDEIM_ADM_USERSET_LASTSENT'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->items as $i => $row) : ?>
            <?php $hasSettings = $row->id !== null; ?>
            <tr>
                <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $row->uid, false, 'uddeid'); ?></td>
                <td class="d-none d-md-table-cell"><?php echo (int) $row->uid; ?></td>
                <th scope="row"><a href="<?php echo Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . (int) $row->uid, ReturnUrl::keep('index.php?option=com_uddeim&view=usersettings'))); ?>" title="<?php echo $e(Text::_('COM_UDDEIM_USERCHECK_TITLE')); ?>"><?php echo $e($row->name); ?></a><div class="small fw-normal text-body-secondary"><?php echo $e($row->username); ?></div></th>
                <td><?php echo $hasSettings ? $statusMenu($i, $row->status, (string) $row->name) : '(' . $statusText($config->notifydefault) . ')'; ?></td>
                <td class="text-center"><?php echo $hasSettings ? $toggle($i, 'popup', $tick($row->popup)) : $tick($config->popupdefault, true); ?></td>
                <td class="text-center"><?php echo $hasSettings ? $toggle($i, 'public', $tick($row->public)) : $tick($config->pubfrontenddefault, true); ?></td>
                <td class="text-center"><?php echo $hasSettings ? $edit('COM_UDDEIM_USERSET_HELP_EDIT_AUTOR', $row->id, $tick($row->autoresponder)) : $tick(0, true); ?></td>
                <td class="text-center"><?php echo $hasSettings ? $edit('COM_UDDEIM_USERSET_HELP_EDIT_AUTOF', $row->id, $tick($row->autoforward)) : $tick(0, true); ?></td>
                <td class="text-center"><?php echo $hasSettings ? $toggle($i, 'moderated', $tick($row->moderated)) : $tick(0, true); ?></td>
                <td class="text-center"><?php echo $hasSettings ? $toggle($i, 'locked', $tick($row->locked)) : $tick(0, true); ?></td>
                <td class="d-none d-lg-table-cell small"><?php echo $date($row->remindersent); ?></td>
                <td class="d-none d-lg-table-cell small"><?php echo $date($row->lastsent); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php echo $this->pagination->getListFooter(); ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="status_value" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
