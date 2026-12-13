<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-x">
      <div class="card-x-head"><h3><?= $edit ? te('Kemas Kini Kategori') : te('Tambah Kategori') ?></h3></div>
      <form method="post" action="<?= url('admin/categories') ?>" novalidate data-validate>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
        <div class="mb-3">
          <label class="form-label" for="name"><?= te('Nama kategori') ?> <span class="text-danger">*</span></label>
          <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e($data['name']) ?>" required minlength="2" maxlength="100">
          <div class="invalid-feedback"><?= e($errors['name'] ?? t('Wajib diisi (2–100 aksara).')) ?></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="description"><?= te('Keterangan') ?></label>
          <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="3" maxlength="255"><?= e($data['description']) ?></textarea>
          <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
        </div>
        <button class="btn btn-navy"><i class="fa-solid fa-floppy-disk me-1"></i><?= te('Simpan') ?></button>
        <?php if ($edit): ?><a class="btn btn-light" href="<?= url('admin/categories') ?>"><?= te('Batal') ?></a><?php endif; ?>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-x">
      <div class="table-responsive">
        <table class="table tbl align-middle">
          <thead><tr><th><?= te('Kategori') ?></th><th><?= te('Keterangan') ?></th><th><?= te('Bil. Polisi') ?></th><th class="text-end"><?= te('Tindakan') ?></th></tr></thead>
          <tbody>
          <?php foreach ($list as $c): ?>
            <tr>
              <td class="fw-semibold text-navy"><?= e($c['name']) ?></td><td class="small text-muted"><?= e($c['description'] ?? '') ?></td>
              <td><a href="<?= e(url('admin/policies', ['cat' => $c['id']])) ?>"><?= (int) $c['n'] ?></a></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-light" href="<?= e(url('admin/categories', ['edit' => $c['id']])) ?>" title="<?= te('Edit') ?>"><i class="fa-solid fa-pen"></i></a>
                <form class="d-inline" method="post" action="<?= url('admin/category/delete') ?>" data-confirm="<?= te('Padam kategori {name}?', ['name' => $c['name']]) ?>">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <button class="btn btn-sm btn-light text-danger" <?= $c['n'] ? 'disabled title="' . te('Masih digunakan') . '"' : '' ?>><i class="fa-solid fa-trash"></i></button>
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
