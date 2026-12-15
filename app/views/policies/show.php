<?php
$pc = pct($done, $total);
$statusActions = [
    'active'   => ['Terbitkan', 'fa-paper-plane', 'btn-success', 'Terbitkan polisi ini?'],
    'draft'    => ['Jadikan Draf', 'fa-pen-ruler', 'btn-light', 'Jadikan Draf polisi ini?'],
    'archived' => ['Arkibkan', 'fa-box-archive', 'btn-light', 'Arkibkan polisi ini?'],
];
?>
<a class="btn-back mb-3" href="<?= url('admin/policies') ?>"><span class="btn-back-ic"><i class="fa-solid fa-arrow-left"></i></span><?= te('Senarai polisi') ?></a>

<!-- Kepala polisi -->
<div class="card-x mb-4 ps-head">
  <div class="d-flex flex-wrap justify-content-between gap-3">
    <div class="ps-head-main">
      <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <code><?= e($p['ref_no']) ?></code><?= badge($p['status']) ?><span class="ver">v<?= e($p['version']) ?></span>
        <span class="small text-muted"><i class="fa-solid fa-tag me-1"></i><?= e($p['cat_name']) ?></span>
      </div>
      <h2 class="h4 text-navy mb-1"><?= e($p['title']) ?></h2>
      <?php if ($p['description']): ?><p class="text-muted mb-0 small"><?= e($p['description']) ?></p><?php endif; ?>
    </div>
    <div class="ps-actions">
      <a class="btn btn-navy" href="<?= e(url('admin/policy/form', ['id' => $p['id']])) ?>"><i class="fa-solid fa-pen me-1"></i><?= te('Edit / Versi Baharu') ?></a>
      <?php foreach ($statusActions as $st => [$lbl, $ic, $cls, $cfm]): if ($st === $p['status']) continue; ?>
        <form method="post" action="<?= url('admin/policy/status') ?>" data-confirm="<?= te($cfm) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="status" value="<?= $st ?>">
          <button class="btn <?= $cls ?>"><i class="fa-solid <?= $ic ?> me-1"></i><?= te($lbl) ?></button>
        </form>
      <?php endforeach; ?>
      <?php $acks = $ackCount; ?>
      <?php if ($isSuper): ?>
        <form class="d-inline" method="post" action="<?= url('admin/policy/lock') ?>" data-confirm-tone="primary" data-confirm="<?= $locked ? te('Buka kunci polisi ini? Admin akan boleh memadamnya. Rekod pengakuan tetap disimpan.') : te('Kunci polisi ini? Tiada sesiapa boleh memadamnya sehingga kunci dibuka.') ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="lock" value="<?= $locked ? '0' : '1' ?>">
                <button class="btn btn-light btn-lock<?= $locked ? ' on' : '' ?>" title="<?= $locked ? te('Dikunci — klik untuk buka kunci') : te('Tidak dikunci — klik untuk kunci') ?>"><i class="fa-solid <?= $locked ? 'fa-lock' : 'fa-lock-open' ?>"></i></button>
              </form>
      <?php endif; ?>
      <?php if (!$locked): ?>
        <form method="post" action="<?= url('admin/policy/delete') ?>" data-confirm="<?= $acks ? te('Padam polisi {ref}? Polisi akan dibuang daripada senarai dan portal staf. {n} rekod pengakuan staf kekal tersimpan.', ['ref' => $p['ref_no'], 'n' => $acks]) : te('Padam polisi {ref}? Tindakan ini tidak boleh dibatalkan.', ['ref' => $p['ref_no']]) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="btn btn-outline-danger" title="<?= te('Padam') ?>"><i class="fa-solid fa-trash"></i></button>
        </form>
      <?php elseif (!$isSuper): ?>
        <span class="btn btn-light disabled-look" title="<?= te('Dikunci oleh Super Admin — tidak boleh dipadam.') ?>"><i class="fa-solid fa-lock"></i></span>
      <?php endif; ?>
    </div>
  </div>
  <div class="meta-grid mt-3">
    <div><small><?= te('Berkuat Kuasa') ?></small><b><?= fdate($p['effective_date']) ?></b></div>
    <div><small><?= te('Diterbitkan') ?></small><b><?= fdt($p['published_at']) ?></b></div>
    <div><small><?= te('Muat Turun') ?></small><b><?= (int) $p['allow_download'] ? te('Dibenarkan') : te('Tidak dibenarkan') ?></b></div>
    <div><small><?= te('Dicipta oleh') ?></small><b><?= e($p['creator'] ?? '—') ?></b></div>
    <div><small><?= te('Dikemas kini oleh') ?></small><b><?= e($p['updater'] ?? '—') ?></b></div>
  </div>
</div>

<!-- Ringkasan pengakuan -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-navy"><i class="fa-solid fa-users"></i></span><div><small><?= te('Diagihkan') ?></small><b><?= $total ?></b><em><?= te('staf') ?></em></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-green"><i class="fa-solid fa-circle-check"></i></span><div><small><?= te('Selesai') ?></small><b><?= $done ?></b><em><?= te('versi {v}', ['v' => $p['version']]) ?></em></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-orange"><i class="fa-solid fa-hourglass-half"></i></span><div><small><?= te('Belum') ?></small><b><?= $total - $done ?></b><em><?= te('staf') ?></em></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><span class="si si-teal"><i class="fa-solid fa-percent"></i></span><div class="flex-grow-1"><small><?= te('Peratus Selesai') ?></small><b><?= $pc ?>%</b><div class="progress mt-1" style="height:6px"><div class="progress-bar bg-success" style="width:<?= $pc ?>%"></div></div></div></div></div>
</div>

<div class="row g-4 mb-4">
  <!-- Kiri: pratonton + sejarah versi -->
  <div class="col-xl-7">
    <div class="card-x mb-4">
      <div class="card-x-head"><h3><i class="fa-solid fa-file-pdf me-2 text-muted"></i><?= te('Pratonton Dokumen') ?></h3><a class="small" href="<?= e(url('file', ['id' => $p['id']])) ?>" target="_blank" rel="noopener"><?= te('Buka di tab baharu') ?> <i class="fa-solid fa-up-right-from-square"></i></a></div>
      <iframe class="pdf-frame pdf-frame-sm" src="<?= e(url('file', ['id' => $p['id']])) ?>#navpanes=0" title="<?= te('Pratonton PDF') ?>"></iframe>
    </div>
    <div class="card-x">
      <div class="card-x-head"><h3><i class="fa-solid fa-code-branch me-2 text-muted"></i><?= te('Sejarah Versi') ?></h3><span class="small text-muted"><?= te('{n} versi', ['n' => count($versions)]) ?></span></div>
      <?php foreach ($versions as $v): ?>
        <div class="ver-row <?= $v['version'] === $p['version'] ? 'current' : '' ?>">
          <span class="ver">v<?= e($v['version']) ?></span>
          <span class="flex-grow-1"><b><?= e($v['change_note'] ?: t('Tiada catatan')) ?></b><small><?= fdt($v['created_at']) ?> · <?= e($v['creator'] ?? '—') ?> · <?= te('{n} pengakuan', ['n' => (int) $v['acks']]) ?></small></span>
          <a class="btn btn-sm btn-light" href="<?= e(url('file', ['id' => $p['id'], 'vid' => $v['id']])) ?>" target="_blank" rel="noopener" title="<?= te('Lihat PDF versi ini') ?>"><i class="fa-solid fa-file-pdf"></i></a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Kanan: capaian jabatan -->
  <div class="col-xl-5">
    <div class="card-x ps-access">
      <div class="card-x-head"><h3><i class="fa-solid fa-building-user me-2 text-muted"></i><?= te('Capaian Jabatan') ?></h3><span class="small text-muted"><?= te('{n} staf', ['n' => $total]) ?></span></div>

      <?php if (!$assignments): ?>
        <div class="alert alert-warning small py-2"><i class="fa-solid fa-circle-info me-1"></i><?= te('Polisi ini belum diagihkan kepada sesiapa.') ?></div>
      <?php endif; ?>
      <?php foreach ($assignments as $a): ?>
        <div class="assign-row">
          <?php $isIntern = $a['target_type'] === 'intern'; ?>
          <span class="ar-ic<?= $isIntern ? ' ar-ic-intern' : '' ?>"><i class="fa-solid <?= $isIntern ? 'fa-user-graduate' : ($a['target_type'] === 'all' ? 'fa-users' : 'fa-building') ?>"></i></span>
          <span class="flex-grow-1"><b><?= $isIntern ? te('Pelajar Intern') : ($a['target_type'] === 'all' ? te('Semua jabatan') : e($a['dept_name'])) ?></b><small><?= te($isIntern ? '{n} intern · tarikh akhir {due} · oleh {by}' : '{n} staf · tarikh akhir {due} · oleh {by}', ['n' => (int) $a['staff_count'], 'due' => fdate($a['due_date']), 'by' => $a['by_name'] ?? '—']) ?></small></span>
          <?php if ($isIntern && !$canIntern): ?>
          <span class="btn btn-sm btn-light disabled-look" title="<?= te('Hanya Admin Sumber Manusia boleh mengubah agihan polisi kepada intern.') ?>"><i class="fa-solid fa-lock"></i></span>
          <?php else: ?>
          <form method="post" action="<?= url('admin/policy/unassign') ?>" data-confirm="<?= te('Buang agihan ini? Rekod pengakuan sedia ada kekal.') ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <button class="btn btn-sm btn-light text-danger" title="<?= te('Buang agihan') ?>"><i class="fa-solid fa-xmark"></i></button>
          </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <form class="ps-access-form" method="post" action="<?= url('admin/policy/assign') ?>" novalidate>
        <?= csrf_field() ?><input type="hidden" name="policy_id" value="<?= (int) $p['id'] ?>">
        <div class="ps-access-title"><i class="fa-solid fa-sliders me-1"></i><?= te('Tetapkan capaian') ?></div>
        <div class="vis-opts mb-3">
          <label class="radio-card mb-0">
            <input class="form-check-input" type="radio" name="target" value="department" data-target-toggle <?= $hasAll ? '' : 'checked' ?>>
            <span><b><?= te('Jabatan terpilih') ?></b><small><?= te('Pilih jabatan di bawah') ?></small></span>
          </label>
          <label class="radio-card mb-0">
            <input class="form-check-input" type="radio" name="target" value="all" data-target-toggle <?= $hasAll ? 'checked' : '' ?>>
            <span><b><?= te('Semua jabatan') ?></b><small><?= te('Semua staf aktif (bukan intern)') ?></small></span>
          </label>
        </div>
        <?php $selected = $assignedDepts; $invalid = false; include __DIR__ . '/_dept_cards.php'; ?>
        <?php $internOn = $hasIntern; include __DIR__ . '/_intern_card.php'; ?>
        <label class="form-label mt-3" for="due_date"><?= te('Tarikh akhir pengakuan') ?> <small class="text-muted fw-normal"><?= te('(pilihan)') ?></small></label>
        <input class="form-control mb-2" type="date" id="due_date" name="due_date" min="<?= date('Y-m-d') ?>">
        <small class="text-muted d-block mb-3"><i class="fa-solid fa-circle-info me-1"></i><?= te('Jabatan yang tidak ditanda akan dibuang daripada capaian. Rekod pengakuan sedia ada kekal.') ?></small>
        <button class="btn btn-navy w-100"><i class="fa-solid fa-floppy-disk me-1"></i><?= te('Simpan Capaian') ?></button>
        <?php if ($p['status'] !== 'active'): ?><small class="text-muted d-block mt-2 text-center"><?= te('Notifikasi dihantar apabila polisi diterbitkan.') ?></small><?php endif; ?>
      </form>
    </div>
  </div>
</div>

<!-- Status pengakuan staf -->
<div class="card-x">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h3 class="h6 text-navy mb-1"><?= te('Status Pengakuan Staf — versi {v}', ['v' => $p['version']]) ?></h3>
      <small class="text-muted"><?= te('{done} selesai · {pending} belum · {total} diagihkan', ['done' => $done, 'pending' => $total - $done, 'total' => $total]) ?></small>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
      <ul class="nav nav-pills pills-x">
        <?php foreach (['all' => t('Semua'), 'pending' => t('Belum'), 'completed' => t('Selesai')] as $k => $l): ?>
          <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= e(url('admin/policy/show', ['id' => $p['id']] + ($k === 'all' ? [] : ['tab' => $k]))) ?>"><?= e($l) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($total - $done > 0 && $p['status'] === 'active' && can('records')): ?>
        <form method="post" action="<?= url('admin/records/remind') ?>" data-confirm="<?= te('Hantar peringatan kepada {n} staf yang belum membuat pengakuan?', ['n' => $total - $done]) ?>">
          <?= csrf_field() ?><input type="hidden" name="policy_id" value="<?= (int) $p['id'] ?>">
          <button class="btn btn-sm btn-warning"><i class="fa-solid fa-bell me-1"></i><?= te('Hantar Peringatan') ?></button>
        </form>
      <?php endif; ?>
      <?php if (can('records')): ?><a class="btn btn-sm btn-outline-navy" href="<?= e(url('admin/records/export', ['policy_id' => $p['id']])) ?>"><i class="fa-solid fa-file-csv me-1"></i><?= te('Eksport') ?></a><?php endif; ?>
    </div>
  </div>
  <div class="table-responsive" style="max-height:460px">
    <table class="table tbl tbl-sm align-middle">
      <thead class="sticky-top"><tr><th><?= te('No. Staf') ?></th><th><?= te('Nama') ?></th><th><?= te('Jabatan') ?></th><th><?= te('Tarikh Akhir') ?></th><th><?= te('Status') ?></th><th><?= te('Tarikh & Masa Pengakuan') ?></th></tr></thead>
      <tbody>
      <?php foreach ($staffRows as $s): ?>
        <tr><td><?= e($s['staff_no']) ?></td><td><?= can('staff') ? '<a href="' . e(url('admin/staff/form', ['id' => $s['id']])) . '">' . e($s['name']) . '</a>' : e($s['name']) ?></td><td><?= e($s['dept'] ?? '—') ?></td><td><?= fdate($s['due_date']) ?></td>
          <td><?= badge($s['ack_id'] ? 'completed' : (($s['due_date'] && $s['due_date'] < date('Y-m-d')) ? 'overdue' : 'pending')) ?></td><td><?= fdt($s['acknowledged_at']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$staffRows): ?><tr><td colspan="6"><div class="empty py-4"><i class="fa-regular fa-user"></i><p class="mb-0"><?= te('Tiada rekod.') ?></p></div></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
