// uddeIM - GNU/GPLv3, see LICENSES folder.
// Check report: choose what and whose data to repair.
document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-bs-target="#uddeim-maintenance-repair"]');
    const warning = document.getElementById('uddeim-repair-others-warning');
    const checks = [...document.querySelectorAll('#uddeim-checks input[name="repair[]"]')].map((box) => ({
        box,
        only: document.querySelector(`input[name="only[${box.value}]"]`),
        users: [...document.querySelectorAll(`#uddeim-checks input[data-check="${box.value}"]`)],
    }));
    const show = () => {
        document.getElementById('uddeim-repair-list').replaceChildren(...checks.filter((check) => check.box.checked).map(({ box, users }) => {
            const item = document.createElement('li');
            item.textContent = box.indeterminate ? box.dataset.some.replace('{n}', users.filter((user) => user.checked).length) : box.dataset.all;
            return item;
        }));
        button.disabled = !checks.some((check) => check.box.checked);
    };
    checks.forEach(({ box, only, users }) => {
        // Everyone found, also the users that are not shown.
        let everyone = box.checked;
        const update = () => {
            const chosen = users.filter((user) => user.checked);
            const some = chosen.length > 0 && !everyone;
            box.indeterminate = some;
            if (only) {
                // Empty means everyone.
                only.value = some ? chosen.map((user) => user.value).join(',') : '';
            }
            if (box.value === 'others') {
                warning.hidden = !box.checked;
                warning.textContent = warning.dataset.text.replace('{n}', some ? chosen.reduce((sum, user) => sum + Number(user.dataset.number), 0) : warning.dataset.number);
            }
            show();
        };
        box.addEventListener('change', () => {
            everyone = box.checked;
            users.forEach((user) => { user.checked = box.checked; });
            update();
        });
        users.forEach((user) => user.addEventListener('change', () => {
            box.checked = users.some((other) => other.checked);
            everyone = users.length === Number(box.dataset.total) && users.every((other) => other.checked);
            update();
        }));
        update();
    });
});
