<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'e-Polisi MBAS') ?> · e-Polisi MBAS</title>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body class="auth-body">
<div class="auth-wrap">
  <section class="auth-hero">
    <div class="d-flex align-items-center gap-3">
      <span class="logo-lg"><img src="assets/img/logo.png" alt="<?= te('Logo e-Polisi MBAS') ?>"></span>
      <div class="brand-txt brand-txt-lg"><b>e-Polisi MBAS</b><small class="brand-org">Majlis Bandaraya Alor Setar</small></div>
    </div>
    <div class="auth-copy">
      <h2><?= te('Baca. Fahami. Akui.') ?></h2>
      <p><?= te('Platform berpusat untuk membaca dokumen polisi rasmi organisasi dan merekod pengakuan anda secara digital, selamat dan boleh diaudit.') ?></p>
      <ul>
        <li><i class="fa-solid fa-file-shield"></i><?= te('Semua polisi rasmi di satu tempat') ?></li>
        <li><i class="fa-solid fa-signature"></i><?= te('Pengakuan digital dengan cap masa') ?></li>
        <li><i class="fa-solid fa-chart-line"></i><?= te('Pemantauan pematuhan masa nyata') ?></li>
      </ul>
    </div>
    <small class="opacity-50">© <?= date('Y') ?> e-Polisi MBAS</small>
  </section>
  <section class="auth-panel">
    <nav class="lang-switch lang-switch-auth" aria-label="<?= te('Bahasa') ?>">
      <i class="fa-solid fa-globe"></i>
      <?php foreach (LOCALE_SHORT as $lk => $ll): ?>
        <a class="<?= lang() === $lk ? 'active' : '' ?>" href="<?= e(url('lang', ['to' => $lk])) ?>" title="<?= e(LOCALES[$lk]) ?>" hreflang="<?= $lk ?>"><?= $ll ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="auth-card">
      <img class="auth-logo" src="assets/img/logo.png" alt="e-Polisi MBAS">
      <?php foreach (take_flashes() as [$type, $msg]): ?>
        <div class="alert alert-<?= e($type) ?> py-2 small"><?= e($msg) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
    </div>
  </section>
</div>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
