<div class="card-x">
  <div class="card-x-head">
    <h3><?= te('{n} rekod pengakuan', ['n' => count($rows)]) ?></h3>
    <span class="small text-muted"><i class="fa-solid fa-lock me-1"></i><?= te('Rekod rasmi — tidak boleh diubah atau dipadam') ?></span>
  </div>
  <?php if (!$rows): ?>
    <div class="empty"><i class="fa-regular fa-clipboard"></i><p><?= te('Anda belum membuat sebarang pengakuan.') ?></p><a class="btn btn-navy btn-sm" href="<?= url('staff/policies') ?>"><?= te('Lihat polisi') ?></a></div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table tbl align-middle">
      <thead><tr><th><?= te('No. Rujukan Pengakuan') ?></th><th><?= te('Polisi') ?></th><th><?= te('Versi Diakui') ?></th><th><?= te('Tarikh & Masa') ?></th><th><?= te('Status') ?></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><code>ACK-<?= str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT) ?></code></td>
          <td><b class="text-navy"><?= e($r['title']) ?></b><div class="small text-muted"><?= e($r['ref_no']) ?> · <?= e($r['cat_name']) ?></div></td>
          <td><span class="ver">v<?= e($r['policy_version']) ?></span><?php if ($r['policy_version'] !== $r['current_version'] && $r['policy_status'] === 'active'): ?><div class="small text-warning-emphasis"><?= te('Versi semasa: v{version}', ['version' => $r['current_version']]) ?></div><?php endif; ?></td>
          <td><?= fdt($r['acknowledged_at']) ?></td>
          <td><?= badge('completed') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
