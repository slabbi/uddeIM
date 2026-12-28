<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Global settings: one tab per fieldset of forms/settings.xml, rendered by Joomla's form layouts.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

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
$wa->useScript('showon')->useScript('com_uddeim.admin-settings');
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

<?php if (!$this->config->emailtrafficenabled) : ?>
    <div class="alert alert-warning" role="status"><?php echo $e(Text::sprintf('COM_UDDEIM_CONFIG_EMAIL_STOPPED', Text::_('COM_UDDEIM_SETTING_EMAILTRAFFICENABLED_LABEL'), Text::_('COM_UDDEIM_SETTING_TAB_EMAIL'))); ?></div>
<?php endif; ?>

<?php if ($this->config->pubfrontend && !$this->config->usecaptcha) : ?>
    <div class="alert alert-warning" role="status"><?php echo $e(Text::sprintf('COM_UDDEIM_CONFIG_PUBLIC_NOCAPTCHA', Text::_('COM_UDDEIM_SETTING_USECAPTCHA_LABEL'), Text::_('COM_UDDEIM_SETTING_TAB_SYSTEM'))); ?></div>
<?php endif; ?>

<?php if ($this->config->enableattachment && trim((string) $this->config->attachmentgroups) === '') : ?>
    <div class="alert alert-warning" role="status"><?php echo $e(Text::sprintf('COM_UDDEIM_CONFIG_ATTACHMENT_NOGROUPS', Text::_('COM_UDDEIM_SETTING_ATTACHMENTGROUPS_LABEL'))); ?></div>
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
    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'uddeim-settings', ['active' => 'uddeim-messages', 'recall' => true, 'breakpoint' => 768]); ?>
        <?php foreach ($this->tabs as $fieldset => $title) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-' . $fieldset, $title); ?>
            <fieldset class="options-form">
                <legend><?php echo $title; ?></legend>
                <?php echo $this->form->renderFieldset($fieldset); ?>
                <?php if ($fieldset === 'email') : ?>
                    <button type="submit" form="uddeim-testmail" class="btn btn-secondary" aria-describedby="uddeim-testmail-desc"><span class="icon-envelope" aria-hidden="true"></span> <?php echo $e(Text::_('COM_UDDEIM_CONFIG_TESTMAIL')); ?></button>
                    <p id="uddeim-testmail-desc" class="form-text mb-0"><?php echo $e(Text::sprintf('COM_UDDEIM_CONFIG_TESTMAIL_DESC', $app->getIdentity()->email)); ?></p>
                <?php endif; ?>
            </fieldset>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="settings_stamp" value="<?php echo $e($this->stamp); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<form id="uddeim-testmail" action="<?php echo Route::_('index.php?option=com_uddeim'); ?>" method="post">
    <input type="hidden" name="task" value="settings.testmail">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
