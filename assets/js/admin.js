(function () {
  'use strict';
  const form = document.getElementById('kcdobo-form');
  if (!form) return;
  const preview = document.getElementById('kcdobo-preview');
  let timer;
  let revision = 0;

  function refreshFields() {
    form.querySelectorAll('.kcdobo-filter').forEach(group => {
      group.querySelector('.kcdobo-items').hidden =
        !['include', 'exclude'].includes(group.querySelector('select').value);
    });
    form.querySelectorAll('.kcdobo-row').forEach(row => {
      const upload = row.querySelector('.kcdobo-upload');
      if (!upload) return;
      upload.hidden = row.querySelector('[name$="[qr_mode]"]').value !== 'upload';
      row.querySelector('.kcdobo-scheme').hidden =
        row.querySelector('[name$="[type]"]').value !== 'custom';
    });
  }
  function update() {
    refreshFields();
    clearTimeout(timer);
    const current = ++revision;
    const box = preview.querySelector('.kcdobo-box');
    const chosen = form.querySelector('[name="kcdobo_options[style]"]:checked').value;
    if (box) {
      box.className = 'kc-donate-box kcdobo-box kcdobo-' + chosen +
        (chosen === 'classic' ? ' kc-support-box' : '');
    }
    timer = setTimeout(async () => {
      const body = new FormData(form);
      body.set('action', 'kcdobo_preview');
      body.set('token', form.dataset.token);
      body.delete('kcdobo_options[__import_json]');
      try {
        const response = await fetch(window.ajaxurl, { method: 'POST', body });
        const result = await response.json();
        if (current !== revision) return;
        if (!result.success || typeof result.data !== 'string') throw new Error();
        preview.innerHTML = result.data;
        preview.classList.remove('kcdobo-stale');
      } catch (error) {
        if (current === revision) preview.classList.add('kcdobo-stale');
      }
    }, 350);
  }
  form.querySelectorAll('.kcdobo-repeater').forEach(group => {
    let next = group.querySelectorAll('.kcdobo-row').length;
    const template = group.querySelector('template');
    group.querySelector('.kcdobo-add').addEventListener('click', () => {
      const fragment = template.content.cloneNode(true);
      fragment.querySelectorAll('[name]').forEach(input => {
        input.name = input.name.replace('__INDEX__', String(next));
      });
      const first = fragment.querySelector('input[type="text"]');
      group.insertBefore(fragment, template);
      next++;
      update();
      if (first) first.focus();
    });
    group.addEventListener('click', event => {
      const row = event.target.closest('.kcdobo-row');
      if (!row) return;
      if (event.target.closest('.kcdobo-remove')) {
        row.remove();
        update();
      }
      if (event.target.closest('.kcdobo-pick')) {
        const frame = wp.media({ multiple: false, library: { type: 'image' } });
        frame.on('select', () => {
          row.querySelector('[name$="[qr_url]"]').value = frame.state().get('selection').first().get('url');
          update();
        });
        frame.open();
      }
    });
  });
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  preview.addEventListener('click', event => event.preventDefault());
  refreshFields();
})();
