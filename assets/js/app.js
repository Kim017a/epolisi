/* ePolisi — interaksi antara muka (tiada skrip inline; selaras dengan CSP) */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Terjemahan teks JS (ikut <html lang>); kunci = teks BM, {n} = pemegang tempat
  const EN = {
    'Tidak sepadan': 'Does not match',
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
})();
