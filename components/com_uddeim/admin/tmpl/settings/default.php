<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Global settings: one tab at a time, in groups. Helper\SettingsLayout tells which setting is where.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\SettingsLayout;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Settings\HtmlView $this */
$e = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

$app = Factory::getApplication();
$entry = $app->getUserState('com_uddeim.edit.settings.data', null);
$app->setUserState('com_uddeim.edit.settings.data', null);
$feedback = [];
if ($entry !== null && hash_equals($this->stamp, $entry['stamp'])) {
    $app->getDocument()->addScriptOptions('uddeim.validationDraft', $entry['values']);
    $feedback = $entry['feedback'];
}
$app->getDocument()->addScriptOptions('uddeim.validationFeedback', $feedback);
$wa = $app->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_uddeim');
$wa->useStyle('com_uddeim.admin-pages')->useScript('showon')->useScript('com_uddeim.admin-settings');
$app->getDocument()->addScriptOptions('uddeim.settingsDefaults', SettingsLayout::defaults(array_keys($this->formerTabs)));
$app->getDocument()->addScriptOptions('uddeim.settingsAlways', (string) SettingsLayout::ALWAYS);

foreach (['CHANGES', 'CHANGES_1', 'UNDO', 'DEFAULT', 'RESET', 'EMPTY', 'FOUND', 'FOUND_1', 'FOUND_NONE', 'CHANGED_TITLE', 'CHANGED_NONE', 'NEEDS', 'MORE', 'LESS'] as $key) {
    Text::script('COM_UDDEIM_SETTINGS_' . $key);
}

$tabId   = static fn(string $tab): string => 'uddeim-' . $tab;
$tabName = static fn(string $tab): string => Text::_('COM_UDDEIM_SETTING_TAB_' . strtoupper($tab));
$label       = fn(string $name): string => Text::_((string) $this->form->getFieldAttribute('config_' . $name, 'label'));
$isOn        = fn(string $name): bool => (bool) $this->form->getValue('config_' . $name);

// Notices next to the settings they are about; admin-settings.js shows and hides them when a setting changes.
$notices = [
    'sending' => ['email', !$isOn('emailtrafficenabled'), Text::sprintf('COM_UDDEIM_CONFIG_EMAIL_STOPPED', $label('emailtrafficenabled'))],
    'files'   => ['messages', $isOn('enableattachment') && trim((string) $this->config->attachmentgroups) === '',
        Text::sprintf('COM_UDDEIM_CONFIG_ATTACHMENT_NOGROUPS', $label('attachmentgroups'))],
    'form'    => ['public', $isOn('pubfrontend') && !$isOn('usecaptcha'),
        Text::sprintf('COM_UDDEIM_CONFIG_PUBLIC_NOCAPTCHA', $label('usecaptcha'), $tabName('blocking'))],
];

$row = function (string $name) use ($e, $label): void {
    $field       = $this->form->getField('config_' . $name);
    $description = (string) $this->form->getFieldAttribute('config_' . $name, 'description');
    $extra       = '';
    $showon      = (string) $this->form->getFieldAttribute('config_' . $name, 'showon');
    $lifespan    = \in_array($name, SettingsLayout::LIFESPANS, true);

    if ($this->form->getFieldAttribute('config_' . $name, 'translateDescription') !== 'false') {
        $description = Text::_($description);
    } else {
        // The part about this site, see SettingsModel::siteDescriptions(), is always shown.
        $general = Text::_('COM_UDDEIM_SETTING_' . strtoupper($name) . '_DESC');

        if (str_starts_with($description, $general)) {
            $extra       = preg_replace('/^(\s|<br>)+/', '', substr($description, \strlen($general)));
            $description = $general;
        }
    }

    // One line for everybody, the whole explanation when somebody asks for it.
    $shortKey = 'COM_UDDEIM_SETTING_' . strtoupper($name) . '_SHORT';
    $short    = Factory::getApplication()->getLanguage()->hasKey($shortKey) ? Text::_($shortKey) : '';
    $more     = $short !== '' && mb_strlen(strip_tags($description)) > mb_strlen($short) + 25;

    // Texts of earlier versions, so that somebody who knows those finds the setting.
    $words = $this->formerTabs[$name] . ($name === 'emailtrafficenabled' ? ' ' . Text::_('COM_UDDEIM_SETTING_EMAILTRAFFICENABLED_FORMER') : '');
    ?>
    <div class="uim-row<?php echo $name === 'grouprules' ? ' uim-wide' : ''; ?>" data-uddeim-setting="<?php echo $e($name); ?>" data-words="<?php echo $e($words); ?>"
        <?php if ($showon !== '') : ?>data-showon="<?php echo $e(json_encode(FormHelper::parseShowOnConditions($showon))); ?>"<?php endif; ?>>
        <div class="uim-text">
            <?php echo $field->label; ?>
            <?php if ($short . $description . $extra !== '') : ?>
                <div class="uim-help" id="<?php echo $e($field->id); ?>-desc">
                    <?php if ($short !== '') : ?><span class="uim-short"><?php echo $short; ?></span><?php endif; ?>
                    <?php if ($more || $short === '') : ?><span class="uim-full"<?php echo $more ? ' hidden' : ''; ?>><?php echo $description; ?></span><?php endif; ?>
                    <?php if ($more) : ?>
                        <button type="button" data-uddeim-more aria-expanded="false" aria-label="<?php echo $e(Text::sprintf('COM_UDDEIM_SETTINGS_MORE_ABOUT', $label($name))); ?>"><?php echo $e(Text::_('COM_UDDEIM_SETTINGS_MORE')); ?></button>
                    <?php endif; ?>
                    <?php if ($extra !== '') : ?><div><?php echo $extra; ?></div><?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="uim-needs" hidden></div>
        </div>
        <div class="uim-control">
            <?php if ($lifespan) : ?>
                <select class="form-select" data-uddeim-lifespan hidden aria-label="<?php echo $e($field->getAttribute('label') ? Text::_($field->getAttribute('label')) : $name); ?>">
                    <option value="always"><?php echo $e(Text::_('COM_UDDEIM_SETTINGS_ALWAYS')); ?></option>
                    <option value="days"><?php echo $e(Text::_('COM_UDDEIM_SETTINGS_AFTER_DAYS')); ?></option>
                </select>
            <?php endif; ?>
            <div class="uim-field">
                <?php echo $field->input; ?>
                <?php if (isset($this->units[$name])) : ?>
                    <span class="uim-unit"><?php echo $e($this->units[$name]); ?></span>
                <?php endif; ?>
            </div>
            <div class="uim-default" hidden></div>
        </div>
    </div>
    <?php
};
?>
<?php if ($this->archiveDecision) : ?>
    <form method="post" action="<?php echo Route::_('index.php?option=com_uddeim'); ?>" class="alert alert-warning">
        <p><?php echo Text::_('COM_UDDEIM_CONFIG_ARCHIVE_CHOICE'); ?></p>
        <input type="hidden" name="task" value="settings.archive">
        <?php echo HTMLHelper::_('form.token'); ?>
        <button type="submit" name="archive_decision" value="leave" class="btn btn-secondary me-2"><?php echo Text::_('COM_UDDEIM_CONFIG_ARCHIVE_LEAVE'); ?></button>
        <button type="submit" name="archive_decision" value="inbox" class="btn btn-outline-primary"><?php echo Text::_('COM_UDDEIM_CONFIG_ARCHIVE_INBOX'); ?></button>
    </form>
<?php endif; ?>

<?php if ($this->config->enableattachment && trim((string) $this->config->allowedextensions) === '') : ?>
    <div class="alert alert-info" role="status"><?php echo $e(Text::sprintf('COM_UDDEIM_CONFIG_ATTACHMENT_ALLTYPES', Text::_('COM_UDDEIM_SETTING_ALLOWEDEXTENSIONS_LABEL'))); ?></div>
<?php endif; ?>

<?php if (!$this->validDatabase) : ?>
    <div class="alert alert-danger" role="alert"><?php echo Text::_('COM_UDDEIM_ADM_UPDATEYOURDB'); ?></div>
<?php endif; ?>

<?php if ($this->outdatedPlugins) : ?>
    <div class="alert alert-warning" role="status">
        <p class="mb-1"><?php echo Text::_('COM_UDDEIM_ADM_VERSIONCHECK_INFO'); ?></p>
        <ul class="mb-0">
            <?php foreach ($this->outdatedPlugins as $plugin) : ?>
                <li><?php echo $plugin; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($this->communityBuilderWarning !== '') : ?>
    <div class="alert alert-warning" role="status"><?php echo $e($this->communityBuilderWarning); ?></div>
<?php endif; ?>

<?php if ($this->unicodeCount > 0) : ?>
    <div class="alert alert-info" role="status">
        <p class="fw-bold mb-2"><?php echo $e(Text::_('COM_UDDEIM_UNICODE_NOTICE')); ?></p>
        <?php foreach (['COM_UDDEIM_UNICODE_PENDING', 'COM_UDDEIM_UNICODE_EFFECT', 'COM_UDDEIM_UNICODE_ONLINE'] as $unicodeText) : ?>
            <p class="mb-2"><?php echo $e(Text::_($unicodeText)); ?></p>
        <?php endforeach; ?>
        <p class="small mb-2"><?php echo $e(Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $this->unicodeCount)); ?></p>
        <a class="btn btn-primary text-white text-decoration-none" href="<?php echo Route::_($this->pageUrl('maintenance&layout=check')); ?>"><?php echo $e(Text::_('COM_UDDEIM_UNICODE_CONVERT')); ?></a>
    </div>
<?php elseif ($this->unicodeCount === null) : ?>
    <div class="alert alert-warning" role="status"><?php echo $e(Text::_('COM_UDDEIM_UNICODE_REVIEW')); ?></div>
<?php endif; ?>

<?php if (!$this->hasMenuItem) : ?>
    <div class="alert alert-info" role="status">
        <?php echo $e(Text::_('COM_UDDEIM_CONFIG_MENU_MISSING')); ?>
        <a class="alert-link" href="<?php echo Route::_('index.php?option=com_menus&view=menus'); ?>"><?php echo $e(Text::_('COM_UDDEIM_CONFIG_MENU_OPEN')); ?></a>
    </div>
<?php endif; ?>

<form action="<?php echo Route::_('index.php?option=com_uddeim&view=settings'); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <div class="uim-settings" id="uddeim-settings">
        <?php // These are not part of the settings: the form "uddeim-find" does not exist, so they are never checked or sent. ?>
        <div class="uim-find">
            <div class="uim-search">
                <span class="icon-search" aria-hidden="true"></span>
                <input type="search" class="form-control" id="uddeim-search" form="uddeim-find" autocomplete="off" value="<?php echo $e($this->search); ?>"
                    placeholder="<?php echo $e(Text::_('COM_UDDEIM_SETTINGS_SEARCH')); ?>" aria-label="<?php echo $e(Text::_('COM_UDDEIM_SETTINGS_SEARCH')); ?>">
            </div>
            <label class="uim-only"><input type="checkbox" id="uddeim-only" form="uddeim-find"><span class="icon-sliders-h" aria-hidden="true"></span>
                <span><?php echo Text::sprintf('COM_UDDEIM_SETTINGS_ONLY', '<span id="uddeim-only-count">0</span>'); ?></span></label>
        </div>

        <nav class="uim-tabs" aria-label="<?php echo $e(Text::_('COM_UDDEIM_SETTINGS_SUBJECTS')); ?>">
            <?php foreach (array_keys($this->tabs) as $tab) : ?>
                <a href="#<?php echo $tabId($tab); ?>" data-uddeim-tab="<?php echo $tab; ?>">
                    <span><?php echo $e($tabName($tab)); ?></span>
                    <span class="icon-warning uim-attention" role="img" aria-label="<?php echo $e(Text::_('COM_UDDEIM_SETTINGS_ATTENTION')); ?>" hidden></span>
                    <span class="uim-count" title="<?php echo $e(Text::_('COM_UDDEIM_SETTINGS_UNSAVED')); ?>" hidden></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="uim-main">
            <div class="uim-title" id="uddeim-result" role="status" hidden><h2></h2><p></p></div>

            <?php foreach ($this->tabs as $tab => $groups) : ?>
                <section id="<?php echo $tabId($tab); ?>" class="uim-panel" data-uddeim-section="<?php echo $tab; ?>">
                    <h2 class="visually-hidden"><?php echo $e($tabName($tab)); ?></h2>
                    <?php foreach ($groups as $group => $names) : ?>
                        <?php
                        $groupName = $e(Text::_('COM_UDDEIM_SETTINGS_GROUP_' . strtoupper($group)));
                        $heading   = '<span class="uim-path">' . $e($tabName($tab)) . ' &rsaquo; </span>' . $groupName;
                        $icon      = '<span class="fas fa-' . SettingsLayout::ICONS[$group] . '" aria-hidden="true"></span>';
                        $closed    = \in_array($group, $this->unavailable, true);
                        ?>
                        <<?php echo $closed ? 'details' : 'div'; ?> class="uim-group" id="<?php echo $tabId('group-' . $group); ?>">
                            <?php if ($closed) : ?>
                                <summary><?php echo $icon; ?><h3><?php echo $heading; ?></h3> <span><?php echo $e(Text::_('COM_UDDEIM_SETTINGS_NEEDS_' . strtoupper($group))); ?></span></summary>
                            <?php else : ?>
                                <div class="uim-heading"><?php echo $icon; ?><div><h3><?php echo $heading; ?></h3><p><?php echo $e(Text::_('COM_UDDEIM_SETTINGS_GROUP_' . strtoupper($group) . '_DESC')); ?></p></div></div>
                            <?php endif; ?>
                            <?php if (isset($notices[$group])) : ?>
                                <div class="uim-notice" data-uddeim-notice="<?php echo $notices[$group][0]; ?>" role="status"<?php echo $notices[$group][1] ? '' : ' hidden'; ?>>
                                    <span class="icon-warning" aria-hidden="true"></span><span><?php echo $e($notices[$group][2]); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php array_map($row, $names); ?>
                        </<?php echo $closed ? 'details' : 'div'; ?>>
                    <?php endforeach; ?>
                    <?php if ($tab === 'email') : ?>
                        <p class="uim-more">
                            <a class="btn btn-secondary" href="<?php echo $e(Route::_($this->pageUrl('mails'), false)); ?>"><span class="icon-paint-brush" aria-hidden="true"></span> <?php echo $e(Text::_('COM_UDDEIM_MAILS_OPEN')); ?></a>
                            <span class="uim-help"><?php echo $e(Text::_('COM_UDDEIM_MAILS_OPEN_DESC')); ?></span>
                        </p>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="settings_stamp" value="<?php echo $e($this->stamp); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
