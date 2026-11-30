<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();
$uid = (int)$u['id'];

// open one notification: mark it read and follow its link (only to an internal path)
if (isset($_GET['open'])) {
    $n = one("SELECT * FROM notifications WHERE id=? AND user_id=?", [(int)$_GET['open'], $uid]);
    if ($n) {
        q("UPDATE notifications SET read_at=NOW() WHERE id=? AND read_at IS NULL", [$n['id']]);
        if ($n['link'] !== '' && !preg_match('~^[a-z]+:|^//~i', $n['link'])) redirect($n['link']);
    }
    redirect('notifications.php');
}
if (is_post()) {
    verify_csrf();
    q("UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL", [$uid]);
    redirect('notifications.php');
}
$list = all("SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 100", [$uid]);
page_header('Notifications');
?>
<div class="container py-2" style="max-width:760px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="section-title h3 mb-0">Notifications</h1>
    <form method="post"><?= csrf_field() ?><button class="btn btn-light btn-sm"><i class="bi bi-check2-all"></i> Mark all read</button></form>
  </div>
  <div class="card-soft p-2">
    <?php foreach ($list as $n): ?>
      <a class="notif-item <?= $n['read_at'] ? '' : 'unread' ?>" href="<?= url('notifications.php?open=' . (int)$n['id']) ?>"><i class="bi <?= e($n['icon']) ?>"></i><span><?= e($n['body']) ?><br><span class="small text-secondary"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></span></span></a>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="empty"><i class="bi bi-bell"></i>No notifications yet. You'll hear about exam unlocks, certificates, replies and announcements here.</div><?php endif; ?>
  </div>
</div>
<?php page_footer();
