<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();

$courseId = (int)($_GET['course'] ?? 0);
$course = one("SELECT * FROM courses WHERE id=?", [$courseId]);
if (!$course || !is_enrolled((int)$u['id'], $courseId)) render_error(403, 'Join this course first to access its lessons.');

$lessons = course_lessons($courseId);
$pmap = lesson_progress_map((int)$u['id'], $courseId);
$progress = course_progress((int)$u['id'], $courseId);
$elig = exam_eligibility((int)$u['id'], $courseId);
$exam = $elig['exam'];

// choose lesson: requested one, else first required not completed, else first
$current = null;
$reqId = (int)($_GET['lesson'] ?? 0);
foreach ($lessons as $l) if ((int)$l['id'] === $reqId) $current = $l;
if (!$current) foreach ($lessons as $l) if ($l['required'] && empty($pmap[$l['id']]['completed_at'])) { $current = $l; break; }
if (!$current && $lessons) $current = $lessons[0];

$token = null; $ranges = []; $cp = null; $src = ''; $ytId = null;
if ($current) {
    $token = start_watch_session((int)$u['id'], $current);
    $cp = $pmap[$current['id']] ?? null;
    $ranges = array_map(fn($r) => [(float)$r['start_second'], (float)$r['end_second']],
        all("SELECT start_second,end_second FROM watch_coverage_ranges WHERE student_id=? AND lesson_id=? AND content_version=? ORDER BY start_second",
            [$u['id'], $current['id'], $current['content_version']]));
    $ytId = $current['video_path'] ? null : youtube_id($current['video_url']);
    $src = $current['video_path'] ? url('stream.php?lesson=' . (int)$current['id'] . '&v=' . (int)$current['content_version']) : (string)$current['video_url'];
}
$idx = $current ? array_search($current['id'], array_column($lessons, 'id')) : false;
$next = ($idx !== false && isset($lessons[$idx + 1])) ? $lessons[$idx + 1] : null;
$history = $exam ? all("SELECT * FROM exam_attempts WHERE exam_id=? AND student_id=? ORDER BY attempt_no DESC", [$exam['id'], $u['id']]) : [];
$cert = one("SELECT * FROM certificates WHERE student_id=? AND course_id=? AND status='active'", [$u['id'], $courseId]);

page_header($current ? $current['title'] : $course['title'], 'student/dashboard.php');
?>
<div class="container-fluid px-0 py-2">
  <nav aria-label="breadcrumb"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="<?= url('student/dashboard.php') ?>">Dashboard</a></li><li class="breadcrumb-item active"><?= e($course['title']) ?></li></ol></nav>
  <div class="row g-4">
    <div class="col-xl-8">
      <?php if (!$current): ?>
        <div class="card-soft empty"><i class="bi bi-camera-video-off"></i>No lessons have been added to this course yet.</div>
      <?php else: ?>
        <div class="video-wrap mb-3">
          <?php if ($ytId): ?>
            <div id="ytplayer" data-yt="<?= e($ytId) ?>" style="width:100%;height:100%"></div>
          <?php elseif ($src): ?>
            <video id="player" controls playsinline preload="metadata" controlslist="nodownload noplaybackrate" disablepictureinpicture src="<?= e($src) ?>"></video>
          <?php else: ?>
            <div class="h-100 text-white-50 text-center p-5" style="place-items:center;display:grid"><div><i class="bi bi-camera-video-off display-5"></i><div>The admin hasn't uploaded this video yet.</div></div></div>
          <?php endif; ?>
        </div>
        <div class="card-soft p-3 mb-3">
          <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
            <div>
              <div class="small text-secondary"><?= e($current['module_title']) ?></div>
              <h1 class="h4 fw-bold mb-1"><?= e($current['title']) ?></h1>
              <?= $current['required'] ? '<span class="chip chip-primary">Required for exam</span>' : '<span class="chip">Optional</span>' ?>
              <span id="lessonStatus" class="chip <?= !empty($cp['completed_at']) ? 'chip-success' : '' ?>"><?= !empty($cp['completed_at']) ? '<i class="bi bi-check-circle-fill"></i> Completed' : 'In progress' ?></span>
            </div>
            <?php if ($next): ?><a class="btn btn-outline-primary" href="<?= url('student/learn.php?course=' . $courseId . '&lesson=' . (int)$next['id']) ?>">Next lesson <i class="bi bi-chevron-right"></i></a><?php endif; ?>
          </div>
          <div class="mt-3">
            <div class="d-flex justify-content-between small mb-1"><span class="fw-semibold">Your watch coverage of this video</span><span id="lessonPct"><?= $current['duration_seconds'] ? round(min(100, (float)($cp['credited_unique_seconds'] ?? 0) * 100 / $current['duration_seconds'])) : 0 ?>%</span></div>
            <div class="coverage-strip" id="coverage" aria-label="Watched segments"></div>
            <div class="small text-secondary mt-2"><i class="bi bi-info-circle"></i> Only the parts you actually play count. Skipping ahead leaves gaps (grey), and re-watching a part doesn't count twice. The lesson completes at <?= LESSON_COMPLETE_TOLERANCE * 100 ?>% coverage.</div>
            <div id="syncMsg" class="small mt-1 text-secondary" aria-live="polite"></div>
          </div>
          <?php if ($current['description']): ?><p class="mt-3 mb-0 text-secondary" style="white-space:pre-line"><?= e($current['description']) ?></p><?php endif; ?>
          <?php if ($current['resource_path']): ?><a class="btn btn-sm btn-light mt-3" href="<?= url('stream.php?resource=' . (int)$current['id']) ?>"><i class="bi bi-file-earmark-pdf"></i> Download notes (PDF)</a><?php endif; ?>
        </div>

        <?php
        $doubts = all("SELECT d.*, us.name, us.role FROM discussions d JOIN users us ON us.id=d.user_id WHERE d.lesson_id=? AND d.parent_id IS NULL ORDER BY d.created_at DESC", [$current['id']]);
        $replies = [];
        if ($doubts) foreach (all("SELECT d.*, us.name, us.role FROM discussions d JOIN users us ON us.id=d.user_id WHERE d.parent_id IN (" . implode(',', array_map('intval', array_column($doubts, 'id'))) . ") ORDER BY d.created_at") as $r) $replies[$r['parent_id']][] = $r;
        ?>
        <div class="card-soft p-3 mb-3" id="lessonTabs">
          <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#t-notes" type="button"><i class="bi bi-journal-text"></i> My notes</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-doubts" type="button" id="doubtsTab"><i class="bi bi-chat-square-dots"></i> Doubts <span class="chip ms-1"><?= count($doubts) ?></span></button></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="t-notes">
              <form id="noteForm" class="d-flex gap-2 mb-3">
                <label class="visually-hidden" for="noteBody">New note</label>
                <input class="form-control" id="noteBody" maxlength="2000" placeholder="Write a note. It's saved at the current video time." required>
                <button class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Add at <span id="noteAt" class="mono">0:00</span></button>
              </form>
              <div id="noteList"></div>
              <div class="small text-secondary">Click a timestamp to jump to that moment in the video. Notes are private to you.</div>
            </div>
            <div class="tab-pane fade" id="t-doubts">
              <form method="post" action="<?= url('student/discuss.php') ?>" class="mb-3">
                <?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$current['id'] ?>">
                <label class="form-label small fw-semibold" for="doubtBody">Ask a doubt about this lesson</label>
                <textarea class="form-control mb-2" id="doubtBody" name="body" rows="2" maxlength="3000" required placeholder="What part was confusing? Be specific: mention the minute if you can."></textarea>
                <button class="btn btn-primary btn-sm">Post doubt</button>
              </form>
              <?php foreach ($doubts as $d): ?>
                <div class="doubt">
                  <div class="d-flex gap-2 align-items-center small mb-1"><span class="avatar" style="background:<?= avatar_color($d['name']) ?>"><?= e(initials($d['name'])) ?></span><strong><?= e($d['name']) ?></strong><?= $d['role'] === 'admin' ? '<span class="role-pill role-admin">Instructor</span>' : '' ?><span class="text-secondary"><?= date('d M, H:i', strtotime($d['created_at'])) ?></span></div>
                  <div style="white-space:pre-line"><?= e($d['body']) ?></div>
                  <?php foreach ($replies[$d['id']] ?? [] as $r): ?>
                    <div class="reply <?= $r['role'] === 'admin' ? 'staff' : '' ?>"><div class="small mb-1"><strong><?= e($r['name']) ?></strong> <?= $r['role'] === 'admin' ? '<span class="chip chip-primary">Instructor</span>' : '' ?> <span class="text-secondary"><?= date('d M, H:i', strtotime($r['created_at'])) ?></span></div><div style="white-space:pre-line"><?= e($r['body']) ?></div></div>
                  <?php endforeach; ?>
                  <form method="post" action="<?= url('student/discuss.php') ?>" class="d-flex gap-2 mt-2"><?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$current['id'] ?>"><input type="hidden" name="parent_id" value="<?= (int)$d['id'] ?>">
                    <input class="form-control form-control-sm" name="body" maxlength="3000" required placeholder="Write a reply…" aria-label="Reply"><button class="btn btn-light btn-sm">Reply</button></form>
                </div>
              <?php endforeach; ?>
              <?php if (!$doubts): ?><div class="text-secondary small">No doubts yet. Be the first to ask!</div><?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-xl-4">
      <div class="card-soft p-3 mb-3">
        <div class="d-flex justify-content-between small mb-1"><span class="fw-bold">Course progress</span><span id="courseCount"><?= $progress['done'] ?>/<?= $progress['total'] ?> required</span></div>
        <div id="courseBar"><?= progress_bar($progress['pct'], 'lg mb-1') ?></div>
        <div class="small text-secondary"><span id="coursePct"><?= $progress['pct'] ?></span>% of required videos completed</div>
      </div>

      <div id="examCard" class="exam-callout mb-3 <?= $elig['ok'] || $cert ? 'unlocked' : '' ?>">
        <?php if ($cert): ?>
          <div class="fw-bold"><i class="bi bi-award-fill text-success"></i> Course complete!</div>
          <p class="small mb-2">You earned your certificate.</p>
          <a class="btn btn-success btn-sm" href="<?= url('student/certificate.php?no=' . rawurlencode($cert['certificate_number'])) ?>">View certificate</a>
        <?php elseif ($elig['ok']): ?>
          <div class="fw-bold"><i class="bi bi-unlock-fill text-success"></i> <?= e($exam['title']) ?> unlocked</div>
          <p class="small mb-2"><?= (int)$exam['question_count'] ?> questions · <?= (int)$exam['duration_minutes'] ?> min · pass ≥ <?= rtrim(rtrim($exam['passing_percentage'], '0'), '.') ?>% · attempt <?= $elig['open_attempt'] ? (int)$elig['open_attempt']['attempt_no'] : $elig['used'] + 1 ?> of <?= (int)$exam['max_attempts'] ?></p>
          <a class="btn btn-success" href="<?= url('student/exam.php?course=' . $courseId) ?>"><?= $elig['open_attempt'] ? 'Resume exam' : 'Start final exam' ?></a>
        <?php else: ?>
          <div class="fw-bold"><i class="bi bi-lock-fill"></i> Final Exam locked</div>
          <p class="small mb-0" id="lockReason"><?= e($elig['reason']) ?></p>
        <?php endif; ?>
      </div>

      <a class="card-soft d-flex align-items-center gap-3 p-3 mb-3 text-decoration-none text-reset" href="<?= url('student/practice.php?course=' . $courseId) ?>">
        <span class="stat p-0"><span class="ic" style="background:var(--accent-soft);color:var(--accent)"><i class="bi bi-bullseye"></i></span></span>
        <span class="flex-grow-1"><strong>Practice quiz</strong><br><span class="small text-secondary">Untimed, with explanations · +<?= XP_RULES['practice'] ?> XP</span></span><i class="bi bi-chevron-right"></i>
      </a>
      <div class="card-soft p-2 mb-3">
        <div class="px-2 pt-2 pb-1 fw-bold">Lessons</div>
        <?php $lastModule = null; foreach ($lessons as $i => $l): $done = !empty($pmap[$l['id']]['completed_at']); ?>
          <?php if ($lastModule !== $l['module_id']): $lastModule = $l['module_id']; ?><div class="px-2 pt-2 small text-secondary text-uppercase fw-semibold"><?= e($l['module_title']) ?></div><?php endif; ?>
          <a class="lesson-item <?= $current && $l['id'] === $current['id'] ? 'current' : '' ?>" href="<?= url('student/learn.php?course=' . $courseId . '&lesson=' . (int)$l['id']) ?>" <?= $current && $l['id'] === $current['id'] ? 'aria-current="page"' : '' ?>>
            <span class="st <?= $done ? 'done' : '' ?>" data-lesson-dot="<?= (int)$l['id'] ?>"><?= $done ? '<i class="bi bi-check-lg"></i>' : $i + 1 ?></span>
            <span class="flex-grow-1 small"><span class="fw-semibold d-block"><?= e($l['title']) ?></span><span class="text-secondary"><?= fmt_duration((int)$l['duration_seconds']) ?><?= $l['required'] ? '' : ' · optional' ?></span></span>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($history): ?>
      <div class="card-soft p-3">
        <div class="fw-bold mb-2">Exam history</div>
        <?php foreach ($history as $h): ?>
          <div class="d-flex justify-content-between small py-1 border-bottom">
            <span>Attempt <?= (int)$h['attempt_no'] ?></span>
            <?php if ($h['status'] === 'in_progress'): ?><span class="chip chip-warn">In progress</span>
            <?php else: ?><a href="<?= url('student/result.php?attempt=' . (int)$h['id']) ?>"><?= e($h['percentage']) ?>% <?= $h['passed'] ? '<span class="chip chip-success">Pass</span>' : '<span class="chip chip-danger">Fail</span>' ?></a><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php
$cfg = $current && $src ? json_encode([
    'endpoint' => url('student/api_progress.php'),
    'token' => $token,
    'lessonId' => (int)$current['id'],
    'duration' => (int)$current['duration_seconds'],
    'resumeAt' => (float)($cp['last_position_seconds'] ?? 0),
    'ranges' => $ranges,
    'maxRate' => MAX_PLAYBACK_RATE,
    'youtube' => $ytId,
]) : 'null';
$notesCfg = $current ? json_encode(['endpoint' => url('student/api_notes.php'), 'lessonId' => (int)$current['id']]) : 'null';
page_footer('<script>window.PLAYER_CFG=' . $cfg . ';window.NOTES_CFG=' . $notesCfg . ';</script>'
    . '<script src="' . url('assets/player.js') . '?v=7"></script><script src="' . url('assets/lesson.js') . '?v=1"></script>'
    . '<script>if(location.hash==="#doubts"){bootstrap.Tab.getOrCreateInstance(document.getElementById("doubtsTab")).show();document.getElementById("lessonTabs").scrollIntoView();}</script>');
