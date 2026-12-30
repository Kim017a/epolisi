<?php
// Label pendek untuk cip modul (label penuh & penerangan dalam tooltip)
$short = ['dashboard' => 'Dashboard', 'policies' => 'Polisi', 'categories' => 'Kategori', 'staff' => 'Staf', 'departments' => 'Jabatan',
          'records' => 'Rekod', 'reports' => 'Laporan', 'logs' => 'Log Audit', 'forms' => 'Borang'];
$total = count(ADMIN_PERMISSIONS);
?>
<div class="acl-strip mb-3">
  <span class="acl-strip-ic"><i class="fa-solid fa-user-lock"></i></span>
  <p><?= te('Klik modul untuk beri atau tarik balik akses. Modul yang tidak dibenarkan disembunyikan daripada menu dan disekat oleh pelayan.') ?></p>
  <?php foreach ($supers as $s): ?>
    <a class="acl-super" href="<?= e(url('admin/staff/form', ['id' => $s['id']])) ?>" title="<?= te('Akses penuh kepada semua modul termasuk Kawalan Akses Admin.') ?>"><i class="fa-solid fa-crown"></i><?= e($s['name']) ?><small><?= te('Super Admin') ?></small></a>
  <?php endforeach; ?>
</div>

<?php if (!$admins): ?>
  <div class="card-x"><div class="empty"><i class="fa-solid fa-user-shield"></i><p><?= t('Belum ada akaun Admin. Cipta pengguna baharu dan pilih peranan <b>Admin</b>.') ?></p></div></div>
<?php else: ?>
<form method="post" action="<?= url('admin/access') ?>" data-confirm="<?= te('Simpan perubahan akses untuk semua admin dalam senarai?') ?>">
  <?= csrf_field() ?>
  <div class="card-x acl">
    <div class="acl-head">
      <h3><?= te('Akses Admin') ?> <span class="acx-count"><?= count($admins) ?></span></h3>
      <div class="d-flex align-items-center gap-2">
        <a class="btn btn-sm btn-light acl-add" href="<?= url('admin/staff/form') ?>"><i class="fa-solid fa-user-plus me-1"></i><?= te('Tambah Admin') ?></a>
        <button class="btn btn-sm btn-navy acl-savebtn" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-1"></i><?= te('Simpan Kebenaran') ?></button>
      </div>
    </div>
    <?php foreach ($admins as $a):
        $have = $map[(int) $a['id']] ?? [];
        $hr = ($a['dept_code'] ?? '') === HR_DEPT_CODE;
        $n = count(array_unique(array_merge($have, $hr ? ['staff'] : [])));
        $ini = mb_strtoupper(mb_substr(trim($a['name']), 0, 1)); ?>
      <div class="acl-row<?= $a['status'] !== 'active' ? ' is-off' : '' ?>" data-perm-row>
        <div class="acl-who">
          <span class="acl-av"><?= e($ini) ?></span>
          <div class="min-w-0">
            <a href="<?= e(url('admin/staff/form', ['id' => $a['id']])) ?>"><?= e($a['name']) ?></a>
            <small><?= e($a['staff_no']) ?> · <?= e($a['dept'] ?? '—') ?>
              <?php if ($hr): ?><span class="acl-hr"><?= te('HR') ?></span><?php endif; ?>
              <?php if ($a['status'] !== 'active'): ?><span class="acl-inact"><?= te('Tidak aktif') ?></span><?php endif; ?>
            </small>
          </div>
        </div>
        <div class="acl-chips">
          <?php foreach (ADMIN_PERMISSIONS as $k => [$label, $icon, $desc]): $auto = $hr && $k === 'staff'; ?>
            <?php if ($auto): ?>
              <?php if (in_array($k, $have, true)): ?><input type="hidden" name="perm[<?= (int) $a['id'] ?>][]" value="<?= $k ?>"><?php endif; ?>
              <span class="acl-chip acx-mod is-auto on" title="<?= te('Automatik untuk Admin Sumber Manusia') ?>"><i class="fa-solid fa-lock"></i><?= te($short[$k]) ?></span>
            <?php else: ?>
              <label class="acl-chip acx-mod" title="<?= te($label) ?> — <?= te($desc) ?>">
                <input class="perm-box" type="checkbox" name="perm[<?= (int) $a['id'] ?>][]" value="<?= $k ?>" <?= in_array($k, $have, true) ? 'checked' : '' ?> aria-label="<?= te('{module} untuk {name}', ['module' => t($label), 'name' => $a['name']]) ?>">
                <i class="fa-solid <?= $icon ?>"></i><?= te($short[$k]) ?>
              </label>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <div class="acl-side">
          <span class="acl-n" title="<?= te('Modul dibenarkan') ?>"><b data-perm-n><?= $n ?></b>/<?= $total ?></span>
          <label class="acl-all" title="<?= te('Beri semua akses') ?>"><input class="form-check-input" type="checkbox" data-perm-all><?= te('Semua') ?></label>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="acl-mobsave"><button class="btn btn-navy w-100" data-loading="<?= te('Menyimpan…') ?>"><i class="fa-solid fa-floppy-disk me-1"></i><?= te('Simpan Kebenaran') ?></button></div>
</form>
<?php endif; ?>
