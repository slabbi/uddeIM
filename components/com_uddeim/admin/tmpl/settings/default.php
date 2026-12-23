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
$wa->useScript('form.validate');
$wa->useScript('showon');
    $wa->addInlineScript(<<<'JS'
(() => {
    const init = () => {
        const form = document.querySelector('form#adminForm');
        if (!form || !document.formvalidator) return;
        document.formvalidator.setHandler('uddeim-number', (value, field) => field.checkValidity());
        // Only conditional required controls owned by the shared renderer.
        const owned = new WeakSet();
        const sync = row => {
            if (!row.matches('[data-showon]')) return;
            row.querySelectorAll('input[required], select[required], textarea[required]').forEach(field => {
                if (row.classList.contains('hidden')) {
                    if (!field.disabled) {
                        owned.add(field);
                        field.setAttribute('disabled', 'disabled');
                    }
                } else if (owned.has(field)) {
                    field.removeAttribute('disabled');
                    owned.delete(field);
                }
            });
        };
        form.addEventListener('joomla:showon-hide', e => sync(e.target));
        form.addEventListener('joomla:showon-show', e => sync(e.target));
        form.querySelectorAll('[data-showon]').forEach(sync);
        const validator = document.formvalidator;
        validator.setHandler('uddeim-text', value => new TextEncoder().encode(value).length <= 1000 && !/[<>\u0000-\u001f\u007f]/u.test(value));
 const summary=document.createElement('section'); summary.id='uddeim-validation-summary'; summary.setAttribute('role','status'); summary.className='alert alert-danger py-2 mb-2'; summary.style.position='sticky'; summary.style.top='0'; summary.style.zIndex='5'; summary.hidden=true; form.prepend(summary);
 let attempted=false;
 const serverErrors=new Map(Object.entries(Joomla.getOptions('uddeim.validationFeedback', {})));
 const errors=()=>[...form.elements].filter(e=>e.name.startsWith('config_')&&!e.disabled&&e.getAttribute('aria-invalid')==='true');
 const refresh=()=>{
  const fields=errors(); summary.replaceChildren(); summary.hidden=!fields.length&&!serverErrors.size;
  document.querySelectorAll('[data-uddeim-errors]').forEach(t=>{delete t.dataset.uddeimErrors; t.querySelector('.uddeim-error-count')?.remove();});
  for(const field of fields){
   const label=form.querySelector('label[for="'+CSS.escape(field.id)+'"]');
   const panel=field.closest('[role=tabpanel]');
   const tab=panel&&[...document.querySelectorAll('[aria-controls]')].find(t=>t.getAttribute('aria-controls')===panel.id);
   if(tab)tab.dataset.uddeimErrors=String(Number(tab.dataset.uddeimErrors||0)+1);
   const link=document.createElement('button'); link.type='button'; link.className='btn btn-link'; const cleanLabel=label?.cloneNode(true);
   cleanLabel?.querySelectorAll('.form-control-feedback').forEach(e=>e.remove());
   const title=document.createElement('span'); title.className='fw-semibold'; title.textContent=cleanLabel?.textContent.trim()||field.name;
   const detail=document.createElement('span'); detail.className='ms-2'; detail.textContent=label?.querySelector('.form-control-feedback')?.textContent.trim()||'';
   link.className='btn btn-link d-block text-start py-0 px-1'; link.append(title,detail);
   link.addEventListener('click',()=>{if(tab)tab.click();field.focus()}); summary.append(link);
  }
  for(const [key, error] of serverErrors){
   const field=[...form.elements].find(e=>e.name==='config_'+key&&!e.disabled);
   const panel=field?.closest('[role=tabpanel]');
   const tab=panel&&[...document.querySelectorAll('[aria-controls]')].find(t=>t.getAttribute('aria-controls')===panel.id);
   if(tab)tab.dataset.uddeimErrors=String(Number(tab.dataset.uddeimErrors||0)+1);
   const link=document.createElement(field?'button':'div');
   if(field){link.type='button';link.className='btn btn-link d-block text-start py-0 px-1';link.addEventListener('click',()=>{if(tab)tab.click();field.focus()});}
   const title=document.createElement('span');title.className='fw-semibold';title.textContent=error.label;
   const detail=document.createElement('span');detail.className='ms-2';detail.textContent=error.message;
   link.append(title,detail);summary.append(link);
  }
  document.querySelectorAll('[data-uddeim-errors]').forEach(t=>{const badge=document.createElement('span');badge.className='badge bg-danger ms-1 uddeim-error-count';badge.textContent=t.dataset.uddeimErrors;t.append(badge);});
 };
 document.querySelector('#toolbar-save')?.addEventListener('click',()=>{attempted=true;serverErrors.clear();refresh()});
 form.addEventListener('joomla:showon-hide',()=>{if(attempted)refresh()});
 form.addEventListener('input',e=>{if(e.target.name?.startsWith('config_')){const removed=serverErrors.delete(e.target.name.slice(7));if(attempted&&!e.target.disabled)validator.validate(e.target);if(attempted||removed)refresh()}});

        // Restore only representable values into controls, never into the stored config.
        for (const [key, value] of Object.entries(Joomla.getOptions('uddeim.validationDraft', {}))) {
            const controls = [...form.elements].filter(e => e.name === 'config_' + key);
            const radio = controls.find(e => e.type === 'radio' && e.value === value);
            if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change', {bubbles:true})); }
            else if (controls.length === 1) {
                const field = controls[0];
                if (field.type === 'text' || field.type === 'number' || (field.tagName === 'SELECT' && [...field.options].some(o => o.value === value))) {
                    field.value = value;
                    field.dispatchEvent(new Event('change', {bubbles:true}));
                }
            }
        }
        refresh();
        const toolbar = document.querySelector('#toolbar-save');
        if (toolbar) toolbar.addEventListener('click', () => {
            const field = form.querySelector('[aria-invalid="true"]');
            if (!field) return;
            const panel = field.closest('[role="tabpanel"]');
            if (panel && panel.id && !field.getClientRects().length) {
                const tab = [...document.querySelectorAll('[aria-controls]')].find(el => el.getAttribute('aria-controls') === panel.id);
                if (tab) tab.click();
            }
            field.focus({preventScroll:true});
            summary.scrollIntoView({block:'nearest'});
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
JS, [], [], ['form.validate']);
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

<?php if ($this->config->enableattachment && trim((string) $this->config->attachmentgroups) === '') : ?>
    <div class="alert alert-warning" role="status"><?php echo $e(Text::sprintf('COM_UDDEIM_CONFIG_ATTACHMENT_NOGROUPS', Text::_('COM_UDDEIM_SETTING_ATTACHMENTGROUPS_LABEL'))); ?></div>
<?php endif; ?>

<?php if ($this->config->enableattachment && trim((string) $this->config->allowedextensions) === '') : ?>
    <div class="alert alert-info" role="status"><?php echo $e(Text::sprintf('COM_UDDEIM_CONFIG_ATTACHMENT_ALLTYPES', Text::_('COM_UDDEIM_SETTING_ALLOWEDEXTENSIONS_LABEL'))); ?></div>
<?php endif; ?>

<?php if (!$this->validDatabase) : ?>
    <div class="alert alert-danger" role="alert"><?php echo _UDDEADM_UPDATEYOURDB; ?></div>
<?php endif; ?>

<?php if ($this->outdatedPlugins) : ?>
    <div class="alert alert-warning" role="status">
        <p class="mb-1"><?php echo _UDDEADM_VERSIONCHECK_INFO; ?></p>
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
        <a class="btn btn-primary" href="<?php echo Route::_($this->pageUrl('maintenance&layout=check')); ?>"><?php echo $e(Text::_('COM_UDDEIM_UNICODE_CONVERT')); ?></a>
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

<?php if ($this->heldMessages !== null || $this->spamReports !== null) : ?>
    <p>
        <?php if ($this->heldMessages !== null) : ?>
            <a class="btn btn-sm btn-<?php echo $this->heldMessages ? 'primary' : 'secondary'; ?> me-2 mb-2" href="<?php echo Route::_($this->pageUrl('mcp')); ?>"><?php echo rtrim(_UDDEADM_MCP_STAT, ': '); ?> <span class="badge bg-light text-dark ms-1"><?php echo $this->heldMessages; ?></span></a>
        <?php endif; ?>
        <?php if ($this->spamReports !== null) : ?>
            <a class="btn btn-sm btn-<?php echo $this->spamReports ? 'primary' : 'secondary'; ?> mb-2" href="<?php echo Route::_($this->pageUrl('spamcontrol')); ?>"><?php echo rtrim(_UDDEADM_SPAMCONTROL_STAT, ': '); ?> <span class="badge bg-light text-dark ms-1"><?php echo $this->spamReports; ?></span></a>
        <?php endif; ?>
    </p>
<?php endif; ?>

<form action="<?php echo Route::_('index.php?option=com_uddeim&view=settings'); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'uddeim-settings', ['active' => 'uddeim-messages', 'recall' => true, 'breakpoint' => 768]); ?>
        <?php foreach ($this->tabs as $fieldset => $title) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-' . $fieldset, $title); ?>
            <fieldset class="options-form">
                <legend><?php echo $title; ?></legend>
                <?php echo $this->form->renderFieldset($fieldset); ?>
            </fieldset>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="settings_stamp" value="<?php echo $e($this->stamp); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
