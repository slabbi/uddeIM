<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\String\StringHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Modules\HtmlView $this */

$user          = Factory::getApplication()->getIdentity();
$manageModules = $user->authorise('core.manage', 'com_modules');
$createModules = $manageModules && $user->authorise('core.create', 'com_modules');
$editPlugins   = $user->authorise('core.manage', 'com_plugins') && $user->authorise('core.edit', 'com_plugins');

$editCommunity = $user->authorise('core.manage', 'com_comprofiler') && $user->authorise('core.edit', 'com_comprofiler.plugins');

// Joomla returns to this page after Save & Close and Close.
$here  = ReturnUrl::keep('index.php?option=com_uddeim&view=modules');
$link  = fn (string $url, string $text): string => '<a href="' . Route::_(ReturnUrl::from($url, $here)) . '">' . $this->escape($text) . '</a>';
$badge = fn (string $text, string $class): string => '<span class="badge ' . $class . '">' . $this->escape($text) . '</span>';
$none  = fn (string $key): string => '<span class="text-body-secondary">' . $this->escape(Text::_($key)) . '</span>';
$now   = Factory::getDate()->toSql();

$status = static function (object $type, object $item) use ($badge, $now): string {
    if (!$type->enabled) {
        return $badge(Text::_('COM_UDDEIM_MODULES_TYPE_DISABLED'), 'bg-warning text-dark');
    }

    if (!$item->published) {
        return $badge(Text::_('JUNPUBLISHED'), 'bg-secondary');
    }

    if ($item->publish_down && $item->publish_down < $now) {
        return $badge(Text::_('JLIB_HTML_PUBLISHED_EXPIRED_ITEM'), 'bg-warning text-dark');
    }

    if ($item->publish_up && $item->publish_up > $now) {
        return $badge(Text::_('JLIB_HTML_PUBLISHED_PENDING_ITEM'), 'bg-warning text-dark');
    }

    return $badge(Text::_('JPUBLISHED'), 'bg-success');
};

$pluginStatus = static fn (object $plugin): string => !$plugin->id
    ? $none('COM_UDDEIM_MODULES_NOT_INSTALLED')
    : ($plugin->enabled ? $badge(Text::_('JENABLED'), 'bg-success') : $badge(Text::_('JDISABLED'), 'bg-secondary'));
?>
<p><?php echo Text::_('COM_UDDEIM_MODULES_INTRO'); ?></p>

<section class="card mb-3">
    <div class="card-body">
        <h2 class="card-title h5" id="uddeim-modules-title"><?php echo Text::_('COM_UDDEIM_MODULES_MODULES'); ?></h2>
        <div class="table-responsive position-relative">
            <table class="table align-middle mb-0" id="uddeim-modules" aria-labelledby="uddeim-modules-title">
                <thead>
                    <tr>
                        <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                        <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                        <th scope="col"><?php echo Text::_('COM_UDDEIM_MODULES_POSITION'); ?></th>
                        <?php if ($createModules) : ?>
                            <td></td>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->modules as $type) : ?>
                        <?php $rows = max(1, \count($type->items)); ?>
                        <?php for ($i = 0; $i < $rows; $i++) : ?>
                            <?php $item = $type->items[$i] ?? null; ?>
                            <tr>
                                <?php if ($item) : ?>
                                    <th scope="row"><?php echo $manageModules && $user->authorise('core.edit', 'com_modules.module.' . (int) $item->id)
                                        ? $link('index.php?option=com_modules&task=module.edit&id=' . (int) $item->id, $item->title)
                                        : $this->escape($item->title); ?>
                                        <?php // A new module has the name of its type as title, so show the type only when it adds something. ?>
                                        <?php if (StringHelper::strcasecmp(trim($item->title), $type->name) !== 0) : ?>
                                            <div class="small fw-normal text-body-secondary"><?php echo Text::_('COM_UDDEIM_MODULES_TYPE'); ?>: <?php echo $this->escape($type->name); ?></div>
                                        <?php endif; ?>
                                    </th>
                                    <td><?php echo $status($type, $item); ?></td>
                                    <td><?php echo $item->position === '' ? $none('JNONE') : $badge($item->position, 'bg-info'); ?></td>
                                <?php else : ?>
                                    <th scope="row"><?php echo $this->escape($type->name); ?></th>
                                    <td colspan="2"><?php echo $none($type->id ? 'COM_UDDEIM_MODULES_NO_MODULE' : 'COM_UDDEIM_MODULES_NOT_INSTALLED'); ?></td>
                                <?php endif; ?>
                                <?php if ($createModules && $i === 0) : ?>
                                    <td class="text-end" rowspan="<?php echo $rows; ?>">
                                        <?php if ($type->id && $type->enabled) : ?>
                                            <a class="btn btn-sm btn-primary" href="<?php echo Route::_(ReturnUrl::from('index.php?option=com_modules&task=module.add&client_id=0&eid=' . $type->id, $here)); ?>">
                                                <span class="icon-plus" aria-hidden="true"></span>
                                                <?php echo Text::_('COM_UDDEIM_MODULES_NEW'); ?><span class="visually-hidden">: <?php echo $this->escape($type->name); ?></span></a>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endfor; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="card mb-3">
    <div class="card-body">
        <h2 class="card-title h5" id="uddeim-plugins-title"><?php echo Text::_('COM_UDDEIM_MODULES_PLUGINS'); ?></h2>
        <div class="table-responsive position-relative">
            <table class="table align-middle mb-0" id="uddeim-plugins" aria-labelledby="uddeim-plugins-title">
                <thead>
                    <tr>
                        <th scope="col"><?php echo Text::_('COM_UDDEIM_MODULES_PLUGIN'); ?></th>
                        <th scope="col"><?php echo Text::_('COM_UDDEIM_MODULES_GROUP'); ?></th>
                        <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->plugins as $plugin) : ?>
                        <tr>
                            <th scope="row"><?php echo $plugin->id && $editPlugins
                                ? $link('index.php?option=com_plugins&task=plugin.edit&extension_id=' . $plugin->id, $plugin->name)
                                : $this->escape($plugin->name); ?></th>
                            <td><?php echo $this->escape($plugin->group); ?></td>
                            <td><?php echo $pluginStatus($plugin); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($this->communityBuilder as $plugin) : ?>
                        <tr>
                            <th scope="row"><?php echo $plugin->id && $editCommunity
                                ? $link('index.php?option=com_comprofiler&view=editrow&table=pluginsbrowser&action=editrow&cid=' . $plugin->id, $plugin->name)
                                : $this->escape($plugin->name); ?></th>
                            <td>Community Builder</td>
                            <td><?php echo $pluginStatus($plugin); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
