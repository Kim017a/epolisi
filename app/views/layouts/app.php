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
<title><?= e($title ?? '') ?> · e-Polisi MBAS</title>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body class="app-body">

<aside class="sidebar" id="sidebar">
  <a class="brand" href="index.php">
    <span class="logo"><img src="assets/img/logo.png" alt="<?= te('Logo e-Polisi MBAS') ?>"></span>
    <span class="brand-txt"><b>e-Polisi MBAS</b><small class="brand-org">Majlis Bandaraya Alor Setar</small></span>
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
    <?php
    // Banner halaman untuk bahagian admin (ikon mengikut laluan). Halaman yang ada kepala sendiri tidak disenaraikan.
    $heroIcons = ['admin/policies' => 'fa-file-shield', 'admin/policy/form' => 'fa-file-pen', 'admin/categories' => 'fa-tags',
        'admin/staff' => 'fa-users', 'admin/staff/form' => 'fa-user-pen', 'admin/departments' => 'fa-sitemap', 'admin/access' => 'fa-key',
        'admin/records' => 'fa-list-check', 'admin/reports' => 'fa-chart-pie', 'admin/logs' => 'fa-clock-rotate-left',
        'admin/forms' => 'fa-file-signature', 'admin/forms/settings' => 'fa-sliders', 'admin/forms/new' => 'fa-file-circle-plus',
        'admin/policy/show' => 'fa-file-lines', 'admin/forms/view' => 'fa-file-circle-check',
        'staff/policies' => 'fa-file-shield', 'staff/policy' => 'fa-file-lines', 'staff/history' => 'fa-clock-rotate-left',
        'forms/my' => 'fa-file-signature', 'forms/fill' => 'fa-pen-to-square', 'notifications' => 'fa-bell', 'profile' => 'fa-user-gear'];
    $isHome = ($_GET['r'] ?? '') === home_route($me);
    $crumbOnly = in_array($_GET['r'] ?? '', ['admin/policy/show', 'admin/forms/view', 'staff/policy', 'forms/fill'], true); // halaman butiran: tajuk sudah ada dalam kad
    $heroIc = $heroIcons[$_GET['r'] ?? ''] ?? null;
    ?>
    <div class="tb-title">
      <?php if ($heroIc): ?>
        <nav class="tb-crumb" aria-label="<?= te('Laluan halaman') ?>"><?php if ($isHome): ?><i class="fa-solid fa-house tb-crumb-home"></i><?php else: ?><a href="<?= url(home_route($me)) ?>"><i class="fa-solid fa-house"></i><?= te('Dashboard') ?></a><i class="fa-solid fa-chevron-right"></i><?php endif; ?><span><?= e($title ?? '') ?></span></nav>
      <?php else: ?>
        <h1><?= e($title ?? '') ?></h1>
        <?php if (!empty($subtitle)): ?><small><?= e($subtitle) ?></small><?php endif; ?>
      <?php endif; ?>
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
        <?php $roleTxt = $isSuper ? t('Super Admin') : ($isAdmin ? t('Pentadbir') : t(['staff' => 'Staf', 'intern' => 'Intern', 'vendor' => 'Vendor'][$me['role']] ?? 'Staf'));
              $subTxt = $me['role'] === 'vendor' ? ($me['company'] ?? '') : ($me['dept_name'] ?? ''); ?>
        <button class="user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-offset="0,10">
          <span class="avatar"><?= e($initials) ?></span>
          <span class="d-none d-md-block text-start"><b><?= e($me['name']) ?></b><small><?= e($isAdmin || $isSuper ? $roleTxt : ($subTxt ?: $roleTxt)) ?></small></span>
          <i class="fa-solid fa-chevron-down um-caret"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end user-menu um3">
          <div class="um3-head">
            <span class="avatar um3-av"><?= e($initials) ?></span>
            <div class="um3-id">
              <b title="<?= e($me['name']) ?>"><?= e($me['name']) ?></b>
              <span class="um3-role um3-role-<?= e($isSuper ? 'super' : $me['role']) ?>"><i class="fa-solid <?= $isSuper ? 'fa-crown' : ($isAdmin ? 'fa-user-shield' : ($me['role'] === 'vendor' ? 'fa-building' : ($me['role'] === 'intern' ? 'fa-user-graduate' : 'fa-user'))) ?>"></i><?= e($roleTxt) ?></span>
            </div>
          </div>
          <ul class="um3-info">
            <li><i class="fa-solid fa-id-badge"></i><span><small><?= te('No. Staf') ?></small><b><?= e($me['staff_no']) ?></b></span></li>
            <li><i class="fa-solid <?= $me['role'] === 'vendor' ? 'fa-building' : 'fa-sitemap' ?>"></i><span><small><?= $me['role'] === 'vendor' ? te('Syarikat') : te('Jabatan') ?></small><b title="<?= e($subTxt ?: '—') ?>"><?= e($subTxt ?: '—') ?></b></span></li>
            <?php if (!empty($me['email'])): ?><li><i class="fa-regular fa-envelope"></i><span><small><?= te('E-mel') ?></small><b title="<?= e($me['email']) ?>"><?= e($me['email']) ?></b></span></li><?php endif; ?>
          </ul>
          <div class="um3-acts">
            <a class="um3-act" href="<?= url('profile') ?>"><i class="fa-solid fa-user-gear"></i><span><?= te('Profil') ?></span></a>
            <a class="um3-act" href="<?= url('notifications') ?>"><i class="fa-solid fa-bell"></i><span><?= te('Notifikasi') ?></span><?php if ($unread): ?><em><?= $unread > 99 ? '99+' : $unread ?></em><?php endif; ?></a>
            <form class="um3-actf" method="post" action="<?= url('logout') ?>" data-confirm="<?= te('Adakah anda pasti mahu log keluar daripada e-Polisi MBAS?') ?>" data-confirm-tone="logout"><?= csrf_field() ?>
              <button class="um3-act um3-out" type="submit"><i class="fa-solid fa-right-from-bracket"></i><span><?= te('Log Keluar') ?></span></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </header>

  <main class="content">
    <?php if ($heroIc && !$crumbOnly): ?>
    <section class="pg-hero">
      <span class="pg-hero-ic"><i class="fa-solid <?= $heroIc ?>"></i></span>
      <div class="pg-hero-txt"><h1><?= e($title ?? '') ?></h1><?php if (!empty($subtitle)): ?><p><?= e($subtitle) ?></p><?php endif; ?></div>
      <span class="pg-hero-date"><i class="fa-regular fa-calendar"></i><?= e(fdate(date('Y-m-d'))) ?></span>
    </section>
    <?php endif; ?>
    <?php foreach (take_flashes() as [$type, $msg]): ?>
      <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
        <i class="fa-solid <?= ['success' => 'fa-circle-check', 'danger' => 'fa-circle-xmark', 'warning' => 'fa-triangle-exclamation'][$type] ?? 'fa-circle-info' ?> me-2"></i><?= e($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= te('Tutup') ?>"></button>
      </div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
  <footer class="foot">© <?= date('Y') ?> e-Polisi MBAS · <?= te('Sistem Pengakuan Polisi Digital') ?></footer>
</div>

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<?php if (!empty($charts)): ?><script src="assets/vendor/chartjs/chart.umd.min.js"></script><?php endif; ?>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
