/* uddeIM - GNU/GPLv3, see LICENSES folder.
 * Checks the chosen attachments in the browser before the message is sent:
 * not more files than allowed and no file above the maximum size.
 * The server checks the same again. */
((document, Joomla) => {
  'use strict';

  const check = (input) => {
    const max = parseInt(input.dataset.maxFiles, 10) || 1;
    const maxSize = parseInt(input.dataset.maxSize, 10) || 0;
    const files = Array.from(input.files || []);
    let message = '';

    if (files.length > max) {
      message = Joomla.Text._('COM_UDDEIM_ATTACHMENT_TOO_MANY').replace('%d', max);
    } else {
      const big = files.find((file) => maxSize && file.size > maxSize);
      if (big) {
        message = Joomla.Text._('COM_UDDEIM_ATTACHMENT_TOO_LARGE').replace('%s', big.name);
      }
    }

    input.setCustomValidity(message);
    if (message) {
      input.reportValidity();
    }
  };

  document.addEventListener('change', (event) => {
    if (event.target.matches && event.target.matches('input.uddeim-attachment[data-max-files]')) {
      check(event.target);
    }
  });
})(document, Joomla);
