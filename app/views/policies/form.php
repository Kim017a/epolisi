<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$maxMb = round(config('upload_max_bytes') / 1048576);
?>
<a class="small d-inline-block mb-3" href="<?= $policy ? e(url('admin/policy/show', ['id' => $policy['id']])) : url('admin/policies') ?>"><i class="fa-solid fa-arrow-left me-1"></i><?= te('Kembali') ?></a>
<?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-1"></i><?= te('Sila betulkan {n} ralat pada borang di bawah.', ['n' => count($errors)]) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" action="<?= e(url('admin/policy/form', $policy ? ['id' => $policy['id']] : [])) ?>" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-xl-8">
      <div class="card-x">
        <div class="card-x-head"><h3><?= te('Maklumat Polisi') ?></h3></div>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="title"><?= te('Tajuk polisi') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('title') ?>" id="title" name="title" value="<?= e($data['title']) ?>" required minlength="3" maxlength="200">
            <?= $err('title') ?><div class="invalid-feedback"><?= te('Tajuk 3–200 aksara.') ?></div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="ref_no"><?= te('No. rujukan') ?> <span class="text-danger">*</span></label>
            <input class="form-control text-uppercase<?= $inv('ref_no') ?>" id="ref_no" name="ref_no" value="<?= e($data['ref_no']) ?>" required pattern="[A-Za-z0-9/._\-]{3,40}" placeholder="EP/ICT/2026/010">
            <?= $err('ref_no') ?><div class="invalid-feedback"><?= te('3–40 aksara: huruf, nombor, / . _ -') ?></div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="category_id"><?= te('Kategori') ?> <span class="text-danger">*</span></label>
            <select class="form-select<?= $inv('category_id') ?>" id="category_id" name="category_id" required><?= options($cats, $data['category_id'], 'id', 'name', t('— Pilih kategori —')) ?></select>
            <?= $err('category_id') ?><div class="invalid-feedback"><?= te('Sila pilih kategori.') ?></div>
            <small><a href="<?= url('admin/categories') ?>"><?= te('Urus kategori') ?></a></small>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="version"><?= te('Versi dokumen') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('version') ?>" id="version" name="version" value="<?= e($data['version']) ?>" required pattern="\d{1,3}(\.\d{1,3}){0,2}" placeholder="1.0">
            <?= $err('version') ?><div class="invalid-feedback"><?= te('Format: 1.0 atau 2.1.3') ?></div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="effective_date"><?= te('Tarikh berkuat kuasa') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('effective_date') ?>" type="date" id="effective_date" name="effective_date" value="<?= e($data['effective_date']) ?>" required>
            <?= $err('effective_date') ?><div class="invalid-feedback"><?= te('Wajib diisi.') ?></div>
          </div>
          <div class="col-12">
            <label class="form-label" for="description"><?= te('Ringkasan / tujuan polisi') ?></label>
            <textarea class="form-control<?= $inv('description') ?>" id="description" name="description" rows="3" maxlength="2000"><?= e($data['description']) ?></textarea>
            <?= $err('description') ?>
          </div>
        </div>
      </div>

      <div class="card-x mt-4">
        <div class="card-x-head"><h3><?= te('Dokumen PDF') ?></h3><?php if ($policy): ?><span class="small text-muted"><?= te('Fail semasa: {file} (v{v})', ['file' => $policy['file_name'], 'v' => $policy['version']]) ?></span><?php endif; ?></div>
        <?php if ($policy): ?>
          <div class="alert alert-info small"><i class="fa-solid fa-code-branch me-1"></i><?= t('<b>Versi baharu:</b> untuk menggantikan dokumen, naikkan nombor versi dan muat naik PDF baharu. Versi lama disimpan dalam sejarah dan <b>semua staf perlu membuat pengakuan semula</b> untuk versi baharu.') ?></div>
        <?php endif; ?>
        <label class="drop-zone<?= $inv('pdf') ?>" for="pdf" data-drop>
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <b data-drop-label><?= te('Seret fail PDF ke sini atau klik untuk pilih') ?></b>
          <small><?= te('Format PDF sahaja · maksimum {n} MB', ['n' => $maxMb]) ?></small>
          <input class="visually-hidden" type="file" id="pdf" name="pdf" accept="application/pdf,.pdf" data-max="<?= (int) config('upload_max_bytes') ?>" <?= $policy ? '' : 'required' ?>>
        </label>
        <?= $err('pdf') ?><div class="invalid-feedback" data-file-error></div>
        <div class="mt-3">
          <label class="form-label" for="change_note"><?= te('Catatan perubahan versi') ?></label>
          <input class="form-control<?= $inv('change_note') ?>" id="change_note" name="change_note" value="<?= e($data['change_note'] ?? '') ?>" maxlength="255" placeholder="<?= te('cth: Kemas kini klausa 4.3 berkaitan 2FA') ?>">
          <?= $err('change_note') ?>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card-x">
        <div class="card-x-head"><h3><?= te('Penerbitan') ?></h3></div>
        <label class="form-label"><?= te('Status') ?></label>
        <?php foreach (['draft' => ['Draf', 'Tidak dipaparkan kepada staf'], 'active' => ['Aktif', 'Diterbitkan & dihantar notifikasi kepada staf yang diagihkan'], 'archived' => ['Arkib', 'Disembunyikan daripada staf; rekod kekal']] as $k => [$l, $d]): ?>
          <label class="radio-card">
            <input class="form-check-input" type="radio" name="status" value="<?= $k ?>" <?= $data['status'] === $k ? 'checked' : '' ?>>
            <span><b><?= te($l) ?></b><small><?= te($d) ?></small></span>
          </label>
        <?php endforeach; ?>
        <?= $err('status') ?>
        <hr>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" role="switch" id="allow_download" name="allow_download" value="1" <?= (int) $data['allow_download'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="allow_download"><?= te('Benarkan staf muat turun PDF') ?></label>
        </div>
        <hr>
        <button class="btn btn-navy w-100 btn-lg" type="submit" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-2"></i><?= $policy ? te('Simpan Perubahan') : te('Simpan Polisi') ?></button>
        <a class="btn btn-light w-100 mt-2" href="<?= $policy ? e(url('admin/policy/show', ['id' => $policy['id']])) : url('admin/policies') ?>"><?= te('Batal') ?></a>
      </div>
    </div>
  </div>
</form>
