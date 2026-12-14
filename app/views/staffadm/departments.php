<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-x">
      <div class="card-x-head"><h3><?= $edit ? te('Kemas Kini Jabatan') : te('Tambah Jabatan') ?></h3></div>
      <form method="post" action="<?= url('admin/departments') ?>" novalidate data-validate>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
        <div class="mb-3">
          <label class="form-label" for="code"><?= te('Kod jabatan') ?> <span class="text-danger">*</span></label>
          <input class="form-control <?= isset($errors['code']) ? 'is-invalid' : '' ?>" data-case="upper" id="code" name="code" value="<?= e($data['code']) ?>" required pattern="[A-Za-z0-9]{2,20}" placeholder="<?= te('cth: ICT') ?>">
          <div class="invalid-feedback"><?= e($errors['code'] ?? t('2–20 aksara huruf/nombor.')) ?></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="name"><?= te('Nama jabatan') ?> <span class="text-danger">*</span></label>
          <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e($data['name']) ?>" required minlength="3" maxlength="120">
          <div class="invalid-feedback"><?= e($errors['name'] ?? t('3–120 aksara.')) ?></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="status"><?= te('Status') ?></label>
          <select class="form-select" id="status" name="status">
            <option value="active" <?= $data['status'] === 'active' ? 'selected' : '' ?>><?= te('Aktif') ?></option>
            <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>><?= te('Tidak aktif') ?></option>
          </select>
        </div>
        <button class="btn btn-navy"><i class="fa-solid fa-floppy-disk me-1"></i><?= te('Simpan') ?></button>
        <?php if ($edit): ?><a class="btn btn-light" href="<?= url('admin/departments') ?>"><?= te('Batal') ?></a><?php endif; ?>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-x">
      <div class="table-responsive">
        <table class="table tbl align-middle">
          <thead><tr><th><?= te('Kod') ?></th><th><?= te('Jabatan') ?></th><th><?= te('Staf Aktif') ?></th><th><?= te('Agihan') ?></th><th style="min-width:150px"><?= te('Pematuhan') ?></th><th><?= te('Status') ?></th><th class="text-end"><?= te('Tindakan') ?></th></tr></thead>
          <tbody>
          <?php foreach ($list as $d): $pr = $prog[(int) $d['id']] ?? null; ?>
            <tr>
              <td><code><?= e($d['code']) ?></code></td>
              <td class="fw-semibold text-navy"><?= e($d['name']) ?></td>
              <td><a href="<?= e(url('admin/staff', ['dept' => $d['id']])) ?>"><?= (int) $d['staff_count'] ?></a></td>
              <td><?= (int) $d['assign_count'] ?></td>
              <td><?= $pr ? progress_bar(pct($pr['done'], $pr['total'])) : '<small class="text-muted">—</small>' ?></td>
              <td><?= badge($d['status']) ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-light" href="<?= e(url('admin/departments', ['edit' => $d['id']])) ?>" title="<?= te('Edit') ?>" aria-label="<?= te('Edit') ?>"><i class="fa-solid fa-pen"></i></a>
                <form class="d-inline" method="post" action="<?= url('admin/department/delete') ?>" data-confirm="<?= te('Padam jabatan {name}?', ['name' => $d['name']]) ?>">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                  <button class="btn btn-sm btn-light text-danger" title="<?= te('Padam') ?>" aria-label="<?= te('Padam') ?>"><i class="fa-solid fa-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
