<?php if (!$forms): ?>
  <div class="card-x"><div class="empty"><i class="fa-solid fa-file-pen"></i><p><?= te('Tiada borang buat masa ini. Anda akan menerima notifikasi apabila pentadbir menghantar borang kepada anda.') ?></p></div></div>
<?php else: ?>
  <div class="bd-mylist">
    <?php foreach ($forms as $f): $pending = $f['status'] === 'pending';
      $sub = $f['status'] === 'pending' ? 'pending' : ($f['status'] === 'approved' ? 'approved' : ($f['status'] === 'rejected' ? 'rejected' : 'submitted')); ?>
      <a class="card-x bd-myitem fm-my-<?= $sub ?><?= $pending ? ' pending' : '' ?>" href="<?= e(url('forms/fill', ['id' => $f['id']])) ?>">
        <span class="bd-myic"><i class="fa-solid <?= e($f['tpl_icon'] ?: 'fa-file-lines') ?>"></i></span>
        <span class="flex-grow-1 min-w-0">
          <b><?= tce($f['tpl_name']) ?><?php if ((int) $f['mandatory']): ?> <span class="bdg bdg-bad ms-1"><?= te('Wajib') ?></span><?php endif; ?></b>
          <small><code><?= e(forms_ref($f)) ?></code> · <?= te('Daripada {by} pada {date}', ['by' => $f['sender'] ?? '—', 'date' => fdate($f['sent_at'])]) ?>
            <?php if ($pending && $f['due_date']): ?> · <span class="<?= $f['due_date'] < date('Y-m-d') ? 'text-danger fw-semibold' : '' ?>"><?= te('Tarikh akhir {date}', ['date' => fdate($f['due_date'])]) ?></span><?php endif; ?>
            <?php if (!$pending): ?> · <?= te('Dihantar pada {date}', ['date' => fdate($f['submitted_at'], 'd/m/Y H:i')]) ?><?php endif; ?>
          </small>
        </span>
        <span class="text-nowrap"><?= forms_badge($f['status']) ?></span>
        <span class="btn btn-sm <?= $pending ? 'btn-navy' : 'btn-light' ?> ms-2"><?= $pending ? te('Isi Borang') : te('Lihat') ?></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
