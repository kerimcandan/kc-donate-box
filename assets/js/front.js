(function () {
  'use strict';
  function fallback(text) {
    var area = document.createElement('textarea');
    area.value = text;
    area.style.position = 'fixed';
    area.style.left = '-9999px';
    document.body.appendChild(area);
    try {
      area.select();
      return document.execCommand('copy') === true;
    } catch (error) {
      return false;
    } finally {
      area.remove();
    }
  }
  document.addEventListener('click', async function (event) {
    var button = event.target.closest('.kcdobo-box .kc-copy');
    if (!button || !button.dataset.copy) return;
    var ok = false;
    try {
      await navigator.clipboard.writeText(button.dataset.copy);
      ok = true;
    } catch (error) {
      ok = fallback(button.dataset.copy);
      button.focus();
    }
    var original = button.dataset.original || button.textContent;
    button.dataset.original = original;
    button.textContent = ok ? button.dataset.ok : button.dataset.error;
    clearTimeout(button.kcdoboTimer);
    button.kcdoboTimer = setTimeout(function () { button.textContent = original; }, 2500);
  });
})();
