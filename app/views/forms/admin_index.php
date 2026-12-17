<?php
$tabs = ['all' => ['Semua', array_sum($counts)], 'pending' => ['Belum diisi', $counts['pending']], 'submitted' => ['Menunggu kelulusan', $counts['submitted']],
         'approved' => ['Diluluskan', $counts['approved']], 'rejected' => ['Ditolak', $counts['rejected']]];
$roleLbl = ['staff' => t('Staf'), 'intern' => t('Intern'), 'vendor' => t('Vendor')];
$tplJs = array_map(fn($t) => ['roles' => $t['roles_list'], 'name' => $t['name']], $tpls);
?>
<!-- Templat borang -->
<div class="fm-tpls mb-4">
  <?php foreach ($tpls as $code => $t): $n = $perTpl[$code] ?? []; $on = $tc === $code; ?>
    <div class="card-x fm-tpl<?= $on ? ' on' : '' ?>">
      <a class="fm-tpl-main" href="<?= e(url('admin/forms', $on ? [] : ['t' => $code])) ?>" title="<?= te('Tapis senarai mengikut borang ini') ?>">
        <span class="fm-tpl-ic"><i class="fa-solid <?= e($t['icon']) ?>"></i></span>
        <span class="min-w-0">
          <b><?= e($t['name']) ?></b>
          <small><?= implode(' · ', array_map(fn($r) => e($roleLbl[$r]), $t['roles_list'])) ?><?php if ($t['mandatory']): ?> · <span class="text-danger fw-semibold"><?= te('Wajib') ?></span><?php endif; ?></small>
        </span>
      </a>
      <div class="fm-tpl-stats">
        <span title="<?= te('Belum diisi') ?>"><i class="fa-solid fa-hourglass-half text-warning"></i><?= (int) ($n['pending'] ?? 0) ?></span>
        <span title="<?= te('Menunggu kelulusan') ?>"><i class="fa-solid fa-inbox text-primary"></i><?= (int) ($n['submitted'] ?? 0) ?></span>
        <span title="<?= te('Diluluskan') ?>"><i class="fa-solid fa-circle-check text-success"></i><?= (int) ($n['approved'] ?? 0) ?></span>
        <?php if ($t['mandatory'] && $t['missing']): ?><span class="fm-miss" title="<?= te('Penerima layak yang belum pernah menerima borang wajib ini') ?>"><i class="fa-solid fa-user-clock"></i><?= te('{n} belum terima', ['n' => $t['missing']]) ?></span><?php endif; ?>
      </div>
      <div class="fm-tpl-acts">
        <a class="btn btn-sm btn-light" href="<?= e(url('admin/forms', ['send' => $code])) ?>#hantar"><i class="fa-solid fa-paper-plane me-1"></i><?= te('Hantar') ?></a>
        <a class="btn btn-sm btn-light" href="<?= e(url('admin/forms/settings', ['t' => $code])) ?>"><i class="fa-solid fa-pen-to-square me-1"></i><?= te('Edit') ?></a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <!-- Senarai borang -->
  <div class="col-xl-8">
    <div class="card-x p-0">
      <div class="fm-tabs">
        <?php foreach ($tabs as $k => [$l, $n]): ?>
          <a class="fm-tab<?= $tab === $k ? ' on' : '' ?>" href="<?= e(url('admin/forms', array_filter(['tab' => $k === 'all' ? null : $k, 't' => $tc ?: null, 'q' => $q !== '' ? $q : null]))) ?>"><?= te($l) ?><b><?= (int) $n ?></b></a>
        <?php endforeach; ?>
      </div>
      <div class="pl-toolbar">
        <form class="pl-filter" method="get">
          <input type="hidden" name="r" value="admin/forms"><?php if ($tab !== 'all'): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif; ?>
          <select class="form-select fm-tsel" name="t" aria-label="<?= te('Borang') ?>">
            <option value=""><?= te('Semua borang') ?></option>
            <?php foreach ($tpls as $code => $t): ?><option value="<?= e($code) ?>" <?= $tc === $code ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
          </select>
          <div class="input-icon flex-grow-1"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= te('Cari nama, no. pengguna atau syarikat') ?>"></div>
          <button class="btn btn-outline-navy"><i class="fa-solid fa-filter me-1"></i><?= te('Tapis') ?></button>
          <?php if ($q !== '' || $tc): ?><a class="btn-reset" href="<?= e(url('admin/forms', $tab === 'all' ? [] : ['tab' => $tab])) ?>" title="<?= te('Kosongkan semua penapis') ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table tbl align-middle mb-0">
          <thead><tr><th><?= te('Pemohon') ?></th><th><?= te('Borang') ?></th><th><?= te('Status') ?></th><th class="text-end"><?= te('Tindakan') ?></th></tr></thead>
          <tbody>
          <?php foreach ($pg['rows'] as $r): $view = url('admin/forms/view', ['id' => $r['id']]); $filled = $r['status'] !== 'pending'; ?>
            <tr>
              <td><a class="pl-title" href="<?= e($view) ?>"><?= e($r['name']) ?></a>
                <div class="pl-meta"><code><?= e($r['staff_no']) ?></code><?= badge($r['user_role']) ?><span><i class="fa-solid <?= $r['user_role'] === 'vendor' ? 'fa-briefcase' : 'fa-building' ?>"></i><?= e(($r['user_role'] === 'vendor' ? $r['company'] : $r['dept']) ?: '—') ?></span></div></td>
              <td class="small"><span class="fm-cell-tpl"><i class="fa-solid <?= e($r['tpl_icon']) ?>"></i><b><?= e($r['tpl_name']) ?></b></span>
                <div class="text-muted"><code><?= e(forms_ref($r)) ?></code> · <?= te('dihantar {date}', ['date' => fdate($r['sent_at'])]) ?></div></td>
              <td>
                <?= forms_badge($r['status']) ?>
                <div class="small text-muted mt-1">
                  <?php if ($r['status'] === 'submitted' && $r['n_steps']): ?><?= te('Peringkat {a} daripada {b}', ['a' => (int) $r['done_steps'] + 1, 'b' => (int) $r['n_steps']]) ?>
                  <?php elseif ($filled): ?><?= fdate($r['decided_at'] ?: $r['submitted_at'], 'd/m/Y H:i') ?>
                  <?php else: ?><?= $r['due_date'] ? te('Tarikh akhir {date}', ['date' => fdate($r['due_date'])]) : te('Tiada tarikh akhir') ?><?php endif; ?>
                </div>
              </td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm <?= $r['status'] === 'submitted' ? 'btn-navy' : 'btn-light' ?>" href="<?= e($view) ?>" title="<?= te('Lihat') ?>"><i class="fa-solid <?= $r['status'] === 'submitted' ? 'fa-stamp' : 'fa-eye' ?>"></i><?php if ($r['status'] === 'submitted'): ?> <?= te('Semak') ?><?php endif; ?></a>
                <?php if ($filled && $r['full_name']): ?><a class="btn btn-sm btn-light" href="<?= e(url('forms/print', ['id' => $r['id']])) ?>" target="_blank" rel="noopener" title="<?= te('Cetak') ?>"><i class="fa-solid fa-print"></i></a><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$pg['rows']): ?>
            <tr><td colspan="4"><div class="empty"><i class="fa-solid fa-inbox"></i><p><?= $q !== '' || $tc || $tab !== 'all' ? te('Tiada borang ditemui.') : te('Belum ada borang. Hantar borang melalui panel di sebelah.') ?></p></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="px-3 pb-3"><?= pager($pg) ?></div>
    </div>
  </div>

  <!-- Hantar borang -->
  <div class="col-xl-4" id="hantar">
    <div class="card-x bd-send">
      <div class="card-x-head"><h3><i class="fa-solid fa-paper-plane me-2 text-muted"></i><?= te('Hantar Borang') ?></h3></div>
      <form method="post" action="<?= url('admin/forms/send') ?>" data-fm-send data-count-msg="<?= te('{n} penerima boleh dipilih') ?>" data-tpls="<?= e(json_encode($tplJs, JSON_UNESCAPED_UNICODE)) ?>">
        <?= csrf_field() ?>
        <div class="bd-sendstep"><span>1</span><?= te('Pilih borang') ?></div>
        <div class="fm-pick">
          <?php foreach ($tpls as $code => $t): ?>
            <label class="fm-pick-item">
              <input type="radio" name="template" value="<?= e($code) ?>" <?= $sendCode === $code ? 'checked' : '' ?> data-fm-tpl>
              <span class="fm-pick-ic"><i class="fa-solid <?= e($t['icon']) ?>"></i></span>
              <span class="min-w-0"><b><?= e($t['name']) ?></b><small><?= implode(' · ', array_map(fn($r) => e($roleLbl[$r]), $t['roles_list'])) ?></small></span>
              <?php if ($t['mandatory']): ?><span class="bdg bdg-bad"><?= te('Wajib') ?></span><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="bd-sendstep mt-3"><span>2</span><?= te('Pilih penerima') ?></div>
        <div class="fm-rolef mb-2" role="group">
          <button type="button" class="on" data-fm-role=""><?= te('Semua') ?></button>
          <?php foreach ($roleLbl as $rk => $rl): ?><button type="button" data-fm-role="<?= $rk ?>"><?= e($rl) ?></button><?php endforeach; ?>
        </div>
        <div class="input-icon mb-2"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control form-control-sm" type="search" placeholder="<?= te('Cari penerima') ?>" data-fm-search></div>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <small class="text-muted" data-fm-count></small>
          <label class="small d-flex align-items-center gap-1 mb-0"><input class="form-check-input mt-0" type="checkbox" data-fm-all><?= te('Pilih semua') ?></label>
        </div>
        <div class="bd-interns">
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

        <div class="bd-sendstep mt-3"><span>3</span><?= te('Arahan & tarikh akhir') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></div>
        <textarea class="form-control mb-2" name="note" rows="2" maxlength="500" placeholder="<?= te('cth: Sila lengkapkan borang sebelum tarikh akhir.') ?>"></textarea>
        <input class="form-control mb-3" type="date" name="due_date" min="<?= date('Y-m-d') ?>" aria-label="<?= te('Tarikh akhir') ?>">
        <button class="btn btn-navy w-100" data-loading data-fm-submit><i class="fa-solid fa-paper-plane me-1"></i><?= te('Hantar kepada Penerima Terpilih') ?></button>
        <small class="text-muted d-block mt-2"><i class="fa-solid fa-circle-info me-1"></i><?= te('Penerima akan menerima notifikasi dan mengisi borang dalam sistem. Borang yang diisi akan muncul di senarai ini untuk kelulusan.') ?></small>
      </form>
    </div>
  </div>
</div>
