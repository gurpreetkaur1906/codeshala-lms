<?php
// Practice mode: untimed, unlimited, answers + explanations shown. Uses the separate PRACTICE pool,
// so revealing these answers never leaks final-exam questions.
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
$uid = (int)$u['id'];
$courseId = (int)($_GET['course'] ?? $_POST['course'] ?? 0);
$course = one("SELECT * FROM courses WHERE id=?", [$courseId]);
if (!$course || !is_enrolled($uid, $courseId)) render_error(403, 'Join this course to use its practice quizzes.');

$pool = all("SELECT * FROM questions WHERE course_id=? AND status='active' AND pool='practice'", [$courseId]);
$key = 'practice_' . $courseId;
$result = null;

if (is_post()) {
    verify_csrf();
    $ids = $_SESSION[$key] ?? [];
    $right = 0;
    $result = [];
    foreach ($ids as $qid) {
        $q = one("SELECT * FROM questions WHERE id=? AND course_id=? AND pool='practice'", [$qid, $courseId]);
        if (!$q) continue;
        $opts = all("SELECT * FROM question_options WHERE question_id=? ORDER BY sort_order,id", [$qid]);
        $correctIds = array_map('intval', array_column(array_filter($opts, fn($o) => $o['is_correct']), 'id'));
        $mine = array_map('intval', (array)($_POST['q' . $qid] ?? []));
        sort($mine); sort($correctIds);
        $ok = $mine && $mine === $correctIds;
        if ($ok) $right++;
        $result[] = ['q' => $q, 'opts' => $opts, 'mine' => $mine, 'right' => $correctIds, 'ok' => $ok];
    }
    if ($result) {
        log_activity($uid);
        $xpNew = award_xp($uid, 'practice', $courseId . ':' . date('Y-m-d'));
    }
    unset($_SESSION[$key]);
} else {
    shuffle($pool);
    $pool = array_slice($pool, 0, 6);
    $_SESSION[$key] = array_map(fn($q) => (int)$q['id'], $pool);
}
page_header('Practice · ' . $course['title']);
?>
<div class="container py-2" style="max-width:860px">
  <nav aria-label="breadcrumb"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="<?= url('student/learn.php?course=' . $courseId) ?>"><?= e($course['title']) ?></a></li><li class="breadcrumb-item active">Practice</li></ol></nav>
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div><span class="eyebrow"><i class="bi bi-bullseye"></i> Practice mode</span><h1 class="section-title h2 mt-2 mb-0">Quick practice</h1></div>
    <span class="small text-secondary">No timer · unlimited tries · +<?= XP_RULES['practice'] ?> XP once a day</span>
  </div>

  <?php if ($result !== null): $total = count($result); $right = count(array_filter($result, fn($r) => $r['ok'])); ?>
    <div class="card-soft p-4 mb-3 text-center">
      <div class="display-6 mono fw-bold <?= $right / max(1, $total) >= .6 ? 'text-success' : 'text-accent' ?>"><?= $right ?>/<?= $total ?></div>
      <div class="text-secondary"><?= $right === $total ? 'Perfect! 🎯' : ($right / max(1, $total) >= .6 ? 'Nice work. Read the explanations for the ones you missed.' : 'Keep going: read each explanation, then try a new set.') ?></div>
      <?php if (!empty($xpNew)): ?><span class="chip chip-warn mono mt-2"><i class="bi bi-gem"></i> +<?= XP_RULES['practice'] ?> XP</span><?php endif; ?>
      <div class="mt-3 d-flex justify-content-center gap-2"><a class="btn btn-primary" href="<?= url('student/practice.php?course=' . $courseId) ?>"><i class="bi bi-arrow-repeat"></i> New practice set</a><a class="btn btn-light" href="<?= url('student/learn.php?course=' . $courseId) ?>">Back to lessons</a></div>
    </div>
    <?php foreach ($result as $i => $r): ?>
      <div class="card-soft q-card mb-3">
        <div class="d-flex justify-content-between gap-2 mb-2"><div class="fw-semibold"><span class="mono text-primary">Q<?= $i + 1 ?>.</span> <?= e($r['q']['question_text']) ?></div><?= $r['ok'] ? '<span class="chip chip-success"><i class="bi bi-check-lg"></i></span>' : '<span class="chip chip-danger"><i class="bi bi-x-lg"></i></span>' ?></div>
        <?php foreach ($r['opts'] as $o): $isR = in_array((int)$o['id'], $r['right'], true); $isM = in_array((int)$o['id'], $r['mine'], true); ?>
          <div class="opt <?= $isR ? 'right' : ($isM ? 'wrong' : '') ?>" style="cursor:default"><i class="bi <?= $isM ? 'bi-record-circle-fill' : 'bi-circle' ?>"></i><span class="flex-grow-1"><?= e($o['option_text']) ?></span><?= $isR ? '<span class="chip chip-success">Correct</span>' : '' ?></div>
        <?php endforeach; ?>
        <?php if ($r['q']['explanation']): ?><div class="alert alert-light border small mb-0 mt-2"><i class="bi bi-lightbulb text-warning"></i> <?= e($r['q']['explanation']) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php elseif (!$pool): ?>
    <div class="card-soft empty"><i class="bi bi-bullseye"></i>No practice questions for this course yet.</div>
  <?php else: ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="course" value="<?= $courseId ?>">
      <?php foreach ($pool as $i => $q): $opts = all("SELECT id, option_text FROM question_options WHERE question_id=? ORDER BY sort_order,id", [$q['id']]); if ($q['type'] !== 'tf') shuffle($opts); $multi = $q['type'] === 'multi'; ?>
        <fieldset class="card-soft q-card mb-3">
          <legend class="h6 fw-bold float-none w-auto mb-3"><span class="mono text-primary">Q<?= $i + 1 ?>.</span> <?= e($q['question_text']) ?> <?= $multi ? '<span class="chip chip-warn ms-1">Select all that apply</span>' : '' ?></legend>
          <?php foreach ($opts as $o): ?>
            <label class="opt"><input class="form-check-input" type="<?= $multi ? 'checkbox' : 'radio' ?>" name="q<?= (int)$q['id'] ?>[]" value="<?= (int)$o['id'] ?>"><span><?= e($o['option_text']) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <button class="btn btn-primary btn-lg">Check my answers</button>
    </form>
  <?php endif; ?>
</div>
<?php page_footer();
