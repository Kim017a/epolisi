<?php
$me = current_user();
$isAdmin = is_admin($me);
$isSuper = is_super($me);
$unread = unread_count((int) $me['id']);
$bell = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read, created_at DESC LIMIT 6', [$me['id']]);
$initials = mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($me['name'])), 0, 2))));
?>
<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? '') ?> · ePolisi</title>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body class="app-body">

<aside class="sidebar" id="sidebar">
  <a class="brand" href="index.php">
    <span class="logo"><img src="assets/img/logo.png" alt="<?= te('Logo ePolisi') ?>"></span>
    <span><b>ePolisi</b><small><?= te('Pengakuan Polisi Digital') ?></small></span>
  </a>
  <nav class="side-nav">
  <?php if ($isAdmin): ?>
    <?php if (can('dashboard')): ?>
    <div class="nav-label"><?= te('Utama') ?></div>
    <a class="<?= nav_active('admin/dashboard') ?>" href="<?= url('admin/dashboard') ?>"><i class="fa-solid fa-gauge-high"></i><?= te('Dashboard') ?></a>
    <?php endif; ?>
    <?php if (can('policies') || can('categories')): ?>
    <div class="nav-label"><?= e(tx('menu', 'Polisi')) ?></div>
    <?php if (can('policies')): ?><a class="<?= nav_active('admin/polic') ?>" href="<?= url('admin/policies') ?>"><i class="fa-solid fa-file-shield"></i><?= te('Pengurusan Polisi') ?></a><?php endif; ?>
    <?php if (can('categories')): ?><a class="<?= nav_active('admin/categor') ?>" href="<?= url('admin/categories') ?>"><i class="fa-solid fa-tags"></i><?= te('Kategori Polisi') ?></a><?php endif; ?>
    <?php endif; ?>
    <?php if (can('staff') || can('departments')): ?>
    <div class="nav-label"><?= te('Organisasi') ?></div>
    <?php if (can('staff')): ?><a class="<?= nav_active('admin/staff') ?>" href="<?= url('admin/staff') ?>"><i class="fa-solid fa-users"></i><?= te($isSuper ? 'Pengurusan Pengguna' : 'Pengurusan Staf') ?></a><?php endif; ?>
    <?php if (can('departments')): ?><a class="<?= nav_active('admin/department') ?>" href="<?= url('admin/departments') ?>"><i class="fa-solid fa-sitemap"></i><?= e(tx('menu', 'Jabatan')) ?></a><?php endif; ?>
    <?php endif; ?>
    <?php if (can('forms')): $formsWaiting = forms_waiting_count(); ?>
    <div class="nav-label"><?= te('Borang') ?></div>
    <a class="<?= nav_active('admin/forms') ?>" href="<?= url('admin/forms') ?>"><i class="fa-solid fa-file-pen"></i><?= te('Pengurusan Borang') ?><?php if ($formsWaiting): ?><span class="nav-badge" title="<?= te('Menunggu kelulusan') ?>"><?= $formsWaiting ?></span><?php endif; ?></a>
    <?php endif; ?>
    <?php if (can('records') || can('reports') || can('logs')): ?>
    <div class="nav-label"><?= te('Pemantauan') ?></div>
    <?php if (can('records')): ?><a class="<?= nav_active('admin/records') ?>" href="<?= url('admin/records') ?>"><i class="fa-solid fa-clipboard-check"></i><?= te('Rekod Pengakuan') ?></a><?php endif; ?>
    <?php if (can('reports')): ?><a class="<?= nav_active('admin/reports') ?>" href="<?= url('admin/reports') ?>"><i class="fa-solid fa-chart-pie"></i><?= te('Laporan & Analitik') ?></a><?php endif; ?>
    <?php if (can('logs')): ?><a class="<?= nav_active('admin/logs') ?>" href="<?= url('admin/logs') ?>"><i class="fa-solid fa-shield-halved"></i><?= te('Log Audit') ?></a><?php endif; ?>
    <?php endif; ?>
    <?php if ($isSuper): ?>
    <div class="nav-label"><?= te('Super Admin') ?></div>
    <a class="<?= nav_active('admin/access') ?>" href="<?= url('admin/access') ?>"><i class="fa-solid fa-user-lock"></i><?= te('Kawalan Akses Admin') ?></a>
    <?php endif; ?>
  <?php else: ?>
    <div class="nav-label"><?= te('Utama') ?></div>
    <?php if (is_staff_role($me['role'] ?? '')): ?>
    <a class="<?= nav_active('staff/dashboard') ?>" href="<?= url('staff/dashboard') ?>"><i class="fa-solid fa-gauge-high"></i><?= te('Dashboard') ?></a>
    <a class="<?= nav_active('staff/polic') ?>" href="<?= url('staff/policies') ?>"><i class="fa-solid fa-file-signature"></i><?= te('Polisi Saya') ?></a>
    <a class="<?= nav_active('staff/history') ?>" href="<?= url('staff/history') ?>"><i class="fa-solid fa-clock-rotate-left"></i><?= te('Sejarah Pengakuan') ?></a>
    <?php endif; ?>
    <?php if (is_member_role($me['role'] ?? '')): $formsPending = forms_pending_count((int) $me['id']); ?>
    <a class="<?= nav_active('forms/') ?>" href="<?= url('forms/my') ?>"><i class="fa-solid fa-file-pen"></i><?= te('Borang Saya') ?><?php if ($formsPending): ?><span class="nav-badge"><?= $formsPending ?></span><?php endif; ?></a>
    <?php endif; ?>
  <?php endif; ?>
    <div class="nav-label"><?= te('Akaun') ?></div>
    <a class="<?= nav_active('notifications') ?>" href="<?= url('notifications') ?>"><i class="fa-solid fa-bell"></i><?= te('Notifikasi') ?><?php if ($unread): ?><span class="nav-badge"><?= $unread ?></span><?php endif; ?></a>
    <a class="<?= nav_active('profile') ?>" href="<?= url('profile') ?>"><i class="fa-solid fa-user-gear"></i><?= te('Profil & Tetapan') ?></a>
  </nav>
  <div class="side-foot"><i class="fa-solid fa-lock me-1"></i><?= te('Sesi selamat · tamat selepas {n} min tidak aktif', ['n' => (int) (config('session_idle_seconds') / 60)]) ?></div>
</aside>
<div class="side-backdrop" data-sidebar-close></div>

<div class="main">
  <header class="topbar">
    <button class="icon-btn d-lg-none" type="button" data-sidebar-toggle aria-label="<?= te('Buka menu') ?>"><i class="fa-solid fa-bars"></i></button>
    <div class="tb-title">
      <h1><?= e($title ?? '') ?></h1>
      <?php if (!empty($subtitle)): ?><small><?= e($subtitle) ?></small><?php endif; ?>
    </div>
    <div class="tb-actions">
      <div class="dropdown">
        <button class="lang-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= te('Tukar bahasa') ?>" title="<?= te('Tukar bahasa') ?>">
          <i class="fa-solid fa-globe"></i><span><?= LOCALE_SHORT[lang()] ?></span><i class="fa-solid fa-chevron-down lb-caret"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end lang-menu">
          <div class="lm-head"><i class="fa-solid fa-language"></i><?= te('Pilih bahasa') ?></div>
          <?php foreach (LOCALES as $lk => $ll): $on = lang() === $lk; ?>
            <a class="lm-item<?= $on ? ' active' : '' ?>" href="<?= e(url('lang', ['to' => $lk])) ?>" hreflang="<?= $lk ?>" lang="<?= $lk ?>"<?= $on ? ' aria-current="true"' : '' ?>>
              <span class="lm-code"><?= LOCALE_SHORT[$lk] ?></span>
              <span class="lm-text"><b><?= e($ll) ?></b><small><?= $lk === 'ms' ? 'Malay' : 'Bahasa Inggeris' ?></small></span>
              <i class="fa-solid fa-circle-check lm-check"></i>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="dropdown">
        <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= te('Notifikasi') ?>">
          <i class="fa-regular fa-bell"></i><?php if ($unread): ?><span class="dot-count"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-menu">
          <div class="nm-head"><b><?= te('Notifikasi') ?></b><span><?= te('{n} belum dibaca', ['n' => $unread]) ?></span></div>
          <?php if (!$bell): ?><div class="nm-empty"><?= te('Tiada notifikasi.') ?></div><?php endif; ?>
          <?php foreach ($bell as $n): ?>
            <a class="nm-item <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= e(url('notifications/open', ['id' => $n['id']])) ?>">
              <b><?= e(tn($n['title'])) ?></b><span><?= e(mb_strimwidth(tn($n['message']), 0, 90, '…')) ?></span><small><?= e(time_ago($n['created_at'])) ?></small>
            </a>
          <?php endforeach; ?>
          <a class="nm-all" href="<?= url('notifications') ?>"><?= te('Lihat semua notifikasi') ?></a>
        </div>
      </div>
      <div class="dropdown">
        <button class="user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="avatar"><?= e($initials) ?></span>
          <span class="d-none d-md-block text-start"><b><?= e($me['name']) ?></b><small><?= $isSuper ? te('Super Admin') : ($isAdmin ? te('Pentadbir') : e(($me['role'] === 'vendor' ? ($me['company'] ?? '') : ($me['dept_name'] ?? '')) ?: t($me['role'] === 'vendor' ? 'Vendor' : 'Staf'))) ?></small></span>
          <i class="fa-solid fa-chevron-down small text-muted"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-item-text small text-muted"><?= e($me['staff_no']) ?> · <?= e($me['email']) ?></span></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= url('profile') ?>"><i class="fa-solid fa-user-gear me-2"></i><?= te('Profil & Tetapan') ?></a></li>
          <li><a class="dropdown-item" href="<?= url('notifications') ?>"><i class="fa-solid fa-bell me-2"></i><?= te('Notifikasi') ?></a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="<?= url('logout') ?>" data-confirm="<?= te('Adakah anda pasti mahu log keluar daripada ePolisi?') ?>" data-confirm-tone="logout"><?= csrf_field() ?>
              <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-right-from-bracket me-2"></i><?= te('Log Keluar') ?></button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  </header>

  <main class="content">
    <?php foreach (take_flashes() as [$type, $msg]): ?>
      <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
        <i class="fa-solid <?= ['success' => 'fa-circle-check', 'danger' => 'fa-circle-xmark', 'warning' => 'fa-triangle-exclamation'][$type] ?? 'fa-circle-info' ?> me-2"></i><?= e($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= te('Tutup') ?>"></button>
      </div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
  <footer class="foot">© <?= date('Y') ?> ePolisi · <?= te('Sistem Pengakuan Polisi Digital') ?></footer>
</div>

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<?php if (!empty($charts)): ?><script src="assets/vendor/chartjs/chart.umd.min.js"></script><?php endif; ?>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
