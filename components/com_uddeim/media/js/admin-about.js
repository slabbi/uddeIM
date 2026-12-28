// uddeIM - GNU/GPLv3, see LICENSES folder.
// About uddeIM: copy the versions, for a question on a forum. Without a secure address the browser does not allow it, then the button stays hidden.
document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('uddeim-copy');

    if (!button || !navigator.clipboard) {
        return;
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        navigator.clipboard.writeText(button.dataset.text).then(() => Joomla.renderMessages({ message: [button.dataset.done] }));
    });
});
