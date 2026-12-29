<?php
$fq = array_filter(['policy_id' => $f['policy_id'] ?: null, 'department_id' => $f['department_id'] ?: null, 'status' => $f['status'] ?: null, 'q' => $f['q'] ?: null]);
$total = (int) $sum['total']; $doneN = (int) $sum['done'];
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-navy"><i class="fa-solid fa-list-check"></i></span><div><small><?= te('Jumlah Agihan') ?></small><b><?= number_format($total) ?></b></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-green"><i class="fa-solid fa-circle-check"></i></span><div><small><?= te('Selesai') ?></small><b><?= number_format($doneN) ?></b></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-orange"><i class="fa-solid fa-hourglass-half"></i></span><div><small><?= te('Belum') ?></small><b><?= number_format($total - $doneN) ?></b></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-red"><i class="fa-solid fa-triangle-exclamation"></i></span><div><small><?= te('Lewat Tarikh Akhir') ?></small><b><?= number_format((int) $sum['overdue']) ?></b></div></div></div>
</div>

<div class="card-x">
  <div class="rec-head">
  <ul class="nav nav-tabs tabs-x flex-grow-1">
    <li class="nav-item"><a class="nav-link <?= $view === 'status' ? 'active' : '' ?>" href="<?= e(url('admin/records', $fq)) ?>"><i class="fa-solid fa-table-list me-1"></i><?= te('Status Semasa') ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $view === 'history' ? 'active' : '' ?>" href="<?= e(url('admin/records', ['view' => 'history'] + $fq)) ?>"><i class="fa-solid fa-clock-rotate-left me-1"></i><?= te('Sejarah Pengakuan (semua versi)') ?></a></li>
  </ul>
    <div class="d-flex gap-2 rec-acts">
      <?php if ($view === 'status'): ?>
      <form method="post" action="<?= url('admin/records/remind') ?>" data-confirm="<?= te('Hantar notifikasi peringatan kepada semua staf BELUM membuat pengakuan dalam penapis semasa?') ?>">
        <?= csrf_field() ?>
        <?php foreach ($fq as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <button class="btn btn-sm btn-warning"><i class="fa-solid fa-bell me-1"></i><?= te('Hantar Peringatan') ?></button>
      </form>
      <?php endif; ?>
      <a class="btn btn-sm btn-navy" href="<?= e(url('admin/records/export', $fq)) ?>"><i class="fa-solid fa-file-csv me-1"></i><?= te('Eksport CSV / Excel') ?></a>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
    <form class="d-flex gap-2 flex-wrap" method="get">
      <input type="hidden" name="r" value="admin/records"><?php if ($view === 'history'): ?><input type="hidden" name="view" value="history"><?php endif; ?>
      <select class="form-select form-select-sm w-auto" style="max-width:280px" name="policy_id" data-autosubmit><?= options($policies, $f['policy_id'], 'id', 'name', t('Semua polisi')) ?></select>
      <select class="form-select form-select-sm w-auto" name="department_id" data-autosubmit><?= options($depts, $f['department_id'], 'id', 'name', t('Semua jabatan')) ?></select>
      <?php if ($view === 'status'): ?>
      <select class="form-select form-select-sm w-auto" name="status" data-autosubmit>
        <option value=""><?= te('Semua status') ?></option>
        <?php foreach (['completed' => 'Selesai', 'pending' => 'Belum', 'overdue' => 'Lewat'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= te($l) ?></option><?php endforeach; ?>
      </select>
      <?php endif; ?>
      <div class="input-icon input-icon-sm"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control form-control-sm" name="q" value="<?= e($f['q']) ?>" placeholder="<?= te('Nama / no. staf') ?>"></div>
      <button class="btn btn-sm btn-outline-navy"><?= te('Tapis') ?></button>
      <?php if ($fq): ?><a class="btn-reset btn-reset-sm" title="<?= te('Kosongkan semua penapis') ?>" href="<?= e(url('admin/records', $view === 'history' ? ['view' => 'history'] : [])) ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?>
    </form>
  </div>

  <div class="table-responsive">
  <?php if ($view === 'status'): ?>
    <table class="table tbl tbl-sm align-middle">
      <thead><tr><th><?= te('Staf') ?></th><th><?= te('Polisi') ?></th><th><?= te('Versi') ?></th><th><?= te('Tarikh Akhir') ?></th><th><?= te('Status') ?></th><th><?= te('Tarikh & Masa') ?></th><th><?= te('Integriti') ?></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $r): $st = ack_status($r); ?>
        <tr>
          <td><div class="who"><span class="who-av"><?= e(mb_substr($r['name'], 0, 1)) ?></span><span class="who-t"><b title="<?= e($r['name']) ?>"><?= e($r['name']) ?></b><small><?= e($r['staff_no']) ?> · <?= e($r['dept'] ?? '—') ?></small></span></div></td>
          <td><a href="<?= can('policies') ? e(url('admin/policy/show', ['id' => $r['pid']])) : '#' ?>"><?= e($r['title']) ?></a><div class="small text-muted"><?= e($r['ref_no']) ?></div></td>
          <td><span class="ver">v<?= e($r['version']) ?></span></td>
          <td class="<?= $st === 'overdue' ? 'text-danger fw-semibold' : '' ?>"><?= fdate($r['due_date']) ?></td>
          <td><?= badge($st) ?></td>
          <td class="small"><?= fdt($r['acknowledged_at']) ?><?php if ($r['ip_address']): ?><div class="text-muted"><?= e($r['ip_address']) ?></div><?php endif; ?></td>
          <td><?php if ($r['ack_id']): $ok = hash_equals(ack_hash((int) $r['uid'], (int) $r['pid'], $r['policy_version'], $r['acknowledged_at']), $r['record_hash']); ?>
            <span class="<?= $ok ? 'text-success' : 'text-danger fw-bold' ?>" title="<?= te('Semakan HMAC-SHA256 rekod') ?>"><i class="fa-solid <?= $ok ? 'fa-shield-halved' : 'fa-triangle-exclamation' ?>"></i> <?= $ok ? te('Sah') : te('Diubah!') ?></span>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= te('Tiada rekod untuk penapis ini.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  <?php else: ?>
    <table class="table tbl tbl-sm align-middle">
      <thead><tr><th><?= te('No. Pengakuan') ?></th><th><?= te('Staf') ?></th><th><?= te('Polisi') ?></th><th><?= te('Versi Diakui') ?></th><th><?= te('Tarikh & Masa') ?></th><th><?= te('Alamat IP') ?></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $r): ?>
        <tr>
          <td><code>ACK-<?= str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT) ?></code></td>
          <td><div class="who"><span class="who-av"><?= e(mb_substr($r['name'], 0, 1)) ?></span><span class="who-t"><b title="<?= e($r['name']) ?>"><?= e($r['name']) ?></b><small><?= e($r['staff_no']) ?> · <?= e($r['dept'] ?? '—') ?></small></span></div></td>
          <td><?= e($r['title']) ?><div class="small text-muted"><?= e($r['ref_no']) ?></div></td>
          <td><span class="ver">v<?= e($r['policy_version']) ?></span><?= $r['policy_version'] !== $r['current_version'] ? ' <small class="text-muted">' . te('(lama)') . '</small>' : '' ?></td>
          <td class="small"><?= fdt($r['acknowledged_at']) ?></td>
          <td class="small text-muted"><?= e($r['ip_address']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= te('Tiada rekod.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  <?php endif; ?>
  </div>
  <?= pager($pg) ?>
</div>
