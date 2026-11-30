<?php
require __DIR__ . '/inc/bootstrap.php';

$u = current_user();
$course = one("SELECT c.*, cat.name AS category_name FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id WHERE c.slug=?", [(string)($_GET['slug'] ?? '')]);
$isAdmin = $u && $u['role'] === 'admin';
if (!$course || ($course['status'] !== 'published' && !$isAdmin)) render_error(404, 'Course not found.');

$modules = all("SELECT * FROM modules WHERE course_id=? ORDER BY sort_order,id", [$course['id']]);
$lessons = course_lessons((int)$course['id']);
$byModule = [];
foreach ($lessons as $l) $byModule[$l['module_id']][] = $l;
$required = count(array_filter($lessons, fn($l) => $l['required']));
$totalSec = array_sum(array_column($lessons, 'duration_seconds'));
$exam = exam_for_course((int)$course['id']);
$enrolled = $u && $u['role'] === 'student' && is_enrolled((int)$u['id'], (int)$course['id']);
$count = (int)scalar("SELECT COUNT(*) FROM enrollments WHERE course_id=? AND status='active'", [$course['id']]);

page_header($course['title'], 'courses');
?>
<div class="container py-3">
  <?php if ($course['status'] !== 'published'): ?><div class="alert alert-warning"><i class="bi bi-eye"></i> Admin preview: this course is <strong><?= e($course['status']) ?></strong> and students cannot see or join it.</div><?php endif; ?>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="d-flex flex-wrap gap-1 mb-2">
        <?php if ($course['category_name']): ?><span class="chip chip-primary"><?= e($course['category_name']) ?></span><?php endif; ?>
        <?php if ($course['grade']): ?><span class="chip"><?= e($course['grade']) ?></span><?php endif; ?>
        <span class="chip"><?= e(ucfirst($course['difficulty'])) ?></span>
      </div>
      <h1 class="section-title h2"><?= e($course['title']) ?></h1>
      <p class="lead text-secondary"><?= e($course['summary']) ?></p>
      <div class="d-flex flex-wrap gap-3 text-secondary small mb-4">
        <span><i class="bi bi-play-circle"></i> <?= count($lessons) ?> lessons (<?= $required ?> required)</span>
        <span><i class="bi bi-clock"></i> <?= fmt_duration((int)$totalSec) ?> of video · ~<?= e($course['estimated_hours']) ?> h</span>
        <span><i class="bi bi-people"></i> <?= $count ?> enrolled</span>
        <?php if ($exam): ?><span><i class="bi bi-ui-checks"></i> Final exam: <?= (int)$exam['question_count'] ?> Qs, <?= (int)$exam['duration_minutes'] ?> min, pass ≥ <?= rtrim(rtrim($exam['passing_percentage'], '0'), '.') ?>%</span><?php endif; ?>
      </div>
      <div class="card-soft p-4 mb-4">
        <h2 class="h5 fw-bold">About this course</h2>
        <div class="text-secondary" style="white-space:pre-line"><?= e($course['description']) ?></div>
        <?php if (trim((string)$course['syllabus']) !== ''): ?>
          <h3 class="h6 fw-bold mt-3">What you'll learn</h3>
          <ul class="mb-0"><?php foreach (array_filter(array_map('trim', explode("\n", $course['syllabus']))) as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </div>
      <h2 class="h5 fw-bold mb-3">Syllabus</h2>
      <div class="accordion mb-4" id="syl">
        <?php foreach ($modules as $i => $m): ?>
        <div class="accordion-item">
          <h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#m<?= $m['id'] ?>"><?= e($m['title']) ?> <span class="ms-2 chip"><?= count($byModule[$m['id']] ?? []) ?> lessons</span></button></h3>
          <div id="m<?= $m['id'] ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#syl">
            <div class="accordion-body py-2">
              <?php foreach ($byModule[$m['id']] ?? [] as $l): ?>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                  <span><i class="bi bi-play-circle text-primary me-1"></i> <?= e($l['title']) ?> <?php if (!$l['required']): ?><span class="chip ms-1">Optional</span><?php endif; ?></span>
                  <span class="text-secondary"><?= fmt_duration((int)$l['duration_seconds']) ?></span>
                </div>
              <?php endforeach; ?>
              <?php if (empty($byModule[$m['id']])): ?><div class="small text-secondary py-2">Lessons coming soon.</div><?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$modules): ?><div class="card-soft empty">Content is being prepared.</div><?php endif; ?>
      </div>

      <?php
      $rating = course_rating((int)$course['id']);
      $reviews = all("SELECT r.*, us.name FROM course_reviews r JOIN users us ON us.id=r.user_id WHERE r.course_id=? ORDER BY r.created_at DESC LIMIT 20", [$course['id']]);
      $mine = $enrolled ? one("SELECT * FROM course_reviews WHERE user_id=? AND course_id=?", [$u['id'], $course['id']]) : null;
      $canReview = $enrolled && course_progress((int)$u['id'], (int)$course['id'])['done'] > 0;
      ?>
      <h2 class="h4 mb-3" id="reviews">Reviews <?php if ($rating['n']): ?><span class="ms-2 fs-6"><?= stars($rating['avg']) ?> <span class="mono"><?= $rating['avg'] ?></span> <span class="text-secondary">(<?= $rating['n'] ?>)</span></span><?php endif; ?></h2>
      <?php if ($canReview): ?>
        <form method="post" action="<?= url('student/review.php') ?>" class="card-soft p-3 mb-3">
          <?= csrf_field() ?><input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
          <div class="fw-semibold mb-1"><?= $mine ? 'Update your review' : 'Rate this course' ?></div>
          <div class="d-flex gap-1 mb-2" role="radiogroup" aria-label="Rating">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <input type="radio" class="btn-check" name="rating" id="r<?= $i ?>" value="<?= $i ?>" <?= (int)($mine['rating'] ?? 0) === $i ? 'checked' : '' ?> required>
              <label class="btn btn-light btn-sm" for="r<?= $i ?>"><?= $i ?> <i class="bi bi-star-fill text-warning"></i></label>
            <?php endfor; ?>
          </div>
          <textarea class="form-control mb-2" name="body" rows="2" maxlength="1000" placeholder="What did you like? What could be better? (optional)" aria-label="Review text"><?= e($mine['body'] ?? '') ?></textarea>
          <button class="btn btn-primary btn-sm">Save review</button>
        </form>
      <?php elseif ($enrolled): ?>
        <p class="small text-secondary">Complete at least one lesson to review this course.</p>
      <?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div class="card-soft p-3 mb-2">
          <div class="d-flex align-items-center gap-2 small mb-1"><span class="avatar" style="background:<?= avatar_color($r['name']) ?>"><?= e(initials($r['name'])) ?></span><strong><?= e($r['name']) ?></strong><?= stars((float)$r['rating']) ?><span class="text-secondary"><?= fmt_date($r['created_at']) ?></span></div>
          <?php if ($r['body'] !== ''): ?><div><?= e($r['body']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><p class="text-secondary small">No reviews yet.</p><?php endif; ?>
    </div>
    <div class="col-lg-5">
      <div class="card-soft p-3 position-sticky" style="top:84px">
        <?= course_cover($course, 'tall') ?>
        <div class="p-2 pt-3">
          <?php if ($enrolled): ?>
            <?php $p = course_progress((int)$u['id'], (int)$course['id']); ?>
            <div class="d-flex justify-content-between small mb-1"><span class="fw-semibold">Your progress</span><span><?= $p['done'] ?>/<?= $p['total'] ?> required lessons</span></div>
            <?= progress_bar($p['pct'], 'mb-3') ?>
            <a class="btn btn-primary w-100 btn-lg" href="<?= url('student/learn.php?course=' . (int)$course['id']) ?>"><i class="bi bi-play-fill"></i> Continue Learning</a>
          <?php elseif ($isAdmin): ?>
            <a class="btn btn-dark w-100" href="<?= url('admin/course_builder.php?id=' . (int)$course['id']) ?>"><i class="bi bi-tools"></i> Open in course builder</a>
          <?php elseif ($course['status'] === 'published'): ?>
            <form method="post" action="<?= url('student/enroll.php') ?>">
              <?= csrf_field() ?><input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
              <button class="btn btn-primary w-100 btn-lg"><i class="bi bi-plus-circle"></i> Join Course — Free</button>
            </form>
            <p class="small text-secondary text-center mt-2 mb-0"><?= $u ? 'Instant access, no approval needed.' : 'You will be asked to log in or sign up first.' ?></p>
          <?php endif; ?>
          <hr>
          <ul class="list-unstyled small mb-0 d-grid gap-2">
            <li><i class="bi bi-check2-circle text-success"></i> Watch all <?= $required ?> required videos to unlock the exam</li>
            <li><i class="bi bi-check2-circle text-success"></i> Score <?= $exam ? rtrim(rtrim($exam['passing_percentage'], '0'), '.') : '60' ?>% or more to earn a certificate</li>
            <li><i class="bi bi-check2-circle text-success"></i> Progress saves across devices</li>
            <li><i class="bi bi-check2-circle text-success"></i> Practice quizzes, notes &amp; doubt support</li>
          </ul>        </div>
      </div>
    </div>
  </div>
</div>
<?php page_footer();
