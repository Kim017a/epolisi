<?php if (!$forms): ?>
  <div class="card-x"><div class="empty"><i class="fa-solid fa-laptop"></i><p><?= te('Tiada borang BYOD buat masa ini. Anda akan menerima notifikasi apabila Admin Sumber Manusia menghantar borang.') ?></p></div></div>
<?php else: ?>
  <div class="bd-mylist">
    <?php foreach ($forms as $f): $pending = $f['status'] === 'pending'; ?>
      <a class="card-x bd-myitem<?= $pending ? ' pending' : '' ?>" href="<?= e(url('staff/byod/form', ['id' => $f['id']])) ?>">
        <span class="bd-myic"><i class="fa-solid <?= $pending ? 'fa-file-arrow-up' : 'fa-circle-check' ?>"></i></span>
        <span class="flex-grow-1 min-w-0">
          <b><?= te('Borang Pendaftaran Peranti Peribadi (BYOD)') ?></b>
          <small><?= te('Dihantar oleh {by} pada {date}', ['by' => $f['sender'] ?? '—', 'date' => fdate($f['sent_at'])]) ?>
            <?php if ($pending && $f['due_date']): ?> · <span class="<?= $f['due_date'] < date('Y-m-d') ? 'text-danger fw-semibold' : '' ?>"><?= te('Tarikh akhir {date}', ['date' => fdate($f['due_date'])]) ?></span><?php endif; ?>
            <?php if (!$pending): ?> · <?= te('Dimuat naik pada {date}', ['date' => fdate($f['submitted_at'], 'd/m/Y H:i')]) ?><?php endif; ?>
          </small>
        </span>
        <span class="text-nowrap"><?= badge($pending ? 'pending' : 'byod_submitted') ?></span>
        <span class="btn btn-sm <?= $pending ? 'btn-navy' : 'btn-light' ?> ms-2"><?= $pending ? te('Isi & Muat Naik') : te('Lihat') ?></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
