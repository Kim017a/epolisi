<a class="btn-back mb-3" href="<?= url('login') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Kembali ke log masuk') ?></a>
<h1 class="h4 text-navy mb-1"><?= te('Lupa Kata Laluan') ?></h1>
<p class="text-muted small mb-4"><?= te('Masukkan No. Staf atau e-mel anda. Permintaan akan dihantar kepada pentadbir sistem untuk menjana kata laluan sementara selepas identiti anda disahkan.') ?></p>

<?php if ($sent): ?>
  <div class="alert alert-success small"><i class="fa-solid fa-circle-check me-1"></i><?= te('Jika akaun tersebut wujud, permintaan anda telah dihantar kepada pentadbir. Sila hubungi pentadbir sistem untuk mendapatkan kata laluan sementara.') ?></div>
  <a class="btn btn-navy w-100" href="<?= url('login') ?>"><?= te('Kembali ke log masuk') ?></a>
<?php else: ?>
  <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= url('forgot') ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <div class="mb-4">
      <label class="form-label" for="login"><?= te('No. Staf / E-mel') ?></label>
      <input class="form-control" id="login" name="login" required maxlength="150" autofocus>
      <div class="invalid-feedback"><?= te('Medan ini wajib diisi.') ?></div>
    </div>
    <button class="btn btn-navy w-100" type="submit" data-loading="<?= te('Menghantar…') ?>"><i class="fa-solid fa-paper-plane me-2"></i><?= te('Hantar Permintaan') ?></button>
  </form>
<?php endif; ?>
