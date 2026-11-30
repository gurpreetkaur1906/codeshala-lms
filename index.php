<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/course_card.php';

$u = current_user();
if ($u && $u['role'] === 'admin') redirect('admin/dashboard.php');
$courses = catalog_query('', [], 'c.featured DESC, enrolled_count DESC, c.title', 6);
$enrolled = my_enrolled_ids();
$stats = one("SELECT (SELECT COUNT(*) FROM courses WHERE status='published') AS courses,
                     (SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id=l.module_id JOIN courses c ON c.id=m.course_id WHERE c.status='published') AS lessons,
                     (SELECT COUNT(*) FROM users WHERE role='student') AS students,
                     (SELECT COUNT(*) FROM certificates WHERE status='active') AS certs");
$reviews = all("SELECT r.*, us.name, c.title FROM course_reviews r JOIN users us ON us.id=r.user_id JOIN courses c ON c.id=r.course_id
                WHERE r.body<>'' AND r.rating>=4 ORDER BY r.created_at DESC LIMIT 3");
// "continue where you left off" for logged-in students
$resume = null;
if ($u) {
    $resume = one("SELECT c.id, c.title, l.title AS lesson_title, l.id AS lesson_id, lp.last_position_seconds
                   FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id JOIN modules m ON m.id=l.module_id JOIN courses c ON c.id=m.course_id
                   WHERE lp.student_id=? ORDER BY lp.updated_at DESC LIMIT 1", [$u['id']]);
}
// course finder targets, by subject keyword
$finder = [];
foreach (all("SELECT id, slug, title, subject FROM courses WHERE status='published'") as $c) $finder[strtolower($c['subject'])] = ['slug' => $c['slug'], 'title' => $c['title']];

page_header('Learn to code, the shala way');
?>
<div class="container">
  <?php if ($resume): ?>
  <a class="card-soft d-flex flex-wrap align-items-center gap-3 p-3 mb-2 text-decoration-none text-reset" href="<?= url('student/learn.php?course=' . (int)$resume['id'] . '&lesson=' . (int)$resume['lesson_id']) ?>">
    <span class="stat"><span class="ic" style="background:var(--accent-soft);color:var(--accent)"><i class="bi bi-play-fill"></i></span></span>
    <span class="flex-grow-1"><span class="small text-secondary d-block">Continue where you left off</span><strong><?= e($resume['lesson_title']) ?></strong> <span class="text-secondary">· <?= e($resume['title']) ?> · at <?= fmt_duration((int)$resume['last_position_seconds']) ?></span></span>
    <span class="btn btn-primary btn-sm">Resume</span>
  </a>
  <?php endif; ?>

  <section class="hero">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <span class="eyebrow"><i class="bi bi-stars"></i> Free · Open lectures · Certified</span>
        <h1 class="mt-3">Your coding <span class="squiggle">shala</span>,<br>open for everyone.</h1>
        <p class="lead mt-3">Learn Python, Java, DBMS, AI and Machine Learning from real university lectures. Watch, practise, earn XP and badges, then pass the final exam for a verifiable certificate.</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <a href="<?= url('courses.php') ?>" class="btn btn-primary btn-lg">Explore courses <i class="bi bi-arrow-right"></i></a>
          <button class="btn btn-light btn-lg" data-bs-toggle="modal" data-bs-target="#finder"><i class="bi bi-compass"></i> Find my course</button>
        </div>
        <div class="d-flex flex-wrap gap-4 mt-4 mono small text-secondary">
          <span><strong class="text-body fs-5"><?= (int)$stats['courses'] ?></strong> courses</span>
          <span><strong class="text-body fs-5"><?= (int)$stats['lessons'] ?></strong> video lessons</span>
          <span><strong class="text-body fs-5"><?= (int)$stats['students'] ?></strong> learners</span>
          <span><strong class="text-body fs-5"><?= (int)$stats['certs'] ?></strong> certificates</span>
        </div>
      </div>
      <div class="col-lg-6 position-relative">
        <div class="code-window" aria-hidden="true">
          <div class="bar"><i style="background:#F0937A"></i><i style="background:#E2C07A"></i><i style="background:#7FD1B5"></i></div>
          <pre id="typer"></pre>
        </div>
        <div class="floating-card" style="left:-18px;bottom:-22px"><span class="ic" style="background:var(--gold-soft);color:var(--gold)"><i class="bi bi-gem"></i></span><span><strong>+20 XP</strong><br><span class="text-secondary small">Lesson completed</span></span></div>
        <div class="floating-card" style="right:-10px;top:-24px"><span class="ic" style="background:var(--accent-soft);color:var(--accent)"><i class="bi bi-fire"></i></span><span><strong>7-day streak</strong><br><span class="text-secondary small">Keep it going!</span></span></div>
      </div>
    </div>
  </section>

  <section class="my-5 py-2">
    <div class="marquee"><span>MIT OpenCourseWare</span><span>·</span><span>Internet Archive</span><span>·</span><span>Creative Commons</span><span>·</span><span>Python · Java · SQL · AI · ML</span></div>
  </section>

  <section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
      <div><span class="eyebrow">Courses</span><h2 class="section-title h1 mt-2 mb-0">Pick a path, start today</h2></div>
      <a href="<?= url('courses.php') ?>" class="btn btn-light">All courses <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
      <?php foreach ($courses as $c): ?><div class="col-sm-6 col-lg-4"><?php render_course_card($c, $enrolled); ?></div><?php endforeach; ?>
    </div>
  </section>

  <section class="mb-5 card-soft p-4 p-lg-5">
    <div class="text-center mb-4"><span class="eyebrow">How it works</span><h2 class="section-title h1 mt-2">From first video to certificate</h2></div>
    <div class="row g-4">
      <div class="col-6 col-md-3 path-step"><div class="num">01</div><div class="fw-bold">Join free</div><div class="small text-secondary">One click, no approval.</div></div>
      <div class="col-6 col-md-3 path-step"><div class="num">02</div><div class="fw-bold">Watch &amp; take notes</div><div class="small text-secondary">Timestamped notes, ask doubts.</div></div>
      <div class="col-6 col-md-3 path-step"><div class="num">03</div><div class="fw-bold">Practise</div><div class="small text-secondary">Practice quizzes with explanations.</div></div>
      <div class="col-6 col-md-3 path-step"><div class="num">04</div><div class="fw-bold">Get certified</div><div class="small text-secondary">Score 60%+ for a QR-verified certificate.</div></div>
    </div>
  </section>

  <section class="mb-5">
    <div class="row g-4">
      <div class="col-md-6 col-lg-3"><div class="feature"><div class="ic"><i class="bi bi-trophy"></i></div><h3 class="h5">XP, streaks &amp; badges</h3><p class="text-secondary small mb-0">Every lesson and quiz earns XP. Keep your streak alive and collect 14 badges.</p></div></div>
      <div class="col-md-6 col-lg-3"><div class="feature"><div class="ic"><i class="bi bi-bullseye"></i></div><h3 class="h5">Practice quizzes</h3><p class="text-secondary small mb-0">Untimed practice with an explanation for every answer, before you sit the final exam.</p></div></div>
      <div class="col-md-6 col-lg-3"><div class="feature"><div class="ic"><i class="bi bi-chat-square-dots"></i></div><h3 class="h5">Doubts &amp; notes</h3><p class="text-secondary small mb-0">Ask questions under any lesson and keep notes that jump to the exact second.</p></div></div>
      <div class="col-md-6 col-lg-3"><div class="feature"><div class="ic"><i class="bi bi-bar-chart-line"></i></div><h3 class="h5">Know your weak topics</h3><p class="text-secondary small mb-0">After each exam, see a topic-wise score chart and what to revise.</p></div></div>
    </div>
  </section>

  <section class="mb-5">
    <div class="card-ink p-4 p-lg-5 d-flex flex-wrap align-items-center justify-content-between gap-4">
      <div style="max-width:560px">
        <span class="eyebrow" style="background:rgba(255,255,255,.1);color:#F3D27A">Certificates</span>
        <h2 class="section-title h1 mt-2" style="color:var(--bg)">A certificate worth sharing</h2>
        <p class="mb-0" style="opacity:.8">Every certificate has a unique number and a QR code anyone can scan to verify it. Share it on LinkedIn or WhatsApp in one tap.</p>
      </div>
      <div class="d-flex gap-2 flex-wrap"><a class="btn btn-accent btn-lg" href="<?= url('courses.php') ?>"><i class="bi bi-award"></i> Start earning</a><a class="btn btn-light btn-lg" href="<?= url('verify.php') ?>">Verify a certificate</a></div>
    </div>
  </section>

  <?php if ($reviews): ?>
  <section class="mb-5">
    <div class="text-center mb-4"><span class="eyebrow">From our learners</span><h2 class="section-title h1 mt-2">What students say</h2></div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($reviews as $r): ?>
        <div class="col-md-4"><div class="card-soft p-4 h-100"><?= stars((float)$r['rating']) ?><p class="mt-2 mb-3">“<?= e($r['body']) ?>”</p><div class="d-flex align-items-center gap-2 small"><span class="avatar" style="background:<?= avatar_color($r['name']) ?>"><?= e(initials($r['name'])) ?></span><span><strong><?= e($r['name']) ?></strong><br><span class="text-secondary"><?= e($r['title']) ?></span></span></div></div></div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>

<!-- Course finder -->
<div class="modal fade" id="finder" tabindex="-1" aria-labelledby="finderTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content p-2">
    <div class="modal-header border-0"><h2 class="modal-title h4" id="finderTitle">Find your course</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body" id="finderBody"></div>
  </div></div>
</div>
<?php
$script = '<script>window.FINDER=' . json_encode($finder) . ';window.FINDER_BASE=' . json_encode(url('course.php?slug=')) . ';</script>' . <<<'JS'
<script>
// typing animation in the hero code window
(function () {
  const el = document.getElementById('typer'); if (!el) return;
  const lines = [
    ['c', '# day 1 at CodeShala'], ['', '\n\n'],
    ['k', 'def '], ['f', 'learn'], ['', '(topic):\n'],
    ['', '    watch(topic.videos)\n'],
    ['', '    practise(topic.quiz)\n'],
    ['k', '    return '], ['s', '"certified ✓"'], ['', '\n\n'],
    ['', 'for topic in '], ['s', '["Python", "Java", "SQL", "AI"]'], ['', ':\n'],
    ['', '    print(learn(topic))'],
  ];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let html = '', i = 0, j = 0;
  function esc(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;'); }
  function step() {
    if (i >= lines.length) { el.innerHTML = html + '<span class="caret"></span>'; return; }
    const [cls, text] = lines[i];
    const t = text.replace(/^# day/, '# day');
    if (reduce) { html += cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t); i++; return step(); }
    j++;
    const part = esc(t.slice(0, j));
    el.innerHTML = html + (cls ? '<span class="' + cls + '">' + part + '</span>' : part) + '<span class="caret"></span>';
    if (j >= t.length) { html += cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t); i++; j = 0; }
    setTimeout(step, 28);
  }
  step();
})();
// course finder: three quick questions → a recommendation
(function () {
  const body = document.getElementById('finderBody'); if (!body) return;
  const Q = [
    { q: 'Have you written code before?', a: [['Never', { python: 3 }], ['A little', { python: 1, java: 1, dbms: 1 }], ['Yes, comfortably', { 'artificial intelligence': 1, 'machine learning': 2, java: 1 }]] },
    { q: 'What excites you most?', a: [['Building apps & software', { java: 3, python: 1 }], ['Working with data', { dbms: 3, 'machine learning': 1 }], ['Smart machines & AI', { 'artificial intelligence': 3, 'machine learning': 2 }]] },
    { q: 'How do you like to learn?', a: [['Short bite-sized videos', { python: 2, dbms: 1 }], ['Full university lectures', { 'machine learning': 2, 'artificial intelligence': 2 }], ['Hands-on projects', { java: 2, python: 1 }]] },
  ];
  let step = 0, score = {};
  function render() {
    if (step < Q.length) {
      const it = Q[step];
      body.innerHTML = '<div class="small text-secondary mono mb-2">Question ' + (step + 1) + ' of ' + Q.length + '</div><h3 class="h5 mb-3">' + it.q + '</h3>' +
        it.a.map((a, k) => '<button class="quiz-option" data-k="' + k + '">' + a[0] + '</button>').join('');
      body.querySelectorAll('button').forEach(b => b.onclick = () => { const w = it.a[+b.dataset.k][1]; for (const s in w) score[s] = (score[s] || 0) + w[s]; step++; render(); });
    } else {
      const best = Object.keys(score).filter(s => window.FINDER[s]).sort((a, b) => score[b] - score[a])[0];
      const c = window.FINDER[best] || Object.values(window.FINDER)[0];
      body.innerHTML = '<div class="text-center py-2"><div class="display-6 mb-2">🎯</div><div class="text-secondary">We recommend</div><h3 class="h4 my-2">' + c.title + '</h3>' +
        '<a class="btn btn-primary mt-2" href="' + window.FINDER_BASE + encodeURIComponent(c.slug) + '">View course</a> <button class="btn btn-light mt-2" id="again">Start over</button></div>';
      document.getElementById('again').onclick = () => { step = 0; score = {}; render(); };
    }
  }
  document.getElementById('finder').addEventListener('show.bs.modal', () => { step = 0; score = {}; render(); });
})();
</script>
JS;
page_footer($script);
