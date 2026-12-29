<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$step = function (int $n, string $title, string $sub, string $icon) {
    return '<div class="pf-step"><span class="pf-step-no">' . $n . '</span><div class="flex-grow-1"><h3>' . te($title) . '</h3><small>' . te($sub) . '</small></div><i class="fa-solid ' . $icon . ' pf-step-ic"></i></div>';
};
?>
<a class="btn-back mb-3" href="<?= url('admin/staff') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Senarai staf') ?></a>
<?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-1"></i><?= te('Sila betulkan {n} ralat pada borang di bawah.', ['n' => count($errors)]) ?></div><?php endif; ?>

<div class="row g-4">
  <!-- Kiri: borang utama -->
  <div class="col-xl-8">
    <form id="userForm" method="post" action="<?= e(url('admin/staff/form', $user ? ['id' => $user['id']] : [])) ?>" novalidate data-validate>
      <?= csrf_field() ?>

      <!-- 1. Maklumat peribadi -->
      <section class="card-x pf-card">
        <?= $step(1, 'Maklumat Peribadi', 'No. staf, nama dan maklumat perhubungan', 'fa-id-card') ?>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="staff_no"><?= te('No. staf') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('staff_no') ?>" data-case="upper" id="staff_no" name="staff_no" value="<?= e($data['staff_no']) ?>" required pattern="[A-Za-z0-9\-]{3,20}" placeholder="S10001">
            <?= $err('staff_no') ?><div class="invalid-feedback"><?= te('3–20 aksara.') ?></div>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="name"><?= te('Nama penuh') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('name') ?>" data-case="upper" autocapitalize="characters" id="name" name="name" value="<?= e($data['name']) ?>" required minlength="3" maxlength="120">
            <?= $err('name') ?><div class="invalid-feedback"><?= te('3–120 aksara.') ?></div>
          </div>
          <div class="col-md-7">
            <label class="form-label" for="email"><?= te('E-mel') ?> <span class="text-danger">*</span></label>
            <div class="input-icon"><i class="fa-regular fa-envelope"></i><input class="form-control<?= $inv('email') ?>" type="email" data-case="lower" id="email" name="email" value="<?= e($data['email']) ?>" required maxlength="150" placeholder="<?= te('nama@organisasi.gov.my') ?>"></div>
            <?= $err('email') ?><div class="invalid-feedback"><?= te('E-mel tidak sah.') ?></div>
          </div>
          <div class="col-md-5">
            <label class="form-label" for="phone"><?= te('No. telefon') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
            <div class="input-icon"><i class="fa-solid fa-phone"></i><input class="form-control<?= $inv('phone') ?>" id="phone" name="phone" value="<?= e($data['phone'] ?? '') ?>" maxlength="20" placeholder="012-3456789"></div>
            <?= $err('phone') ?>
          </div>
        </div>
      </section>

      <!-- 2. Organisasi -->
      <section class="card-x pf-card mt-4">
        <?= $step(2, 'Organisasi', 'Jabatan dan jawatan pengguna', 'fa-sitemap') ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="department_id"><?= te('Jabatan') ?></label>
            <select class="form-select<?= $inv('department_id') ?>" id="department_id" name="department_id"><?= options($depts, $data['department_id'], 'id', 'name', t('— Tiada —')) ?></select>
            <?= $err('department_id') ?>
            <small class="text-muted"><?= te('Menentukan polisi yang boleh dilihat oleh staf ini. Pilihan untuk vendor.') ?></small>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="position"><?= te('Jawatan') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
            <input class="form-control<?= $inv('position') ?>" id="position" name="position" value="<?= e($data['position'] ?? '') ?>" maxlength="100" placeholder="<?= te('cth: Pegawai Teknologi Maklumat') ?>">
            <?= $err('position') ?>
          </div>
          <div class="col-12" data-vendor-only>
            <label class="form-label" for="company"><?= te('Nama syarikat') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('company') ?>" id="company" name="company" value="<?= e($data['company'] ?? '') ?>" maxlength="150" data-case="upper" placeholder="<?= te('cth: SYARIKAT TEKNOLOGI ABC SDN. BHD.') ?>">
            <?= $err('company') ?>
            <small class="text-muted"><?= te('Vendor hanya boleh log masuk untuk mengisi borang yang dihantar kepada mereka.') ?></small>
          </div>
        </div>
      </section>

      <!-- 3. Peranan & akses -->
      <section class="card-x pf-card mt-4">
        <?= $step(3, 'Peranan & Akses', 'Tahap capaian dan status akaun', 'fa-user-shield') ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="role"><?= te('Peranan') ?></label>
            <select class="form-select<?= $inv('role') ?>" id="role" name="role" data-role-select <?= $isSelf ? 'disabled' : '' ?>>
              <?php foreach ($roles as $rk => $rl): ?>
                <option value="<?= $rk ?>" <?= $data['role'] === $rk ? 'selected' : '' ?>><?= te($rl) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if ($isSelf): ?><input type="hidden" name="role" value="<?= e($data['role']) ?>"><?php endif; ?>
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
                <div><b class="text-navy"><i class="fa-solid fa-user-lock me-1"></i><?= te('Akses Modul Admin') ?></b><div class="small text-muted"><?= te('Pilih modul yang boleh dilihat dan diurus oleh admin ini.') ?></div><div class="small text-muted"><i class="fa-solid fa-circle-info me-1"></i><?= te('Admin jabatan Sumber Manusia sentiasa boleh mendaftar dan mengurus akaun staf & intern.') ?></div></div>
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
        </div>
      </section>
    </form>
  </div>

  <!-- Kanan: kata laluan / simpan / keselamatan -->
  <div class="col-xl-4">
    <div class="pf-side">
      <div class="card-x">
        <?php if (!$user): ?>
          <div class="card-x-head"><h3><i class="fa-solid fa-key me-2 text-muted"></i><?= te('Kata Laluan Awal') ?></h3></div>
          <label class="form-label" for="password"><?= te('Kata laluan') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
          <div class="input-group">
            <input class="form-control<?= $inv('password') ?>" type="password" id="password" name="password" form="userForm" maxlength="72" autocomplete="new-password" placeholder="<?= te('Biarkan kosong untuk kata laluan lalai') ?>" data-pw-defaults="<?= e(json_encode(DEFAULT_PASSWORDS)) ?>">
            <button class="btn btn-light border" type="button" data-pw-toggle="password" title="<?= te('Tunjuk / sorok') ?>"><i class="fa-regular fa-eye"></i></button>
          </div>
          <?= $err('password') ?>
          <ul class="uf-notes">
            <li><i class="fa-solid fa-key"></i><span><?= te('Jika kosong, kata laluan lalai digunakan:') ?><br><?= te('Staf') ?>: <code>Staff@123</code> · <?= te('Intern') ?>: <code>Student@123</code> · <?= te('Vendor') ?>: <code>Vendor@123</code><br><small class="text-muted"><?= te('Admin: kata laluan sementara dijana automatik.') ?></small></span></li>
            <li><i class="fa-solid fa-rotate"></i><?= te('Pengguna wajib menukar kata laluan semasa log masuk pertama.') ?></li>
          </ul>
        <?php else: ?>
          <div class="uf-profile">
            <span class="avatar uf-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1) . (mb_substr(strstr($user['name'], ' ') ?: '', 1, 1)))) ?></span>
            <div class="min-w-0"><b><?= e($user['name']) ?></b><small><?= e($user['staff_no']) ?> · <?= e($user['email']) ?></small></div>
          </div>
          <div class="d-flex gap-2 flex-wrap mb-3"><?= badge($user['role']) ?><?= badge($user['status']) ?></div>
        <?php endif; ?>
        <hr>
        <button class="btn btn-navy w-100 btn-lg" type="submit" form="userForm" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-2"></i><?= $user ? te('Simpan Perubahan') : te('Cipta Akaun') ?></button>
        <a class="btn btn-light w-100 mt-2" href="<?= url('admin/staff') ?>"><?= te('Batal') ?></a>
      </div>

      <?php if ($user): ?>
      <div class="card-x mt-3">
        <div class="card-x-head"><h3><i class="fa-solid fa-shield-halved me-2 text-muted"></i><?= te('Keselamatan Akaun') ?></h3></div>
        <dl class="dl-x uf-dl">
          <dt><?= te('Log masuk terakhir') ?></dt><dd><?= fdt($user['last_login']) ?></dd>
          <dt><?= te('Percubaan gagal') ?></dt><dd><?= (int) $user['failed_attempts'] ?></dd>
          <dt><?= te('Status kunci') ?></dt><dd><?= $user['locked_until'] && strtotime($user['locked_until']) > time() ? '<span class="text-danger">' . te('Dikunci hingga {date}', ['date' => fdt($user['locked_until'])]) . '</span>' : te('Tidak dikunci') ?></dd>
          <dt><?= te('Kata laluan sementara') ?></dt><dd><?= (int) $user['must_change_password'] ? te('Ya — perlu ditukar') : te('Tidak') ?></dd>
        </dl>
        <div class="d-grid gap-2">
          <form method="post" action="<?= url('admin/staff/reset') ?>" data-confirm="<?= isset(DEFAULT_PASSWORDS[$user['role']]) ? te('Tetapkan semula kata laluan {name} kepada kata laluan lalai {pw}? Kata laluan semasa tidak lagi sah.', ['name' => $user['name'], 'pw' => DEFAULT_PASSWORDS[$user['role']]]) : te('Jana kata laluan sementara baharu untuk {name}? Kata laluan semasa tidak lagi sah.', ['name' => $user['name']]) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
            <button class="btn btn-outline-navy btn-sm w-100"><i class="fa-solid fa-key me-1"></i><?= te('Reset Kata Laluan & Buka Kunci') ?></button>
          </form>
          <?php if (!$isSelf): ?>
          <form method="post" action="<?= url('admin/staff/toggle') ?>" data-confirm="<?= $user['status'] === 'active' ? te('Nyahaktifkan akaun ini? Pengguna tidak boleh log masuk.') : te('Aktifkan semula akaun ini?') ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
            <button class="btn btn-sm w-100 <?= $user['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>"><i class="fa-solid <?= $user['status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' ?> me-1"></i><?= $user['status'] === 'active' ? te('Nyahaktifkan') : te('Aktifkan') ?></button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <?php if (is_staff_role($user['role'])): ?>
      <div class="card-x mt-3">
        <div class="card-x-head"><h3><i class="fa-solid fa-file-signature me-2 text-muted"></i><?= te('Pengakuan') ?></h3><a class="small" href="<?= e(url('admin/records', ['q' => $user['staff_no']])) ?>"><?= te('Rekod penuh') ?></a></div>
        <?= progress_bar(pct($summary['done'], $summary['total'])) ?>
        <small class="text-muted"><?= te('{done} daripada {total} polisi aktif telah diakui', ['done' => (int) $summary['done'], 'total' => (int) $summary['total']]) ?></small>
        <div class="mt-3 uf-acks">
        <?php foreach ($acks as $a): ?>
          <div class="d-flex justify-content-between small py-2 border-bottom"><span><?= e($a['title']) ?> <span class="ver">v<?= e($a['policy_version']) ?></span></span><span class="text-muted text-nowrap ms-2"><?= fdt($a['acknowledged_at']) ?></span></div>
        <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
