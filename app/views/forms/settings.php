<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$fieldErr = isset($errors['fields']) || (bool) array_filter(array_keys($errors), fn($k) => str_starts_with($k, 'fields.'));
$tab = $fieldErr ? 'fields' : (isset($errors['title']) || isset($errors['name']) ? 'info' : (isset($errors['roles']) || isset($errors['steps']) ? 'flow' : 'fields'));
$typeMeta = array_map(fn($t) => ['label' => t($t[0]), 'icon' => $t[1]], FORM_FIELD_TYPES);
$roleLbl = ['staff' => t('Staf'), 'intern' => t('Intern'), 'vendor' => t('Vendor / Pembekal')];
?>
<a class="btn-back mb-3" href="<?= url('admin/forms') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Senarai borang') ?></a>

<?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-1"></i><?= te('Sila betulkan {n} ralat pada borang di bawah.', ['n' => count($errors)]) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('admin/forms/settings', ['t' => $code])) ?>" novalidate data-fb-form>
  <?= csrf_field() ?>
  <div class="fbx">
    <aside class="fbx-side">
      <div class="fbx-nav">
        <div class="fbx-id">
          <span class="fbx-id-ic"><i class="fa-solid <?= e($cur['icon']) ?>"></i></span>
          <div class="min-w-0">
            <div class="fbx-id-tags"><span class="fbx-flag<?= $cur['mandatory'] ? ' req' : '' ?>"><?= $cur['mandatory'] ? te('Wajib') : te('Pilihan') ?></span><span class="fbx-ref"><?= e($cur['ref_prefix']) ?></span></div>
            <b><?= tce($cur['name']) ?></b>
          </div>
        </div>

        <div class="fbx-label"><?= te('Tukar borang') ?></div>
        <div class="fbx-forms">
          <?php foreach ($tpls as $tk => $tt): $isOn = $tk === $code; ?>
            <a class="fbx-form<?= $isOn ? ' on' : '' ?>" href="<?= e(url('admin/forms/settings', ['t' => $tk])) ?>"<?= $isOn ? ' aria-current="page"' : '' ?>><i class="fa-solid <?= e($tt['icon']) ?>"></i><span><?= tce($tt['name']) ?></span><?php if ($isOn): ?><i class="fa-solid fa-check fbx-form-on"></i><?php endif; ?></a>
          <?php endforeach; ?>
          <a class="fbx-form fbx-form-add" href="<?= url('admin/forms/new') ?>"><i class="fa-solid fa-plus"></i><span><?= te('Tambah borang baharu') ?></span></a>
        </div>

        <div class="fbx-label"><?= te('Bahagian untuk diedit') ?></div>
        <div class="fbx-tabs" role="tablist">
          <?php foreach ([
              ['fields', 'fa-list-check', 'Soalan Borang', 'Tambah, susun & edit soalan'],
              ['info', 'fa-heading', 'Tajuk & Arahan', 'Nama, tajuk & arahan pengisi'],
              ['terms', 'fa-file-signature', 'Akuan & Undang-undang', 'Perkara yang perlu dipersetujui'],
              ['flow', 'fa-route', 'Penerima & Kelulusan', 'Peranan & peringkat kelulusan'],
          ] as [$tk, $ti, $tl, $td]): ?>
            <button type="button" class="fbx-tab<?= $tab === $tk ? ' on' : '' ?>" data-fb-tab="<?= $tk ?>">
              <span class="fbx-tab-ic"><i class="fa-solid <?= $ti ?>"></i></span>
              <span class="fbx-tab-t"><b><?= te($tl) ?></b><small><?= te($td) ?></small></span>
              <?php if ($tk === 'fields'): ?><em data-fb-count><?= count($fields) ?></em><?php endif; ?>
            </button>
          <?php endforeach; ?>
        </div>

        <button class="fbx-save" data-loading><i class="fa-solid fa-floppy-disk"></i><?= te('Simpan Perubahan') ?></button>
        <p class="fbx-upd"><i class="fa-regular fa-clock"></i><?= te('Kemas kini terakhir: {date} oleh {by}', ['date' => fdate($cur['updated_at'], 'd/m/Y H:i'), 'by' => $cur['updated_name'] ?? t('sistem')]) ?></p>
      </div>

      <div class="card-x fbx-more">
        <a class="fbx-more-a" href="<?= e(url('admin/forms/new', ['copy' => $code])) ?>"><i class="fa-regular fa-copy"></i><span><b><?= te('Salin borang ini') ?></b><small><?= te('Cipta borang baharu dengan soalan yang sama') ?></small></span></a>
        <?php if ($used): ?>
          <div class="fbx-more-a is-off" title="<?= te('Borang yang telah dihantar tidak boleh dipadam.') ?>"><i class="fa-solid fa-lock"></i><span><b><?= te('Padam borang ini') ?></b><small><?= te('Tidak boleh dipadam: telah dihantar kepada {n} penerima', ['n' => $used]) ?></small></span></div>
        <?php else: ?>
          <button class="fbx-more-a is-del" type="submit" form="fbxDel"><i class="fa-regular fa-trash-can"></i><span><b><?= te('Padam borang ini') ?></b><small><?= te('Belum pernah dihantar, boleh dipadam') ?></small></span></button>
        <?php endif; ?>
      </div>

      <details class="card-x fbx-tips">
        <summary><i class="fa-regular fa-lightbulb"></i><?= te('Panduan Ringkas') ?><i class="fa-solid fa-chevron-down fbx-tips-car"></i></summary>
        <ul class="fb-tips">
          <li><i class="fa-solid fa-hand-pointer"></i><span><?= te('Klik soalan untuk buka dan edit. Klik "Siap" untuk tutup.') ?></span></li>
          <li><i class="fa-solid fa-arrows-up-down"></i><span><?= te('Guna anak panah untuk menyusun semula soalan.') ?></span></li>
          <li><i class="fa-solid fa-layer-group"></i><span><?= te('Taip nama bahagian yang sama untuk kumpulkan soalan.') ?></span></li>
          <li><i class="fa-solid fa-shield-halved"></i><span><?= te('Borang yang telah dihantar tidak berubah. Perubahan hanya untuk borang yang diisi selepas ini.') ?></span></li>
        </ul>
      </details>
    </aside>

    <div class="fbx-main">

      <!-- 1. Soalan borang -->
      <section class="card-x fb-panel" data-fb-panel="fields" <?= $tab === 'fields' ? '' : 'hidden' ?> data-fb data-del-msg="<?= te('Buang soalan "{label}" daripada borang?') ?>" data-types="<?= e(json_encode($typeMeta, JSON_UNESCAPED_UNICODE)) ?>"
               data-req="<?= te('Wajib') ?>" data-opt="<?= te('Pilihan') ?>" data-untitled="<?= te('(soalan tanpa label)') ?>" data-nosec="<?= te('Tanpa bahagian') ?>">
        <div class="fb-panel-head">
          <div><h3><?= te('Soalan Borang') ?></h3><small><?= te('Klik pada soalan untuk mengedit. Soalan dengan nama bahagian yang sama dipaparkan bersama dalam borang.') ?></small></div>
          <button class="btn btn-navy btn-sm text-nowrap" type="button" data-fb-add><i class="fa-solid fa-plus me-1"></i><?= te('Tambah Soalan') ?></button>
        </div>
        <?php if (isset($errors['fields'])): ?><div class="alert alert-danger py-2 small mb-3"><?= e($errors['fields']) ?></div><?php endif; ?>
        <datalist id="fb-sections"><?php foreach (array_unique(array_column($fields, 'section')) as $sec): ?><option value="<?= e($sec) ?>"><?php endforeach; ?></datalist>

        <div class="fb-list" data-fb-list>
          <?php
          $renderRow = function ($i, array $fd, ?string $error, bool $open = false) {
              $n = fn($k) => 'fields[' . $i . '][' . $k . ']';
              [$tl, $ti] = FORM_FIELD_TYPES[$fd['type']];
              ob_start(); ?>
            <div class="fb-item<?= $error ? ' is-invalid' : '' ?><?= $open || $error ? ' open' : '' ?>" data-fb-row>
              <div class="fb-sum" data-fb-toggle>
                <span class="fb-ic"><i class="fa-solid <?= $ti ?>" data-fb-ic></i></span>
                <span class="fb-txt">
                  <b data-fb-title><?= $fd['label'] !== '' ? e($fd['label']) : te('(soalan tanpa label)') ?></b>
                  <small><span data-fb-tl><?= te($tl) ?></span><span class="fb-req<?= $fd['required'] ? ' on' : '' ?>" data-fb-rq><?= $fd['required'] ? te('Wajib') : te('Pilihan') ?></span></small>
                </span>
                <span class="fb-acts">
                  <button class="fb-ab" type="button" data-fb-up title="<?= te('Naik') ?>"><i class="fa-solid fa-chevron-up"></i></button>
                  <button class="fb-ab" type="button" data-fb-down title="<?= te('Turun') ?>"><i class="fa-solid fa-chevron-down"></i></button>
                  <button class="fb-ab fb-ab-del" type="button" data-fb-del title="<?= te('Buang soalan') ?>"><i class="fa-regular fa-trash-can"></i></button>
                  <span class="fb-caret"><i class="fa-solid fa-chevron-down"></i></span>
                </span>
              </div>
              <div class="fb-edit">
                <input type="hidden" name="<?= $n('key') ?>" value="<?= e($fd['key']) ?>">
                <div class="row g-3">
                  <div class="col-md-7">
                    <label class="form-label"><?= te('Soalan') ?></label>
                    <input class="form-control" name="<?= $n('label') ?>" value="<?= e($fd['label']) ?>" maxlength="100" placeholder="<?= te('cth: No. telefon') ?>" data-fb-label>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label"><?= te('Jenis jawapan') ?></label>
                    <select class="form-select" name="<?= $n('type') ?>" data-fb-type>
                      <?php foreach (FORM_FIELD_TYPES as $tk => [$tl2]): ?><option value="<?= $tk ?>" <?= $fd['type'] === $tk ? 'selected' : '' ?>><?= te($tl2) ?></option><?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-7 fb-opt">
                    <label class="form-label"><span data-fb-optl data-sel="<?= te('Senarai pilihan') ?>" data-tbl="<?= te('Lajur jadual') ?>"><?= $fd['type'] === 'table' ? te('Lajur jadual') : te('Senarai pilihan') ?></span> <small class="text-muted fw-normal"><?= te('(satu baris satu pilihan)') ?></small></label>
                    <textarea class="form-control" name="<?= $n('options') ?>" rows="3" placeholder="<?= te("cth:\nLaptop\nTablet") ?>"><?= e(implode("\n", $fd['options'])) ?></textarea>
                  </div>
                  <div class="col-md-7 fb-ph">
                    <label class="form-label"><?= te('Contoh jawapan') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
                    <input class="form-control" name="<?= $n('placeholder') ?>" value="<?= e($fd['placeholder']) ?>" maxlength="100" placeholder="<?= te('cth: 012-3456789') ?>">
                  </div>
                  <div class="col-md-5">
                    <label class="form-label"><?= te('Bahagian') ?></label>
                    <input class="form-control" name="<?= $n('section') ?>" value="<?= e($fd['section']) ?>" maxlength="60" list="fb-sections" placeholder="<?= te('cth: Maklumat Pelajar') ?>" data-fb-sec>
                  </div>
                </div>
                <div class="fb-switches">
                  <label class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" name="<?= $n('required') ?>" value="1" <?= $fd['required'] ? 'checked' : '' ?> data-fb-reqbox><span class="form-check-label"><?= te('Wajib diisi') ?></span></label>
                  <label class="form-check form-switch m-0 fb-upper"><input class="form-check-input" type="checkbox" role="switch" name="<?= $n('upper') ?>" value="1" <?= $fd['upper'] ? 'checked' : '' ?>><span class="form-check-label"><?= te('Huruf besar automatik') ?></span></label>
                  <button class="btn btn-sm btn-light ms-auto" type="button" data-fb-toggle><i class="fa-solid fa-check me-1"></i><?= te('Siap') ?></button>
                </div>
                <?php if ($error): ?><div class="invalid-feedback d-block mt-2"><?= e($error) ?></div><?php endif; ?>
              </div>
            </div>
          <?php return ob_get_clean(); };
          foreach (array_values($fields) as $i => $fd) echo $renderRow($i, $fd, $errors["fields.$i"] ?? null);
          ?>
        </div>
        <template data-fb-tpl><?= $renderRow('__i__', ['key' => '', 'label' => '', 'type' => 'text', 'section' => $fields ? end($fields)['section'] : 'Maklumat', 'placeholder' => '', 'options' => [], 'required' => true, 'upper' => false], null, true) ?></template>
        <button class="fb-addbig" type="button" data-fb-add><i class="fa-solid fa-plus"></i><?= te('Tambah Soalan') ?></button>
      </section>

      <!-- 2. Tajuk & arahan -->
      <section class="card-x fb-panel" data-fb-panel="info" <?= $tab === 'info' ? '' : 'hidden' ?>>
        <div class="fb-panel-head"><div><h3><?= te('Tajuk & Arahan') ?></h3><small><?= te('Dipaparkan di bahagian atas borang') ?></small></div></div>
        <label class="form-label" for="name"><?= te('Nama ringkas borang') ?> <span class="text-danger">*</span></label>
        <input class="form-control<?= $inv('name') ?>" id="name" name="name" value="<?= e($data['name']) ?>" maxlength="120" required>
        <small class="text-muted"><?= te('Dipaparkan dalam senarai borang dan notifikasi.') ?></small>
        <?= $err('name') ?>
        <div class="mt-3"></div>
        <label class="form-label" for="title"><?= te('Tajuk borang') ?> <span class="text-danger">*</span></label>
        <input class="form-control<?= $inv('title') ?>" id="title" name="title" value="<?= e($data['title']) ?>" maxlength="200" required>
        <?= $err('title') ?>
        <label class="form-label mt-3" for="intro"><?= te('Arahan kepada pengisi borang') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
        <textarea class="form-control" id="intro" name="intro" rows="4" maxlength="2000"><?= e($data['intro']) ?></textarea>
      </section>

      <!-- 3. Akuan & undang-undang -->
      <section class="card-x fb-panel" data-fb-panel="terms" <?= $tab === 'terms' ? '' : 'hidden' ?>>
        <div class="fb-panel-head"><div><h3><?= te('Akuan / Persetujuan') ?></h3><small><?= te('Satu baris = satu perkara. Pengisi wajib tanda setuju sebelum menghantar. Biarkan kosong jika tiada.') ?></small></div></div>
        <label class="form-label" for="consent_title"><?= te('Tajuk bahagian') ?></label>
        <input class="form-control mb-2" id="consent_title" name="consent_title" value="<?= e($data['consent_title']) ?>" maxlength="100">
        <textarea class="form-control bd-lines" name="consent" rows="7" maxlength="5000"><?= e($data['consent']) ?></textarea>
        <div class="fb-panel-head mt-4"><div><h3><?= te('Undang-undang & Peraturan') ?></h3><small><?= te('Satu baris = satu perkara. Pengisi wajib tanda faham dan patuh sebelum menghantar. Biarkan kosong jika tiada.') ?></small></div></div>
        <label class="form-label" for="law_title"><?= te('Tajuk bahagian') ?></label>
        <input class="form-control mb-2" id="law_title" name="law_title" value="<?= e($data['law_title']) ?>" maxlength="100">
        <textarea class="form-control bd-lines" name="law" rows="6" maxlength="5000"><?= e($data['law']) ?></textarea>
      </section>

      <!-- 4. Penerima & kelulusan -->
      <section class="card-x fb-panel" data-fb-panel="flow" <?= $tab === 'flow' ? '' : 'hidden' ?>>
        <div class="fb-panel-head"><div><h3><?= te('Siapa boleh menerima borang ini') ?></h3><small><?= te('Hanya peranan yang ditanda akan dipaparkan semasa menghantar borang.') ?></small></div></div>
        <div class="fm-roles<?= $inv('roles') ?>">
          <?php foreach ($roleLbl as $rk => $rl): ?>
            <label class="fm-role"><input class="form-check-input" type="checkbox" name="roles[]" value="<?= $rk ?>" <?= in_array($rk, $data['roles'], true) ? 'checked' : '' ?>><?= badge($rk) ?><span><?= e($rl) ?></span></label>
          <?php endforeach; ?>
        </div>
        <?= $err('roles') ?>
        <label class="form-check form-switch mt-3 mb-0"><input class="form-check-input" type="checkbox" role="switch" name="mandatory" value="1" <?= $data['mandatory'] ? 'checked' : '' ?>>
          <span class="form-check-label"><b><?= te('Borang wajib') ?></b> <small class="text-muted"><?= te('Ditanda "Wajib" dan bilangan penerima yang belum menerima borang dipaparkan.') ?></small></span></label>

        <div class="fb-panel-head mt-4"><div><h3><?= te('Peringkat kelulusan') ?></h3><small><?= te('Satu baris = satu peringkat, mengikut susunan. Peringkat terakhir ialah kelulusan muktamad. Biarkan kosong jika tiada kelulusan.') ?></small></div></div>
        <textarea class="form-control bd-lines<?= $inv('steps') ?>" name="steps" rows="4" maxlength="1000" placeholder="<?= te("cth:\nDisokong oleh\nDiluluskan oleh") ?>"><?= e($data['steps']) ?></textarea>
        <?= $err('steps') ?>
        <small class="text-muted d-block mt-2"><i class="fa-solid fa-circle-info me-1"></i><?= te('Keputusan setiap peringkat direkod oleh pentadbir yang mempunyai akses Pengurusan Borang.') ?></small>
      </section>
    </div>
  </div>
</form>
<?php if (!$used): ?>
<form id="fbxDel" method="post" action="<?= e(url('admin/forms/tdelete')) ?>" data-confirm="<?= te('Padam borang "{form}"? Tindakan ini tidak boleh dibatalkan.', ['form' => tc($cur['name'])]) ?>" hidden>
  <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($code) ?>">
</form>
<?php endif; ?>
