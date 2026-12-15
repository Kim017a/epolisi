<?php
$tabs = ['all' => ['Semua', 'fa-folder-open', array_sum($counts)], 'pending' => ['Belum diisi', 'fa-hourglass-half', $counts['pending']], 'submitted' => ['Telah dihantar', 'fa-inbox', $counts['submitted']]];
$tileCls = ['all' => 'si-navy', 'pending' => 'si-orange', 'submitted' => 'si-green'];
$avail = array_filter($interns, fn($i) => !(int) $i['has_pending']);
$maxMb = round(config('upload_max_bytes') / 1048576);
?>
<div class="row g-3 mb-4">
  <?php foreach ($tabs as $k => [$l, $ic, $n]): ?>
    <div class="col-sm-4">
      <a class="stat stat-link pl-tile<?= $tab === $k ? ' on' : '' ?>" href="<?= e(url('admin/byod', $k === 'all' ? [] : ['tab' => $k])) ?>">
        <span class="si <?= $tileCls[$k] ?>"><i class="fa-solid <?= $ic ?>"></i></span><div><small><?= te($l) ?></small><b><?= (int) $n ?></b></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <!-- Senarai borang -->
  <div class="col-xl-8">
    <div class="card-x p-0">
      <div class="pl-toolbar">
        <form class="pl-filter" method="get">
          <input type="hidden" name="r" value="admin/byod"><?php if ($tab !== 'all'): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif; ?>
          <div class="input-icon flex-grow-1"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= te('Cari nama atau no. intern') ?>"></div>
          <button class="btn btn-outline-navy"><i class="fa-solid fa-filter me-1"></i><?= te('Tapis') ?></button>
          <?php if ($q !== ''): ?><a class="btn-reset" href="<?= e(url('admin/byod', $tab === 'all' ? [] : ['tab' => $tab])) ?>" title="<?= te('Kosongkan semua penapis') ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table tbl align-middle mb-0">
          <thead><tr><th><?= te('Intern') ?></th><th><?= te('Dihantar') ?></th><th><?= te('Status') ?></th><th><?= te('Fail') ?></th><th class="text-end"><?= te('Tindakan') ?></th></tr></thead>
          <tbody>
          <?php foreach ($pg['rows'] as $r): $view = url('admin/byod/view', ['id' => $r['id']]); $done = $r['status'] === 'submitted'; ?>
            <tr>
              <td><a class="pl-title" href="<?= e($view) ?>"><?= e($r['name']) ?></a><div class="pl-meta"><code><?= e($r['staff_no']) ?></code><span><i class="fa-solid fa-building"></i><?= e($r['dept'] ?? '—') ?></span></div></td>
              <td class="small"><?= fdate($r['sent_at']) ?><div class="text-muted"><?= te('oleh {by}', ['by' => $r['sender'] ?? '—']) ?></div></td>
              <td>
                <?= badge($done ? 'byod_submitted' : 'pending') ?>
                <div class="small text-muted mt-1"><?= $done ? fdate($r['submitted_at'], 'd/m/Y H:i') : ($r['due_date'] ? te('Tarikh akhir {date}', ['date' => fdate($r['due_date'])]) : te('Tiada tarikh akhir')) ?></div>
              </td>
              <td class="small text-truncate bd-fcell"><?php if ($done): ?><i class="fa-solid <?= str_starts_with((string) $r['file_mime'], 'image/') ? 'fa-file-image' : 'fa-file-pdf' ?> text-danger me-1"></i><?= e($r['file_name']) ?><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-light" href="<?= e($view) ?>" title="<?= te('Lihat') ?>"><i class="fa-solid fa-eye"></i></a>
                <?php if ($done): ?><a class="btn btn-sm btn-light" href="<?= e(url('byod/file', ['id' => $r['id']])) ?>" target="_blank" rel="noopener" title="<?= te('Buka / Cetak') ?>"><i class="fa-solid fa-print"></i></a><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$pg['rows']): ?>
            <tr><td colspan="5"><div class="empty"><i class="fa-solid fa-inbox"></i><p><?= $q !== '' ? te('Tiada borang ditemui.') : te('Belum ada borang BYOD. Muat naik dan hantar borang kepada intern melalui panel di sebelah.') ?></p></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="px-3 pb-3"><?= pager($pg) ?></div>
    </div>
  </div>

  <!-- Hantar borang -->
  <div class="col-xl-4">
    <div class="card-x bd-send">
      <div class="card-x-head"><h3><i class="fa-solid fa-paper-plane me-2 text-muted"></i><?= te('Hantar Borang BYOD') ?></h3></div>
      <?php if (!$interns): ?>
        <div class="empty py-3"><i class="fa-solid fa-user-graduate"></i><p><?= te('Tiada pelajar intern aktif.') ?></p></div>
      <?php else: ?>
      <form method="post" action="<?= url('admin/byod/send') ?>" enctype="multipart/form-data" data-bd-send>
        <?= csrf_field() ?>
        <div class="bd-sendstep"><span>1</span><?= te('Muat naik borang BYOD') ?></div>
        <label class="drop-zone drop-zone-sm" for="bd_template" data-drop>
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <b data-drop-label><?= te('Pilih fail borang (PDF)') ?></b>
          <small><?= te('Format PDF sahaja · maksimum {n} MB', ['n' => $maxMb]) ?></small>
          <input class="visually-hidden" type="file" id="bd_template" name="template" accept="application/pdf,.pdf" data-max="<?= (int) config('upload_max_bytes') ?>" required>
        </label>
        <div class="invalid-feedback" data-file-error></div>

        <div class="bd-sendstep mt-3"><span>2</span><?= te('Pilih intern') ?></div>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <small class="text-muted"><?= te('{n} intern boleh dipilih', ['n' => count($avail)]) ?></small>
          <?php if ($avail): ?><label class="small d-flex align-items-center gap-1 mb-0"><input class="form-check-input mt-0" type="checkbox" data-bd-all><?= te('Pilih semua') ?></label><?php endif; ?>
        </div>
        <div class="bd-interns">
          <?php foreach ($interns as $i): $busy = (int) $i['has_pending']; ?>
            <label class="bd-intern<?= $busy ? ' busy' : '' ?>">
              <input class="form-check-input" type="checkbox" name="interns[]" value="<?= (int) $i['id'] ?>" <?= $busy ? 'disabled' : '' ?>>
              <span class="bd-av"><?= e(mb_substr($i['name'], 0, 1)) ?></span>
              <span class="flex-grow-1 min-w-0"><b><?= e($i['name']) ?></b><small><?= e($i['staff_no']) ?> · <?= e($i['dept'] ?? '—') ?></small></span>
              <?php if ($busy): ?><span class="bdg bdg-warn"><i class="fa-solid fa-hourglass-half"></i><?= te('Menunggu') ?></span>
              <?php elseif ((int) $i['has_submitted']): ?><span class="bdg bdg-ok" title="<?= te('Pernah menghantar borang') ?>"><i class="fa-solid fa-check"></i><?= te('Ada') ?></span><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="bd-sendstep mt-3"><span>3</span><?= te('Arahan & tarikh akhir') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></div>
        <textarea class="form-control mb-2" name="note" rows="2" maxlength="500" placeholder="<?= te('cth: Sila isi semua bahagian dan tandatangan sebelum muat naik.') ?>"></textarea>
        <input class="form-control mb-3" type="date" name="due_date" min="<?= date('Y-m-d') ?>" aria-label="<?= te('Tarikh akhir') ?>">
        <button class="btn btn-navy w-100" data-loading <?= $avail ? '' : 'disabled' ?>><i class="fa-solid fa-paper-plane me-1"></i><?= te('Hantar kepada Intern Terpilih') ?></button>
        <small class="text-muted d-block mt-2"><i class="fa-solid fa-circle-info me-1"></i><?= te('Intern akan menerima notifikasi, memuat turun borang ini, mengisinya dan memuat naik semula. Borang yang diisi dihantar terus ke halaman ini.') ?></small>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>
