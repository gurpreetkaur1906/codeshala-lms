<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

$courses = all("SELECT id, title FROM courses WHERE status<>'archived' ORDER BY title");
$cid = (int)($_GET['course'] ?? ($courses[0]['id'] ?? 0));

// 1. daily enrollments + active learners, last 30 days
$days = [];
for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['enroll' => 0, 'active' => 0];
foreach (all("SELECT DATE(enrolled_at) d, COUNT(*) n FROM enrollments WHERE enrolled_at >= CURDATE() - INTERVAL 29 DAY GROUP BY d") as $r) if (isset($days[$r['d']])) $days[$r['d']]['enroll'] = (int)$r['n'];
foreach (all("SELECT day d, COUNT(*) n FROM activity_days WHERE day >= CURDATE() - INTERVAL 29 DAY GROUP BY day") as $r) if (isset($days[$r['d']])) $days[$r['d']]['active'] = (int)$r['n'];

// 2. funnel per course: enrolled → started → all required videos → passed
$funnel = [];
foreach ($courses as $c) {
    $students = array_map('intval', array_column(all("SELECT student_id FROM enrollments WHERE course_id=? AND status='active'", [$c['id']]), 'student_id'));
    $started = $complete = 0;
    foreach ($students as $s) {
        $p = course_progress($s, (int)$c['id']);
        if ($p['done'] > 0 || scalar("SELECT 1 FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id JOIN modules m ON m.id=l.module_id WHERE lp.student_id=? AND m.course_id=? LIMIT 1", [$s, $c['id']])) $started++;
        if ($p['complete']) $complete++;
    }
    $passed = (int)scalar("SELECT COUNT(DISTINCT a.student_id) FROM exam_attempts a JOIN exams e ON e.id=a.exam_id WHERE e.course_id=? AND a.passed=1", [$c['id']]);
    $funnel[] = ['title' => mb_strimwidth($c['title'], 0, 28, '…'), 'enrolled' => count($students), 'started' => $started, 'complete' => $complete, 'passed' => $passed];
}

// 3. video drop-off for the selected course: average unique coverage per lesson among enrolled students
$lessons = $cid ? course_lessons($cid) : [];
$enrolledN = $cid ? (int)scalar("SELECT COUNT(*) FROM enrollments WHERE course_id=? AND status='active'", [$cid]) : 0;
$drop = [];
foreach ($lessons as $l) {
    $r = one("SELECT COALESCE(SUM(LEAST(lp.credited_unique_seconds, ?)),0) s, SUM(lp.completed_at IS NOT NULL) done FROM lesson_progress lp
              JOIN enrollments en ON en.student_id=lp.student_id AND en.course_id=? AND en.status='active'
              WHERE lp.lesson_id=? AND lp.content_version=?", [$l['duration_seconds'], $cid, $l['id'], $l['content_version']]);
    $avg = ($enrolledN && $l['duration_seconds']) ? round($r['s'] * 100 / ($enrolledN * $l['duration_seconds']), 1) : 0;
    $drop[] = ['title' => mb_strimwidth($l['title'], 0, 30, '…'), 'avg' => $avg, 'done' => (int)$r['done'], 'required' => (bool)$l['required']];
}

// 4. hardest exam questions (lowest % answered correctly, min 1 appearance)
$stats = [];
foreach (all("SELECT a.id FROM exam_attempts a JOIN exams e ON e.id=a.exam_id WHERE e.course_id=? AND a.status<>'in_progress'", [$cid]) as $att) {
    $g = grade_attempt_questions((int)$att['id']);
    foreach (all("SELECT id, question_id, question_text FROM attempt_questions WHERE attempt_id=?", [$att['id']]) as $aq) {
        $k = (int)$aq['question_id'];
        $stats[$k] ??= ['text' => $aq['question_text'], 'seen' => 0, 'right' => 0];
        $stats[$k]['seen']++;
        if ($g[(int)$aq['id']]['correct']) $stats[$k]['right']++;
    }
}
uasort($stats, fn($a, $b) => ($a['right'] / $a['seen']) <=> ($b['right'] / $b['seen']) ?: $b['seen'] <=> $a['seen']);
$hard = array_slice($stats, 0, 8, true);

$totals = one("SELECT (SELECT COUNT(*) FROM users WHERE role='student') s, (SELECT COUNT(DISTINCT user_id) FROM activity_days WHERE day >= CURDATE() - INTERVAL 6 DAY) wau,
                      (SELECT COUNT(*) FROM exam_attempts WHERE status<>'in_progress') att, (SELECT ROUND(AVG(percentage),1) FROM exam_attempts WHERE status<>'in_progress') avgp,
                      (SELECT COUNT(*) FROM discussions WHERE parent_id IS NULL) doubts, (SELECT ROUND(AVG(rating),1) FROM course_reviews) rating");
page_header('Analytics', 'admin/analytics.php');
?>
<div class="container py-2">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div><span class="eyebrow"><i class="bi bi-graph-up"></i> Analytics</span><h1 class="section-title h2 mt-2 mb-0">How learners are doing</h1></div>
  </div>
  <div class="row g-3 mb-4">
    <?php foreach ([['Students', $totals['s'], 'bi-people'], ['Active this week', $totals['wau'], 'bi-activity'], ['Exam attempts', $totals['att'], 'bi-ui-checks'], ['Average score', ($totals['avgp'] ?? '–') . ($totals['avgp'] !== null ? '%' : ''), 'bi-percent'], ['Doubts asked', $totals['doubts'], 'bi-chat-square-dots'], ['Avg rating', $totals['rating'] ?? '–', 'bi-star']] as [$l, $v, $i]): ?>
      <div class="col-6 col-md-4 col-xl-2"><div class="card-soft stat h-100"><div class="small text-secondary"><i class="bi <?= $i ?>"></i> <?= $l ?></div><div class="num"><?= e($v) ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="row g-4 mb-4">
    <div class="col-lg-7"><div class="card-soft p-3 h-100"><h2 class="h6">Enrollments &amp; active learners · last 30 days</h2><div class="chart-box"><canvas id="cDaily" role="img" aria-label="Daily enrollments and active learners"></canvas></div></div></div>
    <div class="col-lg-5"><div class="card-soft p-3 h-100"><h2 class="h6">Course funnel</h2><div class="chart-box"><canvas id="cFunnel" role="img" aria-label="Course funnel"></canvas></div></div></div>
  </div>
  <div class="card-soft p-3 mb-4">
    <form class="d-flex flex-wrap gap-2 align-items-center mb-2"><h2 class="h6 mb-0 me-auto">Video engagement by lesson</h2>
      <label class="visually-hidden" for="cs">Course</label><select class="form-select form-select-sm" style="width:auto" id="cs" name="course" onchange="this.form.submit()"><?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id'] == $cid ? 'selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></form>
    <p class="small text-secondary">Average share of each video actually watched by the <?= $enrolledN ?> enrolled student(s). A sudden drop shows where learners lose interest.</p>
    <div class="chart-box" style="height:300px"><canvas id="cDrop" role="img" aria-label="Average watch coverage per lesson"></canvas></div>
  </div>
  <div class="card-soft p-3">
    <h2 class="h6">Hardest exam questions in this course</h2>
    <?php if (!$hard): ?><div class="small text-secondary">No exam attempts yet for this course.</div><?php else: ?>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Question</th><th>Seen</th><th>Answered correctly</th></tr></thead><tbody>
      <?php foreach ($hard as $h): $p = round($h['right'] * 100 / $h['seen']); ?>
        <tr><td class="small"><?= e($h['text']) ?></td><td class="mono"><?= $h['seen'] ?></td><td style="min-width:160px"><?= progress_bar($p) ?><span class="small mono"><?= $p ?>%</span></td></tr>
      <?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>
</div>
<?php
$data = json_encode(['days' => array_keys($days), 'enroll' => array_column($days, 'enroll'), 'active' => array_column($days, 'active'), 'funnel' => $funnel, 'drop' => $drop]);
page_footer('<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script><script>window.AN=' . $data . ';</script>' . <<<'JS'
<script>
(function () {
  const charts = [];
  function css(v) { return getComputedStyle(document.documentElement).getPropertyValue(v).trim(); }
  function draw() {
    charts.forEach(c => c.destroy()); charts.length = 0;
    const ink = css('--muted'), line = css('--line'), brand = css('--brand'), accent = css('--accent'), gold = css('--gold'), ok = css('--success');
    Chart.defaults.color = ink; Chart.defaults.borderColor = line; Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    const D = window.AN;
    charts.push(new Chart(document.getElementById('cDaily'), { type: 'line', data: { labels: D.days.map(d => d.slice(5)), datasets: [
      { label: 'Enrollments', data: D.enroll, borderColor: brand, backgroundColor: brand + '33', fill: true, tension: .35, pointRadius: 0 },
      { label: 'Active learners', data: D.active, borderColor: accent, tension: .35, pointRadius: 0 } ] },
      options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { ticks: { maxTicksLimit: 8 } } } } }));
    charts.push(new Chart(document.getElementById('cFunnel'), { type: 'bar', data: { labels: D.funnel.map(f => f.title), datasets: [
      { label: 'Enrolled', data: D.funnel.map(f => f.enrolled), backgroundColor: line },
      { label: 'Started', data: D.funnel.map(f => f.started), backgroundColor: gold },
      { label: 'All videos', data: D.funnel.map(f => f.complete), backgroundColor: brand },
      { label: 'Passed', data: D.funnel.map(f => f.passed), backgroundColor: accent } ] },
      options: { maintainAspectRatio: false, indexAxis: 'y', scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } } }));
    charts.push(new Chart(document.getElementById('cDrop'), { type: 'bar', data: { labels: D.drop.map(d => d.title), datasets: [
      { label: 'Average % watched', data: D.drop.map(d => d.avg), backgroundColor: D.drop.map(d => d.required ? brand : gold), borderRadius: 6 } ] },
      options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } } },
        plugins: { legend: { display: false }, tooltip: { callbacks: { afterLabel: (c) => D.drop[c.dataIndex].done + ' completed' + (D.drop[c.dataIndex].required ? '' : ' (optional lesson)') } } } } }));
  }
  draw();
  document.addEventListener('themechange', draw);
})();
</script>
JS);
