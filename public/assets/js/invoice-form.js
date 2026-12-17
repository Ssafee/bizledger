'use strict';
/*
 * Invoice builder. The totals here are only a preview; the server recalculates
 * everything on save. Amounts use BigInt so the preview matches the server exactly.
 */
(function () {
  const cfg = JSON.parse(document.getElementById('invoiceConfig').textContent);
  const form = document.getElementById('invoiceForm');
  const tbody = document.querySelector('#lines tbody');
  const $ = id => document.getElementById(id);

  // ---- Decimal helpers ----
  const clean = v => {
    v = String(v ?? '').trim();
    if (v.startsWith('.')) v = '0' + v;
    return v.endsWith('.') ? v.slice(0, -1) : v;
  };
  // "12.5" with 2 decimals => 1250n. Anything invalid counts as zero in the preview.
  const units = (v, scale) => {
    const m = /^(\d+)(?:\.(\d+))?$/.exec(clean(v));
    if (!m || (m[2] || '').length > scale) return 0n;
    return BigInt(m[1] + (m[2] || '').padEnd(scale, '0'));
  };
  const divRound = (a, b) => (a * 2n + b) / (b * 2n);
  const money = cents => {
    const neg = cents < 0n, s = (neg ? -cents : cents).toString().padStart(3, '0');
    return 'PKR ' + (neg ? '-' : '') + s.slice(0, -2).replace(/\B(?=(\d{3})+$)/g, ',') + '.' + s.slice(-2);
  };

  // ---- Autocomplete, shared by products and customers ----
  function autocomplete(input, opts) {
    const box = document.createElement('div');
    const boxId = 'suggest-' + Math.random().toString(36).slice(2);
    box.className = 'suggest d-none'; box.id = boxId; box.setAttribute('role', 'listbox');
    document.body.appendChild(box);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', boxId);
    let items = [], active = -1, timer, request = 0;

    const close = () => { request++; clearTimeout(timer); box.classList.add('d-none'); input.setAttribute('aria-expanded', 'false'); active = -1; };
    const place = () => {
      const r = input.getBoundingClientRect();
      Object.assign(box.style, { left: r.left + 'px', top: r.bottom + 2 + 'px', width: Math.max(r.width, Math.min(320, innerWidth - r.left - 8)) + 'px' });
    };
    const mark = i => {
      active = i;
      [...box.querySelectorAll('[role=option]')].forEach((o, n) => {
        o.setAttribute('aria-selected', n === i);
        if (n === i) { o.scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', o.id); }
      });
    };
    const pick = i => { const item = items[i]; close(); opts.onPick(item); };
    const load = async () => {
      const mine = ++request, term = input.value.trim();
      try {
        const res = await fetch(opts.url + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' } });
        if (!res.ok || mine !== request || document.activeElement !== input) return;
        items = await res.json();
        if (mine !== request) return;
      } catch { return; }
      box.replaceChildren();
      items.forEach((item, i) => {
        const o = document.createElement('div');
        o.id = boxId + '-' + i; o.setAttribute('role', 'option'); o.setAttribute('aria-selected', 'false');
        opts.render(item).forEach(n => o.appendChild(n));
        o.addEventListener('mousedown', e => { e.preventDefault(); pick(i); });
        box.appendChild(o);
      });
      if (!items.length) {
        const d = document.createElement('div');
        d.className = 'empty'; d.textContent = term ? opts.empty : 'Nothing saved yet.';
        box.appendChild(d);
      }
      active = -1; place(); box.classList.remove('d-none'); input.setAttribute('aria-expanded', 'true');
      if (opts.onResults) opts.onResults(items);
    };
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 180); });
    input.addEventListener('focus', load);
    input.addEventListener('blur', close);
    input.addEventListener('keydown', e => {
      const open = !box.classList.contains('d-none');
      if (e.key === 'ArrowDown' && open && items.length) { e.preventDefault(); mark((active + 1) % items.length); }
      else if (e.key === 'ArrowUp' && open && items.length) { e.preventDefault(); mark((active - 1 + items.length) % items.length); }
      else if (e.key === 'Enter' && open && active >= 0) { e.preventDefault(); e.stopPropagation(); pick(active); }
      else if (e.key === 'Escape' && open) { e.preventDefault(); close(); }
    });
    window.addEventListener('scroll', () => { if (!box.classList.contains('d-none')) place(); }, true);
    return { destroy: () => box.remove() };
  }
  const el = (tag, text, cls) => { const n = document.createElement(tag); n.textContent = text ?? ''; if (cls) n.className = cls; return n; };
  const pair = (title, sub) => { const d = document.createElement('div'); d.append(el('div', title)); if (sub) d.append(el('small', sub)); return d; };

  // ---- Lines ----
  const norm = s => s.trim().replace(/\s+/g, ' ').toLowerCase();
  const known = new Set(); // names confirmed to be in the catalogue
  let counter = 0;

  function addLine(data = {}, errors = {}) {
    const n = ++counter, tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="c-name"><input class="form-control" data-f="name" maxlength="255" autocomplete="off" placeholder="Type a product name" aria-label="Product or service">
        <input class="form-control form-control-sm mt-1" data-f="description" maxlength="1000" placeholder="Description (optional)" aria-label="Description">
        <div class="line-note d-none" data-new><span class="badge bg-label-info">New product</span>
          <span class="form-check d-inline-block ms-2 mb-0"><input class="form-check-input" type="checkbox" data-f="one_off" id="oneoff${n}"><label class="form-check-label" for="oneoff${n}">One-off, do not add to my products</label></span></div>
        ${cfg.fbr ? `<div class="fbr-fields tax-col mt-2">
          <input class="form-control form-control-sm" data-f="hs_code" maxlength="9" placeholder="HS code, 6302.2100" aria-label="HS code">
          <input class="form-control form-control-sm" data-f="fbr_uom" list="fbrUnits" maxlength="100" placeholder="FBR unit" aria-label="FBR unit">
          <select class="form-select form-select-sm wide" data-f="fbr_sale_type" aria-label="FBR sale type"></select>
          <input class="form-control form-control-sm" data-f="fbr_sro_schedule" maxlength="100" placeholder="SRO no. (if any)" aria-label="SRO or schedule number">
          <input class="form-control form-control-sm" data-f="fbr_sro_item" maxlength="50" placeholder="SRO item no." aria-label="SRO item serial number"></div>` : ''}</td>
      <td class="c-unit" data-label="Unit"><input class="form-control" data-f="unit" list="unitList" maxlength="30" aria-label="Unit"></td>
      <td class="c-qty" data-label="Quantity"><input class="form-control" data-f="quantity" inputmode="decimal" aria-label="Quantity"></td>
      <td class="c-price" data-label="Price"><input class="form-control" data-f="unit_price" inputmode="decimal" aria-label="Price"><div class="line-note text-body-secondary" data-last></div></td>
      <td class="c-disc" data-label="Discount"><div class="input-group flex-nowrap"><input class="form-control" data-f="discount_value" inputmode="decimal" placeholder="0" aria-label="Discount"><select class="form-select px-2" style="max-width:68px" data-f="discount_type" aria-label="Discount type"><option value="fixed">Rs</option><option value="percent">%</option></select></div></td>
      <td class="c-tax tax-col" data-label="Tax"><select class="form-select" data-f="tax_rate_id" aria-label="Tax"></select></td>
      <td class="c-total" data-label="Amount"><div class="line-total"></div></td>
      <td class="c-x"><button type="button" class="btn btn-icon btn-text-danger" aria-label="Remove line"><i class="icon-base bx bx-trash"></i></button></td>`;
    const f = k => tr.querySelector(`[data-f="${k}"]`);
    f('name').value = data.name ?? ''; f('description').value = data.description ?? ''; f('unit').value = data.unit ?? (data.name ? '' : 'pcs');
    f('quantity').value = data.quantity ?? '1'; f('unit_price').value = data.unit_price ?? '';
    f('discount_value').value = data.discount_value ?? ''; f('discount_type').value = data.discount_type || 'fixed';
    f('one_off').checked = !!data.one_off;
    tr.dataset.tax = data.tax_rate_id ?? '';
    fillTax(tr);
    const fbrFields = ['hs_code', 'fbr_uom', 'fbr_sale_type', 'fbr_sro_schedule', 'fbr_sro_item'];
    const fillFbr = src => { if (cfg.fbr) fbrFields.forEach(k => { f(k).value = src[k] || (k === 'fbr_sale_type' ? cfg.saleTypes[0] : ''); }); };
    if (cfg.fbr) {
      cfg.saleTypes.forEach(t => f('fbr_sale_type').add(new Option(t, t)));
      fillFbr(data);
      f('fbr_uom').addEventListener('focus', () => loadUnits(f('hs_code').value.trim()));
    }

    const showNew = () => tr.querySelector('[data-new]').classList.toggle('d-none', !f('name').value.trim() || known.has(norm(f('name').value)));
    const ac = autocomplete(f('name'), {
      url: cfg.productUrl, empty: 'Not in your products yet. Keep typing to use it as a new one.',
      render: p => [pair(p.name, p.unit), pair(money(units(p.price, 2)), p.last_price !== null ? 'last sold at' : 'default price')],
      onResults: list => { list.forEach(p => known.add(norm(p.name))); showNew(); },
      onPick: p => {
        known.add(norm(p.name));
        f('name').value = p.name; f('description').value = p.description ?? ''; f('unit').value = p.unit; f('unit_price').value = p.price;
        tr.querySelector('[data-last]').textContent = p.last_price !== null ? 'Last sold at ' + money(units(p.last_price, 2)) : '';
        f('one_off').checked = false;
        fillFbr(p);
        showNew(); update(); f('quantity').focus(); f('quantity').select();
      }
    });
    f('name').addEventListener('input', () => { tr.querySelector('[data-last]').textContent = ''; showNew(); });
    tr.addEventListener('input', update);
    f('tax_rate_id').addEventListener('change', e => { tr.dataset.tax = e.target.value; update(); });
    tr.querySelector('.c-x button').addEventListener('click', () => { ac.destroy(); tr.remove(); if (!tbody.children.length) addLine(); update(); });
    Object.entries(errors).forEach(([k, msg]) => {
      const field = f(k);
      if (!field) return;
      field.classList.add('is-invalid');
      field.closest('td').append(el('div', msg, 'line-error'));
    });
    tbody.appendChild(tr);
    // A draft's existing lines: find out which names are already in the catalogue.
    if (data.name && !data.one_off) {
      fetch(cfg.productUrl + '?q=' + encodeURIComponent(data.name), { headers: { Accept: 'application/json' } })
        .then(r => r.ok ? r.json() : []).then(list => { list.forEach(p => known.add(norm(p.name))); showNew(); }).catch(() => {});
    } else showNew();
    return tr;
  }

  // FBR allows only certain units for each HS code.
  let unitsFor = null;
  async function loadUnits(hs) {
    if (!/^\d{4}\.\d{4}$/.test(hs)) hs = '';
    if (unitsFor === hs) return;
    unitsFor = hs;
    try {
      const res = await fetch(cfg.unitsUrl + (hs ? '?hs_code=' + hs : ''), { headers: { Accept: 'application/json' } });
      const list = res.ok ? await res.json() : [];
      if (unitsFor === hs) $('fbrUnits').replaceChildren(...list.map(u => new Option(u, u)));
    } catch { unitsFor = null; }
  }

  const isTax = () => $('invoice_type').value === 'sales_tax';
  const ratesFor = date => cfg.taxRates.filter(r => r.from <= date && (!r.to || r.to >= date));
  function fillTax(tr) {
    const select = tr.querySelector('[data-f="tax_rate_id"]');
    select.replaceChildren(new Option('No tax', ''));
    ratesFor($('invoice_date').value).forEach(r => select.add(new Option(`${r.name} (${+r.rate}%)`, r.id)));
    select.value = tr.dataset.tax;
    if (select.selectedIndex < 0) select.value = '';
  }

  function update() {
    const tax = isTax();
    form.classList.toggle('no-tax', !tax);
    $('taxWarning')?.classList.toggle('d-none', !tax);
    let subtotal = 0n, discount = 0n, total = 0n;
    const taxes = new Map();
    const date = $('invoice_date').value;
    const further = tax && $('applyFurther')?.checked && cfg.furtherRates.find(r => r.from <= date && (!r.to || r.to >= date));
    [...tbody.children].forEach(tr => {
      const v = k => tr.querySelector(`[data-f="${k}"]`).value;
      const sub = divRound(units(v('quantity'), 3) * units(v('unit_price'), 2), 1000n);
      const dv = units(v('discount_value'), 2);
      const disc = v('discount_type') === 'percent' ? divRound(sub * dv, 10000n) : dv;
      tr.querySelector('[data-f="discount_value"]').classList.toggle('is-invalid', disc > sub);
      const net = sub > disc ? sub - disc : 0n;
      const rate = tax && cfg.taxRates.find(r => String(r.id) === v('tax_rate_id'));
      const t = rate ? divRound(net * units(rate.rate, 3), 100000n) : 0n;
      if (rate) { const key = `${rate.name} (${+rate.rate}%)`; taxes.set(key, (taxes.get(key) ?? 0n) + t); }
      const ft = further && rate && units(rate.rate, 3) > 0n && rate.federal ? divRound(net * units(further.rate, 3), 100000n) : 0n;
      if (ft) { const key = `Further tax (${+further.rate}%)`; taxes.set(key, (taxes.get(key) ?? 0n) + ft); }
      tr.querySelector('.line-total').textContent = money(net + t + ft).replace('PKR ', '');
      subtotal += sub; discount += disc; total += net + t + ft;
    });
    $('tSubtotal').textContent = money(subtotal);
    $('tDiscount').textContent = money(discount);
    $('tGrand').textContent = money(total);
    $('taxRows').replaceChildren(...[...taxes].map(([k, t]) => { const d = el('div', '', 'tax-row'); d.append(el('dt', k), el('dd', money(t))); return d; }));
  }

  const lineErrors = {};
  Object.entries(cfg.errors).forEach(([key, msgs]) => {
    const m = /^items\.(\d+)\.(\w+)$/.exec(key);
    if (m) (lineErrors[m[1]] ??= {})[m[2]] = msgs[0];
  });
  (cfg.lines.length ? cfg.lines : [{}]).forEach((line, i) => addLine(line, lineErrors[i]));
  update();
  $('addLine').addEventListener('click', () => { addLine().querySelector('[data-f="name"]').focus(); update(); });
  $('invoice_type').addEventListener('change', update);
  $('applyFurther')?.addEventListener('change', update);
  $('invoice_date').addEventListener('change', () => { [...tbody.children].forEach(fillTax); update(); });

  // Enter moves on instead of submitting a half-finished invoice.
  form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('input')) e.preventDefault(); });

  form.addEventListener('submit', () => {
    const tax = isTax();
    const lines = [...tbody.children].map(tr => {
      const line = {};
      tr.querySelectorAll('[data-f]').forEach(i => { line[i.dataset.f] = i.type === 'checkbox' ? i.checked : i.value.trim(); });
      ['quantity', 'unit_price', 'discount_value'].forEach(k => { line[k] = clean(line[k]); });
      if (!line.discount_value) { line.discount_value = null; line.discount_type = null; }
      if (!tax || !line.tax_rate_id) line.tax_rate_id = null;
      if (known.has(norm(line.name))) line.one_off = false;
      return line;
    }).filter(l => l.name || l.unit_price || l.description); // ignore rows left empty
    $('itemsJson').value = JSON.stringify(lines);
  });

  // ---- Customer ----
  const search = $('customerSearch'), idField = $('customerId');
  let chosen = null;
  function setCustomer(c) {
    chosen = c;
    idField.value = c ? c.id : '';
    if (c) { search.value = c.name; search.classList.remove('is-invalid'); }
    $('customerInfo').textContent = c ? [c.phone, c.city, c.ntn && 'NTN ' + c.ntn, c.strn && 'STRN ' + c.strn].filter(Boolean).join(', ') : '';
  }
  autocomplete(search, {
    url: cfg.customerUrl, empty: 'No match. Use New to add this customer.',
    render: c => [pair(c.name, [c.phone, c.city].filter(Boolean).join(', '))], onPick: setCustomer
  });
  // Editing the text drops the selection, so the name shown is always the one saved.
  search.addEventListener('input', () => { if (chosen) setCustomer(null); });
  search.addEventListener('blur', () => { if (!chosen) search.value = ''; });
  if (cfg.customer) setCustomer(cfg.customer);

  const modal = $('customerModal');
  let typed = '';
  search.addEventListener('input', () => { typed = search.value; });
  modal.addEventListener('show.bs.modal', () => { if (!chosen) $('qc_name').value = typed; });
  modal.addEventListener('shown.bs.modal', () => $('qc_name').focus());
  $('customerForm').addEventListener('submit', async e => {
    e.preventDefault();
    const f = e.target, btn = f.querySelector('.modal-footer .btn-primary'), box = $('customerErrors');
    btn.disabled = true; box.classList.add('d-none');
    try {
      const res = await fetch(cfg.customerStore, {
        method: 'POST', body: new FormData(f),
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : 'The customer could not be saved. Please try again.');
      setCustomer(data); f.reset(); bootstrap.Modal.getInstance(modal).hide();
    } catch (err) { box.textContent = err.message; box.classList.remove('d-none'); }
    btn.disabled = false;
  });
})();
