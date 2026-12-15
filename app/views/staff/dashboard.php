<?php $me = current_user(); ?>
<div class="welcome mb-4">
  <div>
    <h2><?= te('Selamat datang, {name}!', ['name' => explode(' ', $me['name'])[0]]) ?></h2>
    <p class="mb-0"><?= e($me['position'] ?? '') ?><?= $me['dept_name'] ? ' · ' . e($me['dept_name']) : '' ?></p>
  </div>
  <?php if ($pendingCount): ?>
    <a class="btn btn-light" href="<?= url('staff/policies', ['tab' => 'pending']) ?>"><i class="fa-solid fa-pen-to-square me-1"></i><?= te('{n} polisi perlu pengakuan', ['n' => $pendingCount]) ?></a>
  <?php else: ?>
    <span class="badge bg-light text-success fs-6 px-3 py-2"><i class="fa-solid fa-circle-check me-1"></i><?= te('Semua polisi telah diakui') ?></span>
  <?php endif; ?>
</div>

<?php if ($me['role'] === 'intern' && ($byodN = byod_pending_count((int) $me['id']))): ?>
<a class="card-x bd-alert mb-4" href="<?= url('staff/byod') ?>">
  <span class="bd-alert-ic"><i class="fa-solid fa-laptop"></i></span>
  <span class="flex-grow-1"><b><?= te('Borang BYOD perlu diisi') ?></b><small><?= te('Admin Sumber Manusia telah menghantar {n} borang pendaftaran peranti peribadi kepada anda.', ['n' => $byodN]) ?></small></span>
  <span class="btn btn-navy"><i class="fa-solid fa-file-arrow-up me-1"></i><?= te('Isi & Muat Naik') ?></span>
</a>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-navy"><i class="fa-solid fa-file-lines"></i></span><div><small><?= te('Polisi Diagihkan') ?></small><b><?= $total ?></b></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-green"><i class="fa-solid fa-circle-check"></i></span><div><small><?= te('Selesai') ?></small><b><?= $done ?></b></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-orange"><i class="fa-solid fa-hourglass-half"></i></span><div><small><?= te('Belum Diakui') ?></small><b><?= $pendingCount ?></b></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat"><span class="si si-blue"><i class="fa-solid fa-star"></i></span><div><small><?= te('Polisi Baru') ?></small><b><?= $newCount ?></b></div></div></div>
</div>

<div class="card-x mb-4">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <b class="text-navy"><?= te('Kemajuan Pengakuan') ?></b><span class="fw-semibold text-navy"><?= $pct ?>%</span>
  </div>
  <div class="progress progress-lg" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-navy-grad" style="width:<?= $pct ?>%"></div></div>
  <small class="text-muted d-block mt-2"><?= te('{done} daripada {total} polisi telah diakui.', ['done' => $done, 'total' => $total]) ?></small>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><?= te('Polisi Memerlukan Pengakuan') ?></h3><a href="<?= url('staff/policies') ?>" class="small"><?= te('Lihat semua') ?></a></div>
      <?php if (!$pending): ?>
        <div class="empty"><i class="fa-solid fa-circle-check text-success"></i><p><?= te('Tiada polisi tertunggak. Terima kasih atas pematuhan anda.') ?></p></div>
      <?php else: ?>
        <div class="list-policy">
        <?php foreach ($pending as $p): $st = ack_status($p); ?>
          <a class="lp-item" href="<?= e(url('staff/policy', ['id' => $p['id']])) ?>">
            <span class="lp-icon st-<?= $st ?>"><i class="fa-solid fa-file-pdf"></i></span>
            <span class="lp-main"><b><?= e($p['title']) ?></b><small><?= e($p['ref_no']) ?> · <?= e($p['cat_name']) ?> · <?= te('Versi {version}', ['version' => $p['version']]) ?></small></span>
            <span class="lp-side"><?= badge($st) ?><small><?= $p['due_date'] ? te('Tarikh akhir {date}', ['date' => fdate($p['due_date'])]) : te('Tiada tarikh akhir') ?></small></span>
          </a>
        <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card-x mb-4">
      <div class="card-x-head"><h3><?= te('Pengumuman Polisi Terkini') ?></h3></div>
      <?php foreach ($latest as $p): ?>
        <a class="ann" href="<?= e(url('staff/policy', ['id' => $p['id']])) ?>">
          <span class="ann-date"><b><?= fdate($p['published_at'], 'd') ?></b><?= fdate($p['published_at'], 'M') ?></span>
          <span><b><?= e($p['title']) ?></b><small><?= te('Versi {version} diterbitkan · berkuat kuasa {date}', ['version' => $p['version'], 'date' => fdate($p['effective_date'])]) ?></small></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$latest): ?><p class="text-muted small mb-0"><?= te('Tiada pengumuman.') ?></p><?php endif; ?>
    </div>
    <div class="card-x">
      <div class="card-x-head"><h3><?= te('Notifikasi') ?></h3><a class="small" href="<?= url('notifications') ?>"><?= te('Semua') ?></a></div>
      <?php foreach ($notes as $n): ?>
        <a class="mini-note <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= e(url('notifications/open', ['id' => $n['id']])) ?>"><b><?= e(tn($n['title'])) ?></b><small><?= e(time_ago($n['created_at'])) ?></small></a>
      <?php endforeach; ?>
      <?php if (!$notes): ?><p class="text-muted small mb-0"><?= te('Tiada notifikasi.') ?></p><?php endif; ?>
    </div>
  </div>
</div>
