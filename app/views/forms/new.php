<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$roleLbl = ['staff' => t('Staf'), 'intern' => t('Intern'), 'vendor' => t('Vendor / Pembekal')];
?>
<a class="btn-back mb-3" href="<?= url('admin/forms') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Senarai borang') ?></a>

<?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-1"></i><?= te('Sila betulkan {n} ralat pada borang di bawah.', ['n' => count($errors)]) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('admin/forms/new')) ?>" novalidate data-fnew
      data-req="<?= te('Wajib') ?>" data-opt="<?= te('Pilihan') ?>" data-noname="<?= te('Nama borang baharu') ?>" data-norole="<?= te('Tiada penerima dipilih') ?>">
  <?= csrf_field() ?>
  <div class="fnw">
    <div class="fnw-main">

      <section class="card-x fnw-sec">
        <div class="fnw-head"><span class="fnw-step">1</span><div><h3><?= te('Maklumat borang') ?></h3><small><?= te('Nama dan kod rujukan dipaparkan dalam senarai borang, notifikasi dan nombor rujukan.') ?></small></div></div>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="name"><?= te('Nama borang') ?> <span class="text-danger">*</span></label>
            <input class="form-control<?= $inv('name') ?>" id="name" name="name" value="<?= e($data['name']) ?>" maxlength="120" required placeholder="<?= te('cth: Permohonan Akses Sistem') ?>" data-fnew-name>
            <?= $err('name') ?>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="ref"><?= te('Kod rujukan') ?> <span class="text-danger">*</span></label>
            <input class="form-control text-uppercase<?= $inv('ref') ?>" id="ref" name="ref" value="<?= e($data['ref']) ?>" maxlength="10" required placeholder="<?= te('cth: PAS') ?>" autocomplete="off" data-fnew-ref>
            <small class="text-muted"><?= te('No. rujukan borang:') ?> <b class="fnw-refx"><span data-fnew-refx><?= e($data['ref'] ?: 'PAS') ?></span>-00001</b></small>
            <?= $err('ref') ?>
          </div>
        </div>

        <label class="form-label mt-3"><?= te('Ikon') ?></label>
        <div class="fnw-icons" role="radiogroup" aria-label="<?= te('Ikon') ?>">
          <?php foreach (FORM_ICONS as $ic): ?>
            <label class="fnw-icon" title="<?= e($ic) ?>"><input type="radio" name="icon" value="<?= e($ic) ?>" <?= $data['icon'] === $ic ? 'checked' : '' ?> data-fnew-icon><i class="fa-solid <?= e($ic) ?>"></i></label>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="card-x fnw-sec">
        <div class="fnw-head"><span class="fnw-step">2</span><div><h3><?= te('Siapa boleh menerima borang ini') ?></h3><small><?= te('Hanya peranan yang ditanda akan dipaparkan semasa menghantar borang.') ?></small></div></div>
        <div class="fm-roles<?= $inv('roles') ?>">
          <?php foreach ($roleLbl as $rk => $rl): ?>
            <label class="fm-role"><input class="form-check-input" type="checkbox" name="roles[]" value="<?= $rk ?>" <?= in_array($rk, $data['roles'], true) ? 'checked' : '' ?> data-fnew-role="<?= e($rl) ?>"><?= badge($rk) ?><span><?= e($rl) ?></span></label>
          <?php endforeach; ?>
        </div>
        <?= $err('roles') ?>
        <label class="form-check form-switch mt-3 mb-0"><input class="form-check-input" type="checkbox" role="switch" name="mandatory" value="1" <?= $data['mandatory'] ? 'checked' : '' ?> data-fnew-req>
          <span class="form-check-label"><b><?= te('Borang wajib') ?></b> <small class="text-muted"><?= te('Ditanda "Wajib" dan bilangan penerima yang belum menerima borang dipaparkan.') ?></small></span></label>
      </section>

      <section class="card-x fnw-sec">
        <div class="fnw-head"><span class="fnw-step">3</span><div><h3><?= te('Mula daripada') ?></h3><small><?= te('Soalan, akuan, undang-undang dan peringkat kelulusan boleh diubah selepas borang dicipta.') ?></small></div></div>
        <div class="fnw-starts">
          <label class="fnw-start">
            <input type="radio" name="copy" value="" <?= $data['copy'] === '' ? 'checked' : '' ?>>
            <span class="fnw-start-ic"><i class="fa-solid fa-file-circle-plus"></i></span>
            <span class="fnw-start-t"><b><?= te('Borang kosong') ?></b><small><?= te('Bermula dengan 3 soalan asas: nama, no. kad pengenalan dan no. telefon.') ?></small></span>
          </label>
          <?php foreach ($tpls as $tk => $tt): ?>
            <label class="fnw-start">
              <input type="radio" name="copy" value="<?= e($tk) ?>" <?= $data['copy'] === $tk ? 'checked' : '' ?>>
              <span class="fnw-start-ic"><i class="fa-solid <?= e($tt['icon']) ?>"></i></span>
              <span class="fnw-start-t"><b><?= te('Salin: {form}', ['form' => tc($tt['name'])]) ?></b><small><?= te('{n} soalan · {s} peringkat kelulusan', ['n' => count(forms_fields($tt['fields'])), 's' => count($tt['steps_list'])]) ?></small></span>
            </label>
          <?php endforeach; ?>
        </div>
      </section>
    </div>

    <aside class="fnw-side">
      <div class="fnw-label"><?= te('Pratonton kad borang') ?></div>
      <div class="card-x fm-tpl fm-c0 fnw-prev">
        <div class="fm-tpl-top">
          <span class="fm-tpl-ic"><i class="fa-solid <?= e($data['icon']) ?>" data-fnew-pic></i></span>
          <div class="fm-tpl-tt">
            <div class="fm-tpl-tags">
              <span class="fm-tpl-flag<?= $data['mandatory'] ? ' req' : '' ?>" data-fnew-pflag><?= $data['mandatory'] ? te('Wajib') : te('Pilihan') ?></span>
              <span class="fm-tpl-ref" data-fnew-pref><?= e($data['ref'] ?: 'PAS') ?></span>
            </div>
            <span class="fm-tpl-name" data-fnew-pname><?= e($data['name'] ?: t('Nama borang baharu')) ?></span>
            <div class="fm-tpl-who"><i class="fa-solid fa-users"></i><span data-fnew-proles><?= e(implode(', ', array_map(fn($r) => $roleLbl[$r], $data['roles']))) ?></span></div>
          </div>
        </div>
        <div class="fm-tpl-nums">
          <span class="fm-num"><b>0</b><small><i class="fa-solid fa-hourglass-half"></i><?= te('Belum diisi') ?></small></span>
          <span class="fm-num"><b>0</b><small><i class="fa-solid fa-stamp"></i><?= te('Menunggu') ?></small></span>
          <span class="fm-num"><b>0</b><small><i class="fa-solid fa-circle-check"></i><?= te('Diluluskan') ?></small></span>
        </div>
        <div class="fm-tpl-foot"><small class="fm-tpl-note"><i class="fa-solid fa-circle-info"></i><?= te('Selepas dicipta, anda akan terus ke halaman Edit Borang.') ?></small></div>
      </div>
      <button class="fbx-save" data-loading="<?= te('Mencipta…') ?>"><i class="fa-solid fa-circle-plus"></i><?= te('Cipta Borang') ?></button>
      <a class="fnw-cancel" href="<?= url('admin/forms') ?>"><?= te('Batal') ?></a>
    </aside>
  </div>
</form>
