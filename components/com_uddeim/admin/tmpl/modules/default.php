<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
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
$chip  = fn (string $key, string $type = 'plain'): string => $this->chip(Text::_($key), $type, $type === 'good' ? 'check' : '');
$now   = Factory::getDate()->toSql();

$status = static function (object $type, object $item) use ($chip, $now): string {
    if (!$type->enabled) {
        return $chip('COM_UDDEIM_MODULES_TYPE_DISABLED', 'warn');
    }

    if (!$item->published) {
        return $chip('JUNPUBLISHED');
    }

    if ($item->publish_down && $item->publish_down < $now) {
        return $chip('JLIB_HTML_PUBLISHED_EXPIRED_ITEM', 'warn');
    }

    if ($item->publish_up && $item->publish_up > $now) {
        return $chip('JLIB_HTML_PUBLISHED_PENDING_ITEM', 'warn');
    }

    return $chip('JPUBLISHED', 'good');
};

$pluginStatus = static fn (object $plugin): string => $plugin->id
    ? $chip($plugin->enabled ? 'JENABLED' : 'JDISABLED', $plugin->enabled ? 'good' : 'plain')
    : $chip('COM_UDDEIM_MODULES_NOT_INSTALLED');

// Name with a link, text and status of a plugin of Joomla.
$pluginRow = fn (object $plugin): array => [
    $plugin->id && $editPlugins ? $link('index.php?option=com_plugins&task=plugin.edit&extension_id=' . $plugin->id, $plugin->name) : $this->escape($plugin->name),
    $plugin->text, $pluginStatus($plugin)];

$plugins = array_map($pluginRow, $this->plugins);
$addons  = array_map($pluginRow, $this->addons);

foreach ($this->communityBuilder as $plugin) {
    $plugins[] = [$plugin->id && $editCommunity ? $link('index.php?option=com_comprofiler&view=editrow&table=pluginsbrowser&action=editrow&cid=' . $plugin->id, $plugin->name) : $this->escape($plugin->name),
        'Community Builder', $pluginStatus($plugin)];
}

// Part of the page: icon and rows.
$parts = ['PLUGINS' => ['plug', $plugins], 'ADDONS' => ['puzzle-piece', $addons]];
?>
<div class="uim-page">
    <p><?php echo $this->escape(Text::_('COM_UDDEIM_MODULES_INTRO')); ?></p>

    <section class="uim-group" id="uddeim-modules">
        <div class="uim-heading"><span class="fas fa-table-cells-large" aria-hidden="true"></span><div><h2><?php echo $this->escape(Text::_('COM_UDDEIM_MODULES_MODULES')); ?></h2><p><?php echo $this->escape(Text::_('COM_UDDEIM_MODULES_MODULES_DESC')); ?></p></div></div>
        <?php foreach ($this->modules as $type) : ?>
            <div class="uim-row uim-auto">
                <div class="uim-text">
                    <h3><?php echo $this->escape($type->name); ?></h3>
                    <div class="uim-help"><?php echo $this->escape($type->text); ?></div>
                    <?php if ($type->items) : ?>
                        <ul class="uim-modules">
                            <?php foreach ($type->items as $item) : ?>
                                <li>
                                    <?php echo $manageModules && $user->authorise('core.edit', 'com_modules.module.' . (int) $item->id)
                                        ? $link('index.php?option=com_modules&task=module.edit&id=' . (int) $item->id, $item->title)
                                        : $this->escape($item->title); ?>
                                    <?php echo $status($type, $item); ?>
                                    <small><?php echo $this->escape(Text::_('COM_UDDEIM_MODULES_POSITION') . ': ' . ($item->position === '' ? Text::_('JNONE') : $item->position)); ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif ($type->id) : ?>
                        <div class="uim-chips"><?php echo $chip('COM_UDDEIM_MODULES_NO_MODULE'); ?></div>
                    <?php endif; ?>
                </div>
                <?php if (!$type->id) : ?>
                    <div class="uim-buttons"><?php echo $chip('COM_UDDEIM_MODULES_NOT_INSTALLED'); ?></div>
                <?php elseif ($createModules && $type->enabled) : ?>
                    <div class="uim-buttons">
                        <a class="btn btn-secondary" href="<?php echo Route::_(ReturnUrl::from('index.php?option=com_modules&task=module.add&client_id=0&eid=' . $type->id, $here)); ?>">
                            <span class="icon-plus" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_UDDEIM_MODULES_NEW')); ?><span class="visually-hidden">: <?php echo $this->escape($type->name); ?></span></a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>

    <?php foreach ($parts as $part => [$icon, $rows]) : ?>
    <section class="uim-group" id="uddeim-<?php echo strtolower($part); ?>">
        <div class="uim-heading"><span class="fas fa-<?php echo $icon; ?>" aria-hidden="true"></span><div><h2><?php echo $this->escape(Text::_('COM_UDDEIM_MODULES_' . $part)); ?></h2><p><?php echo $this->escape(Text::_('COM_UDDEIM_MODULES_' . $part . '_DESC')); ?></p></div></div>
        <?php foreach ($rows as [$name, $text, $state]) : ?>
            <div class="uim-row uim-auto">
                <div class="uim-text"><h3><?php echo $name; ?></h3><div class="uim-help"><?php echo $this->escape($text); ?></div></div>
                <div class="uim-buttons"><?php echo $state; ?></div>
            </div>
        <?php endforeach; ?>
    </section>
    <?php endforeach; ?>
</div>
