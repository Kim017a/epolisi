<?php
/** Garis masa kelulusan. Pemboleh ubah: $f, $steps, $approvals */
$byStep = array_column($approvals, null, 'step_no');
$curStep = $f['status'] === 'submitted' ? count($approvals) : -1;
$rejected = $f['status'] === 'rejected';
?>
<ol class="fm-steps">
  <li class="done">
    <span class="fm-dot"><i class="fa-solid fa-paper-plane"></i></span>
    <div><b><?= te('Borang diisi & dihantar') ?></b>
      <small><?= $f['submitted_at'] ? e($f['full_name']) . ' · ' . fdate($f['submitted_at'], 'd/m/Y H:i') : te('Menunggu pemohon mengisi borang') ?></small></div>
  </li>
  <?php foreach ($steps as $i => $label): $a = $byStep[$i] ?? null;
    $cls = $a ? ($a['decision'] === 'approved' ? 'done' : 'rej') : ($i === $curStep ? 'cur' : ($rejected ? 'skip' : 'todo'));
    $ic = ['done' => 'fa-check', 'rej' => 'fa-xmark', 'cur' => 'fa-hourglass-half', 'skip' => 'fa-minus', 'todo' => 'fa-circle'][$cls]; ?>
  <li class="<?= $cls ?>">
    <span class="fm-dot"><i class="fa-solid <?= $ic ?>"></i></span>
    <div>
      <b><?= tce($label) ?></b>
      <?php if ($a): ?>
        <small><span class="fm-dec"><?= $a['decision'] === 'approved' ? ($i === count($steps) - 1 ? te('Diluluskan') : te('Disokong')) : te('Ditolak') ?></span> · <?= e($a['officer_name'] ?: $a['actor']) ?> · <?= fdate($a['acted_at'], 'd/m/Y H:i') ?></small>
        <?php if ($a['remarks']): ?><p class="fm-remark"><i class="fa-solid fa-quote-left"></i><?= nl2br(e($a['remarks'])) ?></p><?php endif; ?>
        <?php if ($a['actor'] && $a['officer_name'] && mb_strtoupper($a['actor']) !== mb_strtoupper($a['officer_name'])): ?><small class="d-block text-muted"><?= te('Direkod oleh {by}', ['by' => $a['actor']]) ?></small><?php endif; ?>
      <?php elseif ($cls === 'cur'): ?><small><?= te('Sedang menunggu keputusan') ?></small>
      <?php elseif ($cls === 'skip'): ?><small><?= te('Tidak diteruskan') ?></small>
      <?php else: ?><small><?= te('Belum sampai peringkat ini') ?></small><?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ol>
