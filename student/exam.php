<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
$courseId = (int)($_GET['course'] ?? $_POST['course'] ?? 0);
$course = one("SELECT * FROM courses WHERE id=?", [$courseId]);
if (!$course) render_error(404, 'Course not found.');

// Server-side gate: the exam cannot be opened by URL unless every rule passes.
$elig = exam_eligibility((int)$u['id'], $courseId);
if (!$elig['ok']) {
    flash('warning', $elig['reason']);
    redirect('student/learn.php?course=' . $courseId);
}
$exam = $elig['exam'];
$attempt = $elig['open_attempt'];

if (is_post() && ($_POST['action'] ?? '') === 'start') {
    verify_csrf();
    if (!$attempt) {
        try {
            create_attempt((int)$u['id'], $exam, $elig['used'] + 1);
        } catch (PDOException $ex) {
            // unique (exam, student, attempt_no): a double-click already created it — just resume
        }
    }
    redirect('student/exam.php?course=' . $courseId);
}

if (!$attempt) {
    page_header($exam['title']);
    $qc = min((int)$exam['question_count'], active_question_count($courseId)); ?>
<div class="container py-3" style="max-width:720px">
  <div class="card-soft p-4 p-md-5 text-center">
    <span class="chip chip-success mb-3"><i class="bi bi-unlock-fill"></i> Unlocked: all required videos completed</span>
    <h1 class="h3 fw-bold"><?= e($exam['title']) ?></h1>
    <p class="text-secondary"><?= e($course['title']) ?></p>
    <div class="row g-3 my-3">
      <div class="col-6 col-md-3"><div class="fw-bold h4 mb-0"><?= $qc ?></div><div class="small text-secondary">Questions</div></div>
      <div class="col-6 col-md-3"><div class="fw-bold h4 mb-0"><?= (int)$exam['duration_minutes'] ?> min</div><div class="small text-secondary">Time limit</div></div>
      <div class="col-6 col-md-3"><div class="fw-bold h4 mb-0">≥ <?= rtrim(rtrim($exam['passing_percentage'], '0'), '.') ?>%</div><div class="small text-secondary">To pass</div></div>
      <div class="col-6 col-md-3"><div class="fw-bold h4 mb-0"><?= $elig['used'] + 1 ?>/<?= (int)$exam['max_attempts'] ?></div><div class="small text-secondary">Attempt</div></div>
    </div>
    <ul class="text-start small text-secondary mx-auto" style="max-width:480px">
      <li>The timer starts when you click Start and keeps running even if you close the page.</li>
      <li>Your answers save automatically. If you reload or reconnect, you return to the same attempt.</li>
      <li>When time runs out, the attempt is submitted with your saved answers.</li>
      <li>Passing awards your certificate immediately.</li>
    </ul>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="start"><input type="hidden" name="course" value="<?= $courseId ?>">
      <button class="btn btn-primary btn-lg px-5 mt-2"><i class="bi bi-play-fill"></i> Start exam</button></form>
  </div>
</div>
<?php page_footer(); exit;
}

$questions = all("SELECT aq.id, aq.position, aq.question_text, aq.marks, aq.options_json, aq.qtype,
                    (SELECT GROUP_CONCAT(ans.selected_option_id) FROM attempt_answers ans WHERE ans.attempt_question_id=aq.id) AS selected
                  FROM attempt_questions aq WHERE aq.attempt_id=? ORDER BY aq.position", [$attempt['id']]);
foreach ($questions as &$qq) $qq['selected'] = $qq['selected'] ? array_map('intval', explode(',', $qq['selected'])) : [];
unset($qq);
$remaining = max(0, strtotime($attempt['deadline_at']) - time());
page_header($exam['title']);
?>
<div class="container py-2" style="max-width:860px">
  <div class="card-soft p-3 mb-3 exam-bar d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div><div class="fw-bold"><?= e($exam['title']) ?></div><div class="small text-secondary">Attempt <?= (int)$attempt['attempt_no'] ?> · <span id="answeredCount">0</span>/<?= count($questions) ?> answered · <span id="saveState">All answers saved</span></div></div>
    <div class="text-end"><div class="small text-secondary">Time left</div><div class="timer" id="timer" aria-live="off">--:--</div></div>
  </div>
  <div class="card-soft p-2 mb-3 qnav text-center" id="qnav">
    <?php foreach ($questions as $qq): ?><a href="#q<?= (int)$qq['position'] ?>" data-nav="<?= (int)$qq['id'] ?>" class="<?= $qq['selected'] ? 'answered' : '' ?>"><?= (int)$qq['position'] ?></a><?php endforeach; ?>
  </div>
  <form id="examForm" method="post" action="<?= url('student/submit.php') ?>">
    <?= csrf_field() ?><input type="hidden" name="attempt" value="<?= (int)$attempt['id'] ?>">
    <?php foreach ($questions as $qq): $opts = json_decode($qq['options_json'], true); $multi = $qq['qtype'] === 'multi'; ?>
      <fieldset class="card-soft q-card mb-3" id="q<?= (int)$qq['position'] ?>">
        <legend class="h6 fw-bold float-none w-auto mb-3"><span class="text-primary">Q<?= (int)$qq['position'] ?>.</span> <?= e($qq['question_text']) ?> <span class="chip ms-1"><?= (int)$qq['marks'] ?> mark<?= $qq['marks'] > 1 ? 's' : '' ?></span>
          <?= $multi ? '<span class="chip chip-warn ms-1"><i class="bi bi-check2-square"></i> Select all that apply</span>' : '' ?></legend>
        <?php foreach ($opts as $o): ?>
          <label class="opt"><input class="form-check-input" type="<?= $multi ? 'checkbox' : 'radio' ?>" name="q<?= (int)$qq['id'] ?><?= $multi ? '[]' : '' ?>" value="<?= (int)$o['id'] ?>" data-aq="<?= (int)$qq['id'] ?>" <?= in_array((int)$o['id'], $qq['selected'], true) ? 'checked' : '' ?>><span><?= e($o['text']) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
    <div class="card-soft p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="small text-secondary">Check your answers, then submit. You can't change them after submitting.</span>
      <button class="btn btn-primary btn-lg" id="submitBtn" type="submit">Submit exam</button>
    </div>
  </form>
</div>
<?php
page_footer('<script>window.EXAM_CFG=' . json_encode([
    'remaining' => $remaining, 'attempt' => (int)$attempt['id'],
    'saveUrl' => url('student/api_answer.php'), 'total' => count($questions),
]) . ';</script><script src="' . url('assets/exam.js') . '?v=3"></script>');
