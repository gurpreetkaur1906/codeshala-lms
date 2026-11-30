<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
expire_overdue_attempts((int)$u['id']);

$a = one("SELECT a.*, e.title AS exam_title, e.passing_percentage, e.max_attempts, e.course_id, c.title AS course_title, c.slug
          FROM exam_attempts a JOIN exams e ON e.id=a.exam_id JOIN courses c ON c.id=e.course_id
          WHERE a.id=? AND a.student_id=?", [(int)($_GET['attempt'] ?? 0), $u['id']]);
if (!$a) render_error(404, 'Result not found.');
if ($a['status'] === 'in_progress') redirect('student/exam.php?course=' . (int)$a['course_id']);

$graded = grade_attempt_questions((int)$a['id']);
$aqs = all("SELECT * FROM attempt_questions WHERE attempt_id=? ORDER BY position", [$a['id']]);
$selected = [];
foreach (all("SELECT ans.* FROM attempt_answers ans JOIN attempt_questions aq ON aq.id=ans.attempt_question_id WHERE aq.attempt_id=?", [$a['id']]) as $s) $selected[(int)$s['attempt_question_id']][] = (int)$s['selected_option_id'];
$correct = count(array_filter($graded, fn($g) => $g['correct']));
$cert = one("SELECT * FROM certificates WHERE student_id=? AND course_id=? AND status='active'", [$u['id'], $a['course_id']]);
$elig = exam_eligibility((int)$u['id'], (int)$a['course_id']);
$pass = (bool)$a['passed'];
// Full answer key + explanations only once no more attempts can benefit from it.
$showKey = $pass || !$elig['ok'];

// topic-wise breakdown
$topics = [];
foreach ($aqs as $q) {
    $t = $q['topic'] !== '' ? $q['topic'] : 'General';
    $topics[$t] ??= ['right' => 0, 'total' => 0];
    $topics[$t]['total']++;
    if ($graded[(int)$q['id']]['correct']) $topics[$t]['right']++;
}
uasort($topics, fn($x, $y) => ($x['right'] / $x['total']) <=> ($y['right'] / $y['total']));
$weak = array_keys(array_filter($topics, fn($t) => $t['right'] / $t['total'] < 0.6));

page_header('Exam result');
?>
<div class="container py-3" style="max-width:900px">
  <div class="result-hero <?= $pass ? 'pass' : 'fail' ?> mb-4">
    <?php if ($pass): ?>
      <div class="display-4">🎉</div>
      <h1 class="section-title h2">Congratulations! You passed.</h1>
    <?php else: ?>
      <div class="display-5">💪</div>
      <h1 class="section-title h3">Not quite there yet. You can do this!</h1>
      <p class="text-secondary">You need <?= rtrim(rtrim($a['passing_percentage'], '0'), '.') ?>% to pass. Revise the topics below and try again.</p>
    <?php endif; ?>
    <p class="text-secondary mb-1"><?= e($a['course_title']) ?></p>
    <div class="big <?= $pass ? 'text-success' : 'text-accent' ?>"><?= e($a['percentage']) ?>%</div>
    <?php if ($pass): ?><span class="chip chip-warn mono"><i class="bi bi-award"></i> <?= grade_label((float)$a['percentage']) ?></span><?php endif; ?>
    <div class="d-flex flex-wrap justify-content-center gap-4 mt-3 small mono">
      <span><strong><?= (int)$a['earned_marks'] ?>/<?= (int)$a['total_marks'] ?></strong> marks</span>
      <span><strong><?= $correct ?>/<?= count($aqs) ?></strong> correct</span>
      <span>attempt <strong><?= (int)$a['attempt_no'] ?></strong>/<?= (int)$a['max_attempts'] ?></span>
      <span><?= $a['status'] === 'expired' ? 'auto-submitted at time limit' : date('d M Y, H:i', strtotime($a['submitted_at'])) ?></span>
    </div>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
      <?php if ($pass && $cert): ?>
        <a class="btn btn-primary btn-lg" href="<?= url('student/certificate.php?no=' . rawurlencode($cert['certificate_number'])) ?>"><i class="bi bi-award-fill"></i> View &amp; share certificate</a>
        <a class="btn btn-light btn-lg" href="<?= url('course.php?slug=' . rawurlencode($a['slug']) . '#reviews') ?>"><i class="bi bi-star"></i> Rate this course</a>
      <?php elseif (!$pass && $elig['ok']): ?>
        <a class="btn btn-light btn-lg" href="<?= url('student/practice.php?course=' . (int)$a['course_id']) ?>"><i class="bi bi-bullseye"></i> Practise first</a>
        <a class="btn btn-primary btn-lg" href="<?= url('student/exam.php?course=' . (int)$a['course_id']) ?>"><i class="bi bi-arrow-repeat"></i> Retake exam</a>
      <?php elseif (!$pass): ?>
        <span class="chip chip-danger"><?= e($elig['reason']) ?></span>
      <?php endif; ?>
      <a class="btn btn-light btn-lg" href="<?= url('student/learn.php?course=' . (int)$a['course_id']) ?>">Back to course</a>
    </div>
  </div>

  <div class="card-soft p-4 mb-4">
    <h2 class="h4 mb-1">Topic-wise performance</h2>
    <p class="small text-secondary mb-3"><?= $weak ? 'Focus your revision on: <strong>' . e(implode(', ', $weak)) . '</strong>.' : 'Great balance: no weak topics in this attempt.' ?></p>
    <?php foreach ($topics as $name => $t): $p = round($t['right'] * 100 / $t['total']); ?>
      <div class="topic-row">
        <span class="text-truncate fw-semibold" title="<?= e($name) ?>"><?= e($name) ?></span>
        <div class="progress" style="height:12px"><div class="progress-bar" style="width:<?= $p ?>%;<?= $p < 60 ? 'background:var(--accent)' : '' ?>"></div></div>
        <span class="mono small text-end"><?= $t['right'] ?>/<?= $t['total'] ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <h2 class="h4 mb-2">Answer review</h2>
  <p class="small text-secondary mb-3">
    <?= $showKey ? 'Correct answers and explanations are shown below.'
                 : '<i class="bi bi-lock"></i> You can still retake this exam, so correct answers and explanations stay hidden for now. You can see which questions you got wrong. The full review unlocks when you pass or use all your attempts.' ?>
  </p>
  <?php foreach ($aqs as $q): $g = $graded[(int)$q['id']]; $mine = $selected[(int)$q['id']] ?? []; $right = array_map('intval', json_decode($q['correct_option_ids'], true)); ?>
    <div class="card-soft q-card mb-3">
      <div class="d-flex justify-content-between gap-2 mb-2">
        <div class="fw-semibold"><span class="text-primary mono">Q<?= (int)$q['position'] ?>.</span> <?= e($q['question_text']) ?></div>
        <?= $g['correct'] ? '<span class="chip chip-success text-nowrap"><i class="bi bi-check-lg"></i> Correct</span>' : ($g['answered'] ? '<span class="chip chip-danger text-nowrap"><i class="bi bi-x-lg"></i> Wrong</span>' : '<span class="chip text-nowrap">Skipped</span>') ?>
      </div>
      <?php if ($q['qtype'] === 'multi'): ?><div class="small text-secondary mb-2">Multiple correct: all right options were needed.</div><?php endif; ?>
      <?php foreach (json_decode($q['options_json'], true) as $o):
          $isMine = in_array((int)$o['id'], $mine, true); $isRight = in_array((int)$o['id'], $right, true);
          $cls = $showKey ? ($isRight ? 'right' : ($isMine ? 'wrong' : '')) : ($isMine ? ($g['correct'] ? 'right' : 'wrong') : ''); ?>
        <div class="opt <?= $cls ?>" style="cursor:default">
          <i class="bi <?= $isMine ? 'bi-record-circle-fill' : 'bi-circle' ?>" aria-hidden="true"></i>
          <span class="flex-grow-1"><?= e($o['text']) ?></span>
          <?php if ($isMine): ?><span class="chip">Your answer</span><?php endif; ?>
          <?php if ($showKey && $isRight): ?><span class="chip chip-success">Correct answer</span><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if ($showKey && !empty($q['explanation'])): ?><div class="alert alert-light border small mb-0 mt-2"><i class="bi bi-lightbulb text-warning"></i> <?= e($q['explanation']) ?></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php page_footer();
