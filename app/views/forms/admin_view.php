<?php
$cur = $f['status'] === 'submitted' ? count($approvals) : -1;
$curLabel = $steps[$cur] ?? null;
$isLast = $curLabel !== null && $cur === count($steps) - 1;
$me = current_user();
?>
<a class="btn-back mb-3" href="<?= url('admin/forms') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Senarai borang') ?></a>

<div class="card-x mb-4 ps-head">
  <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center">
    <div class="d-flex align-items-center gap-3">
      <span class="bd-av bd-av-lg"><?= e(mb_substr($f['name'], 0, 1)) ?></span>
      <div>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-1"><code><?= e($f['staff_no']) ?></code><?= badge($f['user_role']) ?><?= forms_badge($f['status']) ?></div>
        <h2 class="h5 text-navy mb-0"><?= e($f['name']) ?></h2>
        <small class="text-muted"><?= e(($f['user_role'] === 'vendor' ? $f['company'] : $f['dept']) ?: '—') ?> · <?= e($f['email']) ?></small>
      </div>
    </div>
    <div class="ps-actions">
      <?php if ($f['status'] !== 'pending' && $f['full_name']): ?>
        <a class="btn btn-navy" href="<?= e(url('forms/print', ['id' => $f['id']])) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-print me-1"></i><?= te('Cetak / Simpan PDF') ?></a>
      <?php elseif ($f['status'] === 'pending'): ?>
        <form method="post" action="<?= url('admin/forms/cancel') ?>" data-confirm="<?= te('Batalkan borang ini untuk {name}? Penerima tidak lagi perlu mengisinya.', ['name' => $f['name']]) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
          <button class="btn btn-outline-danger"><i class="fa-solid fa-ban me-1"></i><?= te('Batal Borang') ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <div class="meta-grid mt-3">
    <div><small><?= te('Borang') ?></small><b><?= tce($f['tpl_name']) ?></b></div>
    <div><small><?= te('No. rujukan') ?></small><b><?= e(forms_ref($f)) ?></b></div>
    <div><small><?= te('Dihantar oleh') ?></small><b><?= e($f['sender'] ?? '—') ?> · <?= fdate($f['sent_at']) ?></b></div>
    <div><small><?= te('Diisi & dihantar') ?></small><b><?= $f['submitted_at'] ? fdate($f['submitted_at'], 'd/m/Y H:i') : '—' ?></b></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <?php if ($f['status'] !== 'pending'): ?>
      <?php if ($f['full_name']) include __DIR__ . '/_data.php'; ?>
      <?php if ($f['file_path']): ?><div class="<?= $f['full_name'] ? 'mt-4' : '' ?>"><?php include __DIR__ . '/_file.php'; ?></div><?php endif; ?>
    <?php else: ?>
      <div class="card-x"><div class="empty"><i class="fa-solid fa-hourglass-half text-warning"></i><p><?= te('Penerima belum mengisi borang ini. Anda akan menerima notifikasi sebaik sahaja borang dihantar.') ?><?= $f['due_date'] ? '<br>' . te('Tarikh akhir {date}', ['date' => fdate($f['due_date'])]) : '' ?></p></div></div>
    <?php endif; ?>
  </div>
  <div class="col-xl-4">
    <?php if ($curLabel !== null): ?>
    <div class="card-x fm-decide mb-4">
      <div class="card-x-head"><h3><i class="fa-solid fa-stamp me-2 text-muted"></i><?= te('Keputusan') ?></h3><span class="small text-muted"><?= te('Peringkat {a}/{b}', ['a' => $cur + 1, 'b' => count($steps)]) ?></span></div>
      <p class="fm-decide-step"><?= tce($curLabel) ?></p>
      <form method="post" action="<?= url('admin/forms/decide') ?>" data-fm-decide>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $f['id'] ?>"><input type="hidden" name="step" value="<?= $cur ?>">
        <div class="fm-choice mb-3">
          <label class="fm-c-ok"><input type="radio" name="decision" value="approve" required><span><i class="fa-solid fa-circle-check"></i><?= $isLast ? te('Lulus') : te('Sokong') ?></span></label>
          <label class="fm-c-no"><input type="radio" name="decision" value="reject"><span><i class="fa-solid fa-circle-xmark"></i><?= te('Tolak') ?></span></label>
        </div>
        <label class="form-label" for="officer_name"><?= te('Nama pegawai') ?></label>
        <input class="form-control mb-1" id="officer_name" name="officer_name" maxlength="150" value="<?= e(mb_strtoupper($me['name'])) ?>" data-case="upper">
        <small class="text-muted d-block mb-3"><?= te('Tukar jika anda merekod keputusan bagi pihak pegawai lain (cth. Datuk Bandar).') ?></small>
        <label class="form-label" for="remarks"><?= te('Catatan') ?> <small class="text-muted fw-normal" data-fm-remark-hint><?= te('(wajib jika ditolak)') ?></small></label>
        <textarea class="form-control mb-3" id="remarks" name="remarks" rows="3" maxlength="1000"></textarea>
        <button class="btn btn-navy w-100" data-loading><i class="fa-solid fa-check-double me-1"></i><?= te('Rekod Keputusan') ?></button>
      </form>
    </div>
    <?php endif; ?>
    <div class="card-x">
      <div class="card-x-head"><h3><i class="fa-solid fa-list-ol me-2 text-muted"></i><?= te('Aliran Kelulusan') ?></h3></div>
      <?php if ($steps): include __DIR__ . '/_steps.php'; else: ?><p class="text-muted small mb-0"><?= te('Borang ini tiada peringkat kelulusan.') ?></p><?php endif; ?>
      <?php if ($f['note']): ?><div class="bd-note mt-3"><small><?= te('Arahan kepada penerima') ?></small><p class="mb-0"><?= nl2br(e($f['note'])) ?></p></div><?php endif; ?>
    </div>
  </div>
</div>
