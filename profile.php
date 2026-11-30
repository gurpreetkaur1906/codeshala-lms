<?php
// Public learner profile: name, level, badges and verified certificates (only if the learner made it public).
require __DIR__ . '/inc/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$p = one("SELECT id, name, bio, public_profile, created_at FROM users WHERE id=? AND role='student' AND status='active'", [$id]);
$me = current_user();
$isMe = $me && (int)$me['id'] === $id;
if (!$p || (!$p['public_profile'] && !$isMe && ($me['role'] ?? '') !== 'admin')) render_error(404, 'This profile is private or does not exist.');

$level = level_info(user_xp($id));
$streak = streak_info($id);
$badges = array_values(array_filter(badges($id), fn($b) => $b['earned']));
$certs = all("SELECT ce.certificate_number, ce.issued_at, c.title, a.percentage FROM certificates ce JOIN courses c ON c.id=ce.course_id JOIN exam_attempts a ON a.id=ce.exam_attempt_id
              WHERE ce.student_id=? AND ce.status='active' ORDER BY ce.issued_at DESC", [$id]);
$learning = all("SELECT c.title FROM enrollments en JOIN courses c ON c.id=en.course_id WHERE en.student_id=? AND en.status='active'", [$id]);
page_header($p['name']);
?>
<div class="container py-2" style="max-width:900px">
  <?php if ($isMe && !$p['public_profile']): ?><div class="alert alert-warning small">Your profile is <strong>private</strong>; only you can see this page. Make it public in <a href="<?= url('student/profile.php') ?>">Settings</a> to share it.</div><?php endif; ?>
  <div class="card-soft p-4 p-lg-5 mb-4">
    <div class="d-flex flex-wrap gap-4 align-items-center">
      <span class="avatar" style="width:88px;height:88px;font-size:2rem;background:<?= avatar_color($p['name']) ?>"><?= e(initials($p['name'])) ?></span>
      <div class="flex-grow-1">
        <h1 class="section-title h2 mb-1"><?= e($p['name']) ?></h1>
        <div class="text-secondary mb-2"><?= $p['bio'] !== '' ? e($p['bio']) : 'Learning to code at ' . APP_NAME . '.' ?></div>
        <div class="d-flex flex-wrap gap-2">
          <span class="chip chip-primary mono">Level <?= $level['level'] ?> · <?= e($level['title']) ?></span>
          <span class="chip chip-warn mono"><i class="bi bi-gem"></i> <?= $level['xp'] ?> XP</span>
          <span class="chip chip-accent mono"><i class="bi bi-fire"></i> best streak <?= $streak['longest'] ?></span>
          <span class="chip">Joined <?= fmt_date($p['created_at']) ?></span>
        </div>
      </div>
      <?php if ($p['public_profile']): ?>
        <button class="btn btn-light btn-sm" onclick="navigator.clipboard.writeText(location.href).then(()=>{this.innerHTML='<i class=\'bi bi-check2\'></i> Link copied'})"><i class="bi bi-link-45deg"></i> Copy profile link</button>
      <?php endif; ?>
    </div>
  </div>

  <h2 class="h4 mb-3">Certificates</h2>
  <div class="row g-3 mb-4">
    <?php foreach ($certs as $c): ?>
      <div class="col-md-6"><div class="card-soft p-3 d-flex gap-3 align-items-center">
        <span class="stat"><span class="ic" style="background:var(--gold-soft);color:var(--gold)"><i class="bi bi-award-fill"></i></span></span>
        <div class="flex-grow-1"><div class="fw-bold"><?= e($c['title']) ?></div><div class="small text-secondary"><?= grade_label((float)$c['percentage']) ?> · <?= fmt_date($c['issued_at']) ?></div></div>
        <a class="btn btn-sm btn-light" href="<?= url('verify.php?id=' . rawurlencode($c['certificate_number'])) ?>"><i class="bi bi-patch-check"></i> Verify</a>
      </div></div>
    <?php endforeach; ?>
    <?php if (!$certs): ?><div class="col-12"><div class="card-soft empty py-4">No certificates yet<?= $learning ? ', currently learning ' . e(implode(', ', array_column($learning, 'title'))) : '' ?>.</div></div><?php endif; ?>
  </div>

  <h2 class="h4 mb-3">Badges</h2>
  <div class="row g-2">
    <?php foreach ($badges as $b): ?>
      <div class="col-6 col-sm-4 col-md-3"><div class="badge-tile earned"><div class="medal"><i class="bi <?= e($b['icon']) ?>"></i></div><div class="t"><?= e($b['title']) ?></div><div class="d"><?= e($b['desc']) ?></div></div></div>
    <?php endforeach; ?>
    <?php if (!$badges): ?><div class="col-12 text-secondary small">No badges yet.</div><?php endif; ?>
  </div>
</div>
<?php page_footer();
