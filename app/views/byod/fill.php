<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$step = fn(int $n, string $title, string $sub, string $icon) => '<div class="pf-step"><span class="pf-step-no">' . $n . '</span><div class="flex-grow-1"><h3>' . te($title) . '</h3><small>' . te($sub) . '</small></div><i class="fa-solid ' . $icon . ' pf-step-ic"></i></div>';
$tplUrl = url('byod/file', ['id' => $f['id'], 'k' => 'template']);
$maxMb = round(config('upload_max_bytes') / 1048576);
$overdue = $f['status'] === 'pending' && $f['due_date'] && $f['due_date'] < date('Y-m-d');
?>
<a class="btn-back mb-3" href="<?= url('staff/byod') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Borang BYOD saya') ?></a>

<?php if ($f['status'] === 'submitted'): ?>
  <div class="card-x mb-4 bd-done">
    <span class="bd-done-ic"><i class="fa-solid fa-circle-check"></i></span>
    <div class="flex-grow-1"><b><?= te('Borang telah dihantar kepada Admin Sumber Manusia') ?></b><small><?= te('Dimuat naik pada {date}. Borang ini tidak boleh diubah lagi.', ['date' => fdate($f['submitted_at'], 'd/m/Y H:i')]) ?></small></div>
  </div>
  <?php include __DIR__ . '/_file.php'; ?>
<?php else: ?>

<?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-1"></i><?= te('Sila betulkan {n} ralat pada borang di bawah.', ['n' => count($errors)]) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('staff/byod/form', ['id' => $f['id']])) ?>" enctype="multipart/form-data" novalidate
      data-confirm="<?= te('Hantar borang BYOD kepada Admin Sumber Manusia? Borang tidak boleh diubah selepas dihantar.') ?>" data-confirm-tone="success">
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-xl-8">

      <!-- 1. Muat turun -->
      <section class="card-x pf-card">
        <?= $step(1, 'Muat Turun Borang', 'Borang rasmi daripada Admin Sumber Manusia', 'fa-file-arrow-down') ?>
        <div class="bd-tpl-row">
          <a class="bd-tpl flex-grow-1" href="<?= e($tplUrl) ?>" target="_blank" rel="noopener">
            <i class="fa-solid fa-file-pdf"></i><span class="min-w-0"><b><?= e($f['template_name']) ?></b><small><?= te('Klik untuk buka borang') ?></small></span>
          </a>
          <a class="btn btn-navy" href="<?= e(url('byod/file', ['id' => $f['id'], 'k' => 'template', 'dl' => 1])) ?>"><i class="fa-solid fa-download me-1"></i><?= te('Muat Turun') ?></a>
        </div>
        <?php if ($f['note']): ?><div class="bd-note mt-3"><small><i class="fa-solid fa-comment-dots me-1"></i><?= te('Arahan daripada Admin Sumber Manusia') ?></small><p class="mb-0"><?= nl2br(e($f['note'])) ?></p></div><?php endif; ?>
      </section>

      <!-- 2. Isi -->
      <section class="card-x pf-card mt-4">
        <?= $step(2, 'Isi & Tandatangan', 'Lengkapkan borang di luar sistem', 'fa-pen-to-square') ?>
        <ul class="bd-howto">
          <li><i class="fa-solid fa-print"></i><span><?= te('Cetak borang dan isi dengan tangan, atau isi terus dalam aplikasi PDF.') ?></span></li>
          <li><i class="fa-solid fa-signature"></i><span><?= te('Pastikan semua bahagian diisi dan borang ditandatangani.') ?></span></li>
          <li><i class="fa-solid fa-camera"></i><span><?= te('Imbas borang sebagai PDF, atau ambil gambar yang jelas (JPG / PNG).') ?></span></li>
        </ul>
      </section>

      <!-- 3. Muat naik -->
      <section class="card-x pf-card mt-4">
        <?= $step(3, 'Muat Naik Borang yang Telah Diisi', 'Borang akan dihantar terus kepada Admin Sumber Manusia', 'fa-file-arrow-up') ?>
        <label class="drop-zone<?= isset($errors['file']) ? ' is-invalid' : '' ?>" for="bd_file" data-drop>
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <b data-drop-label><?= te('Seret fail ke sini atau klik untuk pilih') ?></b>
          <small><?= te('PDF, JPG atau PNG · maksimum {n} MB', ['n' => $maxMb]) ?></small>
          <input class="visually-hidden" type="file" id="bd_file" name="file" accept="application/pdf,.pdf,image/jpeg,.jpg,.jpeg,image/png,.png" data-ext="pdf,jpg,jpeg,png" data-max="<?= (int) config('upload_max_bytes') ?>" required>
        </label>
        <?= $err('file') ?><div class="invalid-feedback" data-file-error></div>
        <label class="bd-agree mt-3<?= isset($errors['agree']) ? ' is-invalid' : '' ?>">
          <input class="form-check-input" type="checkbox" name="agree" value="1" <?= $agree ? 'checked' : '' ?> required>
          <span><?= te('Saya mengesahkan borang ini telah diisi dengan lengkap, benar dan ditandatangani oleh saya.') ?></span>
        </label>
        <?= $err('agree') ?>
      </section>
    </div>

    <!-- Panel kanan -->
    <div class="col-xl-4">
      <div class="pf-side">
        <div class="card-x">
          <div class="card-x-head"><h3><i class="fa-solid fa-circle-info me-2 text-muted"></i><?= te('Maklumat Borang') ?></h3></div>
          <dl class="uf-dl mb-3">
            <div><dt><?= te('Daripada') ?></dt><dd><?= e($f['sender'] ?? '—') ?></dd></div>
            <div><dt><?= te('Diterima') ?></dt><dd><?= fdate($f['sent_at']) ?></dd></div>
            <div><dt><?= te('Tarikh akhir') ?></dt><dd class="<?= $overdue ? 'text-danger fw-semibold' : '' ?>"><?= $f['due_date'] ? fdate($f['due_date']) : te('Tiada') ?></dd></div>
          </dl>
          <button class="btn btn-navy w-100" data-loading><i class="fa-solid fa-paper-plane me-1"></i><?= te('Hantar Borang') ?></button>
          <small class="text-muted d-block mt-2"><i class="fa-solid fa-lock me-1"></i><?= te('Borang akan dihantar terus kepada Admin Sumber Manusia untuk disemak dan dicetak.') ?></small>
        </div>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>
