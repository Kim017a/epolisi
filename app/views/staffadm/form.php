<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<a class="small d-inline-block mb-3" href="<?= url('admin/staff') ?>"><i class="fa-solid fa-arrow-left me-1"></i><?= te('Senarai staf') ?></a>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="card-x">
      <div class="card-x-head"><h3><?= te('Maklumat Akaun') ?></h3><?php if ($user): ?><?= badge($user['status']) ?><?php endif; ?></div>
      <form method="post" action="<?= e(url('admin/staff/form', $user ? ['id' => $user['id']] : [])) ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="staff_no"><?= te('No. staf') ?> <span class="text-danger">*</span></label>
            <input class="form-control text-uppercase<?= $inv('staff_no') ?>" id="staff_no" name="staff_no" value="<?= e($data['staff_no']) ?>" required pattern="[A-Za-z0-9\-]{3,20}">
            <?= $err('staff_no') ?><div class="invalid-feedback"><?= te('3–20 aksara.') ?></div>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="name"><?= te('Nama penuh') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('name') ?>" id="name" name="name" value="<?= e($data['name']) ?>" required minlength="3" maxlength="120">
            <?= $err('name') ?><div class="invalid-feedback"><?= te('3–120 aksara.') ?></div>
          </div>
          <div class="col-md-7">
            <label class="form-label" for="email"><?= te('E-mel') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('email') ?>" type="email" id="email" name="email" value="<?= e($data['email']) ?>" required maxlength="150">
            <?= $err('email') ?><div class="invalid-feedback"><?= te('E-mel tidak sah.') ?></div>
          </div>
          <div class="col-md-5">
            <label class="form-label" for="phone"><?= te('No. telefon') ?></label>
            <input class="form-control<?= $inv('phone') ?>" id="phone" name="phone" value="<?= e($data['phone'] ?? '') ?>" maxlength="20">
            <?= $err('phone') ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="department_id"><?= te('Jabatan') ?></label>
            <select class="form-select<?= $inv('department_id') ?>" id="department_id" name="department_id"><?= options($depts, $data['department_id'], 'id', 'name', t('— Tiada —')) ?></select>
            <?= $err('department_id') ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="position"><?= te('Jawatan') ?></label>
            <input class="form-control<?= $inv('position') ?>" id="position" name="position" value="<?= e($data['position'] ?? '') ?>" maxlength="100">
            <?= $err('position') ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="role"><?= te('Peranan') ?></label>
            <select class="form-select<?= $inv('role') ?>" id="role" name="role" data-role-select <?= $isSelf || !$super ? 'disabled' : '' ?>>
              <?php foreach ($roles as $rk => $rl): ?>
                <option value="<?= $rk ?>" <?= $data['role'] === $rk ? 'selected' : '' ?>><?= te($rl) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if ($isSelf || !$super): ?><input type="hidden" name="role" value="<?= e($isSelf ? $data['role'] : 'staff') ?>"><?php endif; ?>
            <?= $err('role') ?>
            <?php if (!$super): ?><small class="text-muted"><?= te('Hanya Super Admin boleh mencipta akaun Admin.') ?></small><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="status"><?= te('Status') ?></label>
            <select class="form-select<?= $inv('status') ?>" id="status" name="status" <?= $isSelf ? 'disabled' : '' ?>>
              <option value="active" <?= $data['status'] === 'active' ? 'selected' : '' ?>><?= te('Aktif') ?></option>
              <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>><?= te('Tidak aktif') ?></option>
            </select>
            <?php if ($isSelf): ?><input type="hidden" name="status" value="active"><?php endif; ?>
            <?= $err('status') ?>
          </div>
          <?php if ($super): ?>
          <div class="col-12" data-perm-panel>
            <div class="perm-panel<?= isset($errors['perms']) ? ' is-invalid' : '' ?>">
              <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <div><b class="text-navy"><i class="fa-solid fa-user-lock me-1"></i><?= te('Akses Modul Admin') ?></b><div class="small text-muted"><?= te('Pilih modul yang boleh dilihat dan diurus oleh admin ini.') ?></div></div>
                <label class="form-check small mb-0"><input class="form-check-input" type="checkbox" data-perm-all> <?= te('Pilih semua') ?></label>
              </div>
              <div class="perm-grid" data-perm-row>
                <?php foreach (ADMIN_PERMISSIONS as $k => [$label, $icon, $desc]): ?>
                  <label class="perm-item">
                    <input class="form-check-input perm-box" type="checkbox" name="perms[]" value="<?= $k ?>" <?= in_array($k, $perms, true) ? 'checked' : '' ?>>
                    <span><i class="fa-solid <?= $icon ?>"></i><b><?= te($label) ?></b><small><?= te($desc) ?></small></span>
                  </label>
                <?php endforeach; ?>
              </div>
              <?= $err('perms') ?>
            </div>
          </div>
          <div class="col-12" data-super-note>
            <div class="alert alert-warning small mb-0"><i class="fa-solid fa-crown me-1"></i><?= t('<b>Super Admin</b> mempunyai akses penuh kepada semua modul, termasuk mengurus akaun Admin dan Kawalan Akses.') ?></div>
          </div>
          <?php endif; ?>
          <?php if (!$user): ?>
          <div class="col-12">
            <label class="form-label" for="password"><?= te('Kata laluan awal') ?> <small class="text-muted"><?= te('(biarkan kosong untuk jana automatik)') ?></small></label>
            <input class="form-control<?= $inv('password') ?>" type="password" id="password" name="password" maxlength="72" autocomplete="new-password">
            <?= $err('password') ?>
            <small class="text-muted"><?= te('Pengguna wajib menukar kata laluan semasa log masuk pertama.') ?></small>
          </div>
          <?php endif; ?>
        </div>
        <hr>
        <button class="btn btn-navy" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-1"></i><?= $user ? te('Simpan Perubahan') : te('Cipta Akaun') ?></button>
        <a class="btn btn-light" href="<?= url('admin/staff') ?>"><?= te('Batal') ?></a>
      </form>
    </div>
  </div>

  <?php if ($user): ?>
  <div class="col-xl-5">
    <div class="card-x mb-4">
      <div class="card-x-head"><h3><?= te('Keselamatan Akaun') ?></h3></div>
      <dl class="dl-x">
        <dt><?= te('Log masuk terakhir') ?></dt><dd><?= fdt($user['last_login']) ?></dd>
        <dt><?= te('Percubaan gagal') ?></dt><dd><?= (int) $user['failed_attempts'] ?></dd>
        <dt><?= te('Status kunci') ?></dt><dd><?= $user['locked_until'] && strtotime($user['locked_until']) > time() ? '<span class="text-danger">' . te('Dikunci hingga {date}', ['date' => fdt($user['locked_until'])]) . '</span>' : te('Tidak dikunci') ?></dd>
        <dt><?= te('Kata laluan sementara') ?></dt><dd><?= (int) $user['must_change_password'] ? te('Ya — perlu ditukar') : te('Tidak') ?></dd>
      </dl>
      <div class="d-flex gap-2 flex-wrap">
        <form method="post" action="<?= url('admin/staff/reset') ?>" data-confirm="<?= te('Jana kata laluan sementara baharu untuk {name}? Kata laluan semasa tidak lagi sah.', ['name' => $user['name']]) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
          <button class="btn btn-outline-navy btn-sm"><i class="fa-solid fa-key me-1"></i><?= te('Reset Kata Laluan & Buka Kunci') ?></button>
        </form>
        <?php if (!$isSelf): ?>
        <form method="post" action="<?= url('admin/staff/toggle') ?>" data-confirm="<?= $user['status'] === 'active' ? te('Nyahaktifkan akaun ini? Pengguna tidak boleh log masuk.') : te('Aktifkan semula akaun ini?') ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
          <button class="btn btn-sm <?= $user['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>"><i class="fa-solid <?= $user['status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' ?> me-1"></i><?= $user['status'] === 'active' ? te('Nyahaktifkan') : te('Aktifkan') ?></button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($user['role'] === 'staff'): ?>
    <div class="card-x">
      <div class="card-x-head"><h3><?= te('Pengakuan') ?></h3><a class="small" href="<?= e(url('admin/records', ['q' => $user['staff_no']])) ?>"><?= te('Rekod penuh') ?></a></div>
      <?= progress_bar(pct($summary['done'], $summary['total'])) ?>
      <small class="text-muted"><?= te('{done} daripada {total} polisi aktif telah diakui', ['done' => (int) $summary['done'], 'total' => (int) $summary['total']]) ?></small>
      <div class="mt-3">
      <?php foreach ($acks as $a): ?>
        <div class="d-flex justify-content-between small py-2 border-bottom"><span><?= e($a['title']) ?> <span class="ver">v<?= e($a['policy_version']) ?></span></span><span class="text-muted text-nowrap ms-2"><?= fdt($a['acknowledged_at']) ?></span></div>
      <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
