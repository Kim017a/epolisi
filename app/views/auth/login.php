<h1 class="h4 text-navy mb-1"><?= te('Log Masuk') ?></h1>
<p class="text-muted small mb-4"><?= te('Gunakan No. Staf atau e-mel rasmi anda.') ?></p>

<?php if ($error): ?>
  <div class="alert alert-danger py-2 small"><i class="fa-solid fa-circle-xmark me-1"></i><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= url('login') ?>" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label" for="login"><?= te('No. Staf / E-mel') ?></label>
    <div class="input-icon"><i class="fa-regular fa-id-badge"></i>
      <input class="form-control" id="login" name="login" value="<?= e($login) ?>" required maxlength="150" autocomplete="username" autofocus placeholder="<?= te('cth: S10234') ?>">
    </div>
    <div class="invalid-feedback"><?= te('Sila masukkan No. Staf atau e-mel.') ?></div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="password"><?= te('Kata laluan') ?></label>
    <div class="input-icon"><i class="fa-solid fa-lock"></i>
      <input class="form-control" type="password" id="password" name="password" required maxlength="200" autocomplete="current-password" placeholder="••••••••">
      <button class="pw-toggle" type="button" data-pw-toggle="password" aria-label="<?= te('Tunjuk kata laluan') ?>"><i class="fa-regular fa-eye"></i></button>
    </div>
    <div class="invalid-feedback"><?= te('Sila masukkan kata laluan.') ?></div>
  </div>
  <div class="d-flex justify-content-end mb-4">
    <a class="small" href="<?= url('forgot') ?>"><?= te('Lupa kata laluan?') ?></a>
  </div>
  <button class="btn btn-navy w-100 btn-lg" type="submit" data-loading="<?= te('Mengesahkan…') ?>"><i class="fa-solid fa-right-to-bracket me-2"></i><?= te('LOG MASUK') ?></button>
</form>
<p class="text-center text-muted small mt-4 mb-0"><i class="fa-solid fa-shield-halved me-1"></i><?= te('Akaun dikunci {min} minit selepas {max} percubaan gagal.', ['min' => (int) config('lock_minutes'), 'max' => (int) config('max_login_attempts')]) ?></p>
