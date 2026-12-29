<?php
$cls = fn($a) => match (true) {
    str_contains($a, 'FAIL') || str_contains($a, 'DENIED') || str_contains($a, 'LOCK') || str_starts_with($a, 'DELETE') => 'bdg-bad',
    $a === 'ACKNOWLEDGE' => 'bdg-ok',
    str_starts_with($a, 'LOGIN') || $a === 'LOGOUT' => 'bdg-new',
    default => 'bdg-mute',
};
?>
<div class="card-x">
  <form class="d-flex gap-2 flex-wrap align-items-end mb-3" method="get">
    <input type="hidden" name="r" value="admin/logs">
    <div><label class="form-label small mb-1" for="action"><?= te('Tindakan') ?></label>
      <select class="form-select form-select-sm" id="action" name="action" data-autosubmit><option value=""><?= te('Semua') ?></option><?php foreach ($actions as $a): ?><option <?= $f['action'] === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
    <div><label class="form-label small mb-1" for="from"><?= te('Dari') ?></label><input class="form-control form-control-sm" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
    <div><label class="form-label small mb-1" for="to"><?= te('Hingga') ?></label><input class="form-control form-control-sm" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
    <div><label class="form-label small mb-1" for="q"><?= te('Carian') ?></label><input class="form-control form-control-sm" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="<?= te('Pengguna, keterangan, IP') ?>"></div>
    <button class="btn btn-sm btn-outline-navy"><?= te('Tapis') ?></button>
    <?php if (array_filter($f)): ?><a class="btn-reset btn-reset-sm" href="<?= url('admin/logs') ?>" title="<?= te('Kosongkan semua penapis') ?>"><i class="fa-solid fa-rotate-left"></i><?= te('Set semula') ?></a><?php endif; ?>
  </form>
  <div class="alert alert-light border small py-2"><i class="fa-solid fa-lock me-1"></i><?= te('Log audit dilindungi oleh TRIGGER pangkalan data — tidak boleh diubah atau dipadam oleh sesiapa melalui aplikasi.') ?></div>
  <div class="table-responsive">
    <table class="table tbl tbl-sm align-middle">
      <thead><tr><th><?= te('Masa') ?></th><th><?= te('Pengguna') ?></th><th><?= te('Tindakan') ?></th><th><?= te('Keterangan') ?></th><th><?= te('Alamat IP') ?></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $l): ?>
        <tr>
          <td class="small text-nowrap"><?= fdate($l['created_at'], 'd/m/Y H:i:s') ?></td>
          <td><?php if ($l['name']): ?><div class="who"><span class="who-av"><?= e(mb_substr($l['name'], 0, 1)) ?></span><span class="who-t"><b title="<?= e($l['name']) ?>"><?= e($l['name']) ?></b><small><?= e($l['staff_no']) ?><?= (int) $l['actor_deleted'] ? ' · <span class="text-danger"><i class="fa-solid fa-user-slash me-1"></i>' . te('akaun dipadam') . '</span>' : '' ?></small></span></div><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
          <td><span class="bdg <?= $cls($l['action']) ?>"><?= e($l['action']) ?></span><div class="small text-muted mt-1"><?= e($l['module']) ?></div></td>
          <td class="small"><?= e(tl($l['description'])) ?></td>
          <td class="small text-muted"><?= e($l['ip_address']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= te('Tiada log.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($pg) ?>
</div>
