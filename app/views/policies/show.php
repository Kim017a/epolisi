<?php $pc = pct($done, $total); ?>
<a class="small d-inline-block mb-3" href="<?= url('admin/policies') ?>"><i class="fa-solid fa-arrow-left me-1"></i><?= te('Senarai polisi') ?></a>

<div class="card-x mb-4">
  <div class="d-flex flex-wrap justify-content-between gap-3">
    <div>
      <div class="d-flex gap-2 align-items-center mb-1"><code><?= e($p['ref_no']) ?></code><?= badge($p['status']) ?></div>
      <h2 class="h4 text-navy mb-1"><?= e($p['title']) ?></h2>
      <p class="text-muted mb-0 small"><?= e($p['description'] ?? '') ?></p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-start">
      <a class="btn btn-navy" href="<?= e(url('admin/policy/form', ['id' => $p['id']])) ?>"><i class="fa-solid fa-pen me-1"></i><?= te('Edit / Versi Baharu') ?></a>
      <?php foreach (['active' => ['Terbitkan', 'fa-paper-plane', 'btn-success', 'Terbitkan polisi ini?'], 'archived' => ['Arkibkan', 'fa-box-archive', 'btn-outline-secondary', 'Arkibkan polisi ini?'], 'draft' => ['Jadikan Draf', 'fa-pen-ruler', 'btn-outline-secondary', 'Jadikan Draf polisi ini?']] as $st => [$lbl, $ic, $cls, $cfm]): if ($st === $p['status']) continue; ?>
        <form method="post" action="<?= url('admin/policy/status') ?>" data-confirm="<?= te($cfm) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="status" value="<?= $st ?>">
          <button class="btn <?= $cls ?>"><i class="fa-solid <?= $ic ?> me-1"></i><?= te($lbl) ?></button>
        </form>
      <?php endforeach; ?>
      <form method="post" action="<?= url('admin/policy/delete') ?>" data-confirm="<?= te('Padam polisi ini secara kekal? (Hanya dibenarkan jika tiada rekod pengakuan.)') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
        <button class="btn btn-outline-danger" title="<?= te('Padam') ?>"><i class="fa-solid fa-trash"></i></button>
      </form>
    </div>
  </div>
  <div class="meta-grid mt-3">
    <div><small><?= te('Kategori') ?></small><b><?= e($p['cat_name']) ?></b></div>
    <div><small><?= te('Versi Semasa') ?></small><b>v<?= e($p['version']) ?></b></div>
    <div><small><?= te('Berkuat Kuasa') ?></small><b><?= fdate($p['effective_date']) ?></b></div>
    <div><small><?= te('Diterbitkan') ?></small><b><?= fdt($p['published_at']) ?></b></div>
    <div><small><?= te('Muat Turun') ?></small><b><?= (int) $p['allow_download'] ? te('Dibenarkan') : te('Tidak dibenarkan') ?></b></div>
    <div><small><?= te('Dikemas kini oleh') ?></small><b><?= e($p['updater'] ?? '—') ?></b></div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-7">
    <div class="card-x h-100">
      <div class="card-x-head"><h3><?= te('Pratonton Dokumen') ?></h3><a class="small" href="<?= e(url('file', ['id' => $p['id']])) ?>" target="_blank" rel="noopener"><?= te('Buka di tab baharu') ?> <i class="fa-solid fa-up-right-from-square"></i></a></div>
      <iframe class="pdf-frame pdf-frame-sm" src="<?= e(url('file', ['id' => $p['id']])) ?>#navpanes=0" title="<?= te('Pratonton PDF') ?>"></iframe>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="card-x mb-4">
      <div class="card-x-head"><h3><?= te('Agihan Polisi') ?></h3></div>
      <?php if (!$assignments): ?><div class="alert alert-warning small py-2"><i class="fa-solid fa-circle-info me-1"></i><?= te('Polisi ini belum diagihkan kepada sesiapa.') ?></div><?php endif; ?>
      <?php foreach ($assignments as $a): ?>
        <div class="assign-row">
          <span class="ar-ic"><i class="fa-solid <?= $a['target_type'] === 'all' ? 'fa-users' : 'fa-sitemap' ?>"></i></span>
          <span class="flex-grow-1"><b><?= $a['target_type'] === 'all' ? te('Semua staf') : e($a['dept_name']) ?></b><small><?= te('{n} staf · tarikh akhir {due} · oleh {by}', ['n' => (int) $a['staff_count'], 'due' => fdate($a['due_date']), 'by' => $a['by_name'] ?? '—']) ?></small></span>
          <form method="post" action="<?= url('admin/policy/unassign') ?>" data-confirm="<?= te('Buang agihan ini? Rekod pengakuan sedia ada kekal.') ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <button class="btn btn-sm btn-light text-danger" title="<?= te('Buang agihan') ?>"><i class="fa-solid fa-xmark"></i></button>
          </form>
        </div>
      <?php endforeach; ?>
      <hr>
      <form method="post" action="<?= url('admin/policy/assign') ?>" data-validate novalidate>
        <?= csrf_field() ?><input type="hidden" name="policy_id" value="<?= (int) $p['id'] ?>">
        <label class="form-label fw-semibold"><?= te('Agih kepada') ?></label>
        <div class="d-flex gap-3 mb-2">
          <label class="form-check"><input class="form-check-input" type="radio" name="target" value="all" data-target-toggle <?= $hasAll ? '' : 'checked' ?>> <?= te('Semua staf') ?></label>
          <label class="form-check"><input class="form-check-input" type="radio" name="target" value="department" data-target-toggle <?= $hasAll ? 'checked' : '' ?>> <?= te('Jabatan terpilih') ?></label>
        </div>
        <div class="dept-pick mb-2" data-dept-pick>
          <?php foreach ($depts as $d): ?>
            <label class="form-check"><input class="form-check-input" type="checkbox" name="departments[]" value="<?= (int) $d['id'] ?>"> <?= e($d['name']) ?></label>
          <?php endforeach; ?>
        </div>
        <label class="form-label" for="due_date"><?= te('Tarikh akhir pengakuan') ?> <small class="text-muted"><?= te('(pilihan)') ?></small></label>
        <input class="form-control mb-3" type="date" id="due_date" name="due_date" min="<?= date('Y-m-d') ?>">
        <button class="btn btn-navy w-100"><i class="fa-solid fa-share-nodes me-1"></i><?= te('Agih & Hantar Notifikasi') ?></button>
        <?php if ($p['status'] !== 'active'): ?><small class="text-muted d-block mt-2"><?= te('Notifikasi dihantar apabila polisi diterbitkan.') ?></small><?php endif; ?>
      </form>
    </div>
    <div class="card-x">
      <div class="card-x-head"><h3><?= te('Sejarah Versi') ?></h3></div>
      <?php foreach ($versions as $v): ?>
        <div class="ver-row <?= $v['version'] === $p['version'] ? 'current' : '' ?>">
          <span class="ver">v<?= e($v['version']) ?></span>
          <span class="flex-grow-1"><b><?= e($v['change_note'] ?: t('Tiada catatan')) ?></b><small><?= fdt($v['created_at']) ?> · <?= e($v['creator'] ?? '—') ?> · <?= te('{n} pengakuan', ['n' => (int) $v['acks']]) ?></small></span>
          <a class="btn btn-sm btn-light" href="<?= e(url('file', ['id' => $p['id'], 'vid' => $v['id']])) ?>" target="_blank" rel="noopener" title="<?= te('Lihat PDF versi ini') ?>"><i class="fa-solid fa-file-pdf"></i></a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="card-x">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h3 class="h6 text-navy mb-1"><?= te('Status Pengakuan Staf — versi {v}', ['v' => $p['version']]) ?></h3><div style="min-width:260px"><?= progress_bar($pc) ?></div><small class="text-muted"><?= te('{done} selesai · {pending} belum · {total} diagihkan', ['done' => $done, 'pending' => $total - $done, 'total' => $total]) ?></small></div>
    <div class="d-flex gap-2 flex-wrap">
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
      <?php if (!$staffRows): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= te('Tiada rekod.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
