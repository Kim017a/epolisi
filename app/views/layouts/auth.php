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
      <?php $feats = [
          ['fa-file-shield', 'Semua polisi rasmi di satu tempat', 'Cari dan baca dokumen polisi terkini bila-bila masa.'],
          ['fa-signature', 'Pengakuan digital dengan cap masa', 'Setiap pengakuan direkod dengan tarikh dan masa yang tepat.'],
          ['fa-chart-line', 'Pemantauan pematuhan masa nyata', 'Pentadbir memantau kadar pematuhan setiap jabatan serta-merta.'],
      ]; ?>
      <div class="af-rot" data-feat-rot>
        <ul class="af-list" aria-live="polite">
          <?php foreach ($feats as $i => [$fi, $ft, $fd]): ?>
            <li class="af-item<?= $i === 0 ? ' on' : '' ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
              <i class="fa-solid <?= $fi ?>"></i>
              <span><b><?= te($ft) ?></b><small><?= te($fd) ?></small></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="af-dots">
          <?php foreach ($feats as $i => [, $ft]): ?>
            <button type="button" class="af-dot<?= $i === 0 ? ' on' : '' ?>" aria-label="<?= te($ft) ?>"><i></i></button>
          <?php endforeach; ?>
        </div>
      </div>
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
