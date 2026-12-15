<?php
/**
 * Kad agihan kepada pelajar intern.
 * Pemboleh ubah: $canIntern (bool), $internOn (bool), $internCount (int)
 * Hanya Admin Sumber Manusia / Super Admin boleh menanda kad ini.
 */
?>
<div class="intern-pick<?= $canIntern ? '' : ' locked' ?><?= $internOn ? ' on' : '' ?>">
  <?php if ($canIntern): ?>
    <label class="intern-card">
      <input type="checkbox" name="interns" value="1" data-intern-toggle <?= $internOn ? 'checked' : '' ?>>
      <span class="intern-ic"><i class="fa-solid fa-user-graduate"></i></span>
      <span class="intern-txt">
        <b><?= te('Pelajar Intern') ?></b>
        <small><?= te('{n} intern aktif · intern hanya menerima polisi yang ditanda di sini', ['n' => $internCount]) ?></small>
      </span>
      <span class="intern-tick"><i class="fa-solid fa-check"></i></span>
    </label>
  <?php else: ?>
    <div class="intern-card">
      <span class="intern-ic"><i class="fa-solid fa-user-graduate"></i></span>
      <span class="intern-txt">
        <b><?= te('Pelajar Intern') ?>
          <?php if ($internOn): ?><span class="intern-state"><i class="fa-solid fa-check me-1"></i><?= te('Diagihkan') ?></span><?php endif; ?>
        </b>
        <small><i class="fa-solid fa-lock me-1"></i><?= te('Hanya Admin Sumber Manusia boleh mengagihkan polisi kepada intern.') ?></small>
      </span>
    </div>
  <?php endif; ?>
</div>
