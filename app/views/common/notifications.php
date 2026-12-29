<div class="card-x">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills pills-x">
      <li class="nav-item"><a class="nav-link <?= $filter === 'all' ? 'active' : '' ?>" href="<?= url('notifications') ?>"><?= te('Semua') ?></a></li>
      <li class="nav-item"><a class="nav-link <?= $filter === 'unread' ? 'active' : '' ?>" href="<?= url('notifications', ['f' => 'unread']) ?>"><?= te('Belum dibaca') ?> <span class="cnt"><?= unread_count((int) current_user()['id']) ?></span></a></li>
    </ul>
    <form method="post" action="<?= url('notifications/readall') ?>"><?= csrf_field() ?>
      <button class="btn btn-sm btn-outline-navy"><i class="fa-solid fa-check-double me-1"></i><?= te('Tanda semua sebagai dibaca') ?></button>
    </form>
  </div>
  <?php if ($keep = (int) config('notification_keep_days', 0)): ?>
    <p class="small text-muted mb-3"><i class="fa-regular fa-clock me-1"></i><?= te('Notifikasi dipadam secara automatik selepas {n} hari.', ['n' => $keep]) ?></p>
  <?php endif; ?>
  <?php if (!$pg['rows']): ?>
    <div class="empty"><i class="fa-regular fa-bell-slash"></i><p><?= te('Tiada notifikasi.') ?></p></div>
  <?php endif; ?>
  <div class="notif-list">
  <?php foreach ($pg['rows'] as $n): ?>
    <a class="nl-item <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= e(url('notifications/open', ['id' => $n['id']])) ?>">
      <span class="nl-ic"><i class="fa-solid <?= str_starts_with($n['title'], 'Peringatan') ? 'fa-bell' : (str_starts_with($n['title'], 'Pengakuan') ? 'fa-circle-check' : 'fa-file-circle-plus') ?>"></i></span>
      <span class="flex-grow-1"><b><?= e(tn($n['title'])) ?></b><span><?= e(tn($n['message'])) ?></span></span>
      <small class="text-nowrap text-muted"><?= e(time_ago($n['created_at'])) ?></small>
    </a>
  <?php endforeach; ?>
  </div>
  <?= pager($pg) ?>
</div>
