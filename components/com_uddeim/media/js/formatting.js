/* uddeIM: buttons for BB code above the message. GPL-3.0-or-later. */
(() => {
  'use strict';

  const fieldOf = element => {
    const field = element.form?.elements.pmessage;
    return field && !field.disabled && !field.readOnly ? field : null;
  };
  const openTag = tag => `\\[${tag}(?:=[^\\]]*)?\\]`;
  const before = (tag, text) => text.match(new RegExp(openTag(tag) + '$', 'i'))?.[0].length ?? -1;
  const after = (tag, text) => text.toLowerCase().startsWith(`[/${tag}]`) ? tag.length + 3 : -1;

  /** Position of the end tag when the cursor is inside this tag, otherwise -1. */
  function endOf(tag, field) {
    if (field.selectionStart !== field.selectionEnd) return -1;
    const last = [...field.value.slice(0, field.selectionStart).matchAll(new RegExp(`${openTag(tag)}|\\[/${tag}\\]`, 'gi'))].pop();
    return !last || last[0][1] === '/' ? -1 : field.value.toLowerCase().indexOf(`[/${tag}]`, field.selectionStart);
  }

  /** Replace a part of the text and select a part of the result. The browser can undo it with Ctrl+Z. */
  function replace(bar, field, start, end, text, from, to) {
    const max = Number(bar.dataset.max);
    const next = field.value.slice(0, start) + text + field.value.slice(end);
    const status = bar.querySelector('.uddeim-format-status');
    const tooLong = max > 0 && text.length > end - start && Array.from(next).length > max;
    if (status) status.textContent = tooLong ? bar.dataset.limit : '';
    field.focus();
    if (tooLong) return;
    field.setSelectionRange(start, end);
    if (!document.execCommand(text ? 'insertText' : 'delete', false, text) || field.value !== next) {
      field.value = next;
      field.dispatchEvent(new Event('input', {bubbles: true}));
    }
    field.setSelectionRange(from, to);
  }

  function apply(bar, field, tag, value) {
    const text = field.value;
    let start = field.selectionStart;
    let end = field.selectionEnd;
    // a double click also selects the space after the word
    while (end > start && /\s/.test(text[end - 1])) end--;
    while (start < end && /\s/.test(text[start])) start++;

    const close = `[/${tag}]`;
    let selected = text.slice(start, end);
    let open = value ? `[${tag}=${value}]` : `[${tag}]`;
    let first = before(tag, text.slice(0, start));
    let last = after(tag, text.slice(end));

    // the tags can also be a part of the selection
    if (first < 0 || last < 0) {
      const inside = selected.match(new RegExp(`^(${openTag(tag)})((?:(?!\\[/?${tag}[=\\]])[^])*)\\[/${tag}\\]$`, 'i'));
      if (inside) {
        start += inside[1].length;
        end -= close.length;
        selected = inside[2];
        first = inside[1].length;
        last = close.length;
      }
    }
    if (first >= 0 && last >= 0) {
      // these words have the tag: remove it, or change the colour or size
      const same = !value || text.slice(start - first, start).toLowerCase() === open.toLowerCase();
      if (same && selected === '' && value) return field.focus();
      const from = start - first + (same ? 0 : open.length);
      return replace(bar, field, start - first, end + last, same ? selected : open + selected + close, from, from + selected.length);
    }
    const leave = value ? -1 : endOf(tag, field);
    if (leave >= 0) {
      // inside the tag and nothing selected: go on after it
      field.focus();
      return field.setSelectionRange(leave + close.length, leave + close.length);
    }
    if (tag === 'url' && selected && !/^(?:https?:\/\/|www\.)\S+$/i.test(selected)) {
      // the selected words are the text of the link, the address must still be typed
      open = '[url=https://]';
      return replace(bar, field, start, end, open + selected + close, start + 5, start + open.length - 1);
    }
    replace(bar, field, start, end, open + selected + close, start + open.length, start + open.length + selected.length);
  }

  function showState(form) {
    const field = form?.elements.pmessage;
    form?.querySelectorAll('.uddeim-format [aria-pressed]').forEach(button => {
      button.setAttribute('aria-pressed', String(!!field && endOf(button.dataset.tag, field) >= 0));
    });
  }

  document.addEventListener('click', event => {
    const menu = event.target.closest?.('.uddeim-format-menu');
    document.querySelectorAll('.uddeim-format-menu[open]').forEach(other => { if (other !== menu) other.open = false; });
    const button = event.target.closest?.('.uddeim-format [data-tag]');
    const field = button && fieldOf(button);
    if (!field) return;
    if (menu) menu.open = false;
    apply(button.closest('.uddeim-format'), field, button.dataset.tag, button.dataset.value);
    showState(button.form);
  });

  document.addEventListener('keydown', event => {
    const menu = event.target.closest?.('.uddeim-format-menu[open]');
    if (event.key === 'Escape' && menu) {
      menu.open = false;
      menu.querySelector('summary').focus();
      return;
    }
    if (event.target.name !== 'pmessage' || event.isComposing || event.altKey || event.shiftKey || !(event.ctrlKey || event.metaKey)) return;
    const bar = event.target.form?.querySelector('.uddeim-format');
    if (!bar || !/^[biu]$/i.test(event.key) || !fieldOf(event.target)) return;
    event.preventDefault();
    apply(bar, event.target, event.key.toLowerCase());
    showState(event.target.form);
  });

  // leaving the menu with the Tab key closes it
  document.addEventListener('focusout', event => {
    const menu = event.target.closest?.('.uddeim-format-menu[open]');
    if (menu && event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false;
  });

  ['selectionchange', 'keyup', 'mouseup', 'input'].forEach(name => document.addEventListener(name, () => {
    if (document.activeElement?.name === 'pmessage') showState(document.activeElement.form);
  }));
})();
