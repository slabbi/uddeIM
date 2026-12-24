/* uddeIM native Unicode emoji picker. GPL-3.0-or-later. */
(function(root){
  'use strict';
  const points = text => Array.from(text).length;
  const wellFormed = text => !/[\uD800-\uDFFF]/u.test(text);
  function insert(value, start, end, emoji, max = 0) {
    if (typeof value !== 'string' || typeof emoji !== 'string' || !emoji || !wellFormed(value) || !wellFormed(emoji)) return {ok:false, reason:'unicode'};
    if (!Number.isInteger(max) || max < 0 || !Number.isInteger(start) || !Number.isInteger(end) || start < 0 || end < start || end > value.length) return {ok:false, reason:'selection'};
    if (!wellFormed(value.slice(0,start)) || !wellFormed(value.slice(end))) return {ok:false, reason:'selection'};
    const next = value.slice(0,start) + emoji + value.slice(end);
    if (max && points(next) > max) return {ok:false, reason:'limit'};
    return {ok:true,value:next,caret:start+emoji.length,points:points(next)};
  }
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = {points, insert};
    return;
  }
  // Keep the full catalogue usable if the category enhancement is unavailable.
  function initCategories(parent) {
    parent.querySelectorAll('.uddeim-emoji-picker').forEach(picker => {
      const select = picker.querySelector('.uddeim-emoji-category');
      const groups = Array.from(picker.querySelectorAll('.uddeim-emoji-group'));
      if (!select || !groups.length) return;
      function showCategory() {
        groups.forEach(group => { group.hidden = group.dataset.category !== select.value; });
        picker.querySelector('.uddeim-emoji-panel').scrollTop = 0;
      }
      select.addEventListener('change', showCategory);
      showCategory();
      select.hidden = false;
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => initCategories(document));
  else initCategories(document);
  // The short form adds its picker later.
  document.addEventListener('uddeim:emoji-added', event => initCategories(event.target));
  const composing = new WeakSet();
  document.addEventListener('compositionstart', event => composing.add(event.target));
  document.addEventListener('compositionend', event => composing.delete(event.target));
  document.addEventListener('click', function(event) {
    const button = event.target.closest('.uddeim-emoji-button');
    if (!button) return;
    const picker = button.closest('.uddeim-emoji-picker');
    const form = button.form;
    if (!picker || !form || (form.name !== 'sendeform' && !form.classList.contains('uddeim-quick-form'))) return;
    const field = form.elements.pmessage;
    if (!field || field.tagName !== 'TEXTAREA' || field.disabled || field.readOnly || composing.has(field)) return;
    const status = picker.querySelector('.uddeim-emoji-status');
    const result = insert(field.value, field.selectionStart, field.selectionEnd, button.dataset.emoji, Number(picker.dataset.max));
    if (!result.ok) {
      if (result.reason === 'limit') status.textContent = picker.dataset.limit;
      return;
    }
    status.textContent = '';
    field.value = result.value;
    field.focus();
    field.setSelectionRange(result.caret, result.caret);
    field.dispatchEvent(new Event('input', {bubbles:true}));
  });
})(typeof globalThis !== 'undefined' ? globalThis : this);
