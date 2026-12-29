<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$overdue = $f['status'] === 'pending' && $f['due_date'] && $f['due_date'] < date('Y-m-d');
$done = [
    'submitted' => ['fa-hourglass-half', 'fm-done-wait', 'Borang telah dihantar dan sedang menunggu kelulusan'],
    'approved'  => ['fa-circle-check', '', 'Borang anda telah diluluskan'],
    'rejected'  => ['fa-circle-xmark', 'fm-done-rej', 'Borang anda telah ditolak'],
][$f['status']] ?? null;
?>
<a class="btn-back mb-3" href="<?= url('forms/my') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Borang saya') ?></a>

<?php if ($done): ?>
  <div class="card-x mb-4 bd-done <?= $done[1] ?>">
    <span class="bd-done-ic"><i class="fa-solid <?= $done[0] ?>"></i></span>
    <div class="flex-grow-1"><b><?= te($done[2]) ?></b><small><?= te('Dihantar pada {date}. Borang ini tidak boleh diubah lagi.', ['date' => fdate($f['submitted_at'], 'd/m/Y H:i')]) ?></small></div>
    <?php if ($f['full_name']): ?><a class="btn btn-light" href="<?= e(url('forms/print', ['id' => $f['id']])) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-print me-1"></i><?= te('Cetak salinan') ?></a><?php endif; ?>
  </div>
  <div class="row g-4">
    <div class="col-xl-8">
      <?php if ($f['full_name']) include __DIR__ . '/_data.php'; ?>
      <?php if ($f['file_path']): ?><div class="<?= $f['full_name'] ? 'mt-4' : '' ?>"><?php include __DIR__ . '/_file.php'; ?></div><?php endif; ?>
    </div>
    <div class="col-xl-4">
      <div class="card-x">
        <div class="card-x-head"><h3><i class="fa-solid fa-list-ol me-2 text-muted"></i><?= te('Status Kelulusan') ?></h3></div>
        <?php include __DIR__ . '/_steps.php'; ?>
      </div>
    </div>
  </div>
<?php else: ?>

<?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-1"></i><?= te('Sila betulkan {n} ralat pada borang di bawah.', ['n' => count($errors)]) ?></div><?php endif; ?>

<div class="card-x mb-4 bd-formhead">
  <span class="bd-formhead-ic"><i class="fa-solid <?= e($tpl['icon']) ?>"></i></span>
  <div class="flex-grow-1 min-w-0">
    <h2><?= tce($tpl['title']) ?></h2>
    <?php if (trim((string) $tpl['intro']) !== ''): ?><p><?= nl2br(tce($tpl['intro'])) ?></p><?php endif; ?>
  </div>
</div>

<form method="post" action="<?= e(url('forms/fill', ['id' => $f['id']])) ?>" novalidate
      data-confirm="<?= te('Hantar borang ini untuk semakan dan kelulusan? Borang tidak boleh diubah selepas dihantar.') ?>" data-confirm-tone="success">
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-xl-8">

      <?php $no = 0; foreach (forms_sections($fields) as $secName => $secFields): $no++; ?>
      <section class="card-x pf-card<?= $no > 1 ? ' mt-4' : '' ?>">
        <div class="pf-step"><span class="pf-step-no"><?= $no ?></span><div class="flex-grow-1"><h3><?= tce($secName) ?></h3></div><i class="fa-solid fa-pen-to-square pf-step-ic"></i></div>
        <div class="row g-3">
          <?php foreach ($secFields as $fd): $k = $fd['key']; $id = 'a_' . $k; $nm = 'a[' . $k . ']'; $v = $ans[$k] ?? ''; $req = $fd['required'];
            $wide = in_array($fd['type'], ['textarea', 'tick', 'table'], true) || $k === 'full_name'; ?>
            <div class="<?= $wide ? 'col-12' : 'col-md-6' ?>">
              <?php if ($fd['type'] === 'tick'): ?>
                <label class="bd-agree bd-agree-sm<?= $inv($k) ?>">
                  <input class="form-check-input" type="checkbox" name="<?= e($nm) ?>" value="1" <?= $v === '1' ? 'checked' : '' ?> <?= $req ? 'required' : '' ?>>
                  <span><?= tce($fd['label']) ?><?= $req ? ' <span class="text-danger">*</span>' : '' ?></span>
                </label>
              <?php elseif ($fd['type'] === 'table'):
                $tRows = is_array($v) && $v ? $v : [array_fill(0, count($fd['options']), '')];
                $cell = function ($ri, $c, $val) use ($nm, $fd) { return '<textarea class="form-control form-control-sm" rows="2" maxlength="500" name="' . e($nm) . '[' . $ri . '][' . $c . ']" aria-label="' . e($fd['options'][$c]) . '">' . e($val) . '</textarea>'; }; ?>
                <label class="form-label"><?= tce($fd['label']) ?> <?= $req ? '<span class="text-danger">*</span>' : '<small class="text-muted fw-normal">' . te('(pilihan)') . '</small>' ?></label>
                <div class="fm-tbl<?= $inv($k) ?>" data-fm-table data-max="<?= FORM_MAX_ROWS ?>">
                  <div class="table-responsive"><table class="table table-sm align-top mb-2">
                    <thead><tr><th class="fm-no">#</th><?php foreach ($fd['options'] as $col): ?><th><?= tce($col) ?></th><?php endforeach; ?><th class="fm-x"></th></tr></thead>
                    <tbody data-fm-rows>
                    <?php foreach (array_values($tRows) as $ri => $r): ?>
                      <tr><td class="fm-no" data-fm-no><?= $ri + 1 ?></td><?php foreach ($fd['options'] as $c => $col): ?><td><?= $cell($ri, $c, (string) ($r[$c] ?? '')) ?></td><?php endforeach; ?>
                        <td class="fm-x"><button class="fb-ab fb-ab-del" type="button" data-fm-del title="<?= te('Buang baris') ?>"><i class="fa-regular fa-trash-can"></i></button></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table></div>
                  <template data-fm-tpl><tr><td class="fm-no" data-fm-no></td><?php foreach ($fd['options'] as $c => $col): ?><td><?= $cell('__r__', $c, '') ?></td><?php endforeach; ?><td class="fm-x"><button class="fb-ab fb-ab-del" type="button" data-fm-del title="<?= te('Buang baris') ?>"><i class="fa-regular fa-trash-can"></i></button></td></tr></template>
                  <button class="btn btn-sm btn-outline-navy" type="button" data-fm-add><i class="fa-solid fa-plus me-1"></i><?= te('Tambah baris') ?></button>
                </div>
              <?php else: ?>
                <label class="form-label" for="<?= e($id) ?>"><?= tce($fd['label']) ?> <?= $req ? '<span class="text-danger">*</span>' : '<small class="text-muted fw-normal">' . te('(pilihan)') . '</small>' ?></label>
                <?php if ($fd['type'] === 'textarea'): ?>
                  <textarea class="form-control<?= $inv($k) ?>" id="<?= e($id) ?>" name="<?= e($nm) ?>" rows="3" maxlength="1000" placeholder="<?= tce($fd['placeholder']) ?>" <?= $req ? 'required' : '' ?>><?= e($v) ?></textarea>
                <?php elseif ($fd['type'] === 'select'): ?>
                  <select class="form-select<?= $inv($k) ?>" id="<?= e($id) ?>" name="<?= e($nm) ?>" <?= $req ? 'required' : '' ?>>
                    <option value=""><?= te('— Pilih —') ?></option>
                    <?php foreach ($fd['options'] as $o): ?><option value="<?= e($o) ?>" <?= $v === $o ? 'selected' : '' ?>><?= tce($o) ?></option><?php endforeach; ?>
                  </select>
                <?php else: ?>
                  <input class="form-control<?= $inv($k) ?>" id="<?= e($id) ?>" name="<?= e($nm) ?>" value="<?= e($v) ?>" placeholder="<?= tce($fd['placeholder']) ?>"
                    <?php if ($fd['type'] === 'date'): ?>type="date"<?php elseif ($fd['type'] === 'number'): ?>inputmode="decimal" maxlength="30"<?php elseif ($fd['type'] === 'ic'): ?>inputmode="numeric" maxlength="14" data-ic<?php else: ?>maxlength="150"<?php endif; ?>
                    <?= $fd['upper'] ? 'data-case="upper" autocapitalize="characters"' : '' ?> <?= $req ? 'required' : '' ?>>
                <?php endif; ?>
              <?php endif; ?>
              <?= $err($k) ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endforeach; ?>

      <?php if ($consent): $no++; ?>
      <section class="card-x pf-card mt-4">
        <div class="pf-step"><span class="pf-step-no"><?= $no ?></span><div class="flex-grow-1"><h3><?= tce($tpl['consent_title']) ?></h3><small><?= te('Baca setiap perkara sebelum menanda akuan') ?></small></div><i class="fa-solid fa-file-signature pf-step-ic"></i></div>
        <ol class="bd-terms"><?php foreach ($consent as $p): ?><li><?= tce($p) ?></li><?php endforeach; ?></ol>
        <label class="bd-agree<?= $inv('agree_consent') ?>">
          <input class="form-check-input" type="checkbox" name="agree_consent" value="1" <?= $agree['consent'] ? 'checked' : '' ?> required>
          <span><?= te('Saya telah membaca, memahami dan bersetuju dengan semua perkara di atas.') ?></span>
        </label>
        <?= $err('agree_consent') ?>
      </section>
      <?php endif; ?>

      <?php if ($law): $no++; ?>
      <section class="card-x pf-card mt-4">
        <div class="pf-step"><span class="pf-step-no"><?= $no ?></span><div class="flex-grow-1"><h3><?= tce($tpl['law_title']) ?></h3><small><?= te('Akta dan peraturan yang perlu dipatuhi') ?></small></div><i class="fa-solid fa-scale-balanced pf-step-ic"></i></div>
        <ol class="bd-terms bd-terms-law"><?php foreach ($law as $p): ?><li><?= tce($p) ?></li><?php endforeach; ?></ol>
        <label class="bd-agree<?= $inv('agree_law') ?>">
          <input class="form-check-input" type="checkbox" name="agree_law" value="1" <?= $agree['law'] ? 'checked' : '' ?> required>
          <span><?= te('Saya faham dan akan mematuhi undang-undang dan peraturan di atas. Saya sedar pelanggaran boleh menyebabkan tindakan diambil terhadap saya.') ?></span>
        </label>
        <?= $err('agree_law') ?>
      </section>
      <?php endif; ?>
    </div>

    <div class="col-xl-4">
      <div class="pf-side">
        <div class="card-x">
          <div class="card-x-head"><h3><i class="fa-solid fa-circle-info me-2 text-muted"></i><?= te('Maklumat Borang') ?></h3></div>
          <dl class="uf-dl mb-3">
            <div><dt><?= te('No. rujukan') ?></dt><dd><code><?= e(forms_ref($f)) ?></code></dd></div>
            <div><dt><?= te('Daripada') ?></dt><dd><?= e($f['sender'] ?? '—') ?></dd></div>
            <div><dt><?= te('Diterima') ?></dt><dd><?= fdate($f['sent_at']) ?></dd></div>
            <div><dt><?= te('Tarikh akhir') ?></dt><dd class="<?= $overdue ? 'text-danger fw-semibold' : '' ?>"><?= $f['due_date'] ? fdate($f['due_date']) : te('Tiada') ?></dd></div>
          </dl>
          <?php if ($f['note']): ?><div class="bd-note mb-3"><small><i class="fa-solid fa-comment-dots me-1"></i><?= te('Arahan daripada pentadbir') ?></small><p class="mb-0"><?= nl2br(e($f['note'])) ?></p></div><?php endif; ?>
          <?php if ($steps): ?>
            <div class="fm-flow mb-3"><small><?= te('Selepas dihantar, borang akan melalui:') ?></small>
              <ol><?php foreach ($steps as $s): ?><li><?= tce($s) ?></li><?php endforeach; ?></ol></div>
          <?php endif; ?>
          <button class="btn btn-navy w-100" data-loading><i class="fa-solid fa-paper-plane me-1"></i><?= te('Hantar Borang') ?></button>
        </div>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>
