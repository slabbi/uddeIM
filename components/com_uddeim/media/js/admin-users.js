// uddeIM - GNU/GPLv3, see LICENSES folder.
// User settings: offer to select every user of the list when all users on this page are selected.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('adminForm');
    const bar = document.getElementById('uddeim-all-users');

    if (!form || !bar) {
        return;
    }

    const text = bar.querySelector('span');
    const button = bar.querySelector('button');
    const onPage = text.textContent;
    const questions = [...document.querySelectorAll('joomla-toolbar-button[confirm-message]')].map((item) => [item, item.getAttribute('confirm-message')]);
    const choose = (all) => {
        form.elements.all_users.value = all ? '1' : '';
        text.textContent = all ? bar.dataset.chosen : onPage;
        button.hidden = all;
        questions.forEach(([item, question]) => item.setAttribute('confirm-message', all ? `${bar.dataset.confirm} ${question}` : question));
    };

    button.addEventListener('click', () => choose(true));
    // After Joomla's own script has changed the boxes. Any change ends the choice of all users.
    form.addEventListener('click', (event) => {
        if (event.target.matches('input[type="checkbox"]')) {
            setTimeout(() => {
                choose(false);
                bar.hidden = [...form.querySelectorAll('tbody input[type="checkbox"]')].some((box) => !box.checked);
            });
        }
    });
});
