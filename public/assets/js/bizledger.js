'use strict';
(function () {
  // Links that submit a form (logout).
  document.querySelectorAll('[data-submit]').forEach(el => el.addEventListener('click', e => {
    e.preventDefault();
    document.getElementById(el.dataset.submit).submit();
  }));

  // Ask before destructive actions.
  let pending = null;
  const modalEl = document.getElementById('confirmModal');
  document.addEventListener('submit', e => {
    const form = e.target;
    if (form.dataset.confirm) {
      e.preventDefault();
      pending = form;
      document.getElementById('confirmText').textContent = form.dataset.confirm;
      document.getElementById('confirmButton').textContent = form.dataset.confirmButton || 'Confirm';
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
      return;
    }
    // Stop double submission. Deferred so the clicked button's value is still sent.
    if (!e.defaultPrevented && form.method === 'post') lock(form);
  });
  document.getElementById('confirmButton').addEventListener('click', e => {
    if (pending) { e.target.disabled = true; pending.submit(); }
  });
  function lock(form) {
    setTimeout(() => form.querySelectorAll('button:not([type=button])').forEach(b => { b.disabled = true; }), 0);
  }
  // Coming back with the browser's Back button restores the page as it was left.
  window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });

  // Reopen a modal whose form failed validation.
  document.querySelectorAll('.modal[data-open]').forEach(m => bootstrap.Modal.getOrCreateInstance(m).show());

  // Show a block only for one value of a select.
  document.querySelectorAll('[data-toggle-target]').forEach(select => {
    const target = document.querySelector(select.dataset.toggleTarget);
    const update = () => target.classList.toggle('d-none', select.value !== select.dataset.toggleValue);
    select.addEventListener('change', update);
    update();
  });

  // Invoice page: print and PDF use the chosen template.
  const picker = document.getElementById('printTemplate');
  if (picker) {
    const apply = () => document.querySelectorAll('[data-template-link]').forEach(a => {
      const url = new URL(a.href);
      url.searchParams.set('template', picker.value);
      a.href = url.toString();
    });
    picker.addEventListener('change', apply);
    apply();
  }

  // Scale template previews to the width of their card.
  const thumbs = document.querySelectorAll('.template-thumb');
  const scale = () => thumbs.forEach(t => { t.firstElementChild.style.transform = 'scale(' + t.clientWidth / 860 + ')'; });
  if (thumbs.length) { scale(); window.addEventListener('resize', scale); }

  // Product form: suggest the FBR units allowed for the HS code.
  const hsInput = document.querySelector('[data-hs-code]'), unitList = document.getElementById('fbrUnits');
  if (hsInput && unitList) {
    const loadUnits = async () => {
      const hs = hsInput.value.trim();
      try {
        const res = await fetch(unitList.dataset.url + (/^\d{4}\.\d{4}$/.test(hs) ? '?hs_code=' + hs : ''), { headers: { Accept: 'application/json' } });
        if (res.ok) unitList.replaceChildren(...(await res.json()).map(u => new Option(u, u)));
      } catch { /* suggestions are optional */ }
    };
    hsInput.addEventListener('change', loadUnits);
    loadUnits();
  }

  // FBR sandbox tests: put the scenario's sale type into the JSON.
  const scenario = document.querySelector('[data-scenario-picker]');
  if (scenario) {
    const types = JSON.parse(scenario.dataset.types), box = document.getElementById('json');
    const apply = () => {
      try {
        const data = JSON.parse(box.value);
        data.items.forEach(item => { if (!item.saleType || Object.values(types).includes(item.saleType)) item.saleType = types[scenario.value]; });
        box.value = JSON.stringify(data, null, 4);
      } catch { /* leave JSON that is being edited alone */ }
    };
    scenario.addEventListener('change', apply);
    apply();
  }
})();
