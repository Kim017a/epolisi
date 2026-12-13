<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl"><div class="stat"><span class="si si-navy"><i class="fa-solid fa-users"></i></span><div><small><?= te('Jumlah Staf') ?></small><b><?= number_format($totalStaff) ?></b><em><?= te('staf aktif') ?></em></div></div></div>
  <div class="col-sm-6 col-xl"><div class="stat"><span class="si si-blue"><i class="fa-solid fa-file-shield"></i></span><div><small><?= te('Jumlah Polisi') ?></small><b><?= $policyCounts['active'] ?></b><em><?= te('{draft} draf · {archived} arkib', ['draft' => $policyCounts['draft'], 'archived' => $policyCounts['archived']]) ?></em></div></div></div>
  <div class="col-sm-6 col-xl"><div class="stat"><span class="si si-green"><i class="fa-solid fa-circle-check"></i></span><div><small><?= te('Pengakuan Selesai') ?></small><b><?= number_format($stats['done']) ?></b><em><?= te('daripada {n} agihan', ['n' => number_format($stats['total'])]) ?></em></div></div></div>
  <div class="col-sm-6 col-xl"><div class="stat"><span class="si si-orange"><i class="fa-solid fa-hourglass-half"></i></span><div><small><?= te('Pengakuan Belum') ?></small><b><?= number_format($stats['pending']) ?></b><?php if (can('records')): ?><em><a href="<?= url('admin/records', ['status' => 'pending']) ?>"><?= te('lihat senarai') ?></a></em><?php endif; ?></div></div></div>
  <div class="col-sm-12 col-xl"><div class="stat"><span class="si si-teal"><i class="fa-solid fa-percent"></i></span><div class="flex-grow-1"><small><?= te('Peratus Selesai') ?></small><b><?= $stats['pct'] ?>%</b><div class="progress mt-1" style="height:6px"><div class="progress-bar bg-success" style="width:<?= $stats['pct'] ?>%"></div></div></div></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-8">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><?= te('Status Pengakuan Mengikut Polisi') ?></h3><?php if (can('reports')): ?><a class="small" href="<?= url('admin/reports') ?>"><?= te('Laporan penuh') ?></a><?php endif; ?></div>
      <div class="chart-box" style="height:<?= max(220, count($progress) * 46) ?>px"><canvas data-chart="<?= e(json_encode($charts['policy'])) ?>" aria-label="<?= te('Carta pengakuan mengikut polisi') ?>"></canvas></div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><?= te('Keseluruhan') ?></h3></div>
      <div class="donut-wrap">
        <div class="chart-box" style="height:200px"><canvas data-chart="<?= e(json_encode($charts['overall'])) ?>" aria-label="<?= te('Carta keseluruhan') ?>"></canvas></div>
        <div class="donut-center"><b><?= $stats['pct'] ?>%</b><small><?= te('selesai') ?></small></div>
      </div>
      <h4 class="small fw-bold text-navy mt-3 mb-2"><?= te('Mengikut Jabatan') ?></h4>
      <?php foreach ($depts as $d): ?>
        <div class="dept-row"><span><?= e($d['name']) ?></span><?= progress_bar(pct($d['done'], $d['total'])) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-6">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-bolt text-warning me-2"></i><?= te('Aktiviti Pengakuan Terkini') ?></h3><?php if (can('records')): ?><a class="small" href="<?= url('admin/records', ['view' => 'history']) ?>"><?= te('Sejarah') ?></a><?php endif; ?></div>
      <ul class="timeline">
        <?php foreach ($recent as $r): ?>
          <li><span class="tl-dot"></span><div><?= t('{name} mengakui {policy}', [
              'name' => '<b>' . e($r['name']) . '</b>',
              'policy' => can('policies') ? '<a href="' . e(url('admin/policy/show', ['id' => $r['pid']])) . '">' . e($r['title']) . '</a>' : '<b>' . e($r['title']) . '</b>',
          ]) ?> <span class="ver">v<?= e($r['policy_version']) ?></span><small><?= e($r['dept'] ?? '') ?> · <?= e(time_ago($r['acknowledged_at'])) ?></small></div></li>
        <?php endforeach; ?>
        <?php if (!$recent): ?><li class="text-muted small"><?= te('Tiada aktiviti.') ?></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-hourglass-half text-orange me-2"></i><?= te('Senarai Pengakuan Tertunggak') ?></h3><?php if (can('records')): ?><a class="small" href="<?= url('admin/records', ['status' => 'pending']) ?>"><?= te('Semua') ?></a><?php endif; ?></div>
      <div class="table-responsive">
        <table class="table tbl tbl-sm align-middle mb-0">
          <thead><tr><th><?= te('Staf') ?></th><th><?= te('Polisi') ?></th><th><?= te('Tarikh Akhir') ?></th></tr></thead>
          <tbody>
          <?php foreach ($pendingList as $r): $late = $r['due_date'] && $r['due_date'] < date('Y-m-d'); ?>
            <tr><td><b><?= e($r['name']) ?></b><div class="small text-muted"><?= e($r['dept'] ?? '') ?></div></td><td><?= e($r['title']) ?></td><td class="<?= $late ? 'text-danger fw-semibold' : '' ?>"><?= fdate($r['due_date']) ?><?= $late ? ' <i class="fa-solid fa-triangle-exclamation"></i>' : '' ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$pendingList): ?><tr><td colspan="3" class="text-center text-muted"><?= te('Tiada pengakuan tertunggak.') ?></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-6">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><?= te('Jadual Pengakuan Staf') ?> <small class="text-muted fw-normal"><?= te('(kadar terendah)') ?></small></h3><?php if (can('staff')): ?><a class="small" href="<?= url('admin/staff') ?>"><?= te('Semua staf') ?></a><?php endif; ?></div>
      <div class="table-responsive">
        <table class="table tbl tbl-sm align-middle mb-0">
          <thead><tr><th><?= te('Staf') ?></th><th><?= te('Jabatan') ?></th><th><?= te('Selesai') ?></th><th style="width:34%"><?= te('Kemajuan') ?></th></tr></thead>
          <tbody>
          <?php foreach ($staffTable as $s): ?>
            <tr><td><?= can('staff') ? '<a href="' . e(url('admin/staff/form', ['id' => $s['id']])) . '">' . e($s['name']) . '</a>' : e($s['name']) ?><div class="small text-muted"><?= e($s['staff_no']) ?></div></td><td><?= e($s['dept'] ?? '—') ?></td><td><?= (int) $s['done'] ?>/<?= (int) $s['total'] ?></td><td><?= progress_bar(pct($s['done'], $s['total'])) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><?= te('Gambaran Status Polisi') ?></h3><?php if (can('policies')): ?><a class="small" href="<?= url('admin/policies') ?>"><?= te('Urus polisi') ?></a><?php endif; ?></div>
      <div class="d-flex gap-2 mb-3 flex-wrap">
        <a class="pill-stat" href="<?= can('policies') ? url('admin/policies', ['status' => 'active']) : '#' ?>"><?= badge('active') ?><b><?= $policyCounts['active'] ?></b></a>
        <a class="pill-stat" href="<?= can('policies') ? url('admin/policies', ['status' => 'draft']) : '#' ?>"><?= badge('draft') ?><b><?= $policyCounts['draft'] ?></b></a>
        <a class="pill-stat" href="<?= can('policies') ? url('admin/policies', ['status' => 'archived']) : '#' ?>"><?= badge('archived') ?><b><?= $policyCounts['archived'] ?></b></a>
      </div>
      <?php foreach ($progress as $p): ?>
        <a class="pol-row" href="<?= can('policies') ? e(url('admin/policy/show', ['id' => $p['id']])) : '#' ?>">
          <span><b><?= e($p['title']) ?></b><small><?= e($p['ref_no']) ?> · v<?= e($p['version']) ?> · <?= te('{done}/{total} staf', ['done' => (int) $p['done'], 'total' => (int) $p['total']]) ?></small></span>
          <?= progress_bar(pct($p['done'], $p['total'])) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
