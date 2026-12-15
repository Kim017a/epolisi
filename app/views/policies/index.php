<?php
$all = array_sum($counts);
$tiles = [
    ''         => ['Semua Polisi', 'fa-layer-group', 'si-navy', $all],
    'active'   => ['Aktif', 'fa-circle-check', 'si-green', $counts['active']],
    'draft'    => ['Draf', 'fa-pen-ruler', 'si-orange', $counts['draft']],
    'archived' => ['Arkib', 'fa-box-archive', 'si-grey', $counts['archived']],
];
$filtered = $q !== '' || $cat;
?>
<!-- Ringkasan status (klik untuk tapis) -->
<div class="row g-3 mb-4">
  <?php foreach ($tiles as $k => [$l, $ic, $cls, $n]): ?>
    <div class="col-6 col-xl-3">
      <a class="stat stat-link pl-tile<?= $status === $k ? ' on' : '' ?>" href="<?= e(url('admin/policies', array_filter(['status' => $k, 'q' => $q, 'cat' => $cat ?: '']))) ?>">
        <span class="si <?= $cls ?>"><i class="fa-solid <?= $ic ?>"></i></span>
        <div><small><?= te($l) ?></small><b><?= (int) $n ?></b></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="card-x p-0 overflow-hidden">
  <!-- Bar alat -->
  <div class="pl-toolbar">
    <form class="pl-filter" method="get">
      <input type="hidden" name="r" value="admin/policies">
      <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <div class="input-icon flex-grow-1"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= te('Cari tajuk / no. rujukan') ?>"></div>
      <select class="form-select" name="cat" data-autosubmit><?= options($cats, $cat, 'id', 'name', t('Semua kategori')) ?></select>
      <button class="btn btn-outline-navy"><i class="fa-solid fa-filter me-1"></i><?= te('Tapis') ?></button>
      <?php if ($filtered || $status): ?><a class="btn-reset" href="<?= url('admin/policies') ?>" title="<?= te('Kosongkan semua penapis') ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?>
    </form>
    <a class="btn btn-navy" href="<?= url('admin/policy/form') ?>"><i class="fa-solid fa-plus me-1"></i><?= te('Tambah Polisi') ?></a>
  </div>

  <div class="table-responsive">
    <table class="table tbl align-middle pl-table">
      <thead><tr>
        <th><?= te('Polisi') ?></th>
        <th><?= te('Capaian Jabatan') ?></th>
        <th><?= te('Versi') ?></th>
        <th><?= te('Status') ?></th>
        <th style="min-width:170px"><?= te('Pengakuan') ?></th>
        <th class="text-end"><?= te('Tindakan') ?></th>
      </tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $p):
          $acc = $p['access'] ? explode('|', $p['access']) : [];
          $accIntern = in_array('#', $acc, true);
          $acc = array_values(array_diff($acc, ['#']));
          $show = url('admin/policy/show', ['id' => $p['id']]);
      ?>
        <tr>
          <td>
            <a class="pl-title" href="<?= e($show) ?>"><?= e($p['title']) ?></a>
            <div class="pl-meta">
              <code><?= e($p['ref_no']) ?></code>
              <span><i class="fa-solid fa-tag"></i><?= e($p['cat_name']) ?></span>
              <span><i class="fa-regular fa-calendar"></i><?= fdate($p['effective_date']) ?></span>
              <?php if (!(int) $p['allow_download']): ?><span title="<?= te('tanpa muat turun') ?>"><i class="fa-solid fa-download pl-nodl"></i></span><?php endif; ?>
            </div>
          </td>
          <td>
            <div class="d-flex flex-wrap gap-1">
            <?php if (!$acc && !$accIntern): ?>
              <span class="vis-chip vis-chip-warn"><i class="fa-solid fa-circle-exclamation me-1"></i><?= te('Belum diagihkan') ?></span>
            <?php elseif (in_array('*', $acc, true)): ?>
              <span class="vis-chip"><i class="fa-solid fa-users me-1"></i><?= te('Semua jabatan') ?></span>
            <?php else: ?>
                <?php foreach (array_slice($acc, 0, 2) as $dn): ?><span class="vis-chip"><?= e($dn) ?></span><?php endforeach; ?>
                <?php if (count($acc) > 2): ?><span class="vis-chip vis-chip-more" title="<?= e(implode(', ', array_slice($acc, 2))) ?>">+<?= count($acc) - 2 ?></span><?php endif; ?>
            <?php endif; ?>
            <?php if ($accIntern): ?><span class="vis-chip vis-chip-intern"><i class="fa-solid fa-user-graduate me-1"></i><?= te('Intern') ?></span><?php endif; ?>
            </div>
          </td>
          <td><span class="ver">v<?= e($p['version']) ?></span><div class="small text-muted"><?= te('{n} versi', ['n' => (int) $p['versions']]) ?></div></td>
          <td><?= badge($p['status']) ?></td>
          <td>
            <?php if ($p['total']): $pp = pct($p['done'], $p['total']); $pcls = $pp >= 80 ? 'ok' : ($pp >= 50 ? 'warn' : 'bad'); ?>
              <div class="pl-ack">
                <div class="pl-ack-top"><span><?= te('{done}/{total} staf', ['done' => (int) $p['done'], 'total' => (int) $p['total']]) ?></span><b class="pl-ack-<?= $pcls ?>"><?= $pp ?>%</b></div>
                <div class="pbar-track"><i class="pb-<?= $pcls ?>" style="width:<?= $pp ?>%"></i></div>
              </div>
            <?php else: ?><small class="text-muted">—</small><?php endif; ?>
          </td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-light" href="<?= e($show) ?>" title="<?= te('Lihat & agih') ?>"><i class="fa-solid fa-eye"></i></a>
            <a class="btn btn-sm btn-light" href="<?= e(url('admin/policy/form', ['id' => $p['id']])) ?>" title="<?= te('Edit') ?>"><i class="fa-solid fa-pen"></i></a>
            <?php $acks = (int) $p['ack_count']; $locked = policy_locked($p, $acks); ?>
            <?php if ($isSuper): ?>
              <form class="d-inline" method="post" action="<?= url('admin/policy/lock') ?>" data-confirm-tone="primary" data-confirm="<?= $locked ? te('Buka kunci polisi ini? Admin akan boleh memadamnya. Rekod pengakuan tetap disimpan.') : te('Kunci polisi ini? Tiada sesiapa boleh memadamnya sehingga kunci dibuka.') ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="lock" value="<?= $locked ? '0' : '1' ?>"><input type="hidden" name="back" value="list">
                <button class="btn btn-sm btn-light btn-lock<?= $locked ? ' on' : '' ?>" title="<?= $locked ? te('Dikunci — klik untuk buka kunci') : te('Tidak dikunci — klik untuk kunci') ?>"><i class="fa-solid <?= $locked ? 'fa-lock' : 'fa-lock-open' ?>"></i></button>
              </form>
            <?php endif; ?>
            <?php if (!$locked): ?>
              <form class="d-inline" method="post" action="<?= url('admin/policy/delete') ?>" data-confirm="<?= $acks ? te('Padam polisi {ref}? Polisi akan dibuang daripada senarai dan portal staf. {n} rekod pengakuan staf kekal tersimpan.', ['ref' => $p['ref_no'], 'n' => $acks]) : te('Padam polisi {ref}? Tindakan ini tidak boleh dibatalkan.', ['ref' => $p['ref_no']]) ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="btn btn-sm btn-light text-danger" title="<?= te('Padam') ?>"><i class="fa-solid fa-trash"></i></button>
              </form>
            <?php elseif (!$isSuper): ?>
              <span class="btn btn-sm btn-light disabled-look" title="<?= te('Dikunci oleh Super Admin — tidak boleh dipadam.') ?>"><i class="fa-solid fa-lock"></i></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?>
        <tr><td colspan="6"><div class="empty"><i class="fa-regular fa-folder-open"></i><p><?= te('Tiada polisi ditemui.') ?></p>
          <?php if ($filtered || $status): ?><a class="btn-reset btn-reset-sm" href="<?= url('admin/policies') ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-3 pb-3"><?= pager($pg) ?></div>
</div>
