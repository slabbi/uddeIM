// uddeIM - GNU/GPLv3, see LICENSES folder.
// Message encryption key: locked until the administrator opens it and confirms the warning.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-uddeim-cryptkey]').forEach((group) => {
        const id = group.dataset.uddeimCryptkey;
        const field = document.getElementById(id);
        const button = document.getElementById(`${id}-edit`);
        const warning = document.getElementById(`${id}-warning`);
        const confirm = document.getElementById(`${id}-confirm`);
        if (!field || !button || !warning || !confirm) return;
        const lock = () => { field.value = field.defaultValue; field.disabled = true; field.type = 'password'; confirm.checked = false; };
        button.addEventListener('click', () => {
            warning.hidden = !warning.hidden;
            button.setAttribute('aria-expanded', String(!warning.hidden));
            confirm.disabled = warning.hidden;
            if (warning.hidden) lock();
            else confirm.focus();
        });
        confirm.addEventListener('change', () => {
            if (!confirm.checked) { lock(); return; }
            field.disabled = false; field.type = 'text'; field.focus();
        });
    });
});
