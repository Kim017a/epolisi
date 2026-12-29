<?php
$fds = forms_fields($f['fields_json']);
$av = (array) json_decode((string) $f['answers'], true);
$byStep = array_column($approvals, null, 'step_no');
$cPts = forms_points($f['consent_text']);
$lPts = forms_points($f['law_text']);
$org = ($f['user_role'] === 'vendor' ? $f['company'] : $f['dept']) ?: '—';
?>
<header class="print-head">
  <div class="d-flex align-items-center gap-3"><span class="logo-lg"><img src="assets/img/logo.png" alt="<?= te('Logo e-Polisi MBAS') ?>"></span><div><h1 class="h5 mb-0"><?= tce($f['form_title'] ?: $f['tpl_name']) ?></h1><small><?= te('Majlis Bandaraya Alor Setar') ?> · e-Polisi MBAS</small></div></div>
  <div class="text-end small text-nowrap"><?= te('No. rujukan:') ?> <b><?= e(forms_ref($f)) ?></b><br><?= te('Dihantar:') ?> <?= fdate($f['submitted_at'], 'd/m/Y H:i') ?><br><?= te('Status:') ?> <b><?= te(['submitted' => 'Menunggu kelulusan', 'approved' => 'Diluluskan', 'rejected' => 'Ditolak'][$f['status']] ?? '—') ?></b><br><?= e($f['staff_no']) ?> · <?= e($org) ?></div>
</header>

<?php $L = 0; $letter = function () use (&$L) { return chr(65 + $L++); }; ?>
<?php foreach (forms_sections($fds) as $secName => $secFields): ?>
<h2 class="h6 mt-4"><?= $letter() ?>. <?= tce($secName) ?></h2>
<table class="table table-bordered table-sm">
  <?php $row = []; $flush = function () use (&$row) { if (!$row) return; echo '<tr>'; foreach ($row as [$l, $v]) echo '<th style="width:22%">' . e($l) . '</th><td' . (count($row) === 1 ? ' colspan="3"' : '') . '>' . $v . '</td>'; echo '</tr>'; $row = []; };
  $tables = [];
  foreach ($secFields as $fd) {
      if ($fd['type'] === 'table') { $tables[] = $fd; continue; }
      $txt = forms_value_text($fd, $av[$fd['key']] ?? '');
      $cellv = $txt !== '' ? nl2br(e($txt)) : '—';
      if ($fd['type'] === 'textarea' || $fd['key'] === 'full_name') { $flush(); $row = [[tc($fd['label']), $cellv]]; $flush(); continue; }
      $row[] = [tc($fd['label']), $cellv];
      if (count($row) === 2) $flush();
  }
  $flush(); ?>
</table>
<?php foreach ($tables as $fd): $val = is_array($av[$fd['key']] ?? null) ? $av[$fd['key']] : []; ?>
<table class="table table-bordered table-sm">
  <thead><tr><th style="width:6%">#</th><?php foreach ($fd['options'] as $col): ?><th><?= tce($col) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach ($val as $i => $r): ?><tr><td><?= $i + 1 ?></td><?php foreach ($fd['options'] as $c => $col): ?><td><?= nl2br(e((string) ($r[$c] ?? ''))) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  <?php if (!$val): ?><tr><td colspan="<?= count($fd['options']) + 1 ?>">—</td></tr><?php endif; ?>
  </tbody>
</table>
<?php endforeach; ?>
<?php endforeach; ?>

<?php if ($cPts): ?>
<h2 class="h6 mt-4"><?= $letter() ?>. <?= e(tc($f['consent_title']) ?: t('Borang Persetujuan')) ?></h2>
<ol class="small mb-2" type="a"><?php foreach ($cPts as $p): ?><li><?= tce($p) ?></li><?php endforeach; ?></ol>
<p class="small fw-semibold"><span class="pr-box">✓</span><?= te('Saya telah membaca, memahami dan bersetuju dengan semua perkara di atas.') ?></p>
<?php endif; ?>

<?php if ($lPts): ?>
<h2 class="h6 mt-4"><?= $letter() ?>. <?= e(tc($f['law_title']) ?: t('Undang-undang & Peraturan')) ?></h2>
<ol class="small mb-2"><?php foreach ($lPts as $p): ?><li><?= tce($p) ?></li><?php endforeach; ?></ol>
<p class="small fw-semibold"><span class="pr-box">✓</span><?= te('Saya faham dan akan mematuhi undang-undang dan peraturan di atas. Saya sedar pelanggaran boleh menyebabkan tindakan diambil terhadap saya.') ?></p>
<?php endif; ?>

<?php
// Blok tandatangan: pemohon + setiap peringkat kelulusan (dua lajur)
$blocks = [[t('Dimohon oleh'), $f['full_name'], t('Diperakui secara dalam talian'), fdate($f['submitted_at'], 'd/m/Y'), null]];
foreach ($steps as $i => $label) {
    $a = $byStep[$i] ?? null;
    $dec = $a ? ($a['decision'] === 'approved' ? ($i === count($steps) - 1 ? t('LULUS') : t('DISOKONG')) : t('DITOLAK')) : null;
    $blocks[] = [tc($label), $a ? ($a['officer_name'] ?: $a['actor']) : '', $a ? t('Direkod dalam sistem oleh {by}', ['by' => $a['actor'] ?? '—']) : '', $a ? fdate($a['acted_at'], 'd/m/Y') : '', $a ? [$dec, $a['remarks']] : false];
}
?>
<table class="table table-bordered table-sm pr-signtbl mt-4">
  <?php foreach (array_chunk($blocks, 2) as $pair): ?>
  <tr><?php foreach ($pair as $b): ?><th colspan="2" class="pr-signhead"><?= e($b[0]) ?></th><?php endforeach; ?><?php if (count($pair) === 1): ?><th colspan="2" class="pr-signhead"><?= te('Catatan') ?></th><?php endif; ?></tr>
  <tr><?php foreach ($pair as $b): ?><th style="width:14%"><?= te('Nama') ?></th><td style="width:36%"><b><?= e($b[1]) ?></b></td><?php endforeach; ?><?php if (count($pair) === 1): ?><td colspan="2" rowspan="4"></td><?php endif; ?></tr>
  <tr><?php foreach ($pair as $b): ?><th><?= te('Tandatangan') ?></th><td class="<?= $b[2] === '' ? 'pr-tall' : 'small text-muted' ?>"><?= e($b[2]) ?></td><?php endforeach; ?></tr>
  <tr><?php foreach ($pair as $b): ?><th><?= te('Tarikh') ?></th><td><?= e($b[3]) ?></td><?php endforeach; ?></tr>
  <tr><?php foreach ($pair as $b): ?><th><?= te('Keputusan') ?></th><td><?php if ($b[4] === null): ?>—<?php elseif ($b[4]): ?><b><?= e($b[4][0]) ?></b><?= $b[4][1] ? '<div class="small">' . nl2br(e($b[4][1])) . '</div>' : '' ?><?php else: ?><span class="pr-box"></span><?= te('LULUS') ?> &nbsp; <span class="pr-box"></span><?= te('DITOLAK') ?><?php endif; ?></td><?php endforeach; ?></tr>
  <?php endforeach; ?>
</table>
<?php if ($f['file_name']): ?><p class="small text-muted mt-3"><?= te('Lampiran: {name}', ['name' => $f['file_name']]) ?></p><?php endif; ?>
