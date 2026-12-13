/* ePolisi — interaksi antara muka (tiada skrip inline; selaras dengan CSP) */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Terjemahan teks JS (ikut <html lang>); kunci = teks BM, {n} = pemegang tempat
  const EN = {
    'Tidak sepadan': 'Does not match',
    'Hanya fail PDF dibenarkan.': 'Only PDF files are allowed.',
    'Saiz fail melebihi had {n} MB.': 'File size exceeds the {n} MB limit.'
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
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!window.confirm(f.dataset.confirm)) { e.preventDefault(); e.stopImmediatePropagation(); }
  }));

  // Elak hantar berganda + label memuat
  document.addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    const btn = e.target.querySelector('[data-loading]');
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
      if (!/\.pdf$/i.test(f.name) || (f.type && f.type !== 'application/pdf')) { input.value = ''; return show(L('Hanya fail PDF dibenarkan.')); }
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
    const panel = $('[data-perm-panel]'), note = $('[data-super-note]');
    const apply = () => {
      if (panel) panel.hidden = roleSel.value !== 'admin';
      if (note) note.hidden = roleSel.value !== 'superadmin';
    };
    roleSel.addEventListener('change', apply);
    apply();
  }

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
})();
