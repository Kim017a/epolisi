<a class="btn-back mb-3" href="<?= url('admin/byod') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Senarai borang BYOD') ?></a>

<div class="card-x mb-4 ps-head">
  <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center">
    <div class="d-flex align-items-center gap-3">
      <span class="bd-av bd-av-lg"><?= e(mb_substr($f['name'], 0, 1)) ?></span>
      <div>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-1"><code><?= e($f['staff_no']) ?></code><?= badge('intern') ?><?= badge($f['status'] === 'submitted' ? 'byod_submitted' : 'pending') ?></div>
        <h2 class="h5 text-navy mb-0"><?= e($f['name']) ?></h2>
        <small class="text-muted"><?= e($f['dept'] ?? '—') ?> · <?= e($f['email']) ?></small>
      </div>
    </div>
    <?php if ($f['status'] === 'pending'): ?>
      <div class="ps-actions">
        <form method="post" action="<?= url('admin/byod/cancel') ?>" data-confirm="<?= te('Batalkan borang BYOD untuk {name}? Intern tidak lagi perlu mengisinya.', ['name' => $f['name']]) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
          <button class="btn btn-outline-danger"><i class="fa-solid fa-ban me-1"></i><?= te('Batal Borang') ?></button>
        </form>
      </div>
    <?php endif; ?>
  </div>
  <div class="meta-grid mt-3">
    <div><small><?= te('Dihantar oleh') ?></small><b><?= e($f['sender'] ?? '—') ?></b></div>
    <div><small><?= te('Tarikh dihantar') ?></small><b><?= fdate($f['sent_at'], 'd/m/Y H:i') ?></b></div>
    <div><small><?= te('Tarikh akhir') ?></small><b><?= $f['due_date'] ? fdate($f['due_date']) : te('Tiada') ?></b></div>
    <div><small><?= te('Diisi & dimuat naik') ?></small><b><?= $f['submitted_at'] ? fdate($f['submitted_at'], 'd/m/Y H:i') : '—' ?></b></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <?php if ($f['status'] === 'submitted'): ?>
      <?php include __DIR__ . '/_file.php'; ?>
    <?php else: ?>
      <div class="card-x"><div class="empty"><i class="fa-solid fa-hourglass-half text-warning"></i><p><?= te('Intern belum memuat naik borang yang telah diisi. Anda akan menerima notifikasi sebaik sahaja borang dihantar.') ?></p></div></div>
    <?php endif; ?>
  </div>
  <div class="col-xl-4">
    <div class="card-x">
      <div class="card-x-head"><h3><i class="fa-solid fa-file-arrow-down me-2 text-muted"></i><?= te('Borang Asal') ?></h3></div>
      <a class="bd-tpl" href="<?= e(url('byod/file', ['id' => $f['id'], 'k' => 'template'])) ?>" target="_blank" rel="noopener">
        <i class="fa-solid fa-file-pdf"></i><span class="min-w-0"><b><?= e($f['template_name']) ?></b><small><?= te('Borang yang dihantar kepada intern') ?></small></span>
      </a>
      <?php if ($f['note']): ?><div class="bd-note mt-3"><small><?= te('Arahan kepada intern') ?></small><p class="mb-0"><?= nl2br(e($f['note'])) ?></p></div><?php endif; ?>
    </div>
  </div>
</div>
