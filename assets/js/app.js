/* ePolisi — interaksi antara muka (tiada skrip inline; selaras dengan CSP) */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Terjemahan teks JS (ikut <html lang>); kunci = teks BM, {n} = pemegang tempat
  const EN = {
    'Tidak sepadan': 'Does not match',
    'Cari…': 'Search…',
    'Tiada padanan': 'No matches',
    'Hanya fail PDF dibenarkan.': 'Only PDF files are allowed.',
    'Hanya fail PDF, JPG atau PNG dibenarkan.': 'Only PDF, JPG or PNG files are allowed.',
    'Saiz fail melebihi had {n} MB.': 'File size exceeds the {n} MB limit.',
    '{n} / {t} jabatan dipilih': '{n} / {t} departments selected',
    'Sila pilih sekurang-kurangnya satu jabatan.': 'Please select at least one department.',
    'Sila pilih sekurang-kurangnya satu jabatan atau intern.': 'Please select at least one department or interns.',
    'Batal': 'Cancel',
    'Adakah anda pasti?': 'Are you sure?',
    'Hantar peringatan?': 'Send reminder?',
    'Sahkan tindakan': 'Confirm action',
    'Ya, teruskan': 'Yes, continue',
    'Ya, hantar': 'Yes, send',
    'Ya, sahkan': 'Yes, confirm',
    'Log keluar?': 'Log out?',
    'Ya, log keluar': 'Yes, log out'
  };
  const L = (ms, vars) => {
    let s = (document.documentElement.lang === 'en' && EN[ms]) || ms;
    if (vars) Object.keys(vars).forEach(k => { s = s.split('{' + k + '}').join(vars[k]); });
    return s;
  };

  // Sidebar mudah alih
  const sidebar = $('#sidebar'), backdrop = $('.side-backdrop');
  const setSide = (open) => { if (!sidebar) return; sidebar.classList.toggle('open', open); backdrop && backdrop.classList.toggle('show', open); };
  $$('[data-sidebar-toggle]').forEach(b => b.addEventListener('click', () => setSide(!sidebar.classList.contains('open'))));
  $$('[data-sidebar-close]').forEach(b => b.addEventListener('click', () => setSide(false)));

  // Checkbox pengakuan → aktifkan butang SUBMIT
  $$('[data-enables]').forEach(cb => {
    const btn = document.getElementById(cb.dataset.enables);
    const sync = () => { if (btn) btn.disabled = !cb.checked; };
    cb.addEventListener('change', sync); sync();
  });

  // Validasi borang sisi klien (server tetap mengesahkan semula)
  $$('form[data-validate]').forEach(f => {
    f.addEventListener('submit', e => {
      $$('[data-match]', f).forEach(i => {
        const other = document.getElementById(i.dataset.match);
        i.setCustomValidity(other && other.value !== i.value ? L('Tidak sepadan') : '');
      });
      if (!f.checkValidity()) { e.preventDefault(); e.stopImmediatePropagation(); f.classList.add('was-validated'); const bad = $(':invalid', f); bad && bad.focus(); }
    });
  });

  // Dialog pengesahan
  // Pengesahan tindakan: modal bertema (ganti window.confirm)
  const TONES = {
    danger:  { icon: 'fa-trash-can',            title: 'Adakah anda pasti?', ok: 'Ya, teruskan' },
    warning: { icon: 'fa-bell',                 title: 'Hantar peringatan?', ok: 'Ya, hantar' },
    success: { icon: 'fa-circle-check',         title: 'Sahkan tindakan',    ok: 'Ya, sahkan' },
    primary: { icon: 'fa-circle-question',      title: 'Sahkan tindakan',    ok: 'Ya, teruskan' },
    logout:  { icon: 'fa-right-from-bracket',   title: 'Log keluar?',        ok: 'Ya, log keluar', style: 'danger' }
  };
  const toneOf = (f, btn) => {
    if (f.dataset.confirmTone && TONES[f.dataset.confirmTone]) return f.dataset.confirmTone;
    const cls = (btn && btn.className) || '', act = decodeURIComponent(f.getAttribute('action') || '');
    if (/danger/.test(cls) || /delete|unassign/.test(act)) return 'danger';
    if (/warning/.test(cls) || /remind/.test(act)) return 'warning';
    if (/success/.test(cls) || /acknowledge/.test(act)) return 'success';
    return 'primary';
  };
  let cfmEl = null, cfmModal = null, cfmResolve = null;
  const buildConfirm = () => {
    cfmEl = document.createElement('div');
    cfmEl.className = 'modal fade cfm-modal';
    cfmEl.tabIndex = -1;
    cfmEl.setAttribute('aria-hidden', 'true');
    cfmEl.innerHTML =
      '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
        '<button type="button" class="btn-close cfm-x" data-bs-dismiss="modal" aria-label="' + L('Batal') + '"></button>' +
        '<div class="cfm-icon"><i class="fa-solid"></i></div>' +
        '<h5 class="cfm-title"></h5><p class="cfm-msg"></p>' +
        '<div class="cfm-actions"><button type="button" class="btn btn-light cfm-cancel" data-bs-dismiss="modal">' + L('Batal') + '</button>' +
        '<button type="button" class="btn cfm-ok"></button></div>' +
      '</div></div>';
    document.body.appendChild(cfmEl);
    cfmModal = new bootstrap.Modal(cfmEl);
    $('.cfm-ok', cfmEl).addEventListener('click', () => { const r = cfmResolve; cfmResolve = null; cfmModal.hide(); r && r(true); });
    cfmEl.addEventListener('hidden.bs.modal', () => { const r = cfmResolve; cfmResolve = null; r && r(false); });
    cfmEl.addEventListener('shown.bs.modal', () => $('.cfm-ok', cfmEl).focus());
  };
  const askConfirm = (msg, tone) => new Promise(resolve => {
    if (!window.bootstrap) return resolve(window.confirm(msg));
    if (!cfmEl) buildConfirm();
    const t = TONES[tone] || TONES.primary;
    cfmEl.dataset.tone = t.style || tone;
    $('.cfm-icon i', cfmEl).className = 'fa-solid ' + t.icon;
    $('.cfm-title', cfmEl).textContent = L(t.title);
    $('.cfm-msg', cfmEl).textContent = msg;
    $('.cfm-ok', cfmEl).textContent = L(t.ok);
    cfmResolve = resolve;
    cfmModal.show();
  });
  window.ePolisiConfirm = askConfirm;
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (f.dataset.confirmed === '1') { delete f.dataset.confirmed; return; }
    e.preventDefault(); e.stopImmediatePropagation();
    const btn = e.submitter || $('button[type=submit], button:not([type])', f);
    askConfirm(f.dataset.confirm, toneOf(f, btn)).then(ok => {
      if (!ok) return;
      f.dataset.confirmed = '1';
      if (f.requestSubmit) f.requestSubmit(e.submitter || undefined); else f.submit();
    });
  }));

  // Elak hantar berganda + label memuat
  document.addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    const btn = (e.submitter && e.submitter.matches('[data-loading]')) ? e.submitter : e.target.querySelector('[data-loading]');
    if (btn) {
      setTimeout(() => { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + btn.dataset.loading; }, 0);
    }
  });

  // Hantar automatik penapis
  $$('[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form && s.form.submit()));

  // Tunjuk / sorok kata laluan
  $$('[data-pw-toggle]').forEach(b => b.addEventListener('click', () => {
    const i = document.getElementById(b.dataset.pwToggle);
    if (!i) return;
    i.type = i.type === 'password' ? 'text' : 'password';
    b.innerHTML = i.type === 'password' ? '<i class="fa-regular fa-eye"></i>' : '<i class="fa-regular fa-eye-slash"></i>';
  }));

  // Meter kekuatan kata laluan
  $$('[data-strength]').forEach(i => {
    const bar = $('#' + i.dataset.strength + ' i');
    i.addEventListener('input', () => {
      const v = i.value; let s = 0;
      if (v.length >= 8) s++; if (v.length >= 12) s++;
      if (/[A-Za-z]/.test(v) && /\d/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v)) s++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
      const cols = ['#D64545', '#D64545', '#F2A541', '#F2A541', '#1E9E61', '#1E9E61'];
      if (bar) { bar.style.width = (s / 5 * 100) + '%'; bar.style.background = cols[s]; }
    });
  });

  // Zon muat naik PDF (seret & lepas + semakan saiz/jenis)
  $$('[data-drop]').forEach(zone => {
    const input = $('input[type=file]', zone), label = $('[data-drop-label]', zone);
    const errBox = zone.parentElement.querySelector('[data-file-error]');
    const show = (msg) => { if (errBox) { errBox.textContent = msg; errBox.classList.toggle('d-block', !!msg); } zone.classList.toggle('is-invalid', !!msg); };
    const check = () => {
      const f = input.files && input.files[0];
      zone.classList.remove('has-file'); show('');
      if (!f) return;
      const exts = (input.dataset.ext || 'pdf').split(',');
      const ext = (f.name.split('.').pop() || '').toLowerCase();
      if (!exts.includes(ext) || (exts.length === 1 && f.type && f.type !== 'application/pdf')) {
        input.value = ''; return show(L(exts.length > 1 ? 'Hanya fail PDF, JPG atau PNG dibenarkan.' : 'Hanya fail PDF dibenarkan.'));
      }
      if (f.size > +input.dataset.max) { input.value = ''; return show(L('Saiz fail melebihi had {n} MB.', { n: Math.round(input.dataset.max / 1048576) })); }
      zone.classList.add('has-file');
      label.textContent = f.name + ' (' + (f.size / 1024 / 1024).toFixed(2) + ' MB)';
    };
    input.addEventListener('change', check);
    ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag'); }));
    zone.addEventListener('drop', e => { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; check(); } });
  });

  // Agihan: semua staf / jabatan
  const radios = $$('[data-target-toggle]'), pick = $('[data-dept-pick]');
  const syncTarget = () => {
    const dept = radios.some(r => r.checked && r.value === 'department');
    if (pick) { pick.classList.toggle('disabled', !dept); $$('input', pick).forEach(c => { c.disabled = !dept; }); }
  };
  radios.forEach(r => r.addEventListener('change', syncTarget)); syncTarget();

  // Capaian jabatan pada borang polisi: pilih semua + kiraan + semakan sebelum hantar
  const deptAll = $('[data-dept-all]');
  if (deptAll && pick) {
    const boxes = $$('input[name="departments[]"]', pick), count = $('[data-dept-count]', pick);
    const syncAll = () => {
      const n = boxes.filter(b => b.checked).length;
      deptAll.checked = n > 0 && n === boxes.length;
      deptAll.indeterminate = n > 0 && n < boxes.length;
      if (count) count.textContent = '(' + L('{n} / {t} jabatan dipilih', { n, t: boxes.length }) + ')';
      if (n) pick.classList.remove('is-invalid');
    };
    deptAll.addEventListener('change', () => { boxes.forEach(b => { b.checked = deptAll.checked; }); syncAll(); });
    boxes.forEach(b => b.addEventListener('change', syncAll)); syncAll();
    const form = pick.closest('form');
    if (form) form.addEventListener('submit', e => {
      const dept = radios.some(r => r.checked && r.value === 'department');
      const intern = form.querySelector('[data-intern-toggle]');
      if (dept && !boxes.some(b => b.checked) && !(intern && intern.checked)) {
        e.preventDefault(); e.stopImmediatePropagation();
        pick.classList.add('is-invalid');
        let fb = pick.nextElementSibling;
        if (!fb || !fb.hasAttribute('data-dept-error')) { fb = document.createElement('div'); fb.className = 'invalid-feedback d-block'; fb.setAttribute('data-dept-error', ''); pick.after(fb); }
        fb.textContent = L(intern ? 'Sila pilih sekurang-kurangnya satu jabatan atau intern.' : 'Sila pilih sekurang-kurangnya satu jabatan.');
        pick.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }, true);
  }

  // Hantar borang BYOD: pilih semua intern
  const bdAll = $('[data-bd-all]');
  if (bdAll) {
    const boxes = $$('.bd-interns input[type=checkbox]:not(:disabled)');
    bdAll.addEventListener('change', () => boxes.forEach(b => { b.checked = bdAll.checked; }));
    boxes.forEach(b => b.addEventListener('change', () => {
      const n = boxes.filter(x => x.checked).length;
      bdAll.checked = n === boxes.length; bdAll.indeterminate = n > 0 && n < boxes.length;
    }));
  }

  // Kad agihan intern (Admin Sumber Manusia)
  $$('[data-intern-toggle]').forEach(cb => {
    const wrap = cb.closest('.intern-pick');
    const sync = () => {
      if (wrap) wrap.classList.toggle('on', cb.checked);
      if (cb.checked && pick) {
        pick.classList.remove('is-invalid');
        const fb = pick.nextElementSibling;
        if (fb && fb.hasAttribute('data-dept-error')) fb.textContent = '';
      }
    };
    cb.addEventListener('change', sync); sync();
  });

  // Borang polisi: senarai semakan langsung di panel kanan
  const pf = $('form.pf');
  if (pf) {
    const mark = (k, ok) => { const li = $('[data-pf-check="' + k + '"]', pf); if (li) li.classList.toggle('ok', !!ok); };
    const val = n => ((pf.elements[n] && pf.elements[n].value) || '').trim();
    const refresh = () => {
      mark('info', val('title').length >= 3 && val('ref_no').length >= 3 && val('category_id') && val('version') && val('effective_date'));
      const file = pf.elements.pdf;
      if (file && file.required) mark('doc', file.files && file.files.length);
      if (pf.querySelector('[name="target"]')) {
        const t = pf.querySelector('[name="target"]:checked');
        const it = pf.querySelector('[data-intern-toggle]');
        mark('access', t && (t.value === 'all' || pf.querySelectorAll('input[name="departments[]"]:checked').length || (it && it.checked)));
      }
    };
    pf.addEventListener('input', refresh); pf.addEventListener('change', refresh); refresh();
  }

  // Modal automatik (pengesahan berjaya)
  const m = $('.modal[data-autoshow]');
  if (m && window.bootstrap) new bootstrap.Modal(m).show();

  // Kebenaran modul admin: "pilih semua" per baris / panel
  $$('[data-perm-all]').forEach(all => {
    const scope = all.closest('[data-perm-row]') || all.closest('[data-perm-panel]');
    if (!scope) return;
    const boxes = $$('.perm-box', scope);
    const sync = () => {
      const n = boxes.filter(b => b.checked).length;
      all.checked = n === boxes.length && n > 0;
      all.indeterminate = n > 0 && n < boxes.length;
      const nEl = $("[data-perm-n]", scope);
      if (nEl) {
        const tot = n + $$(".acx-mod.is-auto", scope).length, max = $$(".acx-mod", scope).length;
        nEl.textContent = tot;
        const bar = $("[data-perm-bar]", scope); if (bar) bar.style.width = (max ? tot / max * 100 : 0) + "%";
        const none = $("[data-perm-none]", scope); if (none) none.hidden = tot > 0;
      }
    };
    all.addEventListener('change', () => { boxes.forEach(b => { b.checked = all.checked; }); sync(); });
    boxes.forEach(b => b.addEventListener('change', sync));
    sync();
  });

  // Borang pengguna: panel kebenaran hanya untuk peranan Admin
  const roleSel = $('[data-role-select]');
  if (roleSel) {
    const panel = $('[data-perm-panel]'), note = $('[data-super-note]'), pw = $('[data-pw-defaults]');
    const defs = pw ? JSON.parse(pw.dataset.pwDefaults || '{}') : {};
    const apply = () => {
      if (panel) panel.hidden = roleSel.value !== 'admin';
      if (note) note.hidden = roleSel.value !== 'superadmin';
      $$('[data-vendor-only]').forEach(el => { el.hidden = roleSel.value !== 'vendor'; });
      // Kata laluan lalai ikut peranan: Staf → Staff@123, Intern → Student@123 (tidak ganti kata laluan yang ditaip sendiri)
      if (pw && (pw.value === '' || Object.values(defs).includes(pw.value))) {
        pw.value = defs[roleSel.value] || '';
        pw.type = pw.value ? 'text' : 'password';
        const tg = $(`[data-pw-toggle="${pw.id}"]`);
        if (tg) tg.innerHTML = pw.type === 'password' ? '<i class="fa-regular fa-eye"></i>' : '<i class="fa-regular fa-eye-slash"></i>';
        pw.dispatchEvent(new Event('input'));
      }
    };
    roleSel.addEventListener('change', apply);
    apply();
  }

  // Pengurusan staf: pilih semua + padam pukal
  const bulk = $('form[data-bulk]');
  if (bulk) {
    const boxes = $$('.bulk-box', bulk), all = $('[data-bulk-all]', bulk), bar = $('[data-bulk-bar]', bulk), cnt = $('[data-bulk-count]', bulk);
    const sync = () => {
      const n = boxes.filter(b => b.checked).length;
      if (all) { all.checked = n > 0 && n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; all.disabled = !boxes.length; }
      bar.hidden = n === 0;
      cnt.textContent = bulk.dataset.bulkLabel;
      const num = $('[data-bulk-num]', bulk);
      if (num) num.textContent = n;
      document.body.classList.toggle('has-bulk', n > 0);
      boxes.forEach(b => b.closest('tr').classList.toggle('row-selected', b.checked));
    };
    if (all) all.addEventListener('change', () => { boxes.forEach(b => { b.checked = all.checked; }); sync(); });
    boxes.forEach(b => b.addEventListener('change', sync));
    $('[data-bulk-clear]', bulk).addEventListener('click', () => { boxes.forEach(b => { b.checked = false; }); sync(); });
    $('[data-bulk-delete]', bulk).addEventListener('click', () => {
      const n = boxes.filter(b => b.checked).length;
      if (!n) return;
      askConfirm(bulk.dataset.bulkMsg.replace('{n}', n), 'danger').then(ok => { if (ok) bulk.submit(); });
    });
    sync();
  }

  // Pembina borang: tab, buka/tutup soalan, tambah / buang / susun
  const fbForm = $('[data-fb-form]');
  if (fbForm) {
    const tabs = $$('[data-fb-tab]', fbForm), panels = $$('[data-fb-panel]', fbForm);
    tabs.forEach(t => t.addEventListener('click', () => {
      tabs.forEach(x => x.classList.toggle('on', x === t));
      panels.forEach(p => { p.hidden = p.dataset.fbPanel !== t.dataset.fbTab; });
    }));
  }
  const fb = $('[data-fb]');
  if (fb) {
    const list = $('[data-fb-list]', fb), tpl = $('[data-fb-tpl]', fb), cnt = $('[data-fb-count]');
    const types = JSON.parse(fb.dataset.types || '{}');
    const rows = () => $$('[data-fb-row]', list);
    const sections = () => {
      $$('.fb-secline', list).forEach(el => el.parentNode.removeChild(el));
      let prev = null;
      rows().forEach(r => {
        const s = $('[data-fb-sec]', r).value.trim() || fb.dataset.nosec;
        if (s !== prev) {
          const h = document.createElement('div');
          h.className = 'fb-secline';
          h.innerHTML = '<i class="fa-solid fa-layer-group"></i><span></span>';
          h.lastChild.textContent = s;
          list.insertBefore(h, r);
          prev = s;
        }
      });
    };
    const renumber = () => {
      rows().forEach((r, i) => {
        $$('[name^="fields["]', r).forEach(el => { el.name = el.name.replace(/^fields\[[^\]]*\]/, `fields[${i}]`); });
      });
      if (cnt) cnt.textContent = rows().length;
      sections();
    };
    const sync = r => {
      const t = $('[data-fb-type]', r).value, m = types[t] || {};
      $('.fb-opt', r).hidden = !['select', 'table'].includes(t);
      const ol = $('[data-fb-optl]', r); if (ol) ol.textContent = t === 'table' ? ol.dataset.tbl : ol.dataset.sel;
      $('.fb-upper', r).hidden = t !== 'text';
      $('.fb-ph', r).hidden = ['tick', 'select', 'date', 'table'].includes(t);
      $('[data-fb-ic]', r).className = 'fa-solid ' + (m.icon || 'fa-font');
      $('[data-fb-tl]', r).textContent = m.label || t;
      $('[data-fb-title]', r).textContent = $('[data-fb-label]', r).value.trim() || fb.dataset.untitled;
      const req = $('[data-fb-reqbox]', r).checked, rq = $('[data-fb-rq]', r);
      rq.textContent = req ? fb.dataset.req : fb.dataset.opt;
      rq.classList.toggle('on', req);
    };
    const open = (r, on) => {
      if (on) rows().forEach(x => { if (x !== r) x.classList.remove('open'); });
      r.classList.toggle('open', on);
    };
    rows().forEach(sync);
    sections();
    list.addEventListener('input', e => {
      const r = e.target.closest('[data-fb-row]'); if (!r) return;
      sync(r);
      if (e.target.matches('[data-fb-sec]')) sections();
    });
    list.addEventListener('change', e => { const r = e.target.closest('[data-fb-row]'); if (r) sync(r); });
    list.addEventListener('click', e => {
      const r = e.target.closest('[data-fb-row]'); if (!r) return;
      const b = e.target.closest('button');
      if (b && b.matches('[data-fb-up]')) {
        const p = r.previousElementSibling && r.previousElementSibling.matches('.fb-secline') ? r.previousElementSibling.previousElementSibling : r.previousElementSibling;
        if (p) { list.insertBefore(r, p); renumber(); flash(r); }
      } else if (b && b.matches('[data-fb-down]')) {
        let n = r.nextElementSibling; if (n && n.matches('.fb-secline')) n = n.nextElementSibling;
        if (n) { list.insertBefore(n, r); renumber(); flash(r); }
      } else if (b && b.matches('[data-fb-del]')) {
        const lbl = $('[data-fb-label]', r).value.trim() || fb.dataset.untitled;
        askConfirm(fb.dataset.delMsg.replace('{label}', lbl), 'danger').then(ok => { if (ok) { r.parentNode.removeChild(r); renumber(); } });
      } else if (e.target.closest('[data-fb-toggle]')) {
        open(r, !r.classList.contains('open'));
      }
    });
    const flash = r => { r.classList.add('fb-moved'); setTimeout(() => r.classList.remove('fb-moved'), 500); };
    $$('[data-fb-add]', fb).forEach(btn => btn.addEventListener('click', () => {
      list.insertAdjacentHTML('beforeend', tpl.innerHTML);
      const r = rows().pop();
      sync(r); renumber(); open(r, true);
      r.scrollIntoView({ behavior: 'smooth', block: 'center' });
      $('[data-fb-label]', r).focus({ preventScroll: true });
    }));
    fbForm.addEventListener('submit', renumber);
  }

  // Hantar borang: pilih borang → tapis penerima ikut peranan, cari, pilih semua
  const fmSend = $('[data-fm-send]');
  if (fmSend) {
    const tpls = JSON.parse(fmSend.dataset.tpls || '{}');
    const users = $$('[data-fm-user]', fmSend), all = $('[data-fm-all]', fmSend), cnt = $('[data-fm-count]', fmSend);
    const none = $('[data-fm-none]', fmSend), submit = $('[data-fm-submit]', fmSend), search = $('[data-fm-search]', fmSend);
    let role = '';
    const code = () => { const r = $('[data-fm-tpl]:checked', fmSend); return r ? r.value : ''; };
    const visible = () => users.filter(u => !u.hidden);
    const selectable = () => visible().filter(u => !$('input', u).disabled);
    const apply = () => {
      const c = code(), t = tpls[c] || { roles: [] }, q = (search.value || '').trim().toLowerCase();
      users.forEach(u => {
        const has = (s) => (u.dataset[s] || '').split(',').includes(c);
        const okRole = t.roles.includes(u.dataset.role) && (!role || u.dataset.role === role);
        u.hidden = !okRole || (q && !u.dataset.q.includes(q));
        const busy = has('pending'), cb = $('input', u);
        cb.disabled = busy;
        if (busy || !okRole) cb.checked = false;
        u.classList.toggle('busy', busy);
        $('[data-fm-busy]', u).hidden = !busy;
        $('[data-fm-has]', u).hidden = busy || !has('done');
      });
      none.hidden = visible().length > 0;
      refresh();
    };
    const refresh = () => {
      const sel = selectable(), n = users.filter(u => $('input', u).checked).length;
      if (cnt) cnt.textContent = (fmSend.dataset.countMsg || '{n}').replace('{n}', sel.length);
      if (all) { all.checked = sel.length > 0 && sel.every(u => $('input', u).checked); all.disabled = !sel.length; }
      if (submit) submit.disabled = n === 0;
      const sc = $('[data-fm-selected]', fmSend); if (sc) { sc.textContent = n ? (fmSend.dataset.selMsg || '{n}').replace('{n}', n) : ''; }
    };
    // Butang "Hantar" pada kad borang: buka modal dengan borang itu dipilih
    $$('[data-fm-open]').forEach(b => b.addEventListener('click', () => {
      const r = b.dataset.fmOpen && $(`[data-fm-tpl][value="${b.dataset.fmOpen}"]`, fmSend);
      if (r && !r.checked) { r.checked = true; apply(); }
    }));
    $$('[data-fm-tpl]', fmSend).forEach(r => r.addEventListener('change', apply));
    $$('[data-fm-role]', fmSend).forEach(b => b.addEventListener('click', () => {
      role = b.dataset.fmRole;
      $$('[data-fm-role]', fmSend).forEach(x => x.classList.toggle('on', x === b));
      apply();
    }));
    if (search) search.addEventListener('input', apply);
    if (all) all.addEventListener('change', () => { selectable().forEach(u => { $('input', u).checked = all.checked; }); refresh(); });
    fmSend.addEventListener('change', e => { if (e.target.name === 'users[]') refresh(); });
    apply();
  }

  // Medan jadual (baris berulang) pada borang
  $$('[data-fm-table]').forEach(box => {
    const body = $('[data-fm-rows]', box), tpl = $('[data-fm-tpl]', box), add = $('[data-fm-add]', box);
    const max = parseInt(box.dataset.max || '20', 10);
    const renumber = () => {
      const rows = $$('tr', body);
      rows.forEach((tr, i) => {
        $('[data-fm-no]', tr).textContent = i + 1;
        $$('textarea', tr).forEach(t => { t.name = t.name.replace(/\]\[[^\]]*\]\[(\d+)\]$/, `][${i}][$1]`); });
      });
      add.disabled = rows.length >= max;
    };
    add.addEventListener('click', () => {
      body.insertAdjacentHTML('beforeend', tpl.innerHTML);
      renumber();
      const t = $('textarea', body.lastElementChild); if (t) t.focus();
    });
    body.addEventListener('click', e => {
      const b = e.target.closest('[data-fm-del]'); if (!b) return;
      const tr = b.closest('tr');
      if ($$('tr', body).length > 1) tr.parentNode.removeChild(tr);
      else $$('textarea', tr).forEach(t => { t.value = ''; });
      renumber();
    });
    renumber();
  });

  // Keputusan kelulusan: catatan wajib bila ditolak
  const fmDec = $('[data-fm-decide]');
  if (fmDec) {
    const rem = $('[name="remarks"]', fmDec);
    $$('[name="decision"]', fmDec).forEach(r => r.addEventListener('change', () => {
      const rej = $('[name="decision"]:checked', fmDec).value === 'reject';
      rem.required = rej;
      fmDec.classList.toggle('is-reject', rej);
    }));
  }

  // No. kad pengenalan: format automatik YYMMDD-PB-###G
  $$("input[data-ic]").forEach(inp => {
    const fmt = () => {
      const d = inp.value.replace(/\D/g, "").slice(0, 12);
      const v = d.length > 8 ? `${d.slice(0, 6)}-${d.slice(6, 8)}-${d.slice(8)}` : d.length > 6 ? `${d.slice(0, 6)}-${d.slice(6)}` : d;
      if (v !== inp.value) inp.value = v;
    };
    inp.addEventListener("input", fmt);
    fmt();
  });

  // Huruf besar / kecil automatik semasa menaip (data-case="upper" | "lower")
  $$('input[data-case]').forEach(inp => {
    const upper = inp.dataset.case === 'upper';
    const conv = v => upper ? v.toLocaleUpperCase('ms-MY') : v.toLocaleLowerCase('ms-MY');
    let composing = false;
    const apply = () => {
      if (composing) return;
      const v = conv(inp.value);
      if (v === inp.value) return;
      let s = null, en = null;
      try { s = inp.selectionStart; en = inp.selectionEnd; } catch (_) { /* type=email tiada pemilihan */ }
      inp.value = v;
      if (s !== null) { try { inp.setSelectionRange(s, en); } catch (_) {} }
    };
    inp.addEventListener('compositionstart', () => { composing = true; });
    inp.addEventListener('compositionend', () => { composing = false; apply(); });
    inp.addEventListener('input', apply);
    inp.addEventListener('blur', () => { inp.value = inp.value.trim().replace(/\s{2,}/g, ' '); });
    apply();
  });

  // Cetak
  $$('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));

  // Carta (Chart.js) — konfigurasi dari atribut data-chart
  if (window.Chart) {
    Chart.defaults.font.family = '"Segoe UI", Inter, system-ui, sans-serif';
    Chart.defaults.color = '#64748B';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    $$('canvas[data-chart]').forEach(c => {
      try {
        const cfg = JSON.parse(c.dataset.chart);
        cfg.options = Object.assign({ responsive: true, maintainAspectRatio: false }, cfg.options || {});
        cfg.options.plugins = Object.assign({ legend: { position: 'bottom' } }, cfg.options.plugins || {});
        new Chart(c, cfg);
      } catch (err) { console.error('Carta gagal', err); }
    });
  }

  // Log masuk: ciri bertukar automatik satu persatu (berhenti seketika bila tetikus di atas)
  const rot = document.querySelector('[data-feat-rot]');
  if (rot) {
    const items = rot.querySelectorAll('.af-item'), dots = rot.querySelectorAll('.af-dot');
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let cur = 0, timer = null;
    const show = i => {
      cur = (i + items.length) % items.length;
      items.forEach((el, k) => { el.classList.toggle('on', k === cur); el.setAttribute('aria-hidden', k === cur ? 'false' : 'true'); });
      dots.forEach((d, k) => d.classList.toggle('on', k === cur));
      if (still) { clearTimeout(timer); timer = setTimeout(() => show(cur + 1), 6000); }
    };
    // Bar emas pada titik aktif menentukan masa; bila penuh, tukar ke ciri seterusnya
    dots.forEach((d, k) => {
      d.addEventListener('click', () => show(k));
      d.firstElementChild.addEventListener('animationend', () => { if (k === cur) show(cur + 1); });
    });
    rot.addEventListener('mouseenter', () => rot.classList.add('paused'));
    rot.addEventListener('mouseleave', () => rot.classList.remove('paused'));
    if (still) show(0);
  }

  // Tambah borang baharu: pratonton kad dikemas kini semasa menaip
  const fnew = document.querySelector('[data-fnew]');
  if (fnew) {
    const q = s => fnew.querySelector(s), qa = s => fnew.querySelectorAll(s);
    const upd = () => {
      const ref = q('[data-fnew-ref]').value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
      q('[data-fnew-pname]').textContent = q('[data-fnew-name]').value.trim() || fnew.dataset.noname;
      q('[data-fnew-pref]').textContent = ref || 'PAS';
      q('[data-fnew-refx]').textContent = ref || 'PAS';
      const ic = q('[data-fnew-icon]:checked'); if (ic) q('[data-fnew-pic]').className = 'fa-solid ' + ic.value;
      const req = q('[data-fnew-req]').checked, fl = q('[data-fnew-pflag]');
      fl.textContent = req ? fnew.dataset.req : fnew.dataset.opt; fl.classList.toggle('req', req);
      const roles = [...qa('[data-fnew-role]:checked')].map(x => x.dataset.fnewRole);
      q('[data-fnew-proles]').textContent = roles.length ? roles.join(', ') : fnew.dataset.norole;
    };
    fnew.addEventListener('input', upd);
    fnew.addEventListener('change', upd);
  }

  // Senarai pilihan (select) bergaya: butang + menu tersuai; <select> asal kekal tersembunyi untuk borang
  const XSEL_SEARCH_MIN = 8;
  let xselOpen = null;
  const xselClose = (focusBtn) => {
    if (!xselOpen) return;
    const o = xselOpen; xselOpen = null;
    o.menu.parentNode.removeChild(o.menu); o.btn.setAttribute('aria-expanded', 'false'); o.wrap.classList.remove('open');
    if (focusBtn) o.btn.focus();
  };
  const xselLabel = sel => { const o = sel.options[sel.selectedIndex]; return o ? o.textContent.trim() : ''; };
  const xselEnhance = sel => {
    if (sel.dataset.xsel || sel.multiple || sel.matches('[data-native]') || +sel.size > 1) return;
    sel.dataset.xsel = '1';
    const wrap = document.createElement('div');
    wrap.className = 'xsel ' + [...sel.classList].filter(c => c !== 'form-select' && c !== 'form-select-sm' && c !== 'is-invalid').join(' ');
    if (sel.getAttribute('style')) wrap.setAttribute('style', sel.getAttribute('style'));
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'form-select xsel-btn' + (sel.classList.contains('form-select-sm') ? ' form-select-sm' : '');
    btn.setAttribute('aria-haspopup', 'listbox'); btn.setAttribute('aria-expanded', 'false');
    const lab = sel.id && document.querySelector('label[for="' + sel.id + '"]');
    btn.setAttribute('aria-label', sel.getAttribute('aria-label') || (lab ? lab.textContent.trim() : '') || sel.name);
    const txt = document.createElement('span'); txt.className = 'xsel-txt'; btn.appendChild(txt);
    sel.parentNode.insertBefore(wrap, sel); wrap.appendChild(btn); wrap.appendChild(sel);
    sel.classList.add('xsel-native'); sel.tabIndex = -1; sel.setAttribute('aria-hidden', 'true');
    const sync = () => { txt.textContent = xselLabel(sel); btn.classList.toggle('is-invalid', sel.classList.contains('is-invalid')); btn.disabled = sel.disabled; };
    sync();
    sel.addEventListener('change', sync);
    if (lab) lab.addEventListener('click', e => { e.preventDefault(); btn.focus(); });

    const open = () => {
      if (xselOpen && xselOpen.sel === sel) return;
      xselClose(false);
      const menu = document.createElement('div'); menu.className = 'xsel-menu';
      const opts = [...sel.options].filter(o => !o.hidden);
      let search = null;
      if (opts.length > XSEL_SEARCH_MIN) {
        const sw = document.createElement('div'); sw.className = 'xsel-search';
        sw.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i>';
        search = document.createElement('input'); search.type = 'text'; search.placeholder = L('Cari…'); search.setAttribute('aria-label', L('Cari…'));
        sw.appendChild(search); menu.appendChild(sw);
      }
      const list = document.createElement('ul'); list.className = 'xsel-list'; list.setAttribute('role', 'listbox'); list.tabIndex = -1;
      const items = opts.map(o => {
        const li = document.createElement('li'); li.className = 'xsel-opt'; li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', o.selected ? 'true' : 'false');
        if (o.value === '') li.classList.add('xsel-all');
        if (o.disabled) li.setAttribute('aria-disabled', 'true');
        li.innerHTML = '<span></span><i class="fa-solid fa-check"></i>'; li.firstChild.textContent = o.textContent.trim();
        li._opt = o; list.appendChild(li); return li;
      });
      const empty = document.createElement('li'); empty.className = 'xsel-empty'; empty.textContent = L('Tiada padanan'); empty.hidden = true; list.appendChild(empty);
      menu.appendChild(list); document.body.appendChild(menu);
      xselOpen = { sel, btn, wrap, menu }; btn.setAttribute('aria-expanded', 'true'); wrap.classList.add('open');

      const place = () => {
        const r = btn.getBoundingClientRect(), vh = window.innerHeight;
        menu.style.minWidth = r.width + 'px';
        menu.style.left = Math.max(8, Math.min(r.left, window.innerWidth - menu.offsetWidth - 8)) + 'px';
        const below = vh - r.bottom, up = below < Math.min(menu.offsetHeight, 320) + 12 && r.top > below;
        menu.classList.toggle('up', up);
        menu.style.top = up ? '' : (r.bottom + 6) + 'px';
        menu.style.bottom = up ? (vh - r.top + 6) + 'px' : '';
      };
      place();
      xselOpen.place = place;

      const visible = () => items.filter(li => !li.hidden && li.getAttribute('aria-disabled') !== 'true');
      let act = null;
      const setAct = li => { items.forEach(x => x.classList.toggle('act', x === li)); act = li; if (li) li.scrollIntoView({ block: 'nearest' }); };
      setAct(items.find(li => li._opt.selected) || visible()[0]);
      const choose = li => {
        if (!li || li.getAttribute('aria-disabled') === 'true') return;
        const changed = sel.value !== li._opt.value;
        sel.value = li._opt.value; sync(); xselClose(true);
        if (changed) { sel.dispatchEvent(new Event('input', { bubbles: true })); sel.dispatchEvent(new Event('change', { bubbles: true })); }
      };
      list.addEventListener('mousemove', e => { const li = e.target.closest('.xsel-opt'); if (li && li !== act) setAct(li); });
      list.addEventListener('click', e => choose(e.target.closest('.xsel-opt')));
      let typed = '', typedAt = 0;
      const key = e => {
        const v = visible(), i = v.indexOf(act);
        if (e.key === 'ArrowDown') { e.preventDefault(); setAct(v[Math.min(v.length - 1, i + 1)] || v[0]); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setAct(v[Math.max(0, i - 1)] || v[0]); }
        else if (e.key === 'Home') { e.preventDefault(); setAct(v[0]); }
        else if (e.key === 'End') { e.preventDefault(); setAct(v[v.length - 1]); }
        else if (e.key === 'Enter') { e.preventDefault(); choose(act); }
        else if (e.key === 'Escape') { e.preventDefault(); xselClose(true); }
        else if (e.key === 'Tab') { xselClose(false); }
        else if (!search && e.key.length === 1 && !e.ctrlKey && !e.metaKey) {
          const now = Date.now(); typed = (now - typedAt > 700 ? '' : typed) + e.key.toLowerCase(); typedAt = now;
          const hit = v.find(li => li.textContent.trim().toLowerCase().startsWith(typed)); if (hit) setAct(hit);
        }
      };
      if (search) {
        search.addEventListener('input', () => {
          const q = search.value.trim().toLowerCase();
          items.forEach(li => { li.hidden = q !== '' && !li.textContent.toLowerCase().includes(q); });
          empty.hidden = items.some(li => !li.hidden);
          setAct(visible()[0]);
        });
        search.addEventListener('keydown', key);
        search.focus();
      } else {
        list.addEventListener('keydown', key);
        list.focus();
      }
    };
    btn.addEventListener('click', () => (xselOpen && xselOpen.sel === sel) ? xselClose(true) : open());
    btn.addEventListener('keydown', e => { if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) { e.preventDefault(); open(); } });
  };
  // Telefon / tablet: kekalkan pemilih asal peranti yang lebih mudah disentuh
  if (!window.matchMedia('(pointer: coarse)').matches) {
    $$('select.form-select').forEach(xselEnhance);
    new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => {
      if (n.nodeType !== 1) return;
      if (n.matches('select.form-select')) xselEnhance(n);
      if (n.querySelectorAll) n.querySelectorAll('select.form-select').forEach(xselEnhance);
    }))).observe(document.body, { childList: true, subtree: true });
    document.addEventListener('mousedown', e => { if (xselOpen && !xselOpen.menu.contains(e.target) && !xselOpen.wrap.contains(e.target)) xselClose(false); });
    window.addEventListener('resize', () => xselClose(false));
    document.addEventListener('scroll', e => { if (xselOpen && !xselOpen.menu.contains(e.target)) xselOpen.place(); }, true);
  }

  // Jenis borang: slaid ke tepi (butang anak panah, titik, seret dengan tetikus)
  $$('[data-slider]').forEach(sl => {
    const track = $('[data-sl-track]', sl), prev = $('[data-sl-prev]', sl), next = $('[data-sl-next]', sl), dotsEl = $('[data-sl-dots]', sl);
    const items = () => Array.from(track.children);
    const step = () => { const it = items(); return it.length > 1 ? it[1].offsetLeft - it[0].offsetLeft : track.clientWidth; };
    const maxScroll = () => track.scrollWidth - track.clientWidth;
    const positions = () => Math.max(1, Math.round(maxScroll() / step()) + 1);
    let dots = [];
    const buildDots = () => {
      if (!dotsEl) return;
      dotsEl.innerHTML = '';
      dots = Array.from({ length: positions() }, (_, i) => {
        const d = document.createElement('button'); d.type = 'button'; d.tabIndex = -1;
        d.addEventListener('click', () => track.scrollTo({ left: i * step() }));
        dotsEl.appendChild(d); return d;
      });
    };
    const update = () => {
      const max = maxScroll();
      sl.classList.toggle('no-scroll', max <= 2);
      prev.disabled = track.scrollLeft <= 2;
      next.disabled = track.scrollLeft >= max - 2;
      const i = Math.round(track.scrollLeft / step());
      dots.forEach((d, k) => d.classList.toggle('on', k === Math.min(i, dots.length - 1)));
    };
    prev.addEventListener('click', () => track.scrollBy({ left: -step() }));
    next.addEventListener('click', () => track.scrollBy({ left: step() }));
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', () => { buildDots(); update(); });

    // Seret dengan tetikus (tidak menghalang klik pautan jika tidak diseret)
    let down = null, moved = false;
    track.addEventListener('pointerdown', e => {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      down = { x: e.clientX, left: track.scrollLeft }; moved = false;
    });
    window.addEventListener('pointermove', e => {
      if (!down) return;
      const dx = e.clientX - down.x;
      if (!moved && Math.abs(dx) > 6) { moved = true; track.classList.add('dragging'); }
      if (moved) track.scrollLeft = down.left - dx;
    });
    window.addEventListener('pointerup', () => {
      if (!down) return;
      down = null;
      if (moved) { track.classList.remove('dragging'); track.scrollTo({ left: Math.round(track.scrollLeft / step()) * step() }); }
    });
    track.addEventListener('click', e => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    track.addEventListener('dragstart', e => e.preventDefault());

    buildDots(); update();
    // Borang yang sedang ditapis: pastikan kelihatan
    const on = $('.fm-tpl.on', track);
    if (on) { track.style.scrollBehavior = 'auto'; track.scrollLeft = Math.min(on.offsetLeft - items()[0].offsetLeft, maxScroll()); track.style.scrollBehavior = ''; update(); }
  });

  // Modal padam jenis borang: butang aktif selepas memilih borang
  const fdel = $('[data-fdel]');
  if (fdel) {
    const go = $('[data-fdel-go]', fdel);
    fdel.addEventListener('change', () => { go.disabled = !$('input[name="t"]:checked', fdel); });
    const modal = document.getElementById('fmDelModal');
    if (modal) modal.addEventListener('hidden.bs.modal', () => { fdel.reset(); go.disabled = true; });
  }
})();
