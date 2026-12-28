// uddeIM - GNU/GPLv3, see LICENSES folder.
// The page "E-mail templates": choose an e-mail, change its look and texts, and see the real e-mail at once.
(() => {
    'use strict';

    const form = document.getElementById('adminForm');
    const root = document.getElementById('uddeim-mails');
    if (!form || !root) return;

    const options = Joomla.getOptions('uddeim.mails');
    const own = JSON.parse(JSON.stringify(Array.isArray(options.own) ? {} : options.own));
    const get = (id) => document.getElementById(id);
    const all = (selector) => [...root.querySelectorAll(selector)];
    const language = get('uim-language');
    const frame = get('uim-example');
    const fields = get('uim-fields');
    const oneLine = ['subject', 'heading', 'button'];
    let active = '';
    let range = null;
    let request = null;
    let timer = 0;

    const type = () => form.elements.type.value;
    const style = () => form.elements.config_mailhtml.value;
    const plain = () => style() === '0';
    const standard = (name) => options.defaults[language.value][type()][name === 'subject' && plain() ? 'plainSubject' : name];
    const text = (name) => own[language.value]?.[type()]?.[name] ?? standard(name);
    const names = () => plain() ? ['subject', 'text'] : ['subject', 'heading', 'intro', 'outro', 'button'].filter((name) => name in options.defaults[language.value][type()]);
    const tags = () => options.tags[plain() ? `${type()}.text` : type()];

    // ----- texts -----

    const store = (name, value) => {
        const types = own[language.value] ??= {};
        const texts = types[type()] ??= {};
        if (value === standard(name) || (value.trim() === '' && ['subject', 'button', 'text'].includes(name))) delete texts[name];
        else texts[name] = value;
        if (!Object.keys(texts).length) delete types[type()];
        if (!Object.keys(types).length) delete own[language.value];
        form.elements.config_mailtexts.value = Object.keys(own).length ? JSON.stringify(own) : '';
        marks();
        refresh();
    };

    const chip = (tag, label) => {
        const element = document.createElement('span');
        element.className = 'uim-tag';
        element.contentEditable = 'false';
        element.dataset.tag = tag;
        element.textContent = label;
        return element;
    };

    const fill = (editor, value) => {
        editor.replaceChildren();
        value.split(/(%[a-z]+%|\n)/).forEach((part) => {
            if (part === '\n') editor.append(document.createElement('br'));
            else if (tags()[part]) editor.append(chip(part, tags()[part]));
            else if (part) editor.append(part);
        });
        // A browser only shows a line break at the end when something follows it.
        if (value.endsWith('\n')) editor.append(document.createElement('br'));
    };

    const read = (node) => [...node.childNodes].map((child) => {
        if (child.nodeType === Node.TEXT_NODE) return child.data;
        if (child.dataset?.tag) return child.dataset.tag;
        if (child.nodeName === 'BR') return '\n';
        return (child.nodeName === 'DIV' && child.previousSibling ? '\n' : '') + read(child);
    }).join('').replace(/\u00a0/g, ' ');

    const changed = (editor) => {
        const value = read(editor).replace(/\n$/, '');
        if (value === '') editor.replaceChildren();
        store(editor.dataset.field, value);
    };

    const caretToEnd = (editor) => {
        const end = document.createRange();
        end.selectNodeContents(editor);
        end.collapse(false);
        select(end);
    };

    const select = (next) => {
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(next);
        range = next.cloneRange();
    };

    const editors = () => {
        fields.replaceChildren(...names().map((name) => {
            const box = document.createElement('div');
            const label = document.createElement('span');
            const editor = document.createElement('div');
            const labelKey = name === 'intro' && 'outro' in options.defaults[language.value][type()] ? 'introquote' : name;
            box.className = 'uim-field';
            label.className = 'uim-label';
            label.id = `uim-label-${name}`;
            label.textContent = options.labels[labelKey];
            editor.className = `uim-editor${oneLine.includes(name) ? '' : ' uim-long'}`;
            editor.contentEditable = 'true';
            editor.dataset.field = name;
            editor.lang = language.value;
            editor.setAttribute('role', 'textbox');
            editor.setAttribute('aria-multiline', String(!oneLine.includes(name)));
            editor.setAttribute('aria-labelledby', label.id);
            if (['heading', 'intro', 'outro'].includes(name)) editor.dataset.placeholder = options.labels.empty;
            fill(editor, text(name));
            box.append(label, editor);
            return box;
        }));
        get('uim-tags').replaceChildren(...Object.entries(tags()).map(([tag, label]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'uim-tag';
            button.dataset.insert = tag;
            button.textContent = label;
            return button;
        }));
        active = '';
        range = null;
    };

    const marks = () => {
        const texts = own[language.value] ?? {};
        all('[data-type]').forEach((button) => {
            button.setAttribute('aria-current', String(button.dataset.type === type()));
            button.querySelector('.uim-dot').hidden = !texts[button.dataset.type];
        });
        get('uim-reset').hidden = !names().some((name) => name in (texts[type()] ?? {}));
    };

    const tab = (id) => ['look', 'texts'].forEach((name) => {
        const button = get(`uim-tab-${name}`);
        button.setAttribute('aria-selected', String(name === id));
        button.tabIndex = name === id ? 0 : -1;
        get(`uim-${name}`).hidden = name !== id;
    });

    const edit = (name) => {
        tab('texts');
        const editor = fields.querySelector(`[data-field="${name}"]`);
        if (!editor) return;
        editor.focus();
        caretToEnd(editor);
    };

    fields.addEventListener('input', (event) => changed(event.target));
    fields.addEventListener('focusin', (event) => { active = event.target.dataset.field; highlight(); });
    fields.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (!oneLine.includes(event.target.dataset.field)) document.execCommand('insertLineBreak');
    });
    fields.addEventListener('paste', (event) => {
        event.preventDefault();
        const pasted = event.clipboardData.getData('text/plain').replace(/\r\n?/g, '\n');
        document.execCommand('insertText', false, oneLine.includes(event.target.closest('[data-field]').dataset.field) ? pasted.replace(/\s+/g, ' ') : pasted);
    });
    // Dropped content can have a layout of its own.
    fields.addEventListener('drop', (event) => event.preventDefault());
    document.addEventListener('selectionchange', () => {
        const selection = window.getSelection();
        if (selection.rangeCount && fields.contains(selection.anchorNode)) range = selection.getRangeAt(0).cloneRange();
    });
    // Keep the cursor in the text while a placeholder is clicked.
    get('uim-tags').addEventListener('mousedown', (event) => event.preventDefault());
    get('uim-tags').addEventListener('click', (event) => {
        const tag = event.target.dataset.insert;
        if (!tag) return;
        const editor = fields.querySelector(`[data-field="${active || (plain() ? 'text' : 'intro')}"]`);
        editor.focus();
        if (!range || !editor.contains(range.startContainer)) caretToEnd(editor);
        const place = range;
        const element = chip(tag, tags()[tag]);
        place.deleteContents();
        place.insertNode(element);
        place.setStartAfter(element);
        place.collapse(true);
        select(place);
        changed(editor);
    });
    get('uim-reset').addEventListener('click', () => {
        names().forEach((name) => store(name, standard(name)));
        editors();
        fields.querySelector('.uim-editor').focus();
    });

    // ----- example -----

    const send = async (task, signal) => {
        const body = new FormData(form);
        body.set('task', task);
        const response = await fetch(options.url, { method: 'POST', body, signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const answer = await response.json();
        if (!answer.success) throw new Error(answer.message || options.labels.error);
        return answer.data;
    };

    const status = (message) => {
        get('uim-status').textContent = message;
        get('uim-status').hidden = message === '';
    };

    const highlight = () => {
        const nodes = [...root.querySelectorAll('.uim-window [data-uddeim-field]'), ...(frame.contentDocument?.querySelectorAll('[data-uddeim-field]') ?? [])];
        nodes.forEach((node) => node.classList.toggle('uim-on', node.dataset.uddeimField === active && !get('uim-texts').hidden));
    };

    const fit = () => {
        const page = frame.contentDocument?.body?.firstElementChild;
        if (page) frame.style.height = `${Math.ceil(page.getBoundingClientRect().height)}px`;
    };

    frame.addEventListener('load', () => {
        const page = frame.contentDocument;
        if (!page?.body) return;
        const css = page.createElement('style');
        css.textContent = '[data-uddeim-field]{cursor:pointer}[data-uddeim-field]:hover,.uim-on{outline:2px solid #5b9be0;outline-offset:3px}html{overflow:hidden}';
        page.head.append(css);
        // Links do not work in the example. A click on a text opens it.
        page.addEventListener('click', (event) => {
            event.preventDefault();
            const field = event.target.closest('[data-uddeim-field]');
            if (field) edit(field.dataset.uddeimField);
        });
        page.querySelectorAll('a').forEach((link) => { link.tabIndex = -1; });
        page.querySelectorAll('img').forEach((image) => image.addEventListener('load', fit));
        highlight();
        fit();
    });
    new ResizeObserver(fit).observe(frame);

    const show = async () => {
        request?.abort();
        const current = request = new AbortController();
        try {
            const mail = await send('mails.preview', current.signal);
            get('uim-subject').textContent = mail.subject;
            get('uim-plain').textContent = mail.text;
            get('uim-plain').hidden = mail.html !== '';
            frame.hidden = mail.html === '';
            if (mail.html !== '') frame.srcdoc = mail.html;
            else highlight();
            status('');
        } catch (error) {
            if (!current.signal.aborted) status(error.message);
        }
    };
    const refresh = () => { clearTimeout(timer); timer = setTimeout(show, 180); };

    // ----- look -----

    const look = () => {
        const logo = form.elements.uim_logo.value;
        get('uim-own').hidden = style() !== '2';
        get('uim-logo').hidden = plain();
        all('[data-logo]').forEach((part) => { part.hidden = part.dataset.logo !== logo; });
        form.elements.config_maillogo.value = logo === 'own' ? form.elements.maillogo_image.value : logo;
        const thumb = root.querySelector('.uim-thumb-own');
        thumb.style.setProperty('--uim-colour', form.elements.config_mailcolour.value);
        thumb.style.setProperty('--uim-back', form.elements.config_mailback.value);
    };

    root.addEventListener('change', (event) => {
        if (event.target === language) {
            editors();
            marks();
        } else if (event.target.name === 'config_mailhtml') {
            editors();
            marks();
        } else if (fields.contains(event.target)) {
            return;
        }
        look();
        refresh();
    });
    all('.uim-other').forEach((other) => {
        const [radio, picker] = other.querySelectorAll('input');
        const choose = () => {
            radio.value = picker.value;
            radio.checked = true;
            other.querySelector('span').style.background = picker.value;
            look();
            refresh();
        };
        picker.addEventListener('input', choose);
    });

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const field = event.target.closest('.uim-window [data-uddeim-field]');
        if (field) {
            edit(field.dataset.uddeimField);
        } else if (button?.dataset.type) {
            form.elements.type.value = button.dataset.type;
            editors();
            marks();
            refresh();
        } else if (button?.dataset.width) {
            all('[data-width]').forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
            root.querySelector('.uim-window').classList.toggle('uim-phone', button.dataset.width === 'phone');
        } else if (button?.getAttribute('role') === 'tab') {
            tab(button.id.replace('uim-tab-', ''));
            highlight();
        }
    });
    root.querySelector('.uim-tabs').addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const next = get(get('uim-tab-look').tabIndex === 0 ? 'uim-tab-texts' : 'uim-tab-look');
        tab(next.id.replace('uim-tab-', ''));
        next.focus();
        highlight();
    });

    // The test e-mail does not leave the page, so changes that are not saved stay.
    const submit = Joomla.submitbutton;
    Joomla.submitbutton = (task, ...rest) => {
        if (task !== 'mails.test') {
            submit(task, ...rest);
            return;
        }
        send(task)
            .then((message) => Joomla.renderMessages({ message: [message] }))
            .catch((error) => Joomla.renderMessages({ error: [error.message] }));
    };

    editors();
    marks();
    look();
    show();
})();
