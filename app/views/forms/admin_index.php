<?php
$tiles = ['pending' => ['Belum diisi', 'fa-hourglass-half', 'si-orange'], 'submitted' => ['Menunggu kelulusan', 'fa-stamp', 'si-blue'],
          'approved' => ['Diluluskan', 'fa-circle-check', 'si-green'], 'rejected' => ['Ditolak', 'fa-circle-xmark', 'si-red']];
$tabs = ['all' => ['Semua', array_sum($counts)]];
foreach ($tiles as $k => $x) $tabs[$k] = [$x[0], $counts[$k]];
$link = fn(array $over) => url('admin/forms', array_filter(array_merge(['tab' => $tab === 'all' ? null : $tab, 't' => $tc ?: null, 'role' => $rl ?: null, 'q' => $q !== '' ? $q : null], $over), fn($v) => $v !== null && $v !== ''));
$roleLbl = ['staff' => t('Staf'), 'intern' => t('Intern'), 'vendor' => t('Vendor')];
$tplJs = array_map(fn($t) => ['roles' => $t['roles_list'], 'name' => tc($t['name'])], $tpls);
?>
<!-- Ringkasan status -->
<div class="row g-3 mb-4">
  <?php foreach ($tiles as $k => [$l, $ic, $cls]): ?>
    <div class="col-6 col-xl-3">
      <a class="stat stat-link pl-tile<?= $tab === $k ? ' on' : '' ?>" href="<?= e($link(['tab' => $tab === $k ? null : $k])) ?>">
        <span class="si <?= $cls ?>"><i class="fa-solid <?= $ic ?>"></i></span><div><small><?= te($l) ?></small><b><?= (int) $counts[$k] ?></b></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<!-- Jenis borang -->
<div class="fm-sechead">
  <div><h2><?= te('Jenis Borang') ?></h2><small><?= te('Klik nama borang atau angka status untuk menapis senarai di bawah') ?></small></div>
  <div class="d-flex flex-wrap gap-2">
    <a class="fm-act fm-act-add" href="<?= url('admin/forms/new') ?>"><span class="fm-act-ic"><i class="fa-solid fa-plus"></i></span><?= te('Tambah Borang Baharu') ?></a>
    <button class="fm-act fm-act-del" type="button" data-bs-toggle="modal" data-bs-target="#fmDelModal"><span class="fm-act-ic"><i class="fa-regular fa-trash-can"></i></span><?= te('Padam Borang') ?></button>
    <button class="btn btn-navy" type="button" data-bs-toggle="modal" data-bs-target="#fmSendModal" data-fm-open=""><i class="fa-solid fa-paper-plane me-1"></i><?= te('Hantar kepada Penerima') ?></button>
  </div>
</div>
<div class="fm-slider mb-4" data-slider>
<button class="fm-sl-btn prev" type="button" data-sl-prev aria-label="<?= te('Borang sebelumnya') ?>"><i class="fa-solid fa-chevron-left"></i></button>
<div class="fm-tpls" data-sl-track>
  <?php $ci = 0; foreach ($tpls as $code => $t): $n = $perTpl[$code] ?? []; $on = $tc === $code;
    $elig = (int) $t['eligible']; $got = max(0, $elig - (int) $t['missing']); $pct = $elig ? (int) round($got / $elig * 100) : 0;
    $stats = [['pending', 'Belum diisi', 'fa-hourglass-half', 'o'], ['submitted', 'Menunggu', 'fa-stamp', 'b'], ['approved', 'Diluluskan', 'fa-circle-check', 'g']]; ?>
    <div class="card-x fm-tpl fm-c<?= $ci++ % 4 ?><?= $on ? ' on' : '' ?>">
      <div class="fm-tpl-top">
        <span class="fm-tpl-ic"><i class="fa-solid <?= e($t['icon']) ?>"></i></span>
        <div class="fm-tpl-tt">
          <div class="fm-tpl-tags">
            <span class="fm-tpl-flag <?= $t['mandatory'] ? 'req' : '' ?>"><?= $t['mandatory'] ? te('Wajib') : te('Pilihan') ?></span>
            <span class="fm-tpl-ref"><?= e($t['ref_prefix']) ?></span>
          </div>
          <a class="fm-tpl-name" href="<?= e($link(['t' => $on ? null : $code])) ?>" title="<?= te('Tapis senarai mengikut borang ini') ?>"><?= tce($t['name']) ?></a>
          <div class="fm-tpl-who"><i class="fa-solid fa-users"></i><?= e(implode(', ', array_map(fn($r) => $roleLbl[$r], $t['roles_list']))) ?></div>
        </div>
        <?php if ($t['mandatory']): ?>
          <div class="fm-ring" style="--p: <?= $pct ?>" title="<?= te('Liputan penerima') ?>"><span><b><?= $pct ?>%</b><small><?= $got ?>/<?= $elig ?></small></span></div>
        <?php else: ?>
          <div class="fm-ring fm-ring-opt" title="<?= te('Borang tidak wajib, hantar mengikut keperluan') ?>"><span><i class="fa-solid fa-hand-pointer"></i><small><?= te('Pilihan') ?></small></span></div>
        <?php endif; ?>
      </div>

      <div class="fm-tpl-nums">
        <?php foreach ($stats as [$sk, $sl, $si, $sc]): $sv = (int) ($n[$sk] ?? 0); ?>
          <a class="fm-num fm-num-<?= $sc ?><?= $sv ? ' has' : '' ?><?= $on && $tab === $sk ? ' on' : '' ?>" href="<?= e($link(['t' => $code, 'tab' => $sk])) ?>" title="<?= te('Tapis senarai') ?>">
            <b><?= $sv ?></b><small><i class="fa-solid <?= $si ?>"></i><?= te($sl) ?></small>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="fm-tpl-foot">
        <small class="fm-tpl-note <?= $t['mandatory'] ? ($t['missing'] ? 'warn' : 'ok') : '' ?>">
          <?php if (!$t['mandatory']): ?><i class="fa-solid fa-circle-info"></i><?= te('Borang tidak wajib, hantar mengikut keperluan') ?>
          <?php elseif ($t['missing']): ?><i class="fa-solid fa-user-clock"></i><?= te('{n} penerima belum menerima borang wajib ini', ['n' => $t['missing']]) ?>
          <?php else: ?><i class="fa-solid fa-circle-check"></i><?= te('Semua penerima layak telah menerima borang ini') ?><?php endif; ?>
        </small>
        <a class="fm-edit" href="<?= e(url('admin/forms/settings', ['t' => $code])) ?>">
          <i class="fa-solid fa-pen-to-square"></i><span><?= te('Edit Borang') ?></span><i class="fa-solid fa-arrow-right fm-edit-go"></i>
        </a>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<button class="fm-sl-btn next" type="button" data-sl-next aria-label="<?= te('Borang seterusnya') ?>"><i class="fa-solid fa-chevron-right"></i></button>
<div class="fm-sl-dots" data-sl-dots aria-hidden="true"></div>
</div>

<!-- Senarai borang -->
<div class="card-x p-0">
  <div class="pl-toolbar">
    <form class="pl-filter fm-filter" method="get">
      <input type="hidden" name="r" value="admin/forms">
      <select class="form-select fm-ssel" name="tab" aria-label="<?= te('Status') ?>" data-autosubmit>
        <?php foreach ($tabs as $k => [$l, $n]): ?><option value="<?= $k === 'all' ? '' : $k ?>" <?= $tab === $k ? 'selected' : '' ?>><?= $k === 'all' ? te('Semua status') : te($l) ?> (<?= (int) $n ?>)</option><?php endforeach; ?>
      </select>
      <select class="form-select fm-tsel" name="t" aria-label="<?= te('Borang') ?>" data-autosubmit>
        <option value=""><?= te('Semua borang') ?></option>
        <?php foreach ($tpls as $code => $t): ?><option value="<?= e($code) ?>" <?= $tc === $code ? 'selected' : '' ?>><?= tce($t['name']) ?></option><?php endforeach; ?>
      </select>
      <select class="form-select fm-rsel" name="role" aria-label="<?= te('Peranan') ?>" data-autosubmit>
        <option value=""><?= te('Semua peranan') ?></option>
        <?php foreach ($roleLbl as $rk => $rlb): ?><option value="<?= $rk ?>" <?= $rl === $rk ? 'selected' : '' ?>><?= e($rlb) ?></option><?php endforeach; ?>
      </select>
      <div class="input-icon flex-grow-1"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= te('Cari nama, no. pengguna atau syarikat') ?>"></div>
      <button class="btn btn-outline-navy"><i class="fa-solid fa-filter me-1"></i><?= te('Tapis') ?></button>
      <?php if ($q !== '' || $tc || $rl || $tab !== 'all'): ?><a class="btn-reset" href="<?= e(url('admin/forms')) ?>" title="<?= te('Kosongkan semua penapis') ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?>
    </form>
  </div>
  <form method="post" action="<?= url('admin/forms/delete') ?>" data-bulk
        data-bulk-msg="<?= te('Padam {n} borang terpilih? Jawapan dan rekod kelulusan borang ini akan dipadam kekal dan tidak boleh dikembalikan.') ?>"
        data-bulk-label="<?= te('borang dipilih') ?>">
  <?= csrf_field() ?>
  <?php foreach (['tab' => $tab === 'all' ? '' : $tab, 't' => $tc, 'role' => $rl, 'q' => $q] as $hk => $hv): if ($hv !== ''): ?><input type="hidden" name="<?= $hk ?>" value="<?= e($hv) ?>"><?php endif; endforeach; ?>
  <div class="bulk-bar" data-bulk-bar hidden role="region" aria-live="polite">
    <span class="bulk-num" data-bulk-num>0</span>
    <span class="bulk-text"><b data-bulk-count></b><small><?= te('Tindakan untuk borang terpilih') ?></small></span>
    <span class="bulk-sep" aria-hidden="true"></span>
    <button type="button" class="bulk-btn bulk-clear" data-bulk-clear><i class="fa-solid fa-xmark"></i><?= te('Batal pilihan') ?></button>
    <button type="button" class="bulk-btn bulk-del" data-bulk-delete><i class="fa-solid fa-trash-can"></i><?= te('Padam Terpilih') ?></button>
  </div>
  <div class="table-responsive">
    <table class="table tbl align-middle mb-0 fm-list">
      <thead><tr>
        <th class="bulk-col"><input class="form-check-input" type="checkbox" data-bulk-all title="<?= te('Pilih semua') ?>" aria-label="<?= te('Pilih semua') ?>"></th>
        <th><?= te('Borang') ?></th><th><?= te('Pemohon') ?></th><th><?= te('Tarikh') ?></th><th><?= te('Status') ?></th><th class="text-end fm-col-act"><?= te('Tindakan') ?></th>
      </tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $r):
        $view = url('admin/forms/view', ['id' => $r['id']]); $filled = $r['status'] !== 'pending'; $wait = $r['status'] === 'submitted';
        $late = !$filled && $r['due_date'] && $r['due_date'] < date('Y-m-d');
        $nSteps = (int) $r['n_steps']; $done = (int) $r['done_steps']; ?>
        <tr class="fm-row fm-st-<?= e($r['status']) ?>">
          <td class="bulk-col"><input class="form-check-input bulk-box" type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" aria-label="<?= te('Pilih') ?> <?= e(forms_ref($r)) ?>"></td>
          <td>
            <a class="fm-doc" href="<?= e($view) ?>">
              <span class="fm-doc-ic"><i class="fa-solid <?= e($r['tpl_icon']) ?>"></i></span>
              <span class="min-w-0"><b><?= tce($r['tpl_name']) ?></b><code><?= e(forms_ref($r)) ?></code></span>
            </a>
          </td>
          <td>
            <div class="fm-who">
              <span class="bd-av fm-av-<?= e($r['user_role']) ?>"><?= e(mb_substr($r['name'], 0, 1)) ?></span>
              <span class="min-w-0"><b><?= e($r['name']) ?></b>
                <small><?= e($roleLbl[$r['user_role']] ?? $r['user_role']) ?> · <?= e(($r['user_role'] === 'vendor' ? $r['company'] : $r['dept']) ?: '—') ?></small></span>
            </div>
          </td>
          <td class="fm-dates">
            <div><span><?= te('Dihantar') ?></span><?= fdate($r['sent_at']) ?></div>
            <?php if ($filled): ?><div><span><?= te('Diisi') ?></span><?= fdate($r['submitted_at']) ?></div>
            <?php elseif ($r['due_date']): ?><div class="<?= $late ? 'is-late' : '' ?>"><span><?= te('Akhir') ?></span><?= fdate($r['due_date']) ?><?php if ($late): ?> <i class="fa-solid fa-circle-exclamation" title="<?= te('Lewat') ?>"></i><?php endif; ?></div><?php endif; ?>
          </td>
          <td>
            <?= forms_badge($r['status']) ?>
            <?php if ($wait && $nSteps): ?>
              <div class="fm-prog" title="<?= te('Peringkat {a} daripada {b}', ['a' => $done + 1, 'b' => $nSteps]) ?>">
                <span class="fm-prog-bar"><?php for ($i = 0; $i < $nSteps; $i++): ?><i class="<?= $i < $done ? 'done' : ($i === $done ? 'now' : '') ?>"></i><?php endfor; ?></span>
                <small><?= te('Peringkat {a} daripada {b}', ['a' => $done + 1, 'b' => $nSteps]) ?></small>
              </div>
            <?php endif; ?>
          </td>
          <td class="text-end">
            <div class="fm-acts">
              <?php if ($wait): ?><a class="btn btn-sm btn-navy" href="<?= e($view) ?>"><i class="fa-solid fa-stamp me-1"></i><?= te('Semak') ?></a>
              <?php else: ?><a class="btn btn-sm btn-outline-navy" href="<?= e($view) ?>"><i class="fa-solid fa-eye me-1"></i><?= te('Lihat') ?></a><?php endif; ?>
              <?php if ($filled && $r['full_name']): ?><a class="btn btn-sm btn-light fm-ico" href="<?= e(url('forms/print', ['id' => $r['id']])) ?>" target="_blank" rel="noopener" title="<?= te('Cetak') ?>" aria-label="<?= te('Cetak') ?>"><i class="fa-solid fa-print"></i></a>
              <?php else: ?><span class="fm-ico" aria-hidden="true"></span><?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?>
        <tr><td colspan="6"><div class="empty"><i class="fa-solid fa-inbox"></i><p><?= $q !== '' || $tc || $rl || $tab !== 'all' ? te('Tiada borang ditemui.') : te('Belum ada borang. Klik "Hantar Borang" untuk bermula.') ?></p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  </form>
  <div class="px-3 pb-3"><?= pager($pg) ?></div>
</div>

<!-- Modal: Hantar borang -->
<div class="modal fade" id="fmSendModal" tabindex="-1" aria-labelledby="fmSendTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content fm-modal" method="post" action="<?= url('admin/forms/send') ?>" data-fm-send data-count-msg="<?= te('{n} penerima boleh dipilih') ?>" data-sel-msg="<?= te('{n} dipilih') ?>" data-tpls="<?= e(json_encode($tplJs, JSON_UNESCAPED_UNICODE)) ?>">
      <?= csrf_field() ?>
      <div class="modal-header fm-mhead">
        <span class="fm-mhead-ic"><i class="fa-solid fa-paper-plane"></i></span>
        <div class="flex-grow-1 min-w-0"><h5 class="modal-title" id="fmSendTitle"><?= te('Hantar kepada Penerima') ?></h5><small><?= te('Pilih borang, tetapkan arahan dan pilih penerima.') ?></small></div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= te('Tutup') ?>"></button>
      </div>
      <div class="modal-body p-0">
        <div class="row g-0">
          <div class="col-lg-5 fm-mleft">
            <div class="bd-sendstep"><span>1</span><?= te('Pilih borang') ?></div>
            <div class="fm-pick mb-4">
              <?php foreach ($tpls as $code => $t): ?>
                <label class="fm-pick-item">
                  <input type="radio" name="template" value="<?= e($code) ?>" <?= $sendCode === $code ? 'checked' : '' ?> data-fm-tpl>
                  <span class="fm-pick-ic"><i class="fa-solid <?= e($t['icon']) ?>"></i></span>
                  <span class="min-w-0 flex-grow-1"><b><?= tce($t['name']) ?></b><small><?= implode(' · ', array_map(fn($r) => e($roleLbl[$r]), $t['roles_list'])) ?></small></span>
                  <?php if ($t['mandatory']): ?><span class="bdg bdg-bad"><?= te('Wajib') ?></span><?php endif; ?>
                  <i class="fa-solid fa-circle-check fm-pick-ok"></i>
                </label>
              <?php endforeach; ?>
            </div>
            <div class="bd-sendstep"><span>2</span><?= te('Arahan & tarikh akhir') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></div>
            <textarea class="form-control mb-2" name="note" rows="3" maxlength="500" placeholder="<?= te('cth: Sila lengkapkan borang sebelum tarikh akhir.') ?>"></textarea>
            <label class="form-label small fw-semibold text-navy mb-1 mt-2" for="fm_due"><i class="fa-regular fa-calendar me-1"></i><?= te('Tarikh akhir') ?></label>
            <input class="form-control" id="fm_due" type="date" name="due_date" min="<?= date('Y-m-d') ?>">
          </div>
          <div class="col-lg-7 fm-mright">
            <div class="bd-sendstep"><span>3</span><?= te('Pilih penerima') ?></div>
            <div class="d-flex flex-wrap gap-2 mb-2">
              <div class="fm-rolef flex-grow-1" role="group">
                <button type="button" class="on" data-fm-role=""><?= te('Semua') ?></button>
                <?php foreach ($roleLbl as $rk => $rl): ?><button type="button" data-fm-role="<?= $rk ?>"><?= e($rl) ?></button><?php endforeach; ?>
              </div>
              <div class="input-icon fm-search"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control form-control-sm" type="search" placeholder="<?= te('Cari penerima') ?>" data-fm-search></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <small class="text-muted" data-fm-count></small>
              <label class="small d-flex align-items-center gap-1 mb-0"><input class="form-check-input mt-0" type="checkbox" data-fm-all><?= te('Pilih semua') ?></label>
            </div>
            <div class="bd-interns fm-users">
              <?php foreach ($users as $u): ?>
                <label class="bd-intern" data-fm-user data-role="<?= e($u['role']) ?>" data-pending="<?= e((string) $u['pending_codes']) ?>" data-done="<?= e((string) $u['done_codes']) ?>"
                       data-q="<?= e(mb_strtolower($u['name'] . ' ' . $u['staff_no'] . ' ' . $u['dept'] . ' ' . $u['company'])) ?>">
                  <input class="form-check-input" type="checkbox" name="users[]" value="<?= (int) $u['id'] ?>">
                  <span class="bd-av"><?= e(mb_substr($u['name'], 0, 1)) ?></span>
                  <span class="flex-grow-1 min-w-0"><b><?= e($u['name']) ?></b><small><?= e($u['staff_no']) ?> · <?= e($roleLbl[$u['role']]) ?> · <?= e(($u['role'] === 'vendor' ? $u['company'] : $u['dept']) ?: '—') ?></small></span>
                  <span class="bdg bdg-warn" data-fm-busy hidden><i class="fa-solid fa-hourglass-half"></i><?= te('Menunggu') ?></span>
                  <span class="bdg bdg-ok" data-fm-has hidden title="<?= te('Pernah mengisi borang ini') ?>"><i class="fa-solid fa-check"></i><?= te('Ada') ?></span>
                </label>
              <?php endforeach; ?>
              <div class="empty py-3" data-fm-none hidden><i class="fa-solid fa-user-slash"></i><p><?= te('Tiada penerima yang sepadan.') ?></p></div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer fm-mfoot justify-content-between">
        <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i><?= te('Penerima akan menerima notifikasi dan mengisi borang dalam sistem.') ?></small>
        <div class="d-flex align-items-center gap-2">
          <span class="fm-selcount" data-fm-selected></span>
          <button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= te('Batal') ?></button>
          <button class="btn btn-navy" data-loading data-fm-submit><i class="fa-solid fa-paper-plane me-1"></i><?= te('Hantar kepada Penerima') ?></button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Modal: padam jenis borang -->
<div class="modal fade" id="fmDelModal" tabindex="-1" aria-labelledby="fmDelTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content fm-modal fdl" method="post" action="<?= url('admin/forms/tdelete') ?>" data-fdel>
      <?= csrf_field() ?>
      <input type="hidden" name="back" value="list">
      <div class="modal-header fm-mhead fdl-head">
        <span class="fm-mhead-ic"><i class="fa-regular fa-trash-can"></i></span>
        <div class="flex-grow-1 min-w-0"><h5 class="modal-title" id="fmDelTitle"><?= te('Padam Borang') ?></h5><small><?= te('Pilih jenis borang yang hendak dipadam.') ?></small></div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= te('Tutup') ?>"></button>
      </div>
      <div class="modal-body">
        <div class="fdl-list">
          <?php foreach ($tpls as $code => $t): $used = array_sum($perTpl[$code] ?? []); ?>
            <label class="fdl-item<?= $used ? ' is-off' : '' ?>">
              <input class="form-check-input" type="radio" name="t" value="<?= e($code) ?>" <?= $used ? 'disabled' : '' ?>>
              <span class="fdl-ic"><i class="fa-solid <?= e($t['icon']) ?>"></i></span>
              <span class="fdl-t"><b><?= tce($t['name']) ?></b>
                <small><?php if ($used): ?><i class="fa-solid fa-lock me-1"></i><?= te('Telah dihantar kepada {n} penerima, tidak boleh dipadam', ['n' => $used]) ?><?php else: ?><i class="fa-solid fa-circle-check me-1"></i><?= te('Belum pernah dihantar, boleh dipadam') ?><?php endif; ?></small>
              </span>
              <span class="fdl-ref"><?= e($t['ref_prefix']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="fdl-warn"><i class="fa-solid fa-triangle-exclamation"></i><span><?= te('Borang yang dipadam tidak boleh dikembalikan. Borang yang telah dihantar kepada penerima dikunci supaya rekodnya kekal.') ?></span></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= te('Batal') ?></button>
        <button class="btn btn-danger" disabled data-fdel-go data-loading="<?= te('Memadam…') ?>"><i class="fa-regular fa-trash-can me-1"></i><?= te('Padam Borang') ?></button>
      </div>
    </form>
  </div>
</div>
