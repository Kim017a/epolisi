<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$maxMb = round(config('upload_max_bytes') / 1048576);
$back = $policy ? url('admin/policy/show', ['id' => $policy['id']]) : url('admin/policies');
$step = function (int $n, string $title, string $sub, string $icon) {
    return '<div class="pf-step"><span class="pf-step-no">' . $n . '</span><div class="flex-grow-1"><h3>' . te($title) . '</h3><small>' . te($sub) . '</small></div><i class="fa-solid ' . $icon . ' pf-step-ic"></i></div>';
};
?>
<a class="btn-back mb-3" href="<?= e($back) ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Kembali') ?></a>
<?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-1"></i><?= te('Sila betulkan {n} ralat pada borang di bawah.', ['n' => count($errors)]) ?></div><?php endif; ?>

<form class="pf" method="post" enctype="multipart/form-data" action="<?= e(url('admin/policy/form', $policy ? ['id' => $policy['id']] : [])) ?>" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-xl-8">

      <!-- 1. Maklumat polisi -->
      <section class="card-x pf-card" data-pf-sec="info">
        <?= $step(1, 'Maklumat Polisi', 'Tajuk, no. rujukan, kategori dan versi', 'fa-file-lines') ?>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label" for="title"><?= te('Tajuk polisi') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('title') ?>" id="title" name="title" value="<?= e($data['title']) ?>" required minlength="3" maxlength="200" placeholder="<?= te('cth: Polisi Keselamatan ICT') ?>">
            <?= $err('title') ?><div class="invalid-feedback"><?= te('Tajuk 3–200 aksara.') ?></div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="ref_no"><?= te('No. rujukan') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('ref_no') ?>" data-case="upper" id="ref_no" name="ref_no" value="<?= e($data['ref_no']) ?>" required pattern="[A-Za-z0-9/._\-]{3,40}" placeholder="EP/ICT/2026/010">
            <?= $err('ref_no') ?><div class="invalid-feedback"><?= te('3–40 aksara: huruf, nombor, / . _ -') ?></div>
          </div>
          <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-baseline">
              <label class="form-label" for="category_id"><?= te('Kategori') ?> <span class="text-danger">*</span></label>
              <a class="small" href="<?= url('admin/categories') ?>"><i class="fa-solid fa-gear me-1"></i><?= te('Urus kategori') ?></a>
            </div>
            <select class="form-select<?= $inv('category_id') ?>" id="category_id" name="category_id" required><?= options($cats, $data['category_id'], 'id', 'name', t('— Pilih kategori —')) ?></select>
            <?= $err('category_id') ?><div class="invalid-feedback"><?= te('Sila pilih kategori.') ?></div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="version"><?= te('Versi dokumen') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('version') ?>" id="version" name="version" value="<?= e($data['version']) ?>" required pattern="\d{1,3}(\.\d{1,3}){0,2}" placeholder="1.0">
            <?= $err('version') ?><div class="invalid-feedback"><?= te('Format: 1.0 atau 2.1.3') ?></div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="effective_date"><?= te('Tarikh berkuat kuasa') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('effective_date') ?>" type="date" id="effective_date" name="effective_date" value="<?= e($data['effective_date']) ?>" required>
            <?= $err('effective_date') ?><div class="invalid-feedback"><?= te('Wajib diisi.') ?></div>
          </div>
          <div class="col-12">
            <label class="form-label" for="description"><?= te('Ringkasan / tujuan polisi') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
            <textarea class="form-control<?= $inv('description') ?>" id="description" name="description" rows="3" maxlength="2000" placeholder="<?= te('Terangkan secara ringkas tujuan dan skop polisi ini') ?>"><?= e($data['description']) ?></textarea>
            <?= $err('description') ?>
          </div>
        </div>
      </section>

      <!-- 2. Dokumen PDF -->
      <section class="card-x pf-card mt-4" data-pf-sec="doc">
        <?= $step(2, 'Dokumen PDF', $policy ? 'Muat naik PDF baharu hanya jika versi berubah' : 'Muat naik dokumen rasmi polisi', 'fa-file-pdf') ?>
        <?php if ($policy): ?>
          <div class="pf-current"><i class="fa-solid fa-file-pdf"></i><span><b><?= e($policy['file_name']) ?></b><small><?= te('Fail semasa · versi {v}', ['v' => $policy['version']]) ?></small></span></div>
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
          <label class="form-label" for="change_note"><?= te('Catatan perubahan versi') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
          <input class="form-control<?= $inv('change_note') ?>" id="change_note" name="change_note" value="<?= e($data['change_note'] ?? '') ?>" maxlength="255" placeholder="<?= te('cth: Kemas kini klausa 4.3 berkaitan 2FA') ?>">
          <?= $err('change_note') ?>
        </div>
      </section>

      <!-- 3. Capaian jabatan -->
      <section class="card-x pf-card mt-4" data-pf-sec="access">
        <?= $step(3, 'Capaian Jabatan', 'Hanya staf jabatan terpilih boleh melihat polisi ini', 'fa-building-user') ?>
        <?php if (!$policy): ?>
          <div class="vis-opts mb-3">
            <label class="radio-card mb-0">
              <input class="form-check-input" type="radio" name="target" value="department" data-target-toggle <?= $vis['target'] !== 'all' ? 'checked' : '' ?>>
              <span><b><?= te('Jabatan terpilih') ?></b><small><?= te('Pilih satu atau lebih jabatan di bawah') ?></small></span>
            </label>
            <label class="radio-card mb-0">
              <input class="form-check-input" type="radio" name="target" value="all" data-target-toggle <?= $vis['target'] === 'all' ? 'checked' : '' ?>>
              <span><b><?= te('Semua jabatan') ?></b><small><?= te('Semua staf aktif boleh melihat (bukan intern)') ?></small></span>
            </label>
          </div>
          <?php $selected = $vis['departments']; $invalid = isset($errors['target']); include __DIR__ . '/_dept_cards.php'; ?>
          <?= $err('target') ?>
          <?php $internOn = $vis['interns']; include __DIR__ . '/_intern_card.php'; ?>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label" for="due_date"><?= te('Tarikh akhir pengakuan') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
              <input class="form-control<?= $inv('due_date') ?>" type="date" id="due_date" name="due_date" value="<?= e($vis['due_date']) ?>" min="<?= date('Y-m-d') ?>">
              <?= $err('due_date') ?>
            </div>
          </div>
        <?php else: ?>
          <?php if (!$assignments): ?>
            <div class="alert alert-warning small py-2 mb-2"><i class="fa-solid fa-circle-info me-1"></i><?= te('Polisi ini belum diagihkan kepada sesiapa.') ?></div>
          <?php else: ?>
            <div class="d-flex flex-wrap gap-2 mb-3">
              <?php foreach ($assignments as $a): ?>
                <?php if ($a['target_type'] === 'intern'): ?>
                  <span class="vis-chip vis-chip-intern"><i class="fa-solid fa-user-graduate me-1"></i><?= te('Pelajar Intern') ?></span>
                <?php else: ?>
                  <span class="vis-chip"><i class="fa-solid <?= $a['target_type'] === 'all' ? 'fa-users' : 'fa-building' ?> me-1"></i><?= $a['target_type'] === 'all' ? te('Semua jabatan') : e($a['dept_name'] ?? '—') ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <a class="btn btn-sm btn-light" href="<?= e(url('admin/policy/show', ['id' => $policy['id']])) ?>"><i class="fa-solid fa-share-nodes me-1"></i><?= te('Urus capaian jabatan') ?></a>
        <?php endif; ?>
      </section>
    </div>

    <!-- Panel kanan: penerbitan + semakan -->
    <div class="col-xl-4">
      <div class="pf-side">
        <div class="card-x">
          <div class="card-x-head"><h3><i class="fa-solid fa-paper-plane me-2 text-muted"></i><?= te('Penerbitan') ?></h3></div>
          <?php foreach (['draft' => ['Draf', 'Tidak dipaparkan kepada staf'], 'active' => ['Aktif', 'Diterbitkan & dihantar notifikasi kepada staf yang diagihkan'], 'archived' => ['Arkib', 'Disembunyikan daripada staf; rekod kekal']] as $k => [$l, $d]): ?>
            <label class="radio-card">
              <input class="form-check-input" type="radio" name="status" value="<?= $k ?>" <?= $data['status'] === $k ? 'checked' : '' ?>>
              <span><b><?= te($l) ?></b><small><?= te($d) ?></small></span>
            </label>
          <?php endforeach; ?>
          <?= $err('status') ?>
          <div class="pf-switch">
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" role="switch" id="allow_download" name="allow_download" value="1" <?= (int) $data['allow_download'] ? 'checked' : '' ?>>
              <label class="form-check-label" for="allow_download"><?= te('Benarkan staf muat turun PDF') ?></label>
            </div>
          </div>
        </div>

        <div class="card-x mt-3">
          <div class="card-x-head"><h3><i class="fa-solid fa-list-check me-2 text-muted"></i><?= te('Semakan') ?></h3></div>
          <ul class="pf-check">
            <li data-pf-check="info"><i class="fa-solid fa-circle-check"></i><?= te('Maklumat polisi') ?></li>
            <li data-pf-check="doc" <?= $policy ? 'class="ok"' : '' ?>><i class="fa-solid fa-circle-check"></i><?= te('Dokumen PDF') ?></li>
            <li data-pf-check="access" <?= $policy ? 'class="ok"' : '' ?>><i class="fa-solid fa-circle-check"></i><?= te('Capaian jabatan') ?></li>
          </ul>
          <button class="btn btn-navy w-100 btn-lg" type="submit" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-2"></i><?= $policy ? te('Simpan Perubahan') : te('Simpan Polisi') ?></button>
          <a class="btn btn-light w-100 mt-2" href="<?= e($back) ?>"><?= te('Batal') ?></a>
        </div>
      </div>
    </div>
  </div>
</form>
