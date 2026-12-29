<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= te('Pangkalan data tidak tersedia') ?> · e-Polisi MBAS</title>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">
<div class="install-card">
  <div class="d-flex align-items-center gap-3 mb-3"><span class="logo-lg"><img src="assets/img/logo.png" alt="<?= te('Logo e-Polisi MBAS') ?>"></span><h1 class="h5 mb-0 text-navy"><?= te('Pangkalan data tidak tersedia') ?></h1></div>
  <p><?= te('e-Polisi MBAS tidak dapat menyambung ke MySQL. Sila semak:') ?></p>
  <ol class="small">
    <li><?= t('Laragon telah dimulakan (<b>Start All</b>) dan MySQL sedang berjalan.') ?></li>
    <li><?= t('Tetapan dalam <code>config/config.php</code> (host, nama DB, pengguna, kata laluan) betul.') ?></li>
    <li><?= te('Jika ini pemasangan pertama, jalankan pemasang.') ?></li>
  </ol>
  <a class="btn btn-navy" href="install.php"><i class="fa-solid fa-download me-1"></i><?= te('Buka pemasang') ?></a>
  <a class="btn btn-outline-secondary" href="index.php"><?= te('Cuba semula') ?></a>
</div>
</body>
</html>
