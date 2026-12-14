<?php $fileUrl = url('file', ['id' => $p['id']]); ?>
<a class="btn-back mb-3" href="<?= url('staff/policies') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Kembali ke Polisi Saya') ?></a>

<div class="row g-4">
  <div class="col-xl-8">
    <div class="card-x">
      <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <div>
          <div class="small text-muted mb-1"><i class="fa-solid fa-hashtag me-1"></i><?= e($p['ref_no']) ?></div>
          <h2 class="h4 text-navy mb-0"><?= e($p['title']) ?></h2>
        </div>
        <div><?= badge($status) ?></div>
      </div>
      <div class="meta-grid mb-3">
        <div><small><?= te('No. Rujukan') ?></small><b><?= e($p['ref_no']) ?></b></div>
        <div><small><?= te('Kategori') ?></small><b><?= e($p['cat_name']) ?></b></div>
        <div><small><?= te('Versi Dokumen') ?></small><b>v<?= e($p['version']) ?></b></div>
        <div><small><?= te('Tarikh Berkuat Kuasa') ?></small><b><?= fdate($p['effective_date']) ?></b></div>
        <div><small><?= te('Tarikh Akhir Pengakuan') ?></small><b class="<?= $status === 'overdue' ? 'text-danger' : '' ?>"><?= fdate($p['due_date']) ?></b></div>
      </div>
      <?php if ($p['description']): ?><p class="text-muted"><?= nl2br(e($p['description'])) ?></p><?php endif; ?>

      <div class="pdf-toolbar">
        <span><i class="fa-solid fa-file-pdf text-danger me-1"></i><?= e($p['file_name']) ?> · <?= number_format($p['file_size'] / 1024, 0) ?> KB</span>
        <span class="d-flex gap-2">
          <a class="btn btn-sm btn-light" href="<?= e($fileUrl) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-up-right-from-square me-1"></i><?= te('Skrin penuh') ?></a>
          <?php if ((int) $p['allow_download']): ?>
            <a class="btn btn-sm btn-light" href="<?= e(url('file', ['id' => $p['id'], 'dl' => 1])) ?>"><i class="fa-solid fa-download me-1"></i><?= te('Muat turun PDF') ?></a>
          <?php else: ?>
            <span class="badge text-bg-secondary align-self-center"><i class="fa-solid fa-ban me-1"></i><?= te('Muat turun tidak dibenarkan') ?></span>
          <?php endif; ?>
        </span>
      </div>
      <iframe class="pdf-frame" src="<?= e($fileUrl) ?>#toolbar=<?= (int) $p['allow_download'] ?>&navpanes=0" title="<?= te('Dokumen polisi {title}', ['title' => $p['title']]) ?>"></iframe>

      <!-- Kenyataan pengakuan -->
      <div class="ack-box mt-4" id="ack">
        <h3 class="h6 text-navy mb-2"><i class="fa-solid fa-signature me-2"></i><?= te('Pengakuan Kakitangan') ?></h3>
        <blockquote class="declaration">“<?= e(config('declaration')) ?>”</blockquote>

        <?php if ($p['ack_id']): ?>
          <div class="ack-done">
            <i class="fa-solid fa-circle-check"></i>
            <div>
              <b><?= te('Pengakuan telah direkodkan') ?></b>
              <span><?= te('Anda telah mengakui versi {version} pada {date}. Rekod ini tidak boleh diubah.', ['version' => $p['version'], 'date' => fdt($p['acknowledged_at'])]) ?></span>
              <small class="text-muted"><?= te('No. rujukan: {ref} · Cap integriti: {hash}…', ['ref' => 'ACK-' . str_pad((string) $p['ack_id'], 6, '0', STR_PAD_LEFT), 'hash' => substr($p['record_hash'], 0, 16)]) ?></small>
            </div>
          </div>
        <?php else: ?>
          <form method="post" action="<?= url('staff/acknowledge') ?>" data-confirm="<?= te('Sahkan pengakuan anda untuk polisi ini? Rekod tidak boleh diubah selepas dihantar.') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="policy_id" value="<?= (int) $p['id'] ?>">
            <input type="hidden" name="version" value="<?= e($p['version']) ?>">
            <label class="ack-check">
              <input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" data-enables="btnAck">
              <span><?= e(config('checkbox_label')) ?></span>
            </label>
            <button class="btn btn-navy btn-lg w-100 mt-3" id="btnAck" type="submit" disabled data-loading="<?= te('Menghantar…') ?>">
              <i class="fa-solid fa-paper-plane me-2"></i>SUBMIT ACKNOWLEDGEMENT
            </button>
            <small class="text-muted d-block mt-2 text-center"><i class="fa-solid fa-lock me-1"></i><?= te('Butang diaktifkan selepas kotak di atas ditanda. Tarikh, masa, versi dan alamat IP akan direkodkan.') ?></small>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card-x mb-4">
      <div class="card-x-head"><h3><?= te('Langkah Pengakuan') ?></h3></div>
      <ol class="steps">
        <li class="done"><b><?= te('Buka dokumen') ?></b><small><?= te('Anda sedang melihat versi {version}', ['version' => $p['version']]) ?></small></li>
        <li class="<?= $p['ack_id'] ? 'done' : '' ?>"><b><?= te('Baca hingga habis') ?></b><small><?= te('Pastikan anda memahami semua peruntukan') ?></small></li>
        <li class="<?= $p['ack_id'] ? 'done' : '' ?>"><b><?= te('Tanda kotak persetujuan') ?></b><small><?= te('Di bahagian bawah dokumen') ?></small></li>
        <li class="<?= $p['ack_id'] ? 'done' : '' ?>"><b><?= te('Hantar pengakuan') ?></b><small><?= te('Rekod disimpan secara kekal') ?></small></li>
      </ol>
    </div>
    <div class="card-x">
      <div class="card-x-head"><h3><?= te('Sejarah Pengakuan Polisi Ini') ?></h3></div>
      <?php if (!$prevAcks): ?><p class="text-muted small mb-0"><?= te('Belum ada pengakuan untuk polisi ini.') ?></p><?php endif; ?>
      <?php foreach ($prevAcks as $a): ?>
        <div class="d-flex justify-content-between small py-2 border-bottom">
          <span><?= te('Versi {version}', ['version' => $a['policy_version']]) ?><?= $a['policy_version'] !== $p['version'] ? ' <span class="text-muted">(' . te('lama') . ')</span>' : '' ?></span>
          <span class="text-muted"><?= fdt($a['acknowledged_at']) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if ($prevAcks && !$p['ack_id']): ?><p class="small text-warning-emphasis mt-2 mb-0"><i class="fa-solid fa-circle-info me-1"></i><?= te('Polisi ini telah dikemas kini. Pengakuan semula diperlukan untuk versi {version}.', ['version' => $p['version']]) ?></p><?php endif; ?>
    </div>
  </div>
</div>

<?php if ($justDone): ?>
<div class="modal fade" id="doneModal" tabindex="-1" data-autoshow aria-labelledby="doneTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4">
      <div class="ok-circle mx-auto mb-3"><i class="fa-solid fa-check"></i></div>
      <h2 class="h5 text-navy" id="doneTitle"><?= te('Pengakuan Berjaya Dihantar') ?></h2>
      <p class="text-muted small"><?= t('Terima kasih. Pengakuan anda telah direkodkan dengan status <b class="text-success">COMPLETED</b>.') ?></p>
      <div class="meta-grid text-start mb-3">
        <div><small><?= te('Polisi') ?></small><b><?= e($p['title']) ?></b></div>
        <div><small><?= te('Versi') ?></small><b>v<?= e($p['version']) ?></b></div>
        <div><small><?= te('Tarikh & Masa') ?></small><b><?= fdt($p['acknowledged_at']) ?></b></div>
        <div><small><?= te('No. Rujukan') ?></small><b>ACK-<?= str_pad((string) $p['ack_id'], 6, '0', STR_PAD_LEFT) ?></b></div>
      </div>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-navy flex-fill" href="<?= url('staff/history') ?>"><?= te('Lihat Sejarah') ?></a>
        <a class="btn btn-navy flex-fill" href="<?= url('staff/dashboard') ?>"><?= te('Kembali ke Dashboard') ?></a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
