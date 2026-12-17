<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Global settings layout, moved unchanged from uddeIMshowSettings() in admin.uddeim.php.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Settings\HtmlView $this */
$option = 'com_uddeim';
$task = 'settings';
$uddeimversion = $this->versionstring;
$config = $this->config;
$storedContext = $this->storedContext;

// Separate archive decision after archiving was switched off (handled by the legacy POST task=settings).
if ($storedContext->allowarchive===0 && Factory::getApplication()->getSession()->get('com_uddeim.archive_decision')) {
    echo '<form method="post" action="'.htmlspecialchars(uddeIMredirectIndex(),ENT_QUOTES,'UTF-8').'" class="alert alert-warning"><p>'.Text::_('COM_UDDEIM_CONFIG_ARCHIVE_CHOICE').'</p><input type="hidden" name="option" value="com_uddeim"><input type="hidden" name="task" value="settings">'.\Joomla\CMS\HTML\HTMLHelper::_('form.token').'<button type="submit" name="archive_decision" value="leave" class="btn btn-secondary me-2">'.Text::_('COM_UDDEIM_CONFIG_ARCHIVE_LEAVE').'</button><button type="submit" name="archive_decision" value="inbox" class="btn btn-outline-primary">'.Text::_('COM_UDDEIM_CONFIG_ARCHIVE_INBOX').'</button></form>';
}

    $app = Factory::getApplication();
    $entry = $app->getUserState('com_uddeim.edit.settings.data', null);
    $app->setUserState('com_uddeim.edit.settings.data', null);
    $stamp = (new DatabaseConfigReader(uddeIMgetDatabase(), $storedContext))->formStamp($storedContext, (string)$app->get('secret'));
    $feedback = [];
    if ($entry !== null && hash_equals($stamp, $entry['stamp'])) {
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
            if (!row.matches('tr[data-showon]')) return;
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
        form.querySelectorAll('tr[data-showon]').forEach(sync);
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


    $database = uddeIMgetDatabase();
    require_once JPATH_ADMINISTRATOR.'/components/com_uddeim/UnicodeSchemaMigration.php';
    $unicodeCount = null;
    try { $unicodeCount = count(UddeimUnicodeSchemaMigration::inspect($database)); }
    catch (\Throwable $e) { /* Keep settings accessible; no database details. */ }
    $unicodeStatus = $unicodeCount === null ? 'COM_UDDEIM_UNICODE_REVIEW' : ($unicodeCount ? 'COM_UDDEIM_UNICODE_PENDING' : 'COM_UDDEIM_UNICODE_READY');

	// Check for Attachment plugin
	$plugin_attachment = 0;
	if (uddeIMcheckVersionPlugin('attachment'))
		$plugin_attachment = 1;

	// Check for RSS plugin
	$plugin_rss = 0;
	if (uddeIMcheckVersionPlugin('rss'))
		$plugin_rss = 1;

	// Check for Public Frontend plugin
	$plugin_public = 0;
	if (uddeIMcheckVersionPlugin('pfrontend'))
		$plugin_public = 1;

	// Check for Spamcontrol plugin
	$plugin_spamcontrol = 0;
	if (uddeIMcheckVersionPlugin('spamcontrol'))
		$plugin_spamcontrol = 1;

	// Check for Message Center plugin
	$plugin_mcp = 0;
	if (uddeIMcheckVersionPlugin('mcp'))
		$plugin_mcp = 1;

	// Check for Postbox plugin
	$plugin_postbox = 0;
	if (uddeIMcheckVersionPlugin('postbox'))
		$plugin_postbox = 1;

	$is_cbe2 = uddeIMcheckCBE2();
	$is_cbe  = uddeIMcheckCBE();
	$is_aup  = uddeIMcheckAUP();
    $is_cb   = uddeIMcheckCB();
    $is_fb   = uddeIMcheckFB();
    $is_ag   = uddeIMcheckAG();
	$is_ku	 = uddeIMcheckKU();
	$is_nb	 = uddeIMcheckNB();
	$is_js	 = uddeIMcheckJS();
	$is_cm	 = uddeIMcheckCM();
	
	if(!$config->emn_body_nomessage)
		$config->emn_body_nomessage=_UDDEIM_EMN_BODY_NOMESSAGE;
	
	if(!$config->emn_body_withmessage)
		$config->emn_body_withmessage=_UDDEIM_EMN_BODY_WITHMESSAGE;
	
	if(!$config->emn_forgetmenot)
		$config->emn_forgetmenot=_UDDEIM_EMN_FORGETMENOT;
	
	if(!$config->export_format)
		$config->export_format=_UDDEIM_EXPORT_FORMAT;
	
	$oldsetting_allowarchive = $config->allowarchive;
	$oldsetting_longwaitingemail = $config->longwaitingemail;

?>

  <form action="<?php echo uddeIMredirectIndex(); ?>" method="POST" name="adminForm" id="adminForm" class="form-validate">
  <input type="hidden" name="oldsetting_allowarchive" value="<?php echo $oldsetting_allowarchive; ?>" />
  <input type="hidden" name="oldsetting_longwaitingemail" value="<?php echo $oldsetting_longwaitingemail; ?>" />
  <input type="hidden" name="config_quotedivider" value="<?php echo $config->quotedivider; ?>" />
  <input type="hidden" name="config_forgetmenotstart" value="<?php echo $config->forgetmenotstart; ?>" />

  <div align="center">
  <table cellpadding="4" cellspacing="0" border="0" width="100%">
  <tr>
    <td class="sectionname" align="left">
      <h3><?php echo _UDDEADM_SETTINGS; ?></h3>
    </td>
    <td align="left" width="50%">
    <?php
        if (!$config->emailtrafficenabled) {
		echo "<span class='alert bg-warning' style='color: red; padding: 3px 8px'>"._UDDEADM_EMAILSTOPPED."</span>";
		}
    ?>
    </td>
    <td align="right" width="10%">
            <img align="middle" style="display: inline; border:1px solid lightgray;" src="<?php echo uddeIMgetPath('live_site')."/components/com_uddeim/templates/images/uddeim_logo.png"; ?>" width="150" height="75" />
    </td></tr>
    <tr>
    <td width="100%" colspan="3">
            <?php
        echo '<p>'.Text::_('COM_UDDEIM_CONFIG_STORAGE_DATABASE').'</p>';
        if ($unicodeCount > 0) {
            echo '<div class="border rounded p-3 mb-3 text-start" role="status">';
            echo '<p class="fw-bold mb-2">'.htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_NOTICE'), ENT_QUOTES, 'UTF-8').'</p>';
            foreach (['COM_UDDEIM_UNICODE_PENDING', 'COM_UDDEIM_UNICODE_EFFECT', 'COM_UDDEIM_UNICODE_ONLINE'] as $unicodeText) {
                echo '<p class="mb-2">'.htmlspecialchars(Text::_($unicodeText), ENT_QUOTES, 'UTF-8').'</p>';
            }
            echo '<p class="small mb-2">'.htmlspecialchars(Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $unicodeCount), ENT_QUOTES, 'UTF-8').'</p>';
            echo '<div class="d-flex justify-content-end"><a class="btn btn-primary text-decoration-none" href="'.htmlspecialchars(uddeIMredirectIndex().'?option=com_uddeim&task=unicodemaintenance', ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_CONVERT'), ENT_QUOTES, 'UTF-8').'</a></div></div>';
        } elseif ($unicodeCount === null) {
            echo '<p class="alert alert-warning">'.htmlspecialchars(Text::_($unicodeStatus), ENT_QUOTES, 'UTF-8').'</p>';
        }

		$ret = uddeIMcheckForValidDB($option, $task, $uddeimversion, $config);
		if (!$ret)
			echo "<p><b><span style='color: red;'>"._UDDEADM_UPDATEYOURDB."</span></b></p>";

	?>
    </td></tr>
    <tr>
    <td>
    <?php
			$plugin_error = 0;
			if (uddeIMcheckPlugin('poxtbox'))
				if (!uddeIMcheckVersionPlugin('postbox'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('mcp'))
				if (!uddeIMcheckVersionPlugin('mcp'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('spamcontrol'))
				if (!uddeIMcheckVersionPlugin('spamcontrol'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('rss'))
				if (!uddeIMcheckVersionPlugin('rss'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('pfrontend'))
				if (!uddeIMcheckVersionPlugin('pfrontend'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('attachment'))
				if (!uddeIMcheckVersionPlugin('attachment'))
					$plugin_error = 1;

			if ($plugin_error) {
                echo "<span style='padding: 12px'>"._UDDEADM_VERSIONCHECK_INFO."</span>";
                echo "</td><td>";
                if (!uddeIMcheckVersionPlugin('postbox'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_PB."</span><br />";
				if (!uddeIMcheckVersionPlugin('mcp'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_MCP."</span><br />";
				if (!uddeIMcheckVersionPlugin('spamcontrol'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_ASC."</span><br />";
				if (!uddeIMcheckVersionPlugin('rss'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_RSS."</span><br />";
				if (!uddeIMcheckVersionPlugin('pfrontend'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_PF."</span><br />";
				if (!uddeIMcheckVersionPlugin('attachment'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_A."</span><br />";
            }
        ?>
	</td></tr>
    <tr>
    <td colspan="3">                                            
        <span class="alert alert-info" style="display:<?php echo (uddeIMgetItemidComponent('com_uddeim',$config) ? 'none' : 'block'); ?>"><?php echo _UDDEIM_MENUINFO; ?></span>
    </td></tr>
    <tr>
    <td colspan="3">
        <?php
            if ( $plugin_spamcontrol || $plugin_mcp )
				echo "<span style='padding: 12px'>"._UDDEADM_INFORMATION."</span>";

			if ($plugin_mcp) {
				$sql  = "SELECT count(id) FROM `#__uddeim` WHERE `delayed`!=0";
				$database->setQuery($sql);
				$temp = (int)$database->loadResult();
				echo "<a class='btn btn".($temp ? '-' : '-outline-')."info' href='".uddeIMredirectIndex()."?option=com_uddeim&view=mcp'>"._UDDEADM_MCP_STAT."&ensp;<b class='badge bg-danger'>&ensp;".$temp."&ensp;</b></a> ";
			}

			if ($plugin_spamcontrol) {
				$sql  = "SELECT count(a.id) FROM `#__uddeim_spam` AS a LEFT JOIN `#__uddeim` AS b ON a.mid = b.id";
				$database->setQuery($sql);
				$temp = (int)$database->loadResult();
				echo "<a class='btn btn".($temp ? '-' : '-outline-')."danger' style='margin:8px 0' href='".uddeIMredirectIndex()."?option=com_uddeim&task=spamcontrol'>"._UDDEADM_SPAMCONTROL_STAT."&ensp;<b class='badge bg-info'>&ensp;".$temp."&ensp;</b></a>";
			}
        ?>
    </td></tr>
    </table>
  </div><br />

<?php	
	$adminstyle = ' style="border-top:1px solid lightgray; padding-top:1em"';


	// ==================MESSAGES======================================================================================

	echo HTMLHelper::_('uitab.startTabSet', 'uddeim-settings', ['active' => 'uddeim-messages', 'recall' => true, 'breakpoint' => 768]);
	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-messages', _UDDEADM_MESSAGES);

?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php
                require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/ConfigForm.php';
                $labels = ['maxlength' => [_UDDEADM_MAXLENGTH_HEAD, _UDDEADM_MAXLENGTH_EXP], 'allowemoji' => [Text::_('COM_UDDEIM_EMOJI_ENABLE'), Text::_('COM_UDDEIM_EMOJI_ENABLE_DESC')]];
                $labels += ['allowsmile' => [_UDDEADM_ALLOWSMILE_HEAD, _UDDEADM_ALLOWSMILE_EXP], 'animated' => [_UDDEADM_ANIMATED_HEAD, _UDDEADM_ANIMATED_EXP], 'animatedex' => [_UDDEADM_ANIMATEDEX_HEAD, _UDDEADM_ANIMATEDEX_EXP]];
                $labels['longwaitingdays'] = [_UDDEADM_LONGWAITINGDAYS_HEAD, _UDDEADM_LONGWAITINGDAYS_EXP];
                $labels['showtitle'] = [_UDDEADM_SHOWTITLE_HEAD, _UDDEADM_SHOWTITLE_EXP];
                $labels['showsettingslink'] = [_UDDEADM_SHOWSETTINGSLINK_HEAD, _UDDEADM_SHOWSETTINGSLINK_EXP];
                $labels['replytext'] = [_UDDEADM_REPLYTEXT_HEAD, _UDDEADM_REPLYTEXT_EXP];
                $labels['replytruncate'] = [_UDDEADM_TRUNCATE_HEAD, _UDDEADM_TRUNCATE_EXP];
                $labels['showtextcounter'] = [_UDDEADM_SHOWTEXTCOUNTER_HEAD, _UDDEADM_SHOWTEXTCOUNTER_EXP];
                $labels['trashoriginal'] = [_UDDEADM_TRASHORIGINAL_HEAD, _UDDEADM_TRASHORIGINAL_EXP];
                $labels['trashoriginalsent'] = [_UDDEADM_TRASHORIGINALSENT_HEAD, _UDDEADM_TRASHORIGINALSENT_EXP];
                $labels['allowcopytome'] = [_UDDEADM_COPYTOME_HEAD, _UDDEADM_COPYTOME_EXP];
                $labels['allowforwards'] = [_UDDEADM_ALLOWFORWARDS_HEAD, _UDDEADM_ALLOWFORWARDS_EXP];
                $labels['addccline'] = [_UDDEADM_CC_HEAD, _UDDEADM_CC_EXP];
                $labels['allowbb'] = [_UDDEADM_ALLOWBB_HEAD, _UDDEADM_ALLOWBB_EXP];
                $labels['realnames'] = [_UDDEADM_NAMESTEXT, _UDDEADM_NAMESDESC];
                $labels['separator'] = [_UDDEADM_SEPARATOR_HEAD, _UDDEADM_SEPARATOR_EXP];
                $labels['allowmultiplerecipients'] = [_UDDEADM_ALLOWMULTIPLERECIPIENTS_HEAD, _UDDEADM_ALLOWMULTIPLERECIPIENTS_EXP];
                $labels['maxrecipients'] = [_UDDEADM_MAXRECIPIENTS_HEAD, _UDDEADM_MAXRECIPIENTS_EXP];
                $labels['allowmultipleuser'] = [_UDDEADM_ALLOWMULTIPLEUSER_HEAD, _UDDEADM_ALLOWMULTIPLEUSER_EXP];
                $labels['enablelists'] = [_UDDEADM_ENABLELISTS_HEAD, _UDDEADM_ENABLELISTS_EXP];
                $labels['maxonlists'] = [_UDDEADM_MAXONLISTS_HEAD, _UDDEADM_MAXONLISTS_EXP];
                $labels['restrictcon'] = [_UDDEADM_RESTRICTCON_HEAD, _UDDEADM_RESTRICTCON_EXP];
                $labels['restrictrem'] = [_UDDEADM_RESTRICTREM_HEAD, _UDDEADM_RESTRICTREM_EXP];
                $labels['showmenuicons'] = [_UDDEADM_SHOWMENUICONS1_HEAD, _UDDEADM_SHOWMENUICONS1_EXP];
                $labels['enablefilter'] = [_UDDEADM_FILTER_HEAD, _UDDEADM_FILTER_EXP];
                $labels['showmenucount'] = [_UDDEADM_SHOWMENUCOUNT_HEAD, _UDDEADM_SHOWMENUCOUNT_EXP];
                $labels['actionicons'] = [_UDDEADM_SHOWACTIONICONS_HEAD, _UDDEADM_SHOWACTIONICONS_EXP];
                $labels['bottomlineicons'] = [_UDDEADM_SHOWBOTTOMICONS_HEAD, _UDDEADM_SHOWBOTTOMICONS_EXP];
                $labels['showabout'] = [_UDDEADM_SHOWABOUT_HEAD, _UDDEADM_SHOWABOUT_EXP];
                $labels['showhelp'] = [_UDDEADM_SHOWHELP_HEAD, _UDDEADM_SHOWHELP_EXP];
                $labels['allowflagged'] = [_UDDEADM_ALLOWFLAGGED_HEAD, _UDDEADM_ALLOWFLAGGED_EXP];
                $labels['enablereply'] = [_UDDEADM_PMNAV_HEAD, _UDDEADM_PMNAV_EXP];
                $labels['enablesort'] = [_UDDEADM_ENABLESORT_HEAD, _UDDEADM_ENABLESORT_EXP];
                $labels['perpage'] = [_UDDEADM_PERPAGE_HEAD, _UDDEADM_PERPAGE_EXP];
                $labels['firstwordsinbox'] = [_UDDEADM_FIRSTWORDSINBOX_HEAD, _UDDEADM_FIRSTWORDSINBOX_EXP];
                $labels['width'] = [_UDDEADM_WIDTH_HEAD, _UDDEADM_WIDTH_EXP];
                $labels['useautocomplete'] = [_UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP];
                $labels['searchinstring'] = [_UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP];
                $labels['modeshowallusers'] = [_UDDEADM_MODESHOWALLUSERS_HEAD, _UDDEADM_MODESHOWALLUSERS_EXP];
                $labels['restrictallusers'] = [_UDDEADM_RESTRALLUSERS_HEAD, _UDDEADM_RESTRALLUSERS_EXP];
                $labels['hideallusers'] = [_UDDEADM_HIDEALLUSERS_HEAD, _UDDEADM_HIDEALLUSERS_EXP];
                $labels['templatedir'] = [_UDDEADM_TEMPLATEDIR_HEAD, _UDDEADM_TEMPLATEDIR_EXP];
                $templateNames = DatabaseConfigWriter::policy()['templatedir']['values'];
                $labels['cols'] = [Text::_('COM_UDDEIM_CONFIG_COLS'), ''];
                $labels['rows'] = [Text::_('COM_UDDEIM_CONFIG_ROWS'), ''];
                $labels['showonline'] = [_UDDEADM_SHOWONLINE_HEAD, _UDDEADM_SHOWONLINE_EXP];
                $labels['allowpopup'] = [_UDDEADM_POPUP_HEAD, _UDDEADM_POPUP_EXP];
                $labels['popupdefault'] = [_UDDEADM_POPUPDEFAULT_HEAD, _UDDEADM_POPUPDEFAULT_EXP];
                $labels['inboxlimit'] = [_UDDEADM_INBOXLIMIT_HEAD, _UDDEADM_INBOXLIMIT_EXP];
                $labels['showinboxlimit'] = [_UDDEADM_SHOWINBOXLIMIT_HEAD, _UDDEADM_SHOWINBOXLIMIT_EXP];
                $labels['allowemailnotify'] = [_UDDEADM_ALLOWEMAILNOTIFY_HEAD, _UDDEADM_ALLOWEMAILNOTIFY_EXP];
                $labels['notifydefault'] = [_UDDEADM_NOTIFYDEFAULT_HEAD, _UDDEADM_NOTIFYDEFAULT_EXP];
                $labels['emailwithmessage'] = [_UDDEADM_EMAILWITHMESSAGE_HEAD, _UDDEADM_EMAILWITHMESSAGE_EXP];
                $labels['ReadMessagesLifespan'] = [_UDDEADM_DELETEREADAFTER_HEAD, _UDDEADM_DELETEREADAFTER_EXP];
                $labels['ReadMessagesLifespanNote'] = [_UDDEADM_DELETEREADAFTERNOTE_HEAD, _UDDEADM_DELETEREADAFTERNOTE_EXP];
                $labels['UnreadMessagesLifespan'] = [_UDDEADM_DELETEUNREADAFTER_HEAD, _UDDEADM_DELETEUNREADAFTER_EXP];
                $labels['UnreadMessagesLifespanNote'] = [_UDDEADM_DELETEUNREADAFTERNOTE_HEAD, _UDDEADM_DELETEUNREADAFTERNOTE_EXP];
                $labels['SentMessagesLifespan'] = [_UDDEADM_DELETESENTAFTER_HEAD, _UDDEADM_DELETESENTAFTER_EXP];
                $labels['SentMessagesLifespanNote'] = [_UDDEADM_DELETESENTAFTERNOTE_HEAD, _UDDEADM_DELETESENTAFTERNOTE_EXP];
                $labels['TrashLifespan'] = [_UDDEADM_DELETETRASHAFTER_HEAD, _UDDEADM_DELETETRASHAFTER_EXP];
                $labels['TrashLifespanNote'] = [_UDDEADM_DELETETRASHAFTERNOTE_HEAD, _UDDEADM_DELETETRASHAFTERNOTE_EXP];
                $labels['autocompleter'] = [_UDDEADM_AUTOCOMPLETER_HEAD, _UDDEADM_AUTOCOMPLETER_EXP];
                $labels['autocompletestart'] = [_UDDEADM_AUTOCOMPLETESTART_HEAD, _UDDEADM_AUTOCOMPLETESTART_EXP];
                $labels['autoresponder'] = [_UDDEADM_AUTORESPONDER_HEAD, _UDDEADM_AUTORESPONDER_EXP];
                $labels['autoforward'] = [_UDDEADM_AUTOFORWARD_HEAD, _UDDEADM_AUTOFORWARD_EXP];
                $labels['emn_sendername'] = [_UDDEADM_EMN_SENDERNAME_HEAD, _UDDEADM_EMN_SENDERNAME_EXP];
                $labels['encodeheader'] = [_UDDEADM_ENCODEHEADER_HEAD, _UDDEADM_ENCODEHEADER_EXP];
                $labels['dontsefmsglink'] = [_UDDEADM_DONTSEFMSGLINK_HEAD, _UDDEADM_DONTSEFMSGLINK_EXP];
                $labels['waitdays'] = [_UDDEADM_WAITDAYS_HEAD, _UDDEADM_WAITDAYS_EXP];
                $labels['datumsformat'] = [_UDDEADM_DATEFORMAT_HEAD, _UDDEADM_DATEFORMAT_EXP];
                $labels['ldatumsformat'] = [_UDDEADM_LDATEFORMAT_HEAD, _UDDEADM_LDATEFORMAT_EXP];
                $temp = _UDDEADM_EMN_SENDERMAIL_EXP;
				if ($config->mailsystem==1) {	// mosMail
						$temp .= _UDDEADM_EMN_SENDERMAIL_WARNING;
				}
                $labels['emn_sendermail'] = [_UDDEADM_EMN_SENDERMAIL_HEAD, $temp];
                $labels['maxarchive'] = [_UDDEADM_MAXARCHIVE_HEAD, _UDDEADM_MAXARCHIVE_EXP];
                $labels['sysm_username'] = [_UDDEADM_SYSM_USERNAME_HEAD, _UDDEADM_SYSM_USERNAME_EXP];
                $labels['connex_listbox'] = [_UDDEADM_CONLISTBOX, _UDDEADM_CONLISTBOXDESC];
                $labels['avatarw'] = [Text::_('COM_UDDEIM_CONFIG_AVATAR_WIDTH'), ''];
                $labels['avatarh'] = [Text::_('COM_UDDEIM_CONFIG_AVATAR_HEIGHT'), ''];
                $labels['postboxfull'] = [_UDDEADM_POSTBOXFULL_HEAD, _UDDEADM_POSTBOXFULL_EXP];
                $labels['postboxavatars'] = [_UDDEADM_POSTBOXAVATARS_HEAD, _UDDEADM_POSTBOXAVATARS_EXP];
                $labels['showlistattachment'] = [_UDDEADM_SHOWLISTATTACHMENT_HEAD, _UDDEADM_SHOWLISTATTACHMENT_EXP];
                $labels['maxsizeattachment'] = [_UDDEADM_MAXSIZEATTACHMENT_HEAD, _UDDEADM_MAXSIZEATTACHMENT_EXP];
                $labels['rsslimit'] = [_UDDEADM_RSSLIMIT_HEAD, _UDDEADM_RSSLIMIT_EXP];
                $labels['showigoogle'] = [_UDDEADM_SHOWIGOOGLE_HEAD, _UDDEADM_SHOWIGOOGLE_EXP];
                $labels['languagecharset'] = [_UDDEADM_LANGUAGECHARSET_HEAD, _UDDEADM_LANGUAGECHARSET_EXP];
                $labels['stime'] = [_UDDEADM_STIME_HEAD, _UDDEADM_STIME_EXP];
                $labels['gravatard'] = [_UDDEADM_GRAVATARD_HEAD, _UDDEADM_GRAVATARD_EXP];
                $labels['gravatarr'] = [_UDDEADM_GRAVATARR_HEAD, _UDDEADM_GRAVATARR_EXP];
                $labels['badwords'] = [_UDDEADM_BADWORDS_HEAD, _UDDEADM_BADWORDS_EXP];
                $labels['showgroups'] = [_UDDEADM_SHOWGROUPS_HEAD, _UDDEADM_SHOWGROUPS_EXP];
                $labels['allowsysgm'] = [_UDDEADM_ALLOWTOALL2_HEAD, _UDDEADM_ALLOWTOALL2_EXP];
                $labels['blockalert'] = [_UDDEADM_BLOCKALERT_HEAD, _UDDEADM_BLOCKALERT_EXP];
                $labels['blocksystem'] = [_UDDEADM_BLOCKSYSTEM_HEAD, _UDDEADM_BLOCKSYSTEM_EXP];
                $labels['checkbanned'] = [_UDDEADM_CBBANNED_HEAD, _UDDEADM_CBBANNED_EXP];
                $labels['timedelay'] = [_UDDEADM_TIMEDELAY_HEAD, _UDDEADM_TIMEDELAY_EXP];
                $labels['useitemid'] = [_UDDEADM_USEITEMID_HEAD, _UDDEADM_USEITEMID_EXP];
                $labels['timezone'] = [_UDDEADM_TIMEZONE_HEAD, _UDDEADM_TIMEZONE_EXP];
                $labels['trashrestriction'] = [_UDDEADM_NOTRASHACCESS_HEAD, _UDDEADM_NOTRASHACCESS_EXP];
                $labels['pubemail'] = [_UDDEADM_PUBEMAIL_HEAD, _UDDEADM_PUBEMAIL_EXP];
                $labels['pubfrontenddefault'] = [_UDDEADM_PUBFRONTENDDEF_HEAD, _UDDEADM_PUBFRONTENDDEF_EXP];
                $labels['pubhideallusers'] = [_UDDEADM_PUBHIDEALLUSERS_HEAD, _UDDEADM_PUBHIDEALLUSERS_EXP];
                $labels['pubmodeshowallusers'] = [_UDDEADM_PUBMODESHOWALLUSERS_HEAD, _UDDEADM_PUBMODESHOWALLUSERS_EXP];
                $labels['pubrealnames'] = [_UDDEADM_PUBNAMESTEXT, _UDDEADM_PUBNAMESDESC];
                $labels['pubreplies'] = [_UDDEADM_PUBREPLYS_HEAD, _UDDEADM_PUBREPLYS_EXP];
                $labels['pubsearchinstring'] = [_UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP];
                $labels['pubuseautocomplete'] = [_UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP];
                $labels['emailtrafficenabled'] = [_UDDEADM_STOPALLEMAIL_HEAD, _UDDEADM_STOPALLEMAIL_EXP];
                $labels['charset'] = [_UDDEADM_CHARSET_HEAD, _UDDEADM_CHARSET_EXP];
                $labels['mailcharset'] = [_UDDEADM_MAILCHARSET_HEAD, _UDDEADM_MAILCHARSET_EXP];
                $labels['overwriteitemid'] = [_UDDEADM_OVERWRITEITEMID_HEAD, _UDDEADM_OVERWRITEITEMID_EXP];
                $labels['adminignitiononly'] = [_UDDEADM_ADMINIGNITIONONLY_HEAD, _UDDEADM_ADMINIGNITIONONLY_EXP];
                $labels['fileadminignitiononly'] = [_UDDEADM_FILEADMINIGNITIONONLY_HEAD, _UDDEADM_FILEADMINIGNITIONONLY_EXP];
                $labels['allowurltext'] = [_UDDEADM_ALLOWURLTEXT_HEAD, _UDDEADM_ALLOWURLTEXT_EXP];
                $labels['maxattachments'] = [_UDDEADM_MAXATTACHMENTS_HEAD, _UDDEADM_MAXATTACHMENTS_EXP.uddeIMnoPremium(!$plugin_attachment)];
                $labels['usecaptcha'] = [_UDDEADM_USECAPTCHA_HEAD, _UDDEADM_USECAPTCHA_EXP];
                $labels['captchatype'] = [_UDDEADM_CAPTCHATYPE_HEAD, _UDDEADM_CAPTCHATYPE_EXP];
                $labels['captchalen'] = [_UDDEADM_CAPTCHALEN_HEAD, _UDDEADM_CAPTCHALEN_EXP];
                $labels['hideusers'] = [_UDDEADM_HIDEUSERS_HEAD, _UDDEADM_HIDEUSERS_EXP];
                $labels['pubhideusers'] = [_UDDEADM_PUBHIDEUSERS_HEAD, _UDDEADM_PUBHIDEUSERS_EXP];
                $labels['allowedextensions'] = [_UDDEADM_ALLOWEDEXTENSIONS_HEAD, _UDDEADM_ALLOWEDEXTENSIONS_EXP];
                $labels['unblockCBconnections'] = [_UDDEADM_UNBLOCKCB_HEAD, _UDDEADM_UNBLOCKCB_EXP];
                $labels['unprotectdownloads'] = [_UDDEADM_UNPROTECTATTACHMENT_HEAD, _UDDEADM_UNPROTECTATTACHMENT_EXP];
                $labels['csrfprotection'] = [_UDDEADM_CSRFPROTECTION_HEAD, _UDDEADM_CSRFPROTECTION_EXP];
                $labels['recaptchapub'] = [_UDDEADM_RECAPTCHAPUB_HEAD, _UDDEADM_RECAPTCHAPUB_EXP];
                $labels['recaptchaprv'] = [_UDDEADM_RECAPTCHAPRV_HEAD, _UDDEADM_RECAPTCHAPRV_EXP];
                $labels['cryptmode'] = [_UDDEADM_USEENCRYPTION, _UDDEADM_USEENCRYPTIONDESC];
                $labels['mailsystem'] = [_UDDEADM_MAILSYSTEM_HEAD, _UDDEADM_MAILSYSTEM_EXP];
                $labels['groupsadmin'] = [_UDDEADM_GROUPSADMIN_HEAD, _UDDEADM_GROUPSADMIN_EXP];
                $labels['groupsspecial'] = [_UDDEADM_GROUPSSPECIAL_HEAD, _UDDEADM_GROUPSSPECIAL_EXP];
                $labels['allowarchive'] = [_UDDEADM_ALLOWARCHIVE_HEAD, _UDDEADM_ALLOWARCHIVE_EXP];
                $labels['enabledownload'] = [_UDDEADM_ENABLEDOWNLOAD_HEAD, _UDDEADM_ENABLEDOWNLOAD_EXP];
                $labels['longwaitingemail'] = [_UDDEADM_LONGWAITINGEMAIL_HEAD, _UDDEADM_LONGWAITINGEMAIL_EXP];
                $labels['CBgallery'] = [_UDDEADM_CBGALLERY_HEAD, _UDDEADM_CBGALLERY_EXP];
                $labels['connexallowmultipleuser'] = [_UDDEADM_CBALLOWMULTIPLEUSER_HEAD, _UDDEADM_CBALLOWMULTIPLEUSER_EXP];
                $labels['getpiclink'] = [_UDDEADM_THUMBLISTS_HEAD, _UDDEADM_THUMBLISTS_EXP];
                $labels['gravatar'] = [_UDDEADM_GRAVATAR_HEAD, _UDDEADM_GRAVATAR_EXP];
                $labels['showconnex'] = [_UDDEADM_SHOWCONNEX_HEAD, _UDDEADM_SHOWCONNEX_EXP];
                $labels['enableattachment'] = [_UDDEADM_ENABLEATTACHMENT_HEAD, _UDDEADM_ENABLEATTACHMENT_EXP.uddeIMnoPremium(!$plugin_attachment)];
                $labels['enablepostbox'] = [_UDDEADM_POSTBOX_HEAD, _UDDEADM_POSTBOX_EXP.uddeIMnoPremium(!$plugin_postbox)];
                $labels['reportspam'] = [_UDDEADM_REPORTSPAM_HEAD, _UDDEADM_REPORTSPAM_EXP.uddeIMnoPremium(!$plugin_spamcontrol)];
                $labels['modnewusers'] = [_UDDEADM_MODNEWUSERS_HEAD, _UDDEADM_MODNEWUSERS_EXP.uddeIMnoPremium(!$plugin_mcp)];
                $labels['modpubusers'] = [_UDDEADM_MODPUBUSERS_HEAD, _UDDEADM_MODNEWUSERS_EXP];
                $labels['pubfrontend'] = [_UDDEADM_PUBFRONTEND_HEAD, _UDDEADM_PUBFRONTEND_EXP];
                $labels['enablerss'] = [_UDDEADM_ENABLERSS_HEAD, _UDDEADM_ENABLERSS_EXP.uddeIMnoPremium(!$plugin_rss)];
                $settingsForm = UddeimConfigForm::create($config, $labels, ['cryptmode' => ['4'=>_UDDEADM_CRYPT4, '3'=>_UDDEADM_CRYPT3, '2'=>_UDDEADM_CRYPT2, '1'=>_UDDEADM_CRYPT1, '0'=>_UDDEADM_CRYPT0], 'mailsystem' => ['1'=>_UDDEADM_MAILSYSTEM_MOSMAIL, '0'=>_UDDEADM_MAILSYSTEM_PHPMAIL, '4'=>'php mail - force \r\n [header]'], 'captchatype' => ['0'=>_UDDEADM_CAPTCHA_INTERNAL, '1'=>_UDDEADM_CAPTCHA_NUM, '2'=>_UDDEADM_CAPTCHA_RECAPTCHA2], 'usecaptcha' => ['4'=>_UDDEADM_CAPTCHAF4, '3'=>_UDDEADM_CAPTCHAF3, '2'=>_UDDEADM_CAPTCHAF2, '1'=>_UDDEADM_CAPTCHAF1, '0'=>_UDDEADM_CAPTCHAF0], 'fileadminignitiononly' => ['1' => _UDDEADM_FILEADMINIGNITIONONLY_YES, '0' => _UDDEADM_FILEADMINIGNITIONONLY_NO, '2' => _UDDEADM_FILEADMINIGNITIONONLY_MANUALLY], 'adminignitiononly' => ['1' => _UDDEADM_ADMINIGNITIONONLY_YES, '0' => _UDDEADM_ADMINIGNITIONONLY_NO, '2' => _UDDEADM_ADMINIGNITIONONLY_MANUALLY], 'emailtrafficenabled' => ['0' => _UDDEADM_YES, '1' => _UDDEADM_NO], 'pubrealnames' => ['1' => _UDDEADM_REALNAMES, '0' => _UDDEADM_USERNAMES], 'pubmodeshowallusers' => ['2' => _UDDEADM_MODESHOWALLUSERS_2, '1' => _UDDEADM_MODESHOWALLUSERS_1, '0' => _UDDEADM_MODESHOWALLUSERS_0], 'pubhideallusers' => ['3' => _UDDEADM_HIDEALLUSERS_3, '2' => _UDDEADM_HIDEALLUSERS_2, '1' => _UDDEADM_HIDEALLUSERS_1, '0' => _UDDEADM_HIDEALLUSERS_0], 'pubfrontenddefault' => ['1' => _UDDEADM_PUBDEF1, '0' => _UDDEADM_PUBDEF0], 'trashrestriction' => ['0' => _UDDEADM_NOTRASHACCESS_0, '1' => _UDDEADM_NOTRASHACCESS_1, '2' => _UDDEADM_NOTRASHACCESS_2], 'allowsysgm' => ['2' => _UDDEADM_ALLOWTOALL2_2, '1' => _UDDEADM_ALLOWTOALL2_1, '0' => _UDDEADM_ALLOWTOALL2_0], 'gravatarr' => ['g' => _UDDEADM_GRG, 'pg' => _UDDEADM_GRPG, 'r' => _UDDEADM_GRR, 'x' => _UDDEADM_GRX], 'gravatard' => ['404' => _UDDEADM_GR404, 'mm' => _UDDEADM_GRMM, 'identicon' => _UDDEADM_GRIDENTICON, 'monsterid' => _UDDEADM_GRMONSTERID, 'wavatar' => _UDDEADM_GRWAVATAR, 'retro' => _UDDEADM_GRRETRO, '' => _UDDEADM_GRDEFAULT], 'languagecharset' => ['1' => _UDDEADM_LANGUAGECHARSET_UTF8, '0' => _UDDEADM_LANGUAGECHARSET_DEFAULT], 'postboxfull' => ['2' => _UDDEADM_POSTBOXFULL_2, '1' => _UDDEADM_POSTBOXFULL_1, '0' => _UDDEADM_POSTBOXFULL_0], 'connex_listbox' => [1 => _UDDEADM_LISTBOX, 0 => _UDDEADM_TABLE], 'ldatumsformat' => ['j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j F, H:i' => '5 August, 22:40', 'j. F H:i' => '5. August 22:40', 'j. F, H:i' => '5. August, 22:40', 'd.M. Y, H:i' => '05.Aug. 2007, 22:40', 'j F Y, H:i' => '5 August 2007, 22:40', 'j. F Y H:i' => '5. August 2007 22:40', 'j. F Y, H:i' => '5. August 2007, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'F j, Y - H:i' => 'August 5, 2007 - 22:40', 'F j, Y - h:i a' => 'August 5, 2007 - 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm', 'D, j M - H:i' => 'Tue, 5 Aug - 22:40', 'D, j. M - H:i' => 'Tue, 5. Aug - 22:40', 'D, M j - H:i' => 'Tue, Aug 5 - 22:40', 'D, M j - h:i a' => 'Tue, Aug 5 - 10:40 pm', 'l, j. F - H:i' => 'Tuesday, 5. August - 22:40', 'l, j. F - h:i a' => 'Tuesday, 5. August - 10:40 pm', 'l, j. F Y - H:i' => 'Tuesday, 5. August 2007 - 22:40', 'l, F j - H:i' => 'Tuesday, August 5 - 22:40', 'l, F j - h:i a' => 'Tuesday, August 5 - 10:40 pm', 'l, F j, Y - H:i' => 'Tuesday, August 5, 2005 - 22:40', 'l, \d\e\n j F Y, H:i' => 'Tuesday, den 5 August 2007, 22:40', 'l, \d\e\n j. F Y, H:i' => 'Tuesday, den 5. August 2007, 22:40'], 'datumsformat' => ['j. n. H:i' => '5. 8. 22:40', 'd.m. H:i' => '05.08. 22:40', 'j.m.y H:i' => '5.08.07 22:40', 'd.m.y H:i' => '05.08.07 22:40', 'd.m.Y, H:i' => '05.08.2007, 22:40', 'j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j M y, H:i' => '5 Aug 07, 22:40', 'j. M y H:i' => '5. Aug 07 22:40', 'j. M y, H:i' => '5. Aug 07, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm'], 'autoforward' => [2 => _UDDEADM_ADMINSONLY, 3 => _UDDEADM_AUTOFORWARD_SPECIAL, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'autoresponder' => [2 => _UDDEADM_ADMINSONLY, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'autocompletestart' => [1 => 1, 2 => 2, 3 => 3], 'autocompleter' => [1 => _UDDEADM_AUTOCOMPLETER_1, 2 => _UDDEADM_AUTOCOMPLETER_2], 'emailwithmessage' => [2 => _UDDEADM_ADDEMAIL_ADMIN, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'notifydefault' => [2 => _UDDEADM_NOTIFYDEF_2, 1 => _UDDEADM_NOTIFYDEF_1, 0 => _UDDEADM_NOTIFYDEF_0], 'allowemailnotify' => [2 => _UDDEADM_ADMINSONLY, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'templatedir' => array_combine($templateNames, $templateNames), 'hideallusers' => [0 => _UDDEADM_HIDEALLUSERS_0, 1 => _UDDEADM_HIDEALLUSERS_1, 2 => _UDDEADM_HIDEALLUSERS_2, 3 => _UDDEADM_HIDEALLUSERS_3], 'restrictallusers' => [0 => _UDDEADM_RESTRALLUSERS_0, 1 => _UDDEADM_RESTRALLUSERS_1, 2 => _UDDEADM_RESTRALLUSERS_2], 'modeshowallusers' => [0 => _UDDEADM_MODESHOWALLUSERS_0, 1 => _UDDEADM_MODESHOWALLUSERS_1, 2 => _UDDEADM_MODESHOWALLUSERS_2], 'enablefilter' => [0 => _UDDEADM_FILTER_P0, 1 => _UDDEADM_FILTER_P1, 2 => _UDDEADM_FILTER_P2, 3 => _UDDEADM_FILTER_P3], 'showmenuicons' => [1 => _UDDEIM_MENUICONS_P1, 2 => _UDDEIM_MENUICONS_P2, 3 => _UDDEIM_MENUICONS_P3, 0 => _UDDEIM_MENUICONS_P0], 'restrictcon' => [3 => _UDDEADM_RESTRICTCON3, 2 => _UDDEADM_RESTRICTCON2, 1 => _UDDEADM_RESTRICTCON1, 0 => _UDDEADM_RESTRICTCON0], 'enablelists' => [3 => _UDDEADM_ENABLELISTS_3, 2 => _UDDEADM_ENABLELISTS_2, 1 => _UDDEADM_ENABLELISTS_1, 0 => _UDDEADM_ENABLELISTS_0], 'separator' => [1 => _UDDEADM_SEPARATOR_P1, 0 => _UDDEADM_SEPARATOR_P0], 'realnames' => [1 => _UDDEADM_REALNAMES, 0 => _UDDEADM_USERNAMES], 'allowbb' => [2 => _UDDEADM_YES, 1 => _UDDEADM_FONTFORMATONLY, 0 => _UDDEADM_NO], 'showsettingslink' => [2 => _UDDEADM_SHOWSETTINGS_ATBOTTOM, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO]]);
                ?>
                <?php echo UddeimConfigForm::renderRow($settingsForm, 'maxlength', _UDDEIM_CHARS); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'replytext'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'replytruncate'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showtextcounter'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowbb'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'realnames'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowsmile'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowemoji'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'animated'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'animatedex'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'trashoriginal'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'trashoriginalsent'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowcopytome'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowforwards'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'reportspam', '', !$plugin_spamcontrol); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'badwords', '', false); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowmultiplerecipients'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'maxrecipients'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'addccline'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowmultipleuser'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'connexallowmultipleuser', '', (!$is_cb && !$is_cbe2) || !$config->allowmultiplerecipients); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'separator'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enablelists'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'maxonlists'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'restrictcon', '', !$is_js && !$is_cb && !$is_cbe); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'restrictrem'); ?>
		
		        <?php echo UddeimConfigForm::renderRow($settingsForm, 'cryptmode'); ?>
			<?php uddeIMadmCryptkey($storedContext->cryptkey); ?>
		</table>
<?php
	echo HTMLHelper::_('uitab.endTab');			


	// ==============DISPLAY===========================================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-display', _UDDEADM_DISPLAY);
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showtitle'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'templatedir'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showmenuicons'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showmenucount'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showsettingslink'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'actionicons'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'bottomlineicons'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showabout'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showhelp'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowflagged'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enablereply'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enablefilter'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enablesort'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'perpage'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'firstwordsinbox'); ?>
			<?php if (isset($labels['cols'], $labels['rows'])): ?>
            <tr align="center" valign="middle">
                <td align="left" valign="top"><strong><?php echo _UDDEADM_COLSROWS_HEAD; ?></strong></td>
                <td align="left" valign="top"><div class="d-flex flex-wrap gap-2">
                    <?php foreach (['cols', 'rows'] as $dimension): $field = $settingsForm->getField('config_' . $dimension); ?>
                    <div><?php echo $field->label . $field->input; ?></div>
                    <?php endforeach; ?>
                </div></td>
                <td align="left" valign="top" width="40%"><?php echo _UDDEADM_COLSROWS_EXP; ?></td>
            </tr>
            <?php else: ?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_COLSROWS_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<input type="text" name="config_cols" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->cols); ?>" /> /
					<input type="text" name="config_rows" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->rows); ?>" />
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_COLSROWS_EXP; ?>
				</td>
			</tr>
            <?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'width', 'px'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'modeshowallusers'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'restrictallusers'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'hideallusers'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'hideusers', '', false); ?>
			
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'useautocomplete'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'searchinstring'); ?>
		</table>
<?php
	echo HTMLHelper::_('uitab.endTab');


	// ====================DELETIONS MESSAGES======================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-deletion', _UDDEADM_DELETIONS);
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'ReadMessagesLifespanNote'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'ReadMessagesLifespan', _UDDEADM_DAYS); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'UnreadMessagesLifespanNote'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'UnreadMessagesLifespan', _UDDEADM_DAYS); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'SentMessagesLifespanNote'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'SentMessagesLifespan', _UDDEADM_DAYS); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'TrashLifespanNote'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'TrashLifespan', _UDDEADM_DAYS); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'trashrestriction', '', false); ?>
		</table>
<?php
	echo HTMLHelper::_('uitab.endTab');			


	// ====================INTEGRATION================================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-integration', _UDDEADM_INTEGRATION);
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">	
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showonline'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowpopup'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'popupdefault'); ?>

			<tr align="center" valign="middle">
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
					<strong><?php echo _UDDEADM_SHOWLINK_HEAD; ?></strong>
				</td>
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
					<?php
					if ($is_cb)		$cbl[] = mosHTML::makeOption( '13', _UDDEADM_CB2 );
					if ($is_ku)		$cbl[] = mosHTML::makeOption( '16', _UDDEADM_KUNENA6 );
				  //if ($is_ku)		$cbl[] = mosHTML::makeOption( '15', _UDDEADM_KUNENA5 );
                  //if ($is_ku)		$cbl[] = mosHTML::makeOption( '5', _UDDEADM_KUNENA );
					if ($is_cm)		$cbl[] = mosHTML::makeOption( '8', _UDDEADM_JOOCM );
					if ($is_aup)	$cbl[] = mosHTML::makeOption( '7', _UDDEADM_AUP );
					if ($is_js)		$cbl[] = mosHTML::makeOption( '6', _UDDEADM_JOMSOCIAL );
					if ($is_cbe2)	$cbl[] = mosHTML::makeOption( '4', _UDDEADM_CBE );
					if ($is_ag)		$cbl[] = mosHTML::makeOption( '3', _UDDEADM_AGORA );
					$cbl[] = mosHTML::makeOption( '0', _UDDEADM_DISABLED );
                    if (!in_array($config->showcblink, ConfigContextPolicy::choices()['showcblink'], true)) $cbl[] = mosHTML::makeOption((string)$config->showcblink, Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE'));
					$list_cbl = mosHTML::selectList( $cbl, 'config_showcblink', 'class="form-select" size="1"', 'value', 'text', $config->showcblink );
					echo $list_cbl;
					?>
				</td>
				<td align="left" valign="top" width="40%"<?php echo $adminstyle; ?>>
					<?php echo _UDDEADM_SHOWLINK_EXP; ?>
				</td>
			</tr>		
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_SHOWMENULINK_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
					if ($is_ku)		$sml[] = mosHTML::makeOption( '16', _UDDEADM_KUNENA6 );
                  //if ($is_ku)		$sml[] = mosHTML::makeOption( '15', _UDDEADM_KUNENA5 );
				  //if ($is_ku)		$sml[] = mosHTML::makeOption( '5', _UDDEADM_KUNENA );
					$sml[] = mosHTML::makeOption( '0', _UDDEADM_DISABLED );
                    if (!in_array($config->showmenulink, ConfigContextPolicy::choices()['showmenulink'], true)) $sml[] = mosHTML::makeOption((string)$config->showmenulink, Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE'));
					$list_sml = mosHTML::selectList( $sml, 'config_showmenulink', 'class="form-select" size="1"', 'value', 'text', $config->showmenulink );
					echo $list_sml;
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_SHOWMENULINK_EXP; ?>
				</td>
			</tr>		
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_SHOWPIC_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
					if ($is_cb)		$cbp[] = mosHTML::makeOption( '13', _UDDEADM_CB2 );
					if ($is_ku)		$cbp[] = mosHTML::makeOption( '16', _UDDEADM_KUNENA6 );
				  //if ($is_ku)		$cbp[] = mosHTML::makeOption( '15', _UDDEADM_KUNENA5 );
                  //if ($is_ku)		$cbp[] = mosHTML::makeOption( '5', _UDDEADM_KUNENA );
					if ($is_cm)		$cbp[] = mosHTML::makeOption( '8', _UDDEADM_JOOCM );
					if ($is_aup)	$cbp[] = mosHTML::makeOption( '7', _UDDEADM_AUP );
					if ($is_js)		$cbp[] = mosHTML::makeOption( '6', _UDDEADM_JOMSOCIAL );
					if ($is_cbe2)	$cbp[] = mosHTML::makeOption( '4', _UDDEADM_CBE );
					if ($is_ag)		$cbp[] = mosHTML::makeOption( '3', _UDDEADM_AGORA );
					$cbp[] = mosHTML::makeOption( '0', _UDDEADM_DISABLED );
                    if (!in_array($config->showcbpic, ConfigContextPolicy::choices()['showcbpic'], true)) $cbp[] = mosHTML::makeOption((string)$config->showcbpic, Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE'));
					$list_cbp = mosHTML::selectList( $cbp, 'config_showcbpic', 'class="form-select" size="1"', 'value', 'text', $config->showcbpic );
					echo $list_cbp;
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_SHOWPIC_EXP; ?>
				</td>
			</tr>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'getpiclink', '', (!$is_cb && !$is_cbe2 && !$is_fb && !$is_ag && !$is_ku && !$is_cm && !$is_nb && !$is_js && !$is_aup)); ?>
			<?php if (isset($labels['avatarw'], $labels['avatarh'])): ?>
            <tr align="center" valign="middle">
                <td align="left" valign="top"><strong><?php echo _UDDEADM_AVATARWH_HEAD; ?></strong></td>
                <td align="left" valign="top"><div class="d-flex flex-wrap gap-2">
                    <?php foreach (['avatarw', 'avatarh'] as $dimension): $field = $settingsForm->getField('config_' . $dimension); ?>
                    <div><?php echo $field->label . $field->input; ?></div>
                    <?php endforeach; ?>
                </div></td>
                <td align="left" valign="top" width="40%"><?php echo _UDDEADM_AVATARWH_EXP; ?></td>
            </tr>
            <?php else: ?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_AVATARWH_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<input type="text" name="config_avatarw" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->avatarw); ?>" /> /
					<input type="text" name="config_avatarh" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->avatarh); ?>" />
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_AVATARWH_EXP; ?>
				</td>
			</tr>
            <?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showconnex', '', (!$is_js && !$is_cb && !$is_cbe2)); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'connex_listbox'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'CBgallery', '', (!$is_cb && !$is_cbe2), true); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'checkbanned', '', (!$is_cb && !$is_cbe2)); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'gravatar', '', (!$is_cb && !$is_cbe && !$is_cbe2 && !$is_fb && !$is_ag && !$is_ku && !$is_nb && !$is_cm), true); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'gravatard', '', !$config->gravatar || $is_nb); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'gravatarr', '', !$config->gravatar || $is_nb); ?>
		</table>
<?php
	echo HTMLHelper::_('uitab.endTab');			


	// ======================EMAIL=====================================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-email', _UDDEADM_EMAIL);
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">		
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowemailnotify'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'notifydefault'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'emailwithmessage'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'longwaitingemail', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'longwaitingdays', _UDDEADM_DAYS); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'emn_sendername'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'emn_sendermail'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autoresponder'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autoforward'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'dontsefmsglink'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'emailtrafficenabled', '', false); ?>

		</table>
<?php
	echo HTMLHelper::_('uitab.endTab');				


	// ======================BLOCK======================================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-blocking', _UDDEADM_BLOCK);
?>		
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'blocksystem', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'blockalert', '', !$config->blocksystem); ?>
<?php
			if (true) echo '<input type="hidden" name="config_blockgroups_present" value="1" />';
			$xxx = explode(",", $config->blockgroups);
			if ($xxx==FALSE)
				$xxx = Array();
?>
			<tr align="center" valign="middle">
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
					<strong><?php echo _UDDEADM_BLOCKGROUPS_HEAD; ?></strong>
				</td>
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
<?php
					echo '<table border="0" cellpadding="0" cellspacing="0"><tr>';
					if (uddeIMcheckJversion()>=2) {
						$query = "SELECT id, title AS name FROM `#__usergroups` ORDER BY id";
					} elseif (uddeIMcheckJversion()>=1) {
						$query = "SELECT id, name FROM `#__core_acl_aro_groups` WHERE id NOT IN ( 17, 28, 29, 30 ) ORDER BY id";
					} else {
						$query = "SELECT group_id AS id, name FROM `#__core_acl_aro_groups` WHERE group_id NOT IN ( 17, 28, 29, 30 ) ORDER BY group_id";
					}

					$database->setQuery( $query );
					$usergroups = $database->loadObjectList();
					$numofcol = 1;
					$count = 0;
					foreach($usergroups as $usergroup) {
						$checked = '';
						if (in_array($usergroup->id,$xxx))
							$checked = 'checked="checked"';
						$count++;
						echo '<td><input style="float:none;" type="checkbox" name="config_blockgroups['.$count.']" '.$checked.' value="'.$usergroup->id.'" id="cb'.$count.'" class="form-check-input" /><label style="margin-left:4px;display:inline;float:none;" for="cb'.$count.'">'.$usergroup->name.'</label></td>';
						if (!($count % $numofcol))
							echo '</tr><tr>';
					}
					$addcol = $numofcol - ($count % $numofcol);
					if ($addcol < $numofcol)
						for ($i=0; $i<$addcol; $i++)
							echo '<td>&nbsp;</td>';
					echo '</tr></table>';
?>
				</td>
				<td align="left" valign="top" width="40%"<?php echo $adminstyle; ?>>
					<?php echo _UDDEADM_BLOCKGROUPS_EXP; ?>
				</td>
			</tr>										
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'unblockCBconnections'); ?>
<?php
			if ($plugin_public) echo '<input type="hidden" name="config_pubblockgroups_present" value="1" />';
			$xxx = explode(",", $config->pubblockgroups);
			if ($xxx==FALSE)
				$xxx = Array();
?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<?php echo uddeIMprintCond(!$config->pubfrontend || !$plugin_public, _UDDEADM_PUBBLOCKGROUPS_HEAD, "gray", true); ?>
				</td>
				<td align="left" valign="top">
<?php
					echo '<table border="0" cellpadding="0" cellspacing="0"><tr>';
					if (uddeIMcheckJversion()>=2)
						$query = "SELECT id, title AS name FROM `#__usergroups` ORDER BY id";
					else if (uddeIMcheckJversion()>=1)
						$query = "SELECT id, name FROM `#__core_acl_aro_groups` WHERE id NOT IN ( 17, 28, 29, 30 ) ORDER BY id";
					else
						$query = "SELECT group_id AS id, name FROM `#__core_acl_aro_groups` WHERE group_id NOT IN ( 17, 28, 29, 30 ) ORDER BY group_id";
					$database->setQuery( $query );
					$usergroups = $database->loadObjectList();
					$numofcol = 1;
					$count = 0;
					foreach($usergroups as $usergroup) {
						$checked = '';
						if (in_array($usergroup->id,$xxx))
							$checked = 'checked="checked"';
						$count++;
						echo '<td><input style="float:none;" type="checkbox" name="config_pubblockgroups['.$count.']" '.$checked.' value="'.$usergroup->id.'" id="pcb'.$count.'" class="form-check-input" /><label style="margin-left:4px;display:inline;float:none;" for="pcb'.$count.'">'.$usergroup->name.'</label></td>';
						if (!($count % $numofcol))
							echo '</tr><tr>';
					}
					$addcol = $numofcol - ($count % $numofcol);
					if ($addcol < $numofcol)
						for ($i=0; $i<$addcol; $i++)
							echo '<td>&nbsp;</td>';
					echo '</tr></table>';
?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo uddeIMprintCond(!$config->pubfrontend || !$plugin_public, _UDDEADM_PUBBLOCKGROUPS_EXP.uddeIMnoPremium(!$plugin_public), "gray"); ?>
				</td>
			</tr>										
		</table>
<?php			
	echo HTMLHelper::_('uitab.endTab');


	// ======================ARCHIVE=====================================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-archive', _UDDEADM_ARCHIVE);

?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowarchive', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'maxarchive'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'inboxlimit'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showinboxlimit'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enabledownload', '', !$config->allowarchive); ?>
		</table>
<?php	
	echo HTMLHelper::_('uitab.endTab');	


	// =====================DATE=======================================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-datetime', _UDDEADM_DATESETTINGS);
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'datumsformat'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'ldatumsformat'); ?>

			<?php 
                echo UddeimConfigForm::renderRow($settingsForm, 'timezone', _UDDEADM_HOURS, false);
                echo UddeimConfigForm::renderRow($settingsForm, 'stime', '', false);
			?>
		</table>														
<?php
	echo HTMLHelper::_('uitab.endTab');


	// ======================PUBLIC=====================================================================================


	if ($plugin_public) {
		echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-public', _UDDEADM_PUBLIC);
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubfrontend', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubfrontenddefault', '', !$config->pubfrontend); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubmodeshowallusers', '', !$config->pubfrontend); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubrealnames', '', !$config->pubfrontend); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubhideallusers', '', !$config->pubfrontend); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubhideusers', 'ID', !$config->pubfrontend); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubemail', '', !$config->pubemail); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubreplies', '', !$config->pubfrontend); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'modpubusers', '', !$config->pubfrontend); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubuseautocomplete', '', !$config->pubfrontend); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubsearchinstring', '', !$config->pubuseautocomplete); ?>
		</table>
<?php	
		echo HTMLHelper::_('uitab.endTab');
	}


	// =======================SYSTEM==================================================================================


	echo HTMLHelper::_('uitab.addTab', 'uddeim-settings', 'uddeim-system', _UDDEADM_SYSTEM);
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<?php 
				$temp  = _UDDEADM_ADMINIGNITIONONLY_EXP."<br />";
				$temp .= "<a href=".uddeIMredirectIndex()."?option=com_uddeim&task=maintenanceprune>"._UDDEADM_MAINTENANCE_PRUNE."</a>";
				$settingsForm->setFieldAttribute('config_adminignitiononly', 'description', $temp);
                echo UddeimConfigForm::renderRow($settingsForm, 'adminignitiononly', '', false);
			?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowsysgm', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showgroups', '', !$config->allowsysgm); ?>
            <?php echo UddeimConfigForm::renderRow($settingsForm, 'groupsadmin'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'groupsspecial'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'mailsystem'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'sysm_username'); ?>

            <?php echo UddeimConfigForm::renderRow($settingsForm, 'allowurltext'); ?>

            <?php echo UddeimConfigForm::renderRow($settingsForm, 'usecaptcha', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'captchalen', '', !$config->usecaptcha); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'captchatype', '', !$config->usecaptcha); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'recaptchapub', '', !$config->usecaptcha); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'recaptchaprv', '', !$config->usecaptcha); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'csrfprotection'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'timedelay', _UDDEADM_SECONDS, false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'waitdays', _UDDEADM_DAYS); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'charset', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'mailcharset', '', false); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'encodeheader'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'languagecharset', '', false); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autocompleter'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autocompletestart'); ?>

			<?php
				$temp  = _UDDEADM_OVERWRITEITEMID_EXP." ";
				$found = uddeIMgetItemidComponent("com_uddeim", $config);
//
				$temp .= _UDDEADM_OVERWRITEITEMID_CURRENT.$found;
				$settingsForm->setFieldAttribute('config_overwriteitemid', 'description', $temp);
                echo UddeimConfigForm::renderRow($settingsForm, 'overwriteitemid');
			?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'useitemid', 'ID uddeIM', !$config->overwriteitemid); ?>

			<?php
				echo UddeimConfigForm::renderRow($settingsForm, 'enablerss', '', false, true);
			?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showigoogle', '', !$config->enablerss); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'rsslimit', '', !$config->enablerss); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enableattachment', '', false, true); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'unprotectdownloads'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showlistattachment', '', !$config->enableattachment); ?>
<?php
			if ($plugin_attachment) echo '<input type="hidden" name="config_attachmentgroups_present" value="1" />';
			$xxx = explode(",", $config->attachmentgroups);
			if ($xxx==FALSE)
				$xxx = Array();
?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
<?php				echo uddeIMprintCond(!$config->enableattachment, _UDDEADM_ATTACHMENTGROUPS_HEAD, "gray", true); ?>
				</td>
				<td align="left" valign="top">
<?php
					echo '<table border="0" cellpadding="0" cellspacing="0"><tr>';
					if (uddeIMcheckJversion()>=2)
						$query = "SELECT id, title AS name FROM `#__usergroups` ORDER BY id";
					else if (uddeIMcheckJversion()>=1)
						$query = "SELECT id, name FROM `#__core_acl_aro_groups` WHERE id NOT IN ( 17, 28, 29, 30 ) ORDER BY id";
					else
						$query = "SELECT group_id AS id, name FROM `#__core_acl_aro_groups` WHERE group_id NOT IN ( 17, 28, 29, 30 ) ORDER BY group_id";
					$database->setQuery( $query );
					$usergroups = $database->loadObjectList();
					$numofcol = 1;
					$count = 0;
					foreach($usergroups as $usergroup) {
						$checked = '';
						if (in_array($usergroup->id,$xxx))
							$checked = 'checked="checked"';
						$count++;
						echo '<td>';
						// if (!$config->enableattachment) echo "<span style='color: gray;'>";
						echo '<input style="float:none;" type="checkbox" name="config_attachmentgroups['.$count.']" '.$checked.' value="'.$usergroup->id.'" id="cb'.$count.'" class="form-check-input" /><label style="margin-left:4px;display:inline;float:none;" for="cb'.$count.'">'.$usergroup->name.'</label>';
						// if (!$config->enableattachment) echo "</span>";
						echo '</td>';
						if (!($count % $numofcol))
							echo '</tr><tr>';
					}
					$addcol = $numofcol - ($count % $numofcol);
					if ($addcol < $numofcol)
						for ($i=0; $i<$addcol; $i++)
							echo '<td>&nbsp;</td>';
					echo '</tr></table>';
?>
				</td>
				<td align="left" valign="top" width="40%">
<?php				echo uddeIMprintCond(!$config->enableattachment, _UDDEADM_ATTACHMENTGROUPS_EXP, "gray", false); ?>
				</td>
			</tr>										
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'maxsizeattachment', 'bytes', !$config->enableattachment); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowedextensions', '', !$config->enableattachment); ?>
			<?php 
				$amatt = Array();
				$amatt['3'] = "3";
				$amatt['2'] = "2";
				$amatt['1'] = "1";
				echo UddeimConfigForm::renderRow($settingsForm, 'maxattachments', '', !$config->enableattachment);
			?>
			<?php 
				$temp  = _UDDEADM_FILEADMINIGNITIONONLY_EXP."<br />";
				$temp .= "<a href=".uddeIMredirectIndex()."?option=com_uddeim&task=filemaintenanceprune>"._UDDEADM_FILEMAINTENANCE_PRUNE."</a>";
				$settingsForm->setFieldAttribute('config_fileadminignitiononly', 'description', $temp);
                echo UddeimConfigForm::renderRow($settingsForm, 'fileadminignitiononly', '', !$config->enableattachment);
			?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'modnewusers', '', !$plugin_mcp, true); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enablepostbox', '', !$plugin_postbox, true); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'postboxfull', '', !$config->enablepostbox); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'postboxavatars', '', !$config->enablepostbox); ?>
		</table>
<?php	
	echo HTMLHelper::_('uitab.endTab');	


	// ======================END=======================================================================================


	echo HTMLHelper::_('uitab.endTabSet');
?>
    <input type="hidden" name="config_version" value="<?php echo $config->version; ?>" />
	<input type="hidden" name="option" value="<?php echo $option; ?>" />
	<input type="hidden" name="task" value="<?php echo $task;?>" />
	<input type="hidden" name="boxchecked" value="0" />
	<input type="hidden" name="hidemainmenu" value="0" />
    <input type="hidden" name="settings_stamp" value="<?php echo (new DatabaseConfigReader($database, $storedContext))->formStamp($storedContext, (string)Factory::getApplication()->get('secret')); ?>" />
    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    <script>document.querySelectorAll('#adminForm [name^="config_"]').forEach(function(field) { if (/^config_(blockgroups|pubblockgroups|attachmentgroups)(?:\[[0-9]+\]|_present)$/.test(field.name)) { const base=field.name.replace(/\[[0-9]+\]|_present$/,''); field.disabled=!document.querySelector('[name="'+base+'_present"]'); return; } if (!<?php echo json_encode(array_map(fn($name)=>'config_'.$name,array_merge(array_keys(DatabaseConfigWriter::policy()), array_keys(ConfigContextPolicy::choices()), ConfigContextPolicy::LIFECYCLE_FIELDS, DatabaseConfigWriter::GROUP_TEXT_FIELDS)), JSON_THROW_ON_ERROR); ?>.includes(field.name)) field.disabled = true; });</script>
</form>
	<br clear=all>
<?php	
