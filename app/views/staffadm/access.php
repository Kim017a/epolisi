<div class="alert alert-info d-flex gap-2 align-items-start">
  <i class="fa-solid fa-user-lock mt-1"></i>
  <div class="small"><?= t('Tandakan modul yang boleh <b>dilihat dan diurus</b> oleh setiap Admin. Menu yang tidak dibenarkan akan disembunyikan, dan akses terus melalui URL disekat oleh pelayan serta direkodkan dalam Log Audit.') ?>
  <?= t('<b>Super Admin</b> sentiasa mempunyai akses penuh. Hanya Super Admin boleh mengurus akaun Admin dan halaman ini.') ?></div>
</div>

<div class="card-x mb-4">
  <div class="card-x-head">
    <h3><?= te('Matriks Akses Admin') ?></h3>
    <a class="btn btn-sm btn-navy" href="<?= url('admin/staff/form') ?>"><i class="fa-solid fa-user-plus me-1"></i><?= te('Tambah Admin / Pengguna') ?></a>
  </div>
  <?php if (!$admins): ?>
    <div class="empty"><i class="fa-solid fa-user-shield"></i><p><?= t('Belum ada akaun Admin. Cipta pengguna baharu dan pilih peranan <b>Admin</b>.') ?></p></div>
  <?php else: ?>
  <form method="post" action="<?= url('admin/access') ?>" data-confirm="<?= te('Simpan perubahan akses untuk semua admin dalam senarai?') ?>">
    <?= csrf_field() ?>
    <div class="table-responsive">
      <table class="table tbl align-middle access-matrix">
        <thead>
          <tr>
            <th><?= te('Admin') ?></th>
            <?php foreach (ADMIN_PERMISSIONS as $k => [$label, $icon, $desc]): ?>
              <th class="text-center" title="<?= te($desc) ?>"><i class="fa-solid <?= $icon ?> d-block mb-1 fs-6"></i><?= te($label) ?></th>
            <?php endforeach; ?>
            <th class="text-center"><?= te('Semua') ?></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($admins as $a): $have = $map[(int) $a['id']] ?? []; $hr = ($a['dept_code'] ?? '') === HR_DEPT_CODE; ?>
          <tr data-perm-row>
            <td>
              <a class="fw-semibold" href="<?= e(url('admin/staff/form', ['id' => $a['id']])) ?>"><?= e($a['name']) ?></a>
              <div class="small text-muted"><?= e($a['staff_no']) ?> · <?= e($a['dept'] ?? '—') ?></div>
              <?php if ($a['status'] !== 'active'): ?><?= badge('inactive') ?><?php endif; ?>
              <?php if (!$have && !$hr): ?><span class="bdg bdg-bad"><i class="fa-solid fa-ban"></i><?= te('Tiada akses') ?></span><?php endif; ?>
            </td>
            <?php foreach (ADMIN_PERMISSIONS as $k => $_): ?>
              <td class="text-center">
                <?php if ($hr && $k === 'staff'): ?>
                <input class="form-check-input" type="checkbox" checked disabled title="<?= te('Automatik untuk Admin Sumber Manusia') ?>" aria-label="<?= te('Automatik untuk Admin Sumber Manusia') ?>"><div class="small text-muted" style="font-size:10.5px"><?= te('Auto (HR)') ?></div>
                <?php else: ?>
                <input class="form-check-input perm-box" type="checkbox" name="perm[<?= (int) $a['id'] ?>][]" value="<?= $k ?>" <?= in_array($k, $have, true) ? 'checked' : '' ?> aria-label="<?= te('{module} untuk {name}', ['module' => t(ADMIN_PERMISSIONS[$k][0]), 'name' => $a['name']]) ?>">
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
            <td class="text-center"><input class="form-check-input" type="checkbox" data-perm-all aria-label="<?= te('Pilih semua untuk {name}', ['name' => $a['name']]) ?>"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-flex justify-content-end mt-3"><button class="btn btn-navy" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-1"></i><?= te('Simpan Kebenaran') ?></button></div>
  </form>
  <?php endif; ?>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><i class="fa-solid fa-crown text-warning me-2"></i><?= te('Super Admin') ?></h3></div>
      <?php foreach ($supers as $s): ?>
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
          <span><a href="<?= e(url('admin/staff/form', ['id' => $s['id']])) ?>"><?= e($s['name']) ?></a> <small class="text-muted"><?= e($s['staff_no']) ?></small></span>
          <span><?= badge('superadmin') ?> <?= $s['status'] !== 'active' ? badge('inactive') : '' ?></span>
        </div>
      <?php endforeach; ?>
      <small class="text-muted d-block mt-2"><?= te('Akses penuh kepada semua modul termasuk Kawalan Akses Admin.') ?></small>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><?= te('Penerangan Modul') ?></h3></div>
      <?php foreach (ADMIN_PERMISSIONS as [$label, $icon, $desc]): ?>
        <div class="d-flex gap-2 py-1 small"><i class="fa-solid <?= $icon ?> text-navy mt-1" style="width:18px"></i><span><b><?= te($label) ?></b> — <?= te($desc) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
