<?php
/**
 * Pemilih jabatan gaya kad (seperti panel Akses Modul Admin).
 * Pemboleh ubah: $depts (id, code, name, staff), $selected (int[]), $invalid (bool)
 */
$deptIcon = function (string $code): string {
    $map = ['PENT' => 'fa-building-columns', 'KEW' => 'fa-coins', 'ICT' => 'fa-laptop-code', 'SM' => 'fa-people-group',
            'KEJ' => 'fa-helmet-safety', 'UND' => 'fa-scale-balanced', 'MEK' => 'fa-gears', 'INT' => 'fa-user-graduate'];
    return $map[strtoupper($code)] ?? 'fa-building';
};
?>
<div class="perm-panel dept-panel<?= !empty($invalid) ? ' is-invalid' : '' ?>" data-dept-pick>
  <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
    <div>
      <b class="text-navy"><i class="fa-solid fa-building-user me-1"></i><?= te('Pilih Jabatan') ?></b>
      <div class="small text-muted"><?= te('Pilih jabatan yang boleh melihat polisi ini.') ?> <span data-dept-count></span></div>
    </div>
    <label class="form-check small mb-0"><input class="form-check-input" type="checkbox" data-dept-all> <?= te('Pilih semua') ?></label>
  </div>
  <div class="perm-grid">
    <?php foreach ($depts as $d): ?>
      <label class="perm-item">
        <input class="form-check-input" type="checkbox" name="departments[]" value="<?= (int) $d['id'] ?>" <?= in_array((int) $d['id'], $selected, true) ? 'checked' : '' ?>>
        <span>
          <i class="fa-solid <?= $deptIcon((string) $d['code']) ?>"></i>
          <b><?= e($d['name']) ?></b>
          <small><?= e($d['code']) ?> · <?= te('{n} staf aktif', ['n' => (int) $d['staff']]) ?></small>
        </span>
      </label>
    <?php endforeach; ?>
    <?php if (!$depts): ?><small class="text-muted"><?= te('Tiada jabatan aktif.') ?></small><?php endif; ?>
  </div>
</div>
