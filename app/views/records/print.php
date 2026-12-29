<header class="print-head">
  <div class="d-flex align-items-center gap-3"><span class="logo-lg"><img src="assets/img/logo.png" alt="<?= te('Logo e-Polisi MBAS') ?>"></span><div><h1 class="h4 mb-0"><?= te('Laporan Pematuhan Polisi') ?></h1><small>e-Polisi MBAS · <?= te('Sistem Pengakuan Polisi Digital') ?></small></div></div>
  <div class="text-end small"><?= te('Dijana:') ?> <?= date('d/m/Y H:i') ?><br><?= te('Oleh:') ?> <?= e(current_user()['name']) ?><br><?= te('Tempoh:') ?> <?= fdate($from) ?> – <?= fdate($to) ?></div>
</header>

<h2 class="h6 mt-4"><?= te('1. Ringkasan Keseluruhan') ?></h2>
<table class="table table-bordered table-sm">
  <tr><th><?= te('Staf aktif') ?></th><td><?= $staffCount ?></td><th><?= te('Jumlah agihan') ?></th><td><?= $stats['total'] ?></td></tr>
  <tr><th><?= te('Pengakuan selesai') ?></th><td><?= $stats['done'] ?></td><th><?= te('Belum selesai') ?></th><td><?= $stats['pending'] ?></td></tr>
  <tr><th><?= te('Kadar pematuhan') ?></th><td><b><?= $stats['pct'] ?>%</b></td><th><?= te('Lewat tarikh akhir') ?></th><td><?= $overdue ?></td></tr>
  <tr><th><?= te('Pengakuan dalam tempoh') ?></th><td colspan="3"><?= $inPeriod ?></td></tr>
</table>

<h2 class="h6 mt-4"><?= te('2. Pematuhan Mengikut Polisi') ?></h2>
<table class="table table-bordered table-sm">
  <thead><tr><th><?= te('No. Rujukan') ?></th><th><?= te('Polisi') ?></th><th><?= te('Versi') ?></th><th class="text-end"><?= te('Diagihkan') ?></th><th class="text-end"><?= te('Selesai') ?></th><th class="text-end"><?= te('Belum') ?></th><th class="text-end">%</th></tr></thead>
  <tbody><?php foreach ($policies as $p): ?><tr><td><?= e($p['ref_no']) ?></td><td><?= e($p['title']) ?></td><td><?= e($p['version']) ?></td><td class="text-end"><?= (int) $p['total'] ?></td><td class="text-end"><?= (int) $p['done'] ?></td><td class="text-end"><?= (int) $p['total'] - (int) $p['done'] ?></td><td class="text-end"><?= pct($p['done'], $p['total']) ?>%</td></tr><?php endforeach; ?></tbody>
</table>

<h2 class="h6 mt-4"><?= te('3. Pematuhan Mengikut Jabatan') ?></h2>
<table class="table table-bordered table-sm">
  <thead><tr><th><?= te('Jabatan') ?></th><th class="text-end"><?= te('Staf') ?></th><th class="text-end"><?= te('Agihan') ?></th><th class="text-end"><?= te('Selesai') ?></th><th class="text-end"><?= te('Belum') ?></th><th class="text-end">%</th></tr></thead>
  <tbody><?php foreach ($depts as $d): ?><tr><td><?= e($d['name']) ?></td><td class="text-end"><?= (int) $d['staff'] ?></td><td class="text-end"><?= (int) $d['total'] ?></td><td class="text-end"><?= (int) $d['done'] ?></td><td class="text-end"><?= (int) $d['total'] - (int) $d['done'] ?></td><td class="text-end"><?= pct($d['done'], $d['total']) ?>%</td></tr><?php endforeach; ?></tbody>
</table>

<p class="small text-muted mt-4"><?= te('Laporan ini dijana secara automatik oleh sistem e-Polisi MBAS. Rekod pengakuan dilindungi daripada pengubahsuaian dan disahkan dengan cap integriti HMAC-SHA256.') ?></p>
