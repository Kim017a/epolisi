<div class="card-x mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
    <form class="d-flex gap-2 flex-wrap align-items-end" method="get">
      <input type="hidden" name="r" value="admin/reports">
      <div><label class="form-label small mb-1" for="from"><?= te('Dari') ?></label><input class="form-control form-control-sm" type="date" id="from" name="from" value="<?= e($from) ?>"></div>
      <div><label class="form-label small mb-1" for="to"><?= te('Hingga') ?></label><input class="form-control form-control-sm" type="date" id="to" name="to" value="<?= e($to) ?>"></div>
      <button class="btn btn-sm btn-outline-navy"><?= te('Kemas kini') ?></button>
    </form>
    <div class="d-flex gap-2 flex-wrap">
      <a class="btn btn-sm btn-navy" href="<?= e(url('admin/reports/print', ['from' => $from, 'to' => $to])) ?>"><i class="fa-solid fa-file-pdf me-1"></i><?= te('Laporan PDF / Cetak') ?></a>
      <a class="btn btn-sm btn-outline-navy" href="<?= e(url('admin/reports/export', ['type' => 'policy'])) ?>"><i class="fa-solid fa-file-excel me-1"></i><?= te('Excel: Polisi') ?></a>
      <a class="btn btn-sm btn-outline-navy" href="<?= e(url('admin/reports/export', ['type' => 'department'])) ?>"><i class="fa-solid fa-file-excel me-1"></i><?= te('Excel: Jabatan') ?></a>
      <?php if (can('records')): ?><a class="btn btn-sm btn-outline-navy" href="<?= url('admin/records/export') ?>"><i class="fa-solid fa-file-csv me-1"></i><?= te('CSV: Terperinci') ?></a><?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-teal"><i class="fa-solid fa-percent"></i></span><div><small><?= te('Kadar Pematuhan') ?></small><b><?= $stats['pct'] ?>%</b></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-green"><i class="fa-solid fa-signature"></i></span><div><small><?= te('Pengakuan Dalam Tempoh') ?></small><b><?= number_format($inPeriod) ?></b><em><?= fdate($from) ?> – <?= fdate($to) ?></em></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-orange"><i class="fa-solid fa-hourglass-half"></i></span><div><small><?= te('Belum Selesai') ?></small><b><?= number_format($stats['pending']) ?></b></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-red"><i class="fa-solid fa-triangle-exclamation"></i></span><div><small><?= te('Lewat Tarikh Akhir') ?></small><b><?= number_format($overdue) ?></b></div></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-6"><div class="card-x h-100"><div class="card-x-head"><h3><?= te('% Selesai Mengikut Jabatan') ?></h3></div><div class="chart-box" style="height:280px"><canvas data-chart="<?= e(json_encode($charts['dept'])) ?>"></canvas></div></div></div>
  <div class="col-xl-6"><div class="card-x h-100"><div class="card-x-head"><h3><?= te('Trend Pengakuan Bulanan') ?></h3></div><div class="chart-box" style="height:280px"><canvas data-chart="<?= e(json_encode($charts['trend'])) ?>"></canvas></div></div></div>
</div>

<div class="card-x mb-4">
  <div class="card-x-head"><h3><?= te('Laporan Mengikut Polisi') ?></h3></div>
  <div class="table-responsive">
    <table class="table tbl align-middle">
      <thead><tr><th><?= te('No. Rujukan') ?></th><th><?= te('Polisi') ?></th><th><?= te('Kategori') ?></th><th><?= te('Versi') ?></th><th class="text-end"><?= te('Diagihkan') ?></th><th class="text-end"><?= te('Selesai') ?></th><th class="text-end"><?= te('Belum') ?></th><th style="min-width:170px"><?= te('% Selesai') ?></th></tr></thead>
      <tbody>
      <?php foreach ($policies as $p): ?>
        <tr><td><code><?= e($p['ref_no']) ?></code></td><td><a href="<?= can('policies') ? e(url('admin/policy/show', ['id' => $p['id']])) : '#' ?>"><?= e($p['title']) ?></a></td><td><?= e($p['cat_name']) ?></td><td><span class="ver">v<?= e($p['version']) ?></span></td>
          <td class="text-end"><?= (int) $p['total'] ?></td><td class="text-end text-success"><?= (int) $p['done'] ?></td><td class="text-end text-warning-emphasis"><?= (int) $p['total'] - (int) $p['done'] ?></td><td><?= progress_bar(pct($p['done'], $p['total'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card-x">
  <div class="card-x-head"><h3><?= te('Laporan Mengikut Jabatan') ?></h3></div>
  <div class="table-responsive">
    <table class="table tbl align-middle">
      <thead><tr><th><?= te('Jabatan') ?></th><th class="text-end"><?= te('Bil. Staf') ?></th><th class="text-end"><?= te('Jumlah Agihan') ?></th><th class="text-end"><?= te('Selesai') ?></th><th class="text-end"><?= te('Belum') ?></th><th style="min-width:170px"><?= te('% Selesai') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($depts as $d): ?>
        <tr><td class="fw-semibold"><?= e($d['name']) ?></td><td class="text-end"><?= (int) $d['staff'] ?></td><td class="text-end"><?= (int) $d['total'] ?></td><td class="text-end text-success"><?= (int) $d['done'] ?></td><td class="text-end text-warning-emphasis"><?= (int) $d['total'] - (int) $d['done'] ?></td><td><?= progress_bar(pct($d['done'], $d['total'])) ?></td>
          <td class="text-end"><?php if ($d['id'] && can('records')): ?><a class="btn btn-sm btn-light" href="<?= e(url('admin/records', ['department_id' => $d['id'], 'status' => 'pending'])) ?>"><?= te('Tertunggak') ?></a><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
