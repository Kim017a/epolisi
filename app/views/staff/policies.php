<div class="card-x">
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <ul class="nav nav-pills pills-x">
      <?php foreach (['all' => 'Semua', 'pending' => 'Belum Diakui', 'completed' => 'Selesai'] as $k => $l): ?>
        <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= e(url('staff/policies', array_filter(['tab' => $k === 'all' ? null : $k, 'q' => $q, 'cat' => $cat ?: null]))) ?>"><?= te($l) ?> <span class="cnt"><?= $counts[$k] ?></span></a></li>
      <?php endforeach; ?>
    </ul>
    <form class="d-flex gap-2 flex-wrap" method="get">
      <input type="hidden" name="r" value="staff/policies"><?php if ($tab !== 'all'): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif; ?>
      <select class="form-select form-select-sm w-auto" name="cat" data-autosubmit><?= options($cats, $cat, 'id', 'name', t('Semua kategori')) ?></select>
      <div class="input-icon input-icon-sm"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="<?= te('Cari tajuk / no. rujukan') ?>"></div>
      <button class="btn btn-sm btn-navy"><?= te('Cari') ?></button>
    </form>
  </div>

  <?php if (!$list): ?>
    <div class="empty"><i class="fa-regular fa-folder-open"></i><p><?= te('Tiada polisi ditemui.') ?></p></div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table tbl align-middle">
      <thead><tr><th><?= te('Polisi') ?></th><th><?= te('Kategori') ?></th><th><?= te('Versi') ?></th><th><?= te('Berkuat Kuasa') ?></th><th><?= te('Tarikh Akhir') ?></th><th><?= te('Status') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $p): $st = ack_status($p); ?>
        <tr>
          <td><b class="text-navy"><?= e($p['title']) ?></b><div class="small text-muted"><?= e($p['ref_no']) ?></div></td>
          <td><?= e($p['cat_name']) ?></td>
          <td><span class="ver">v<?= e($p['version']) ?></span></td>
          <td><?= fdate($p['effective_date']) ?></td>
          <td class="<?= $st === 'overdue' ? 'text-danger fw-semibold' : '' ?>"><?= fdate($p['due_date']) ?></td>
          <td><?= badge($st) ?><?php if ($p['acknowledged_at']): ?><div class="small text-muted mt-1"><?= fdt($p['acknowledged_at']) ?></div><?php endif; ?></td>
          <td class="text-end"><a class="btn btn-sm <?= $p['ack_id'] ? 'btn-outline-navy' : 'btn-navy' ?>" href="<?= e(url('staff/policy', ['id' => $p['id']])) ?>"><?= $p['ack_id'] ? te('Lihat') : te('Baca & Akui') ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
