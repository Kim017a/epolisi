<?php
/** Paparan borang dalam talian yang telah dihantar. Pemboleh ubah: $f (forms_load) */
$fds = forms_fields($f['fields_json']);
$av = (array) json_decode((string) $f['answers'], true);
$cPts = forms_points($f['consent_text']);
$lPts = forms_points($f['law_text']);
?>
<div class="card-x bd-data">
  <div class="card-x-head">
    <h3><i class="fa-solid <?= e($f['tpl_icon'] ?: 'fa-file-lines') ?> me-2 text-muted"></i><?= tce($f['form_title'] ?: $f['tpl_name']) ?></h3>
    <code class="small"><?= e(forms_ref($f)) ?></code>
  </div>

  <?php foreach (forms_sections($fds) as $secName => $secFields): ?>
  <div class="bd-sec"><i class="fa-solid fa-list-check"></i><?= tce($secName) ?></div>
  <div class="bd-grid">
    <?php foreach ($secFields as $fd): $val = $av[$fd['key']] ?? ''; ?>
      <?php if ($fd['type'] === 'table'): ?>
        <div class="bd-wide"><small><?= tce($fd['label']) ?></small>
          <?php if (is_array($val) && $val): ?>
          <div class="table-responsive"><table class="table table-sm table-bordered fm-table mb-0">
            <thead><tr><th class="fm-no">#</th><?php foreach ($fd['options'] as $col): ?><th><?= tce($col) ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php foreach ($val as $i => $r): ?><tr><td class="fm-no"><?= $i + 1 ?></td><?php foreach ($fd['options'] as $c => $col): ?><td><?= nl2br(e((string) ($r[$c] ?? ''))) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
          </table></div>
          <?php else: ?><b><span class="text-muted fw-normal">—</span></b><?php endif; ?>
        </div>
      <?php else: $txt = forms_value_text($fd, $val); ?>
        <div class="<?= $fd['type'] === 'textarea' || $fd['key'] === 'full_name' ? 'bd-wide' : '' ?>"><small><?= tce($fd['label']) ?></small><b><?= $txt !== '' ? nl2br(e($txt)) : '<span class="text-muted fw-normal">—</span>' ?></b></div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>

  <?php if ($cPts): ?>
  <div class="bd-sec"><i class="fa-solid fa-file-signature"></i><?= e(tc($f['consent_title']) ?: t('Borang Persetujuan')) ?></div>
  <ol class="bd-terms bd-terms-sm"><?php foreach ($cPts as $p): ?><li><?= tce($p) ?></li><?php endforeach; ?></ol>
  <div class="bd-ticked"><i class="fa-solid fa-square-check"></i><?= te('Saya telah membaca, memahami dan bersetuju dengan semua perkara di atas.') ?></div>
  <?php endif; ?>

  <?php if ($lPts): ?>
  <div class="bd-sec"><i class="fa-solid fa-scale-balanced"></i><?= e(tc($f['law_title']) ?: t('Undang-undang & Peraturan')) ?></div>
  <ol class="bd-terms bd-terms-sm bd-terms-law"><?php foreach ($lPts as $p): ?><li><?= tce($p) ?></li><?php endforeach; ?></ol>
  <div class="bd-ticked"><i class="fa-solid fa-square-check"></i><?= te('Saya faham dan akan mematuhi undang-undang dan peraturan di atas. Saya sedar pelanggaran boleh menyebabkan tindakan diambil terhadap saya.') ?></div>
  <?php endif; ?>

  <div class="bd-sign"><i class="fa-solid fa-signature"></i><span><?= te('Diperakui secara dalam talian oleh {name} pada {date} (IP {ip}).', ['name' => $f['full_name'], 'date' => fdate($f['submitted_at'], 'd/m/Y H:i'), 'ip' => $f['ip_address'] ?: '—']) ?></span></div>
</div>
