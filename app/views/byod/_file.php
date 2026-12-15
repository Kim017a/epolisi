<?php
/** Pratonton fail borang BYOD yang telah diisi. Pemboleh ubah: $f (byod_load) */
$open = url('byod/file', ['id' => $f['id']]);
$isImg = str_starts_with((string) $f['file_mime'], 'image/');
?>
<div class="card-x">
  <div class="card-x-head">
    <h3><i class="fa-solid <?= $isImg ? 'fa-file-image' : 'fa-file-pdf' ?> me-2 text-muted"></i><?= te('Borang yang Telah Diisi') ?></h3>
    <div class="d-flex gap-2 flex-wrap">
      <a class="btn btn-sm btn-navy" href="<?= e($open) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-print me-1"></i><?= te('Buka / Cetak') ?></a>
      <a class="btn btn-sm btn-light" href="<?= e(url('byod/file', ['id' => $f['id'], 'dl' => 1])) ?>"><i class="fa-solid fa-download me-1"></i><?= te('Muat turun') ?></a>
    </div>
  </div>
  <div class="bd-filemeta"><i class="fa-solid fa-paperclip"></i><b><?= e($f['file_name']) ?></b><span><?= number_format(((int) $f['file_size']) / 1048576, 2) ?> MB · <?= te('dimuat naik {date}', ['date' => fdate($f['submitted_at'], 'd/m/Y H:i')]) ?></span></div>
  <?php if ($isImg): ?>
    <div class="bd-imgview"><img src="<?= e($open) ?>" alt="<?= te('Borang BYOD yang telah diisi') ?>"></div>
  <?php else: ?>
    <iframe class="pdf-frame bd-pdf" src="<?= e($open) ?>#toolbar=1" title="<?= te('Borang BYOD yang telah diisi') ?>"></iframe>
  <?php endif; ?>
</div>
