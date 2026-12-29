<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<title><?= e($title ?? t('Laporan')) ?> · e-Polisi MBAS</title>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="print-body">
<div class="print-bar no-print">
  <a class="btn-back" href="<?= e($back ?? url('admin/reports')) ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Kembali') ?></a>
  <span class="small"><?= t('Pilih <b>“Save as PDF”</b> dalam dialog cetak untuk menyimpan laporan sebagai PDF.') ?></span>
  <button class="btn btn-navy btn-sm" type="button" data-print><i class="fa-solid fa-print me-1"></i><?= te('Cetak / Simpan PDF') ?></button>
</div>
<div class="print-page"><?= $content ?></div>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
