<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
$uid = (int)$u['id'];
expire_overdue_attempts($uid);

$courses = all("SELECT c.* FROM enrollments en JOIN courses c ON c.id=en.course_id WHERE en.student_id=? AND en.status='active' ORDER BY en.enrolled_at DESC", [$uid]);
$level = level_info(user_xp($uid));
$streak = streak_info($uid);
$badges = badges($uid);
$earned = count(array_filter($badges, fn($b) => $b['earned']));
$certCount = (int)scalar("SELECT COUNT(*) FROM certificates WHERE student_id=? AND status='active'", [$uid]);
$myIds = array_map('intval', array_column($courses, 'id')) ?: [0];
$rank = (int)scalar("SELECT COUNT(*)+1 FROM (SELECT user_id, SUM(points) p FROM xp_events WHERE created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY user_id) t
                     WHERE t.p > (SELECT COALESCE(SUM(points),0) FROM xp_events WHERE user_id=? AND created_at >= CURDATE() - INTERVAL 6 DAY)", [$uid]);

// course rows: progress, exam state, next lesson
$rows = [];
foreach ($courses as $c) {
    $p = course_progress($uid, (int)$c['id']);
    $pm = lesson_progress_map($uid, (int)$c['id']);
    $next = null;
    foreach (course_lessons((int)$c['id']) as $l) if ($l['required'] && empty($pm[$l['id']]['completed_at'])) { $next = $l; break; }
    $rows[] = ['c' => $c, 'p' => $p, 'next' => $next, 'elig' => exam_eligibility($uid, (int)$c['id']),
        'cert' => one("SELECT certificate_number FROM certificates WHERE student_id=? AND course_id=? AND status='active'", [$uid, $c['id']]),
        'lessons' => (int)scalar("SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=?", [$c['id']])];
}
$resume = one("SELECT c.id, l.id lesson_id, l.title FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id JOIN modules m ON m.id=l.module_id JOIN courses c ON c.id=m.course_id
               WHERE lp.student_id=? AND lp.completed_at IS NULL ORDER BY lp.updated_at DESC LIMIT 1", [$uid]);

// calendar month (?m=YYYY-MM), login days highlighted
$ym = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
$first = new DateTime($ym . '-01');
$loginDays = login_days_in_month($uid, $ym);
$prevM = (clone $first)->modify('-1 month')->format('Y-m');
$nextM = (clone $first)->modify('+1 month')->format('Y-m');
$monthLogins = count($loginDays);

// reminders: real, actionable items
$reminders = [];
foreach ($rows as $r) {
    if ($r['elig']['ok'] && !$r['cert']) $reminders[] = ['bi-unlock', 'Final exam unlocked', $r['c']['title'], url('student/exam.php?course=' . (int)$r['c']['id'])];
}
if (!$streak['active_today']) $reminders[] = ['bi-fire', $streak['current'] ? 'Keep your ' . $streak['current'] . '-day streak' : 'Start a learning streak', 'Watch one lesson today', $resume ? url('student/learn.php?course=' . (int)$resume['id'] . '&lesson=' . (int)$resume['lesson_id']) : url('courses.php')];
foreach (all("SELECT a.title, a.created_at FROM announcements a WHERE a.course_id IS NULL OR a.course_id IN (" . implode(',', $myIds) . ") ORDER BY a.created_at DESC LIMIT 2") as $a) $reminders[] = ['bi-megaphone', $a['title'], date('d M Y', strtotime($a['created_at'])), url('notifications.php')];
foreach (all("SELECT body, link, created_at FROM notifications WHERE user_id=? AND read_at IS NULL ORDER BY id DESC LIMIT 2", [$uid]) as $n) $reminders[] = ['bi-bell', mb_strimwidth($n['body'], 0, 60, '…'), date('d M, H:i', strtotime($n['created_at'])), url('notifications.php')];
$reminders = array_slice($reminders, 0, 5);

$grads = ['g-blue', 'g-mid', 'g-pink'];
page_header('Dashboard', 'student/dashboard.php');
?>
<div class="row g-4">
  <div class="col-xl-8 col-xxl-9">
    <!-- welcome -->
    <div class="hello-card mb-4">
      <div>
        <h1>Welcome back, <?= e(explode(' ', $u['name'])[0]) ?>!</h1>
        <p><?php if ($resume): ?>Pick up where you left off: <strong><?= e($resume['title']) ?></strong>.<?php elseif ($rows): ?>You're doing great. Keep learning a little every day to grow your streak.<?php else: ?>Join your first course and start learning to code today. It's free.<?php endif; ?></p>
        <?php if ($resume): ?><a class="btn btn-primary" href="<?= url('student/learn.php?course=' . (int)$resume['id'] . '&lesson=' . (int)$resume['lesson_id']) ?>">Continue lesson</a>
        <?php else: ?><a class="btn btn-primary" href="<?= url('courses.php') ?>">Browse courses</a><?php endif; ?>
      </div>
      <div class="hello-art" aria-hidden="true"><div class="book b1"></div><div class="book b2"></div><div class="book b3"></div><div class="sheet"></div></div>
    </div>

    <!-- classes -->
    <div class="section-head" id="classes"><h2>My Classes</h2><a class="view-all" href="<?= url('courses.php') ?>">Browse all <i class="bi bi-chevron-right"></i></a></div>
    <div class="row g-3 mb-4">
      <?php foreach ($rows as $i => $r): $c = $r['c']; ?>
        <div class="col-sm-6 col-lg-4">
          <a class="class-card <?= $grads[$i % 3] ?> h-100" href="<?= url('student/learn.php?course=' . (int)$c['id']) ?>">
            <span class="tag"><?= e($c['subject']) ?></span>
            <div class="t"><?= e($c['title']) ?></div>
            <div class="meta"><i class="bi bi-collection-play"></i> <?= $r['lessons'] ?> lessons · <?= $r['p']['done'] ?>/<?= $r['p']['total'] ?> done</div>
            <div class="meta mb-3"><i class="bi <?= $r['cert'] ? 'bi-award-fill' : ($r['elig']['ok'] ? 'bi-unlock' : 'bi-lock') ?>"></i> <?= $r['cert'] ? 'Certified' : ($r['elig']['ok'] ? 'Final exam unlocked' : 'Exam locked') ?></div>
            <div class="bar"><i style="width:<?= $r['p']['pct'] ?>%"></i></div>
          </a>
        </div>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="col-12"><div class="card-soft empty"><i class="bi bi-journal-plus"></i>You haven't joined a course yet.<br><a class="btn btn-primary mt-3" href="<?= url('courses.php') ?>">Browse courses</a></div></div><?php endif; ?>
    </div>

    <!-- lessons table -->
    <?php if ($rows): ?>
    <div class="section-head"><h2>Lessons</h2><a class="view-all" href="<?= url('student/progress.php') ?>">View all <i class="bi bi-chevron-right"></i></a></div>
    <div class="card-soft p-2 mb-4"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Course</th><th>Next lesson</th><th>Duration</th><th>Progress</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $c = $r['c']; ?>
        <tr>
          <td class="fw-bold"><?= e($c['title']) ?></td>
          <td><?php if ($r['next']): ?><a href="<?= url('student/learn.php?course=' . (int)$c['id'] . '&lesson=' . (int)$r['next']['id']) ?>"><?= e($r['next']['title']) ?></a><?php else: ?><span class="text-secondary">All lessons done</span><?php endif; ?></td>
          <td class="text-secondary"><?= $r['next'] ? fmt_duration((int)$r['next']['duration_seconds']) : '—' ?></td>
          <td style="min-width:120px"><?= progress_bar($r['p']['pct']) ?><span class="small text-secondary"><?= round($r['p']['pct']) ?>%</span></td>
          <td>
            <?php if ($r['cert']): ?><a class="dot-status green" href="<?= url('student/certificate.php?no=' . rawurlencode($r['cert']['certificate_number'])) ?>">Certified</a>
            <?php elseif ($r['elig']['ok']): ?><a class="dot-status pink" href="<?= url('student/exam.php?course=' . (int)$c['id']) ?>">Take exam</a>
            <?php elseif ($r['p']['done']): ?><span class="dot-status">In progress</span>
            <?php else: ?><span class="dot-status grey">Not started</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div></div>
    <?php endif; ?>

    <!-- stats -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3"><div class="card-soft stat d-flex gap-3 align-items-center h-100"><span class="ic" style="background:var(--accent-soft);color:var(--accent)"><i class="bi bi-fire"></i></span><div><div class="num"><?= $streak['current'] ?></div><div class="lbl">day streak</div></div></div></div>
      <div class="col-6 col-lg-3"><div class="card-soft stat d-flex gap-3 align-items-center h-100"><span class="ic" style="background:var(--gold-soft);color:var(--gold)"><i class="bi bi-gem"></i></span><div><div class="num"><?= $level['xp'] ?></div><div class="lbl">XP · level <?= $level['level'] ?></div></div></div></div>
      <div class="col-6 col-lg-3"><a class="card-soft stat d-flex gap-3 align-items-center h-100 text-reset" href="<?= url('leaderboard.php') ?>"><span class="ic" style="background:var(--brand-soft);color:var(--brand)"><i class="bi bi-trophy"></i></span><div><div class="num">#<?= $rank ?></div><div class="lbl">rank this week</div></div></a></div>
      <div class="col-6 col-lg-3"><a class="card-soft stat d-flex gap-3 align-items-center h-100 text-reset" href="<?= url('student/certificates.php') ?>"><span class="ic" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-award"></i></span><div><div class="num"><?= $certCount ?></div><div class="lbl">certificates</div></div></a></div>
    </div>

    <!-- badges -->
    <div class="section-head" id="achievements"><h2>Badges <span class="chip chip-accent ms-1"><?= $earned ?>/<?= count($badges) ?></span></h2></div>
    <div class="row g-3">
      <?php foreach ($badges as $b): ?>
        <div class="col-6 col-sm-4 col-lg-3 col-xxl-2"><div class="badge-tile <?= $b['earned'] ? 'earned' : '' ?>" title="<?= e($b['desc']) ?>">
          <div class="medal"><i class="bi <?= e($b['icon']) ?>"></i></div><div class="t"><?= e($b['title']) ?></div><div class="d"><?= e($b['desc']) ?></div>
        </div></div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- right rail -->
  <div class="col-xl-4 col-xxl-3">
    <div class="right-rail">
      <div class="text-center">
        <div class="profile-pic"><?= e(initials($u['name'])) ?></div>
        <div class="fw-bold fs-5"><?= e($u['name']) ?></div>
        <div class="text-secondary small mb-2">Student · Level <?= $level['level'] ?> <?= e($level['title']) ?></div>
        <a class="btn btn-primary btn-sm px-4" href="<?= url('profile.php?id=' . $uid) ?>">Profile</a>
        <div class="mt-3 text-start">
          <div class="d-flex justify-content-between small fw-bold mb-1"><span>XP</span><span><?= $level['xp'] ?> / <?= $level['next'] ?></span></div>
          <?= progress_bar($level['pct']) ?>
        </div>
      </div>

      <div class="cal-head">
        <a class="cal-nav" href="?m=<?= $prevM ?>" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a>
        <span class="m"><?= $first->format('F Y') ?></span>
        <a class="cal-nav" href="?m=<?= $nextM ?>" aria-label="Next month"><i class="bi bi-chevron-right"></i></a>
      </div>
      <div class="cal" role="grid" aria-label="Days you logged in, <?= $first->format('F Y') ?>">
        <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><div class="dow"><?= $d ?></div><?php endforeach; ?>
        <?php
        $lead = (int)$first->format('N') - 1;
        $start = (clone $first)->modify("-$lead day");
        $cells = (int)ceil(($lead + (int)$first->format('t')) / 7) * 7;
        for ($i = 0; $i < $cells; $i++):
            $d = (clone $start)->modify("+$i day");
            $key = $d->format('Y-m-d');
            $in = $d->format('Y-m') === $ym;
            $cls = !$in ? 'out' : (isset($loginDays[$key]) ? 'in' : '');
            if ($key === date('Y-m-d')) $cls .= ' today';
        ?><div class="d <?= $cls ?>" <?= isset($loginDays[$key]) ? 'title="Logged in"' : '' ?>><?= $d->format('j') ?></div><?php endfor; ?>
      </div>
      <div class="cal-legend"><span>Logged in</span><span class="t">Today</span></div>
      <div class="text-center small text-secondary mt-1"><?= $monthLogins ?> login day<?= $monthLogins === 1 ? '' : 's' ?> in <?= $first->format('F') ?></div>

      <div class="fw-bold mt-4 mb-1">Reminders</div>
      <?php foreach ($reminders as [$ic, $t, $s, $href]): ?>
        <a class="reminder text-reset" href="<?= e($href) ?>"><span class="ic"><i class="bi <?= $ic ?>"></i></span><span><span class="t d-block"><?= e($t) ?></span><span class="s"><?= e($s) ?></span></span></a>
      <?php endforeach; ?>
      <?php if (!$reminders): ?><div class="small text-secondary">Nothing pending. Great job! 🎉</div><?php endif; ?>
    </div>
  </div>
</div>
<?php page_footer();
