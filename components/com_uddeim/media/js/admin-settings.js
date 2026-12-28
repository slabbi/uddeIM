// uddeIM - GNU/GPLv3, see LICENSES folder.
// Settings page: checks, the list of errors and the entry after a refused save.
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
            if (key === 'grouprules') {
                for (const [id, rule] of Object.entries(value)) {
                    const name = 'config_grouprules[' + id + ']';
                    const mode = form.elements[name + '[mode]'], max = form.elements[name + '[max]'];
                    if (!mode || !max) continue;
                    if ([...mode.options].some(o => o.value === rule.mode)) mode.value = rule.mode;
                    max.value = rule.max;
                    for (const box of form.querySelectorAll('[name="' + CSS.escape(name) + '[to][]"]')) box.checked = rule.to.includes(box.value);
                    mode.dispatchEvent(new Event('change', {bubbles:true}));
                }
                continue;
            }
            if (Array.isArray(value)) {
                for (const box of [...form.elements].filter(e => e.type === 'checkbox' && e.name === 'config_' + key + '[]')) box.checked = value.includes(box.value);
                continue;
            }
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
    // Joomla creates document.formvalidator on DOMContentLoaded as well, just before this.
    document.addEventListener('DOMContentLoaded', init, {once: true});
})();
