<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

const QTYPES = ['mcq' => 'MCQ: single correct', 'multi' => 'MCQ: multiple correct', 'tf' => 'True / False'];
const MAX_OPTIONS = 6;

if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="codeshala-questions-template.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['type', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'option_f', 'correct', 'topic', 'explanation', 'pool', 'marks']);
    fputcsv($out, ['single', 'Which keyword defines a function in Python?', 'func', 'def', 'function', 'lambda', '', '', 'B', 'Functions', 'Python functions start with def.', 'exam', '1']);
    fputcsv($out, ['multi', 'Which are mutable? (select all that apply)', 'list', 'tuple', 'dict', 'str', '', '', 'A;C', 'Data types', 'Lists and dicts can change in place.', 'exam', '1']);
    fputcsv($out, ['tf', 'Python is case-sensitive.', '', '', '', '', '', '', 'True', 'Basics', 'Name and name are different variables.', 'practice', '1']);
    exit;
}
$courses = all("SELECT id,title FROM courses WHERE status<>'archived' ORDER BY title");
$courseId = (int)($_GET['course'] ?? ($courses[0]['id'] ?? 0));
$course = one("SELECT * FROM courses WHERE id=?", [$courseId]);
$editId = (int)($_GET['edit'] ?? 0);
$typeFilter = array_key_exists($_GET['type'] ?? '', QTYPES) ? $_GET['type'] : '';
$errors = [];

if (is_post() && $course) {
    verify_csrf();
    $a = (string)($_POST['action'] ?? '');
    $qid = (int)($_POST['id'] ?? 0);
    $own = $qid ? one("SELECT * FROM questions WHERE id=? AND course_id=?", [$qid, $courseId]) : null;
    if ($a === 'save') {
        $type = array_key_exists($_POST['type'] ?? '', QTYPES) ? $_POST['type'] : 'mcq';
        $text = trim((string)$_POST['question_text']);
        $rawOpts = array_slice((array)($_POST['options'] ?? []), 0, MAX_OPTIONS);
        $rawCorrect = array_map('intval', (array)($_POST['correct'] ?? []));
        // keep only filled options, remembering which original rows were marked correct
        $opts = []; $correct = [];
        if ($type === 'tf') {
            $opts = ['True', 'False'];
            $correct = in_array((int)($_POST['correct_tf'] ?? -1), [0, 1], true) ? [(int)$_POST['correct_tf']] : [];
        } else {
            foreach ($rawOpts as $i => $o) {
                $o = trim((string)$o);
                if ($o === '') continue;
                if (in_array((int)$i, $rawCorrect, true)) $correct[] = count($opts);
                $opts[] = $o;
            }
        }
        if ($text === '') $errors[] = 'Question text is required.';
        if ($type !== 'tf' && count($opts) < 3) $errors[] = 'An MCQ needs at least three options.';
        if ($type === 'mcq' && count($correct) !== 1) $errors[] = 'Single-correct MCQ: mark exactly one correct option.';
        if ($type === 'multi' && (count($correct) < 2 || count($correct) >= count($opts))) $errors[] = 'Multiple-correct MCQ: mark at least two correct options, and leave at least one wrong.';
        if ($type === 'tf' && count($correct) !== 1) $errors[] = 'Choose True or False as the correct answer.';
        if (count(array_unique(array_map('mb_strtolower', $opts))) !== count($opts)) $errors[] = 'Options must be different from each other.';
        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            $vals = [mb_substr(trim((string)$_POST['topic']), 0, 120), in_array($_POST['difficulty'] ?? '', ['easy', 'medium', 'hard'], true) ? $_POST['difficulty'] : 'medium',
                $type, $text, max(1, min(20, (int)$_POST['marks'])), trim((string)($_POST['explanation'] ?? '')) ?: null, ($_POST['pool'] ?? '') === 'practice' ? 'practice' : 'exam'];
            if ($own) {
                q("UPDATE questions SET topic=?,difficulty=?,type=?,question_text=?,marks=?,explanation=?,pool=? WHERE id=?", array_merge($vals, [$qid]));
                q("DELETE FROM question_options WHERE question_id=?", [$qid]); // past attempts keep their own snapshots
            } else {
                q("INSERT INTO questions (topic,difficulty,type,question_text,marks,explanation,pool,course_id) VALUES (?,?,?,?,?,?,?,?)", array_merge($vals, [$courseId]));
                $qid = (int)$pdo->lastInsertId();
            }
            foreach ($opts as $i => $o) q("INSERT INTO question_options (question_id,option_text,is_correct,sort_order) VALUES (?,?,?,?)", [$qid, mb_substr($o, 0, 500), in_array($i, $correct, true) ? 1 : 0, $i]);
            $pdo->commit();
            flash('success', $own ? 'Question updated.' : 'Question added to ' . $course['title'] . '.');
            redirect('admin/questions.php?course=' . $courseId);
        }
        $editId = $qid;
    } elseif ($a === 'import') {
        // CSV columns: type, question, option_a..option_f, correct (A / A;C / True / False), topic, explanation, pool, marks
        $f = $_FILES['csv'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) { flash('danger', 'Choose a CSV file under 2 MB.'); redirect('admin/questions.php?course=' . $courseId); }
        $fh = fopen($f['tmp_name'], 'r');
        $header = fgetcsv($fh);
        if ($header && isset($header[0])) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]); // strip Excel BOM
        $cols = array_flip(array_map(fn($h) => strtolower(trim((string)$h)), $header ?: []));
        $need = ['type', 'question', 'option_a', 'option_b', 'correct'];
        if (array_diff($need, array_keys($cols))) { flash('danger', 'CSV must have columns: ' . implode(', ', $need) . ' (download the template).'); redirect('admin/questions.php?course=' . $courseId); }
        $ok = 0; $bad = [];
        $line = 1;
        $pdo = db();
        $pdo->beginTransaction();
        while (($row = fgetcsv($fh)) !== false) {
            $line++;
            $get = fn($k) => isset($cols[$k]) ? trim((string)($row[$cols[$k]] ?? '')) : '';
            if (implode('', array_map('trim', $row)) === '') continue;
            $type = strtolower($get('type'));
            $type = ['single' => 'mcq', 'mcq' => 'mcq', 'multi' => 'multi', 'multiple' => 'multi', 'tf' => 'tf', 'truefalse' => 'tf', 'true/false' => 'tf'][$type] ?? '';
            $text = $get('question');
            if ($type === 'tf') { $opts = ['True', 'False']; $corr = [strtolower($get('correct')) === 'false' || strtoupper($get('correct')) === 'B' ? 1 : 0]; }
            else {
                $opts = [];
                foreach (['a', 'b', 'c', 'd', 'e', 'f'] as $L) if ($get('option_' . $L) !== '') $opts[] = $get('option_' . $L);
                $corr = [];
                foreach (preg_split('/[;,\s]+/', strtoupper($get('correct')), -1, PREG_SPLIT_NO_EMPTY) as $L) { $i = ord($L) - 65; if ($i >= 0 && $i < count($opts)) $corr[] = $i; }
                $corr = array_values(array_unique($corr));
            }
            $valid = $type && $text !== '' && ($type === 'tf' || (count($opts) >= 3 && ($type === 'mcq' ? count($corr) === 1 : count($corr) >= 2 && count($corr) < count($opts))));
            if (!$valid) { $bad[] = $line; continue; }
            q("INSERT INTO questions (course_id,topic,difficulty,type,question_text,marks,explanation,pool) VALUES (?,?,?,?,?,?,?,?)",
                [$courseId, mb_substr($get('topic'), 0, 120), 'medium', $type, $text, max(1, min(20, (int)($get('marks') ?: 1))), $get('explanation') ?: null, strtolower($get('pool')) === 'practice' ? 'practice' : 'exam']);
            $qid = (int)$pdo->lastInsertId();
            foreach ($opts as $i => $o) q("INSERT INTO question_options (question_id,option_text,is_correct,sort_order) VALUES (?,?,?,?)", [$qid, mb_substr($o, 0, 500), in_array($i, $corr, true) ? 1 : 0, $i]);
            $ok++;
        }
        $pdo->commit();
        fclose($fh);
        audit((int)$u['id'], 'questions.import', 'course:' . $courseId, ['imported' => $ok, 'skipped_lines' => $bad]);
        flash($bad ? 'warning' : 'success', "Imported $ok question(s)." . ($bad ? ' Skipped invalid line(s): ' . implode(', ', array_slice($bad, 0, 20)) . '.' : ''));
        redirect('admin/questions.php?course=' . $courseId);
    } elseif ($a === 'set_count') {
        $n = max(1, min(200, (int)$_POST['question_count']));
        q("UPDATE exams SET question_count=? WHERE course_id=?", [$n, $courseId]);
        audit((int)$u['id'], 'exam.question_count', 'course:' . $courseId, ['count' => $n]);
        flash('success', 'Each attempt of this course\'s exam will now ask ' . $n . ' questions.');
        redirect('admin/questions.php?course=' . $courseId);
    } elseif ($a === 'toggle' && $own) {
        q("UPDATE questions SET status=IF(status='active','inactive','active') WHERE id=?", [$qid]);
        redirect('admin/questions.php?course=' . $courseId);
    } elseif ($a === 'delete' && $own) {
        q("DELETE FROM questions WHERE id=?", [$qid]);
        flash('info', 'Question deleted. Past attempts keep their snapshot of it.');
        redirect('admin/questions.php?course=' . $courseId);
    }
}

$questions = $course ? all("SELECT * FROM questions WHERE course_id=? " . ($typeFilter ? "AND type=?" : "") . " ORDER BY id DESC", $typeFilter ? [$courseId, $typeFilter] : [$courseId]) : [];
$typeCounts = $course ? array_column(all("SELECT type, COUNT(*) n FROM questions WHERE course_id=? AND status='active' AND pool='exam' GROUP BY type", [$courseId]), 'n', 'type') : [];
$optsBy = [];
if ($questions) foreach (all("SELECT * FROM question_options WHERE question_id IN (" . implode(',', array_map('intval', array_column($questions, 'id'))) . ") ORDER BY sort_order,id") as $o) $optsBy[$o['question_id']][] = $o;

$edit = $editId ? one("SELECT * FROM questions WHERE id=? AND course_id=?", [$editId, $courseId]) : null;
$editOpts = $edit ? all("SELECT * FROM question_options WHERE question_id=? ORDER BY sort_order,id", [$edit['id']]) : [];
if ($errors) { // keep posted values on error
    $edit = ['id' => (int)($_POST['id'] ?? 0), 'topic' => $_POST['topic'] ?? '', 'difficulty' => $_POST['difficulty'] ?? 'medium', 'type' => $_POST['type'] ?? 'mcq', 'question_text' => $_POST['question_text'] ?? '', 'marks' => $_POST['marks'] ?? 1];
    $pc = array_map('intval', (array)($_POST['correct'] ?? []));
    $editOpts = [];
    foreach ((array)($_POST['options'] ?? []) as $i => $t) $editOpts[] = ['option_text' => $t, 'is_correct' => in_array((int)$i, $pc, true)];
    if (($edit['type'] ?? '') === 'tf') $editOpts = [['option_text' => 'True', 'is_correct' => ($_POST['correct_tf'] ?? '') === '0'], ['option_text' => 'False', 'is_correct' => ($_POST['correct_tf'] ?? '') === '1']];
}
$curType = $edit['type'] ?? 'mcq';
$exam = $course ? exam_for_course($courseId) : null;
page_header('Question bank', 'admin/questions.php');
?>
<div class="container py-2">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="section-title h3 mb-0">Question bank</h1>
    <form method="get" class="d-flex gap-2"><label class="visually-hidden" for="cs">Course</label><select class="form-select" id="cs" name="course" onchange="this.form.submit()"><?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id'] == $courseId ? 'selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></form>
  </div>
  <?php if (!$course): ?><div class="card-soft empty">Create a course first.</div><?php page_footer(); exit; endif; ?>
  <?php $activeQ = array_sum($typeCounts); ?>
  <form method="post" class="card-soft p-3 mb-3 d-flex flex-wrap align-items-center gap-2">
    <?= csrf_field() ?><input type="hidden" name="action" value="set_count">
    <i class="bi bi-ui-checks text-primary fs-5"></i>
    <span class="fw-semibold">Only this course's questions are used in its exam.</span>
    <label class="small" for="qc">Questions per exam attempt:</label>
    <input class="form-control form-control-sm" style="width:90px" type="number" min="1" max="200" id="qc" name="question_count" value="<?= (int)($exam['question_count'] ?? 10) ?>">
    <button class="btn btn-sm btn-primary">Save</button>
    <span class="small <?= $activeQ < (int)($exam['question_count'] ?? 0) ? 'text-danger' : 'text-secondary' ?>">Bank: <?= $activeQ ?> active
      (<?= (int)($typeCounts['mcq'] ?? 0) ?> single-correct, <?= (int)($typeCounts['multi'] ?? 0) ?> multiple-correct, <?= (int)($typeCounts['tf'] ?? 0) ?> true/false).
      <?= $activeQ < (int)($exam['question_count'] ?? 0) ? 'Add more, or attempts will use only ' . $activeQ . '.' : 'Each attempt gets a different random paper with options shuffled.' ?></span>
  </form>
  <div class="row g-4">
    <div class="col-lg-5">
      <form method="post" class="card-soft p-4 position-sticky" style="top:84px" id="qform"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <h2 class="h6 fw-bold"><?= !empty($edit['id']) ? 'Edit question #' . (int)$edit['id'] : 'Add a question to ' . e($course['title']) ?></h2>
        <?php if ($errors): ?><div class="alert alert-danger py-2 small"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
        <div class="mb-2"><label class="form-label small fw-semibold" for="qt">Question</label><textarea class="form-control" id="qt" name="question_text" rows="3" required><?= e($edit['question_text'] ?? '') ?></textarea></div>
        <div class="row g-2 mb-2">
          <div class="col-12"><label class="form-label small fw-semibold" for="ty">Question type</label><select class="form-select form-select-sm" id="ty" name="type"><?php foreach (QTYPES as $k => $lbl): ?><option value="<?= $k ?>" <?= $curType === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?></select></div>
          <div class="col-4"><label class="form-label small fw-semibold" for="df">Difficulty</label><select class="form-select form-select-sm" id="df" name="difficulty"><?php foreach (['easy', 'medium', 'hard'] as $d): ?><option <?= ($edit['difficulty'] ?? 'medium') === $d ? 'selected' : '' ?>><?= $d ?></option><?php endforeach; ?></select></div>
          <div class="col-3"><label class="form-label small fw-semibold" for="mk">Marks</label><input class="form-control form-control-sm" type="number" min="1" max="20" id="mk" name="marks" value="<?= (int)($edit['marks'] ?? 1) ?>"></div>
          <div class="col-5"><label class="form-label small fw-semibold" for="tp">Topic</label><input class="form-control form-control-sm" id="tp" name="topic" value="<?= e($edit['topic'] ?? '') ?>"></div>
        </div>
        <div id="mcqOpts">
          <div class="form-label small fw-semibold" id="optHelp">Options: tick the correct one</div>
          <?php for ($i = 0; $i < MAX_OPTIONS; $i++): $o = $curType !== 'tf' ? ($editOpts[$i] ?? null) : null; ?>
            <div class="input-group input-group-sm mb-1"><span class="input-group-text"><input class="form-check-input mt-0 correct-box" type="<?= $curType === 'multi' ? 'checkbox' : 'radio' ?>" name="correct[]" value="<?= $i ?>" <?= !empty($o['is_correct']) ? 'checked' : '' ?> aria-label="Option <?= chr(65 + $i) ?> is correct"></span><input class="form-control" name="options[<?= $i ?>]" value="<?= e($o['option_text'] ?? '') ?>" placeholder="Option <?= chr(65 + $i) ?><?= $i >= 4 ? ' (optional)' : '' ?>"></div>
          <?php endfor; ?>
        </div>
        <div id="tfOpts" class="d-none"><div class="form-label small fw-semibold">Correct answer</div>
          <?php $tfc = $curType === 'tf' ? array_search(true, array_map(fn($o) => (bool)$o['is_correct'], $editOpts), true) : false; ?>
          <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="correct_tf" value="0" id="tf0" <?= $tfc === 0 ? 'checked' : '' ?>><label class="form-check-label" for="tf0">True</label></div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="correct_tf" value="1" id="tf1" <?= $tfc === 1 ? 'checked' : '' ?>><label class="form-check-label" for="tf1">False</label></div></div>
        <div class="mt-2"><label class="form-label small fw-semibold" for="ex">Explanation (shown after the exam / in practice)</label><textarea class="form-control form-control-sm" id="ex" name="explanation" rows="2" maxlength="2000" placeholder="Why is the answer correct?"><?= e($edit['explanation'] ?? '') ?></textarea></div>
        <div class="mt-2"><label class="form-label small fw-semibold" for="pl">Use in</label><select class="form-select form-select-sm" id="pl" name="pool"><option value="exam">Final exam bank</option><option value="practice" <?= ($edit['pool'] ?? '') === 'practice' ? 'selected' : '' ?>>Practice quizzes only (answers are revealed)</option></select></div>
        <div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Save question</button><?php if (!empty($edit['id'])): ?><a class="btn btn-light" href="<?= url('admin/questions.php?course=' . $courseId) ?>">Cancel</a><?php endif; ?></div>
        <p class="small text-secondary mt-3 mb-0">Multiple-correct questions score marks only when the student picks <em>all</em> correct options and no wrong ones.</p>
      </form>
    </div>
    <div class="col-lg-7">
      <form method="post" enctype="multipart/form-data" class="card-soft p-3 mb-3 d-flex flex-wrap gap-2 align-items-center"><?= csrf_field() ?><input type="hidden" name="action" value="import">
        <i class="bi bi-filetype-csv fs-4 text-primary"></i><span class="fw-semibold me-auto">Bulk upload from Excel / CSV</span>
        <label class="visually-hidden" for="csv">CSV file</label><input class="form-control form-control-sm" style="max-width:240px" type="file" id="csv" name="csv" accept=".csv,text/csv" required>
        <button class="btn btn-sm btn-primary">Import</button><a class="btn btn-sm btn-light" href="<?= url('admin/questions.php?template=1') ?>"><i class="bi bi-download"></i> Template</a>
      </form>
      <div class="d-flex flex-wrap gap-1 mb-2">
        <a class="btn btn-sm <?= $typeFilter === '' ? 'btn-primary' : 'btn-light' ?>" href="<?= url('admin/questions.php?course=' . $courseId) ?>">All</a>
        <?php foreach (QTYPES as $k => $lbl): ?><a class="btn btn-sm <?= $typeFilter === $k ? 'btn-primary' : 'btn-light' ?>" href="<?= url('admin/questions.php?course=' . $courseId . '&type=' . $k) ?>"><?= $lbl ?></a><?php endforeach; ?>
      </div>
      <?php foreach ($questions as $qq): ?>
        <div class="card-soft p-3 mb-2 <?= $qq['status'] === 'inactive' ? 'opacity-50' : '' ?>">
          <div class="d-flex justify-content-between gap-2">
            <div class="fw-semibold"><?= e($qq['question_text']) ?></div>
            <div class="text-nowrap">
              <a class="btn btn-sm btn-light" href="<?= url('admin/questions.php?course=' . $courseId . '&edit=' . (int)$qq['id']) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
              <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$qq['id'] ?>">
                <button class="btn btn-sm btn-light" name="action" value="toggle" title="<?= $qq['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"><i class="bi bi-<?= $qq['status'] === 'active' ? 'pause' : 'play' ?>"></i></button>
                <button class="btn btn-sm btn-light text-danger" name="action" value="delete" onclick="return confirm('Delete this question?')" title="Delete"><i class="bi bi-trash"></i></button></form>
            </div>
          </div>
          <div class="small mt-1">
            <?php foreach ($optsBy[$qq['id']] ?? [] as $o): ?><span class="chip <?= $o['is_correct'] ? 'chip-success' : '' ?> me-1 mb-1"><?= $o['is_correct'] ? '<i class="bi bi-check"></i>' : '' ?><?= e($o['option_text']) ?></span><?php endforeach; ?>
          </div>
          <?php if ($qq['explanation']): ?><div class="small mt-1"><i class="bi bi-lightbulb text-warning"></i> <?= e(mb_strimwidth($qq['explanation'], 0, 160, '…')) ?></div><?php endif; ?>
          <div class="small text-secondary mt-1"><span class="chip <?= $qq['type'] === 'multi' ? 'chip-warn' : 'chip-primary' ?>"><?= QTYPES[$qq['type']] ?></span> <?= $qq['pool'] === 'practice' ? '<span class="chip chip-accent">Practice</span>' : '<span class="chip">Exam</span>' ?> <?= e($qq['topic']) ?> · <?= e($qq['difficulty']) ?> · <?= (int)$qq['marks'] ?> mark(s)</div>
        </div>
      <?php endforeach; ?>
      <?php if (!$questions): ?><div class="card-soft empty"><i class="bi bi-patch-question"></i>No questions here yet.</div><?php endif; ?>
    </div>
  </div>
</div>
<script>
(function () {
  const ty = document.getElementById('ty'), mcq = document.getElementById('mcqOpts'), tf = document.getElementById('tfOpts'), help = document.getElementById('optHelp');
  function sync() {
    const t = ty.value;
    mcq.classList.toggle('d-none', t === 'tf'); tf.classList.toggle('d-none', t !== 'tf');
    let first = true;
    mcq.querySelectorAll('.correct-box').forEach(b => {
      const want = t === 'multi' ? 'checkbox' : 'radio';
      if (b.type !== want) { if (want === 'radio' && b.checked && !first) b.checked = false; b.type = want; }
      if (b.checked) first = false;
    });
    help.textContent = t === 'multi' ? 'Options: tick ALL correct ones (at least two)' : 'Options: tick the correct one';
  }
  ty.addEventListener('change', sync); sync();
})();
</script>
<?php page_footer();
