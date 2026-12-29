<?php
$me = current_user();
$h = (int) date('G');
$greet = $h < 12 ? t('Selamat pagi') : ($h < 14 ? t('Selamat tengah hari') : ($h < 19 ? t('Selamat petang') : t('Selamat malam')));
$pctAll = (float) $stats['pct'];
$late = 0;
foreach ($pendingList as $r) if ($r['due_date'] && $r['due_date'] < date('Y-m-d')) $late++;
$quick = array_filter([
    can('policies') ? [url('admin/policy/form'), 'fa-plus', t('Tambah Polisi')] : null,
    can('records') ? [url('admin/records', ['status' => 'pending']), 'fa-list-check', t('Rekod Pengakuan')] : null,
    can('forms') ? [url('admin/forms'), 'fa-file-signature', t('Pengurusan Borang')] : null,
    can('reports') ? [url('admin/reports'), 'fa-chart-pie', t('Laporan')] : null,
]);
$quick = array_slice($quick, 0, 3);
?>
<section class="ad-hero">
  <div class="ad-hero-main">
    <span class="ad-date"><i class="fa-regular fa-calendar"></i><?= e(fdate(date('Y-m-d'))) ?></span>
    <p class="ad-greet"><?= e($greet) ?>,</p>
    <h2><?= e($me['name']) ?></h2>
    <?php if ($quick): ?>
    <div class="ad-quick">
      <?php foreach ($quick as [$href, $ic, $lbl]): ?><a href="<?= e($href) ?>"><i class="fa-solid <?= $ic ?>"></i><?= e($lbl) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="ad-ring" style="--p: <?= $pctAll ?>">
    <div><b><?= $pctAll ?>%</b><small><?= te('pematuhan keseluruhan') ?></small></div>
  </div>
</section>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-navy"><i class="fa-solid fa-users"></i></span><div><small><?= te('Jumlah Staf') ?></small><b><?= number_format($totalStaff) ?></b><em><?= te('staf aktif') ?></em></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-blue"><i class="fa-solid fa-file-shield"></i></span><div><small><?= te('Jumlah Polisi') ?></small><b><?= $policyCounts['active'] ?></b><em><?= te('{draft} draf · {archived} arkib', ['draft' => $policyCounts['draft'], 'archived' => $policyCounts['archived']]) ?></em></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-green"><i class="fa-solid fa-circle-check"></i></span><div><small><?= te('Pengakuan Selesai') ?></small><b><?= number_format($stats['done']) ?></b><em><?= te('daripada {n} agihan', ['n' => number_format($stats['total'])]) ?></em></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-orange"><i class="fa-solid fa-hourglass-half"></i></span><div><small><?= te('Pengakuan Belum') ?></small><b><?= number_format($stats['pending']) ?></b><?php if (can('records')): ?><em><a href="<?= url('admin/records', ['status' => 'pending']) ?>"><?= te('lihat senarai') ?></a></em><?php endif; ?></div></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-7">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-file-shield me-2 text-muted"></i><?= te('Pematuhan Mengikut Polisi') ?></h3><?php if (can('policies')): ?><a class="small" href="<?= url('admin/policies') ?>"><?= te('Urus polisi') ?></a><?php endif; ?></div>
      <div class="ad-list ad-scroll">
        <?php foreach ($progress as $p): $pc = pct($p['done'], $p['total']); ?>
          <a class="ad-pol" href="<?= can('policies') ? e(url('admin/policy/show', ['id' => $p['id']])) : '#' ?>">
            <span class="ad-pol-txt"><b title="<?= e($p['title']) ?>"><?= e($p['title']) ?></b><small><?= e($p['ref_no']) ?> · v<?= e($p['version']) ?> · <?= te('{done}/{total} staf', ['done' => (int) $p['done'], 'total' => (int) $p['total']]) ?></small></span>
            <?= progress_bar($pc) ?>
          </a>
        <?php endforeach; ?>
        <?php if (!$progress): ?><p class="text-muted small mb-0"><?= te('Tiada polisi aktif.') ?></p><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-sitemap me-2 text-muted"></i><?= te('Pematuhan Mengikut Jabatan') ?></h3><?php if (can('reports')): ?><a class="small" href="<?= url('admin/reports') ?>"><?= te('Laporan penuh') ?></a><?php endif; ?></div>
      <div class="ad-list ad-scroll">
        <?php foreach ($depts as $d): $pc = pct($d['done'], $d['total']); ?>
          <div class="ad-dept"><span title="<?= e($d['name']) ?>"><?= e($d['name']) ?></span><?= progress_bar($pc) ?></div>
        <?php endforeach; ?>
        <?php if (!$depts): ?><p class="text-muted small mb-0"><?= te('Tiada data.') ?></p><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<h3 class="ad-sec"><?= te('Perlu Perhatian') ?></h3>
<div class="row g-4">
  <div class="col-lg-6 col-xxl-4">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-hourglass-half text-orange me-2"></i><?= te('Pengakuan Tertunggak') ?><?php if ($late): ?> <span class="bdg bdg-bad ms-1"><?= te('{n} lewat', ['n' => $late]) ?></span><?php endif; ?></h3><?php if (can('records')): ?><a class="small" href="<?= url('admin/records', ['status' => 'pending']) ?>"><?= te('Semua') ?></a><?php endif; ?></div>
      <ul class="ad-items">
        <?php foreach ($pendingList as $r): $isLate = $r['due_date'] && $r['due_date'] < date('Y-m-d'); ?>
          <li>
            <span class="ad-av"><?= e(mb_substr($r['name'], 0, 1)) ?></span>
            <span class="ad-it"><b><?= e($r['name']) ?></b><small title="<?= e($r['title']) ?>"><?= e($r['title']) ?></small></span>
            <span class="ad-due<?= $isLate ? ' is-late' : '' ?>"><?= $r['due_date'] ? fdate($r['due_date']) : '—' ?></span>
          </li>
        <?php endforeach; ?>
        <?php if (!$pendingList): ?><li class="ad-empty"><i class="fa-regular fa-face-smile"></i><?= te('Tiada pengakuan tertunggak.') ?></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="col-lg-6 col-xxl-4">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-user-clock text-muted me-2"></i><?= te('Staf Kadar Terendah') ?></h3><?php if (can('staff')): ?><a class="small" href="<?= url('admin/staff') ?>"><?= te('Semua staf') ?></a><?php endif; ?></div>
      <ul class="ad-items">
        <?php foreach ($staffTable as $s): $pc = pct($s['done'], $s['total']); ?>
          <li>
            <span class="ad-av"><?= e(mb_substr($s['name'], 0, 1)) ?></span>
            <span class="ad-it"><b><?= can('staff') ? '<a href="' . e(url('admin/staff/form', ['id' => $s['id']])) . '">' . e($s['name']) . '</a>' : e($s['name']) ?></b><small><?= e($s['staff_no']) ?> · <?= e($s['dept'] ?? '—') ?></small></span>
            <span class="ad-frac"><b><?= (int) $s['done'] ?>/<?= (int) $s['total'] ?></b><i class="pb-<?= $pc >= 80 ? 'ok' : ($pc >= 50 ? 'warn' : 'bad') ?>" style="--w: <?= $pc ?>%"></i></span>
          </li>
        <?php endforeach; ?>
        <?php if (!$staffTable): ?><li class="ad-empty"><?= te('Tiada data.') ?></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="col-lg-12 col-xxl-4">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-bolt text-warning me-2"></i><?= te('Aktiviti Pengakuan Terkini') ?></h3><?php if (can('records')): ?><a class="small" href="<?= url('admin/records', ['view' => 'history']) ?>"><?= te('Sejarah') ?></a><?php endif; ?></div>
      <ul class="ad-items">
        <?php foreach ($recent as $r): ?>
          <li>
            <span class="ad-av ad-av-ok"><i class="fa-solid fa-check"></i></span>
            <span class="ad-it"><b><?= e($r['name']) ?></b><small title="<?= e($r['title']) ?>"><?= can('policies') ? '<a href="' . e(url('admin/policy/show', ['id' => $r['pid']])) . '">' . e($r['title']) . '</a>' : e($r['title']) ?> · v<?= e($r['policy_version']) ?></small></span>
            <span class="ad-due"><?= e(time_ago($r['acknowledged_at'])) ?></span>
          </li>
        <?php endforeach; ?>
        <?php if (!$recent): ?><li class="ad-empty"><?= te('Tiada aktiviti.') ?></li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
