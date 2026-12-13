<div class="card-x">
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2 flex-wrap" method="get">
      <input type="hidden" name="r" value="admin/policies">
      <div class="input-icon input-icon-sm"><i class="fa-solid fa-magnifying-glass"></i><input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="<?= te('Cari tajuk / no. rujukan') ?>"></div>
      <select class="form-select form-select-sm w-auto" name="cat" data-autosubmit><?= options($cats, $cat, 'id', 'name', t('Semua kategori')) ?></select>
      <select class="form-select form-select-sm w-auto" name="status" data-autosubmit>
        <option value=""><?= te('Semua status') ?></option>
        <?php foreach (['active' => 'Aktif', 'draft' => 'Draf', 'archived' => 'Arkib'] as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= te($l) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-navy"><?= te('Tapis') ?></button>
      <?php if ($q || $cat || $status): ?><a class="btn btn-sm btn-link" href="<?= url('admin/policies') ?>"><?= te('Set semula') ?></a><?php endif; ?>
    </form>
    <a class="btn btn-navy" href="<?= url('admin/policy/form') ?>"><i class="fa-solid fa-plus me-1"></i><?= te('Tambah Polisi') ?></a>
  </div>

  <div class="table-responsive">
    <table class="table tbl align-middle">
      <thead><tr><th><?= te('No. Rujukan') ?></th><th><?= te('Tajuk Polisi') ?></th><th><?= te('Kategori') ?></th><th><?= te('Versi') ?></th><th><?= te('Berkuat Kuasa') ?></th><th><?= te('Status') ?></th><th style="min-width:150px"><?= te('Pengakuan') ?></th><th class="text-end"><?= te('Tindakan') ?></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $p): ?>
        <tr>
          <td class="text-nowrap"><code><?= e($p['ref_no']) ?></code></td>
          <td><a class="fw-semibold" href="<?= e(url('admin/policy/show', ['id' => $p['id']])) ?>"><?= e($p['title']) ?></a><div class="small text-muted"><?= te('{n} versi', ['n' => (int) $p['versions']]) ?> · <?= (int) $p['allow_download'] ? te('muat turun dibenarkan') : te('tanpa muat turun') ?></div></td>
          <td><?= e($p['cat_name']) ?></td>
          <td><span class="ver">v<?= e($p['version']) ?></span></td>
          <td><?= fdate($p['effective_date']) ?></td>
          <td><?= badge($p['status']) ?></td>
          <td><?php if ($p['total']): ?><?= progress_bar(pct($p['done'], $p['total'])) ?><small class="text-muted"><?= te('{done}/{total} staf', ['done' => (int) $p['done'], 'total' => (int) $p['total']]) ?></small><?php else: ?><small class="text-muted"><?= te('Belum diagihkan') ?></small><?php endif; ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-light" href="<?= e(url('admin/policy/show', ['id' => $p['id']])) ?>" title="<?= te('Lihat & agih') ?>"><i class="fa-solid fa-eye"></i></a>
            <a class="btn btn-sm btn-light" href="<?= e(url('admin/policy/form', ['id' => $p['id']])) ?>" title="<?= te('Edit') ?>"><i class="fa-solid fa-pen"></i></a>
            <form class="d-inline" method="post" action="<?= url('admin/policy/delete') ?>" data-confirm="<?= te('Padam polisi {ref}? Tindakan ini tidak boleh dibatalkan.', ['ref' => $p['ref_no']]) ?>">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button class="btn btn-sm btn-light text-danger" title="<?= te('Padam') ?>"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="8"><div class="empty"><i class="fa-regular fa-folder-open"></i><p><?= te('Tiada polisi ditemui.') ?></p></div></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($pg) ?>
</div>
