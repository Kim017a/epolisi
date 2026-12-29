<?php $super = is_super(); ?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><a class="stat stat-link" href="<?= url('admin/staff', ['role' => 'staff', 'status' => 'active']) ?>"><span class="si si-navy"><i class="fa-solid fa-user"></i></span><div><small><?= te('Staf Aktif') ?></small><b><?= (int) $counts['staff'] ?></b></div></a></div>
  <div class="col-6 col-xl-3"><a class="stat stat-link" href="<?= url('admin/staff', ['role' => 'admin']) ?>"><span class="si si-blue"><i class="fa-solid fa-user-shield"></i></span><div><small><?= te('Pentadbir') ?></small><b><?= (int) $counts['admin'] ?></b></div></a></div>
  <div class="col-6 col-xl-3"><a class="stat stat-link" href="<?= url('admin/staff', ['status' => 'inactive']) ?>"><span class="si si-grey"><i class="fa-solid fa-user-slash"></i></span><div><small><?= te('Tidak Aktif') ?></small><b><?= (int) $counts['inactive'] ?></b></div></a></div>
  <div class="col-6 col-xl-3"><a class="stat stat-link" href="<?= url('admin/staff', ['status' => 'locked']) ?>"><span class="si si-red"><i class="fa-solid fa-user-lock"></i></span><div><small><?= te('Akaun Dikunci') ?></small><b><?= (int) $counts['locked'] ?></b></div></a></div>
</div>

<div class="card-x">
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2 flex-wrap" method="get">
      <input type="hidden" name="r" value="admin/staff">
      <div class="input-icon input-icon-sm"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="<?= te('Nama / no. staf / e-mel') ?>"></div>
      <select class="form-select form-select-sm w-auto" name="dept" data-autosubmit><?= options($depts, $dept, 'id', 'name', t('Semua jabatan')) ?></select>
      <select class="form-select form-select-sm w-auto" name="role" data-autosubmit>
        <option value=""><?= te('Semua peranan') ?></option><option value="superadmin" <?= $role === 'superadmin' ? 'selected' : '' ?>><?= te('Super Admin') ?></option><option value="staff" <?= $role === 'staff' ? 'selected' : '' ?>><?= te('Staf') ?></option><option value="intern" <?= $role === 'intern' ? 'selected' : '' ?>><?= te('Intern') ?></option><option value="vendor" <?= $role === 'vendor' ? 'selected' : '' ?>><?= te('Vendor') ?></option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>><?= te('Admin') ?></option>
      </select>
      <select class="form-select form-select-sm w-auto" name="status" data-autosubmit>
        <option value=""><?= te('Semua status') ?></option>
        <?php foreach (['active' => 'Aktif', 'inactive' => 'Tidak aktif', 'locked' => 'Dikunci'] as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= te($l) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-navy"><i class="fa-solid fa-filter me-1"></i><?= te('Tapis') ?></button>
      <?php if ($q || $dept || $role || $status): ?><a class="btn-reset btn-reset-sm" href="<?= url('admin/staff') ?>" title="<?= te('Kosongkan semua penapis') ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?>
    </form>
    <a class="btn btn-navy" href="<?= url('admin/staff/form') ?>"><i class="fa-solid fa-user-plus me-1"></i><?= $super ? te('Tambah Pengguna') : te('Tambah Staf') ?></a>
  </div>
  <form method="post" action="<?= url('admin/staff/delete') ?>" data-bulk
        data-bulk-msg="<?= te('Padam {n} pengguna terpilih? Log audit mereka kekal tersimpan. Pengguna yang mempunyai rekod pengakuan polisi tidak akan dipadam tetapi dinyahaktifkan sebagai bukti pematuhan.') ?>"
        data-bulk-label="<?= te('pengguna dipilih') ?>">
  <?= csrf_field() ?>
  <div class="bulk-bar" data-bulk-bar hidden role="region" aria-live="polite">
    <span class="bulk-num" data-bulk-num>0</span>
    <span class="bulk-text"><b data-bulk-count></b><small><?= te('Tindakan untuk pengguna terpilih') ?></small></span>
    <span class="bulk-sep"></span>
    <button type="button" class="bulk-btn bulk-clear" data-bulk-clear><i class="fa-solid fa-xmark"></i><?= te('Batal pilihan') ?></button>
    <button type="button" class="bulk-btn bulk-del" data-bulk-delete><i class="fa-solid fa-trash-can"></i><?= te('Padam Terpilih') ?></button>
  </div>
  <div class="table-responsive">
    <table class="table tbl align-middle">
      <thead><tr><th class="bulk-col"><input class="form-check-input" type="checkbox" data-bulk-all title="<?= te('Pilih semua') ?>" aria-label="<?= te('Pilih semua') ?>"></th><th><?= te('Nama') ?></th><th><?= te('Jabatan') ?></th><th><?= te('Peranan') ?></th><th><?= te('Status') ?></th><th style="min-width:150px"><?= te('Pengakuan') ?></th><th><?= te('Log Masuk Terakhir') ?></th><th class="text-end"></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $u): $locked = $u['locked_until'] && strtotime($u['locked_until']) > time();
            $selectable = (int) $u['id'] !== (int) current_user()['id'] && $u['role'] !== 'superadmin' && ($super || is_member_role($u['role'])); ?>
        <tr>
          <td class="bulk-col"><?php if ($selectable): ?><input class="form-check-input bulk-box" type="checkbox" name="ids[]" value="<?= (int) $u['id'] ?>" aria-label="<?= te('Pilih') ?> <?= e($u['staff_no']) ?>"><?php endif; ?></td>
          <td><div class="who"><span class="who-av"><?= e(mb_substr($u['name'], 0, 1)) ?></span><span class="who-t"><b title="<?= e($u['name']) ?>"><?= e($u['name']) ?></b><small><code><?= e($u['staff_no']) ?></code> <?= e($u['email']) ?></small></span></div></td>
          <td><?= e($u['dept_name'] ?? '—') ?><div class="small text-muted"><?= e($u['position'] ?? '') ?></div></td>
          <td><?= badge($u['role']) ?></td>
          <td><?= badge($u['status']) ?><?= $locked ? ' <span class="bdg bdg-bad"><i class="fa-solid fa-lock"></i>' . te('Dikunci') . '</span>' : '' ?></td>
          <td><?php if (is_staff_role($u['role']) && $u['total']): ?><?= progress_bar(pct($u['done'], $u['total'])) ?><small class="text-muted"><?= (int) $u['done'] ?>/<?= (int) $u['total'] ?></small><?php else: ?><small class="text-muted">—</small><?php endif; ?></td>
          <td class="small"><?= fdt($u['last_login']) ?></td>
          <td class="text-end"><?php if ($super || is_member_role($u['role'])): ?><a class="btn btn-sm btn-light text-nowrap" href="<?= e(url('admin/staff/form', ['id' => $u['id']])) ?>"><i class="fa-solid fa-pen me-1"></i><?= te('Urus') ?></a><?php else: ?><span class="text-muted small" title="<?= te('Hanya Super Admin boleh mengurus akaun pentadbir') ?>"><i class="fa-solid fa-lock"></i></span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="8"><div class="empty"><i class="fa-solid fa-users-slash"></i><p><?= te('Tiada pengguna ditemui.') ?></p></div></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  </form>
  <?= pager($pg) ?>
</div>
