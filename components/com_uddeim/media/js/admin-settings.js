// uddeIM - GNU/GPLv3, see LICENSES folder.
// Settings page: tabs, search, changed settings, checks and the entry after a refused save.
(() => {
    const init = () => {
        const form = document.querySelector('form#adminForm');
        const page = document.getElementById('uddeim-settings');
        const validator = document.formvalidator;
        if (!form || !page || !validator) return;

        const text = (key, ...values) => values.reduce((result, value) => result.replace('%s', () => value), Joomla.Text._(`COM_UDDEIM_SETTINGS_${key}`));
        const element = (tag, className, content = '') => Object.assign(document.createElement(tag), { className, textContent: content });
        const search = document.getElementById('uddeim-search');
        const only = document.getElementById('uddeim-only');
        const result = document.getElementById('uddeim-result');
        const defaults = Joomla.getOptions('uddeim.settingsDefaults', {});
        const always = Joomla.getOptions('uddeim.settingsAlways');
        // "email" also finds "e-mail".
        const plain = (words) => words.toLowerCase().replaceAll('-', '');
        const serverErrors = new Map();
        const links = [...page.querySelectorAll('[data-uddeim-tab]')];
        const sections = [...page.querySelectorAll('[data-uddeim-section]')];
        let attempted = false;

        // ---- The settings on the page
        const settings = new Map();
        page.querySelectorAll('[data-uddeim-setting]').forEach((row) => {
            const key = row.dataset.uddeimSetting;
            const name = `config_${key}`;
            const label = row.querySelector('.uim-text [id$="-lbl"]')?.cloneNode(true);
            label?.querySelectorAll('.star, .form-control-feedback').forEach((part) => part.remove());
            settings.set(key, {
                key, row,
                fields: [...form.elements].filter((field) => field.name === name || field.name.startsWith(`${name}[`)),
                label: label?.textContent.trim() || key,
                group: row.closest('.uim-group'),
                tab: row.closest('[data-uddeim-section]').dataset.uddeimSection,
                // Only the text: a number or a date in a list would give odd search results.
                words: plain(`${[...row.querySelectorAll('[id$="-lbl"], .uim-short, .uim-full')].map((part) => part.textContent).join(' ')} ${row.closest('.uim-group').querySelector('h3').textContent} ${row.dataset.words}`),
            });
        });
        /** The rules per user group: a table with a few fields for each group, read and set as one value. */
        const isRules = ({ key }) => key === 'grouprules';
        const rows = ({ row }) => [...row.querySelectorAll('tbody tr')].map((line) => ({
            id: line.querySelector('select').name.match(/\[(\d+)\]/)[1],
            mode: line.querySelector('select'),
            max: line.querySelector('input[name$="[max]"]'),
            stored: line.querySelector('input[name$="[stored]"]'),
            boxes: [...line.querySelectorAll('input[type="checkbox"]')],
        }));
        const rule = (mode, max, stored, to) => ({ mode, max, stored, to: mode === 'groups' ? to : [] });
        const value = (setting) => {
            const { fields } = setting;
            const first = fields[0];
            if (!first) return '';
            if (isRules(setting)) {
                const rules = rows(setting).map(({ id, mode, max, stored, boxes }) => [id, rule(mode.value, max.value, stored.value, boxes.filter((box) => box.checked).map((box) => box.value))]);
                // A table without rules is stored as an empty setting.
                return rules.every(([, { mode, max, stored }], index) => mode === rows(setting)[index].mode.options[0].value && max === '' && stored === '') ? '' : JSON.stringify(Object.fromEntries(rules));
            }
            if (first.type === 'radio') return fields.find((field) => field.checked)?.value ?? '';
            if (first.type === 'checkbox') return fields.filter((field) => field.checked).map((field) => field.value).sort().join(',');
            return first.value;
        };
        const setValue = (setting, next) => {
            const { fields } = setting;
            const first = fields[0];
            if (isRules(setting)) {
                const rules = next === '' ? {} : JSON.parse(next);
                rows(setting).forEach(({ id, mode, max, stored, boxes }) => {
                    const entry = rules[id] ?? rule(mode.options[0].value, '', '', []);
                    if ([...mode.options].some((option) => option.value === entry.mode)) mode.value = entry.mode;
                    max.value = entry.max;
                    stored.value = entry.stored;
                    boxes.forEach((box) => { box.checked = entry.to.includes(box.value); });
                    [mode, max, stored].forEach((field) => field.dispatchEvent(new Event('change', { bubbles: true })));
                });
                return;
            }
            if (first.type === 'radio') fields.forEach((field) => { field.checked = field.value === next; });
            else if (first.type === 'checkbox') fields.forEach((field) => { field.checked = next.split(',').includes(field.value); });
            else first.value = next;
            const changed = first.type === 'radio' ? fields.find((field) => field.checked) : first;
            changed?.dispatchEvent(new Event('input', { bubbles: true }));
            changed?.dispatchEvent(new Event('change', { bubbles: true }));
        };
        const same = (setting, a, b) => a === b || (setting.fields[0]?.type === 'number' && a !== '' && b !== '' && Number(a) === Number(b));
        const shown = ({ row }) => !row.classList.contains('hidden');

        /** How a value reads on the page, or null when it cannot be chosen here. */
        const readable = (setting, stored) => {
            const first = setting.fields[0];
            if (isRules(setting)) return text('EMPTY');
            if (first.type === 'radio') {
                const field = setting.fields.find((candidate) => candidate.value === stored);
                return field ? form.querySelector(`label[for="${CSS.escape(field.id)}"]`)?.textContent.trim() ?? null : null;
            }
            if (first.tagName === 'SELECT') return [...first.options].find((option) => option.value === stored)?.text ?? null;
            if (setting.lifespan && Number(stored) >= Number(always)) return setting.lifespan.options[0].text;
            return stored === '' ? text('EMPTY') : stored;
        };
        const isCustom = (setting) => setting.key in defaults && setting.fields.length > 0
            && !same(setting, value(setting), defaults[setting.key]) && readable(setting, defaults[setting.key]) !== null;

        // ---- "Always keep" instead of a very high number of days
        page.querySelectorAll('[data-uddeim-lifespan]').forEach((choice) => {
            const setting = settings.get(choice.closest('[data-uddeim-setting]').dataset.uddeimSetting);
            const field = setting.fields[0];
            setting.lifespan = choice;
            choice.hidden = false;
            choice.addEventListener('change', () => {
                setValue(setting, choice.value === 'always' ? always : '365');
                if (choice.value === 'days') field.focus();
            });
        });
        const updateLifespan = (setting) => {
            const field = setting.fields[0];
            // Not while a number is typed: the field would disappear under the cursor.
            if (document.activeElement === field) return;
            const keep = field.value !== '' && Number(field.value) >= Number(always);
            setting.lifespan.value = keep ? 'always' : 'days';
            field.closest('.uim-field').hidden = keep;
        };

        // ---- The settings that a setting depends on
        settings.forEach((setting) => {
            setting.parents = JSON.parse(setting.row.dataset.showon || '[]').map((condition) => settings.get(condition.field.replace('config_', ''))).filter(Boolean);
        });

        // ---- One line of explanation, or all of it
        page.querySelectorAll('[data-uddeim-more]').forEach((button) => button.addEventListener('click', () => {
            const open = button.getAttribute('aria-expanded') !== 'true';
            const help = button.closest('.uim-help');
            button.setAttribute('aria-expanded', open);
            button.textContent = text(open ? 'LESS' : 'MORE');
            help.querySelector('.uim-short').hidden = open;
            help.querySelector('.uim-full').hidden = !open;
        }));

        // ---- Only conditional required controls owned by the shared renderer.
        const owned = new WeakSet();
        const sync = (row) => {
            if (!row.matches('[data-showon]')) return;
            row.querySelectorAll('input[required], select[required], textarea[required]').forEach((field) => {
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
        form.querySelectorAll('[data-showon]').forEach(sync);

        const initial = new Map([...settings].map(([key, setting]) => [key, value(setting)]));
        const isChanged = (setting) => !same(setting, value(setting), initial.get(setting.key));

        // ---- One tab, or the settings that are searched for
        const remember = (tab) => { try { sessionStorage.setItem('uddeim.settings.tab', tab); } catch (e) { /* private window */ } };
        const known = (tab) => links.some((link) => link.dataset.uddeimTab === tab);
        // The address holds a tab, or a group on a tab.
        const linkedGroup = () => page.querySelector(`.uim-group[id="${CSS.escape(window.location.hash.slice(1))}"]`);
        const fromAddress = () => linkedGroup()?.closest('[data-uddeim-section]').dataset.uddeimSection ?? window.location.hash.replace(/^#uddeim-/, '');
        let current = links[0].dataset.uddeimTab;
        try { current = sessionStorage.getItem('uddeim.settings.tab') || current; } catch (e) { /* private window */ }
        if (known(fromAddress())) current = fromAddress();
        if (!known(current)) current = links[0].dataset.uddeimTab;
        // So that the page opens the same tab after saving.
        remember(current);

        /** A found setting that has no effect yet: say which setting to change first, with a button that goes there. */
        const updateIdle = (setting) => {
            const idle = page.classList.contains('uim-filtered') && !setting.row.hidden && !shown(setting);
            const needs = setting.row.querySelector('.uim-needs');
            setting.row.classList.toggle('uim-idle', idle);
            needs.hidden = !idle;
            if (!idle) return;
            // The first setting to change: a parent can be hidden as well.
            let parent = setting;
            while (!shown(parent) && parent.parents.length) parent = parent.parents.find((candidate) => !shown(candidate)) ?? parent.parents[parent.parents.length - 1];
            // Keep the same button: a click on it can also be what ends the typing in a field.
            if (setting.needs === parent) return;
            setting.needs = parent;
            const button = element('button', '', parent.label);
            const [before, after = ''] = Joomla.Text._('COM_UDDEIM_SETTINGS_NEEDS').split('%s');
            button.type = 'button';
            button.addEventListener('click', () => {
                if (parent.row.hidden) reveal(parent);
                else focus(parent);
            });
            needs.replaceChildren(before, button, after);
        };
        const show = () => {
            const query = plain(search.value.trim());
            const filtered = query !== '' || only.checked;
            let found = 0;
            page.classList.toggle('uim-filtered', filtered);
            settings.forEach((setting) => {
                const match = !filtered || ((!only.checked || isCustom(setting) || isChanged(setting)) && setting.words.includes(query));
                setting.row.hidden = !match;
                updateIdle(setting);
                if (match) found += 1;
            });
            sections.forEach((section) => {
                section.querySelectorAll('.uim-group').forEach((group) => {
                    group.hidden = filtered && !group.querySelector('[data-uddeim-setting]:not([hidden])');
                    if (group.tagName === 'DETAILS' && filtered) group.open = !group.hidden;
                });
                section.hidden = filtered ? !section.querySelector('.uim-group:not([hidden])') : section.dataset.uddeimSection !== current;
            });
            links.forEach((link) => {
                if (!filtered && link.dataset.uddeimTab === current) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            });
            result.hidden = !filtered;
            if (filtered) {
                result.querySelector('h2').textContent = found === 1 ? text('FOUND_1') : text('FOUND', found);
                result.querySelector('p').textContent = found ? (only.checked ? text('CHANGED_TITLE') : '') : text(only.checked && !search.value.trim() ? 'CHANGED_NONE' : 'FOUND_NONE');
            }
        };
        const go = (tab) => {
            current = tab;
            search.value = '';
            only.checked = false;
            remember(tab);
            window.history.replaceState(null, '', `#uddeim-${tab}`);
            show();
            // Below the sticky toolbar, and only when the top of the page is out of sight.
            if (page.getBoundingClientRect().top < 0) window.scrollTo(0, 0);
        };
        links.forEach((link) => link.addEventListener('click', (event) => { event.preventDefault(); go(link.dataset.uddeimTab); }));
        window.addEventListener('hashchange', () => {
            const group = linkedGroup();
            if (known(fromAddress())) go(fromAddress());
            group?.scrollIntoView();
        });
        search.addEventListener('input', show);
        only.addEventListener('change', show);
        // Enter searches, it does not save.
        search.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
        const focus = (setting) => {
            if (setting.lifespan) setting.fields[0].closest('.uim-field').hidden = false;
            setting.fields[0]?.focus();
        };
        /** Bring a setting into view, also when it is on another tab. */
        const reveal = (setting) => {
            go(setting.tab);
            if (setting.group.tagName === 'DETAILS') setting.group.open = true;
            focus(setting);
        };

        // ---- Defaults, notices and the number of changes
        const status = element('div', 'uim-changes');
        const undo = element('button', 'btn btn-secondary', text('UNDO'));
        const count = element('span', '');
        undo.type = 'button';
        count.setAttribute('role', 'status');
        status.append(count, undo);
        status.hidden = true;
        document.getElementById('toolbar')?.append(status);
        undo.addEventListener('click', () => {
            settings.forEach((setting) => {
                if (setting.key === 'cryptkey') {
                    const confirm = document.getElementById(`${setting.fields[0].id}-confirm`);
                    if (confirm?.checked) { confirm.checked = false; confirm.dispatchEvent(new Event('change', { bubbles: true })); }
                } else if (isChanged(setting)) setValue(setting, initial.get(setting.key));
            });
            serverErrors.clear();
            refreshErrors();
        });
        const on = (key) => settings.has(key) && !['', '0'].includes(value(settings.get(key)));
        const has = (key) => settings.has(key);
        const notices = {
            email: () => has('emailtrafficenabled') && !on('emailtrafficenabled'),
            messages: () => on('enableattachment') && has('attachmentgroups') && !on('attachmentgroups'),
            public: () => on('pubfrontend') && has('usecaptcha') && !on('usecaptcha'),
        };
        const refresh = () => {
            const changes = new Map();
            let custom = 0;
            settings.forEach((setting) => {
                const hint = setting.row.querySelector('.uim-default');
                const differs = isCustom(setting);
                if (setting.lifespan) updateLifespan(setting);
                if (isChanged(setting)) changes.set(setting.tab, (changes.get(setting.tab) ?? 0) + 1);
                if (differs) custom += 1;
                hint.hidden = !differs;
                if (differs && !hint.firstChild) {
                    const reset = element('button', '', text('RESET'));
                    reset.type = 'button';
                    reset.setAttribute('aria-label', `${text('RESET')}: ${setting.label}`);
                    reset.addEventListener('click', () => {
                        setValue(setting, defaults[setting.key]);
                        (setting.lifespan ?? setting.fields.find((field) => field.type !== 'radio' || field.checked))?.focus();
                    });
                    hint.append(text('DEFAULT', readable(setting, defaults[setting.key])), ' ', reset);
                }
            });
            document.getElementById('uddeim-only-count').textContent = custom;
            const total = [...changes.values()].reduce((sum, number) => sum + number, 0);
            status.hidden = total === 0;
            count.textContent = total === 0 ? '' : (total === 1 ? text('CHANGES_1') : text('CHANGES', total));
            Object.entries(notices).forEach(([tab, applies]) => {
                const visible = applies();
                const link = links.find((candidate) => candidate.dataset.uddeimTab === tab);
                page.querySelectorAll(`[data-uddeim-notice="${tab}"]`).forEach((notice) => { notice.hidden = !visible; });
                if (link) link.querySelector('.uim-attention').hidden = !visible;
            });
            links.forEach((link) => {
                const badge = link.querySelector('.uim-count');
                const wrong = Number(link.dataset.uddeimErrors || 0);
                const number = wrong || changes.get(link.dataset.uddeimTab) || 0;
                badge.hidden = number === 0;
                badge.textContent = number;
                badge.classList.toggle('uim-wrong', wrong > 0);
            });
            const size = settings.get('maxsizeattachment');
            const unit = size?.row.querySelector('.uim-unit');
            if (unit) unit.textContent = `bytes (${Math.round(Number(size.fields[0].value) / 1024)} kB)`;
        };

        // ---- Checks
        validator.setHandler('uddeim-number', (entry, field) => field.checkValidity());
        validator.setHandler('uddeim-text', (entry) => new TextEncoder().encode(entry).length <= 1000 && !/[<>\u0000-\u001f\u007f]/u.test(entry));
        const summary = element('section', 'alert alert-danger py-2 mb-3');
        summary.id = 'uddeim-validation-summary';
        summary.setAttribute('role', 'status');
        summary.hidden = true;
        form.prepend(summary);
        const refreshErrors = () => {
            const errors = new Map();
            settings.forEach((setting) => {
                const field = setting.fields.find((candidate) => !candidate.disabled && candidate.getAttribute('aria-invalid') === 'true');
                if (field) errors.set(setting.key, setting.row.querySelector('.form-control-feedback')?.textContent.trim() || '');
            });
            serverErrors.forEach((error, key) => { if (!errors.has(key)) errors.set(key, error.message); });
            links.forEach((link) => { delete link.dataset.uddeimErrors; });
            summary.replaceChildren();
            summary.hidden = errors.size === 0;
            errors.forEach((message, key) => {
                const setting = settings.get(key);
                const line = element(setting ? 'button' : 'div', setting ? 'btn btn-link d-block text-start py-0 px-1' : '');
                line.append(element('span', 'fw-semibold', setting?.label ?? serverErrors.get(key).label), element('span', 'ms-2', message));
                if (setting) {
                    const link = links.find((candidate) => candidate.dataset.uddeimTab === setting.tab);
                    line.type = 'button';
                    line.addEventListener('click', () => reveal(setting));
                    if (link) link.dataset.uddeimErrors = Number(link.dataset.uddeimErrors || 0) + 1;
                }
                summary.append(line);
            });
            refresh();
            return errors;
        };

        // ---- React to changes
        form.addEventListener('joomla:showon-hide', (event) => { sync(event.target); if (attempted) refreshErrors(); });
        form.addEventListener('joomla:showon-show', (event) => sync(event.target));
        form.addEventListener('input', (event) => {
            const key = event.target.name?.match(/^config_(\w+)/)?.[1];
            if (!key) return;
            const removed = serverErrors.delete(key);
            if (attempted && !event.target.disabled) validator.validate(event.target);
            if (attempted || removed) refreshErrors();
            else refresh();
        });
        // Joomla hides and shows dependent settings on "change" of the field itself, so before this.
        form.addEventListener('change', (event) => {
            if (event.target === search || event.target === only) return;
            refresh();
            // Not the whole search: with "changed", a setting would disappear while it is being changed.
            settings.forEach(updateIdle);
        });
        form.addEventListener('focusout', (event) => { if (event.target.closest('[data-uddeim-setting]')) window.setTimeout(refresh, 200); });

        // Restore only representable values into controls, never into the stored config.
        for (const [key, entry] of Object.entries(Joomla.getOptions('uddeim.validationDraft', {}))) {
            const setting = settings.get(key);
            if (!setting?.fields.length) continue;
            const first = setting.fields[0];
            if (isRules(setting)) setValue(setting, JSON.stringify(entry));
            else if (Array.isArray(entry)) {
                if (first.type === 'checkbox') setValue(setting, entry.join(','));
            } else if ((first.type === 'radio' && setting.fields.some((field) => field.value === entry))
                || ['text', 'number'].includes(first.type)
                || (first.tagName === 'SELECT' && [...first.options].some((option) => option.value === entry))) {
                setValue(setting, entry);
            }
        }

        // After the values above: a change of a setting removes its error.
        Object.entries(Joomla.getOptions('uddeim.validationFeedback', {})).forEach(([key, error]) => serverErrors.set(key, error));
        refreshErrors();
        show();
        if (!search.value) {
            const group = linkedGroup();
            if (group) group.scrollIntoView();
            // Firefox has already scrolled to the tab while all tabs were still shown.
            else if (known(fromAddress())) window.scrollTo({ top: 0, behavior: 'instant' });
        }

        // After the Back button, Chrome fills in what was typed before, without an event. Count these changes, and
        // let Joomla hide and show the dependent settings.
        window.addEventListener('pageshow', () => settings.forEach((setting) => {
            if (!isChanged(setting)) return;
            const { fields } = setting;
            (fields.find((field) => field.type === 'radio' && field.checked) ?? fields[0]).dispatchEvent(new Event('change', { bubbles: true }));
        }));

        document.getElementById('toolbar-save')?.addEventListener('click', () => {
            attempted = true;
            serverErrors.clear();
            const first = [...refreshErrors().keys()][0];
            if (first === undefined) return;
            reveal(settings.get(first));
            summary.scrollIntoView({ block: 'center' });
        });
    };
    // Joomla creates document.formvalidator on DOMContentLoaded as well, just before this.
    document.addEventListener('DOMContentLoaded', init, { once: true });
})();
