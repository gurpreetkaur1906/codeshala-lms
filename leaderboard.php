<?php
require __DIR__ . '/inc/bootstrap.php';

$period = ($_GET['period'] ?? 'week') === 'all' ? 'all' : 'week';
$where = $period === 'week' ? 'AND x.created_at >= CURDATE() - INTERVAL 6 DAY' : '';
$rows = all("SELECT us.id, us.name, us.public_profile, SUM(x.points) AS xp, COUNT(DISTINCT CASE WHEN x.kind='lesson' THEN x.ref END) AS lessons
             FROM xp_events x JOIN users us ON us.id=x.user_id
             WHERE us.role='student' AND us.status='active' $where
             GROUP BY us.id ORDER BY xp DESC, us.id LIMIT 20");
$me = current_user();
page_header('Leaderboard', 'leaderboard.php');
?>
<div class="container py-2" style="max-width:820px">
  <div class="text-center mb-4">
    <span class="eyebrow"><i class="bi bi-trophy"></i> Leaderboard</span>
    <h1 class="section-title display-6 mt-2">Top learners</h1>
    <p class="text-secondary">XP comes from completing lessons, practice quizzes, exams and helping others. Learners who hide their profile appear as "Anonymous learner".</p>
    <div class="btn-group" role="group" aria-label="Period">
      <a class="btn btn-sm <?= $period === 'week' ? 'btn-primary' : 'btn-light' ?>" href="?period=week">This week</a>
      <a class="btn btn-sm <?= $period === 'all' ? 'btn-primary' : 'btn-light' ?>" href="?period=all">All time</a>
    </div>
  </div>
  <div class="card-soft p-2 p-md-3">
    <?php foreach ($rows as $i => $r): $isMe = $me && (int)$me['id'] === (int)$r['id']; $show = $r['public_profile'] || $isMe; $lvl = level_info(user_xp((int)$r['id'])); ?>
      <div class="lb-row <?= $isMe ? 'me' : '' ?>">
        <span class="rank"><?= $i + 1 ?></span>
        <span class="d-flex align-items-center gap-2">
          <span class="avatar" style="background:<?= $show ? avatar_color($r['name']) : '#9A938A' ?>"><?= $show ? e(initials($r['name'])) : '?' ?></span>
          <span><?php if ($show && $r['public_profile']): ?><a class="fw-semibold text-reset" href="<?= url('profile.php?id=' . (int)$r['id']) ?>"><?= e($r['name']) ?></a><?php else: ?><span class="fw-semibold"><?= $show ? e($r['name']) : 'Anonymous learner' ?></span><?php endif; ?>
            <?= $isMe ? '<span class="chip chip-primary ms-1">You</span>' : '' ?>
            <br><span class="small text-secondary">Level <?= $lvl['level'] ?> · <?= e($lvl['title']) ?> · <?= (int)$r['lessons'] ?> lessons</span></span>
        </span>
        <span class="mono fw-bold text-nowrap"><?= (int)$r['xp'] ?> XP</span>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><div class="empty"><i class="bi bi-trophy"></i>No XP earned <?= $period === 'week' ? 'this week' : 'yet' ?>. Complete a lesson to be first on the board!</div><?php endif; ?>
  </div>
</div>
<?php page_footer();
