/**
 * uddeIM - "Adjust" on the page "My overview": shows each choice on the page before it is saved.
 * Without JavaScript, the page changes after saving.
 */
(() => {
  'use strict';

  const details = document.querySelector('#uddeim .uddeim-home-adjust');
  const form = details?.querySelector('form');

  if (!form) {
    return;
  }

  const find = (root) => root.querySelector('.uddeim-home-columns');
  const original = find(document);
  let request;

  form.addEventListener('change', async () => {
    const url = new URL(form.dataset.preview, location.href);
    url.searchParams.set('preview', '1');

    for (const [name, value] of new FormData(form)) {
      if (/^(lines|shown)\[/.test(name)) {
        url.searchParams.set(name, value);
      }
    }

    request?.abort();
    request = new AbortController();
    const { signal } = request;

    try {
      const response = await fetch(url, { signal });
      const html = await response.text();
      const columns = find(new DOMParser().parseFromString(html, 'text/html'));

      if (columns && !signal.aborted) {
        find(document).replaceWith(document.importNode(columns, true));
      }
    } catch (error) {
      // A newer choice, or no connection: saving still works or shows what is wrong.
    }
  });

  // "Cancel", or closing without saving: back to what is stored.
  form.addEventListener('reset', () => {
    request?.abort();
    find(document).replaceWith(original);
    details.open = false;
  });
  details.addEventListener('toggle', () => {
    if (!details.open) {
      form.reset();
    }
  });
})();
