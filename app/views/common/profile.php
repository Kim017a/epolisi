<div class="row g-4">
  <div class="col-lg-5">
    <div class="card-x mb-4">
      <div class="profile-head">
        <span class="avatar avatar-lg"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <div><h2 class="h5 mb-0 text-navy"><?= e($u['name']) ?></h2><small class="text-muted"><?= e($u['position'] ?? '') ?></small><div class="mt-1"><?= badge($u['role']) ?></div></div>
      </div>
      <dl class="dl-x">
        <dt><?= te('No. Staf') ?></dt><dd><?= e($u['staff_no']) ?></dd>
        <dt><?= te('E-mel') ?></dt><dd><?= e($u['email']) ?></dd>
        <dt><?= te('Jabatan') ?></dt><dd><?= e($u['dept_name'] ?? '—') ?></dd>
        <dt><?= te('Log masuk terakhir') ?></dt><dd><?= fdt($u['last_login']) ?></dd>
        <dt><?= te('Jumlah pengakuan') ?></dt><dd><?= (int) $stats['n'] ?><?= $stats['last'] ? ' · ' . te('terkini {date}', ['date' => fdt($stats['last'])]) : '' ?></dd>
      </dl>
      <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i><?= te('Nama, jabatan dan e-mel diurus oleh pentadbir sistem.') ?></small>
      <hr>
      <form method="post" action="<?= url('profile') ?>" class="row g-2 align-items-end" novalidate>
        <?= csrf_field() ?>
        <div class="col">
          <label class="form-label" for="phone"><?= te('No. Telefon') ?></label>
          <input class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= e(is_post() ? input('phone') : $u['phone']) ?>" maxlength="20">
          <div class="invalid-feedback"><?= e($errors['phone'] ?? '') ?></div>
        </div>
        <div class="col-auto"><button class="btn btn-navy"><?= te('Simpan') ?></button></div>
      </form>
    </div>
    <div class="card-x">
      <div class="card-x-head"><h3><?= te('Aktiviti Log Masuk Terkini') ?></h3></div>
      <?php foreach ($logins as $l): ?>
        <div class="d-flex justify-content-between small py-2 border-bottom">
          <span><?= e(str_replace('_', ' ', $l['action'])) ?></span><span class="text-muted"><?= e($l['ip_address']) ?> · <?= fdt($l['created_at']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card-x" id="password">
      <div class="card-x-head"><h3><i class="fa-solid fa-key me-2"></i><?= te('Tukar Kata Laluan') ?></h3></div>
      <?php if ((int) $u['must_change_password']): ?>
        <div class="alert alert-warning small"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= te('Anda menggunakan kata laluan sementara. Sila tukar sekarang untuk meneruskan penggunaan sistem.') ?></div>
      <?php endif; ?>
      <form method="post" action="<?= url('profile/password') ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="current_password"><?= te('Kata laluan semasa') ?></label>
          <input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password">
          <div class="invalid-feedback"><?= te('Wajib diisi.') ?></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="new_password"><?= te('Kata laluan baharu') ?></label>
          <input class="form-control" type="password" id="new_password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password" data-strength="pwMeter">
          <div class="pw-meter" id="pwMeter"><i></i></div>
          <small class="text-muted"><?= te('Minimum 8 aksara, mengandungi huruf dan nombor. Simbol digalakkan.') ?></small>
          <div class="invalid-feedback"><?= te('Minimum 8 aksara.') ?></div>
        </div>
        <div class="mb-4">
          <label class="form-label" for="confirm_password"><?= te('Sahkan kata laluan baharu') ?></label>
          <input class="form-control" type="password" id="confirm_password" name="confirm_password" required data-match="new_password" autocomplete="new-password">
          <div class="invalid-feedback"><?= te('Kata laluan tidak sepadan.') ?></div>
        </div>
        <button class="btn btn-navy" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-1"></i><?= te('Tukar Kata Laluan') ?></button>
      </form>
    </div>
  </div>
</div>
