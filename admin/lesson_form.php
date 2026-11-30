<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

$id = (int)($_GET['id'] ?? 0);
$l = $id ? one("SELECT l.*, m.course_id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE l.id=?", [$id]) : null;
if ($id && !$l) render_error(404, 'Lesson not found.');
$moduleId = $l ? (int)$l['module_id'] : (int)($_GET['module'] ?? 0);
$module = one("SELECT m.*, c.title AS course_title FROM modules m JOIN courses c ON c.id=m.course_id WHERE m.id=?", [$moduleId]);
if (!$module) render_error(404, 'Module not found.');
$l = $l ?: ['title' => '', 'description' => '', 'video_path' => null, 'video_url' => '', 'resource_path' => null, 'duration_seconds' => 0, 'required' => 1, 'content_version' => 1];
$errors = [];

function store_upload(array $fi, array $allowed, int $maxBytes, string $dir, array &$errors, string $label): ?string
{
    if ($fi['error'] !== UPLOAD_ERR_OK) {
        $errors[] = $label . ' upload failed (error ' . $fi['error'] . '). Check upload_max_filesize / post_max_size in php.ini.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fi['tmp_name']);
    $ext = $allowed[$mime] ?? null;
    if (!$ext) { $errors[] = $label . ': file type ' . $mime . ' is not allowed.'; return null; }
    if ($fi['size'] > $maxBytes) { $errors[] = $label . ' is too large.'; return null; }
    $rel = $dir . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($fi['tmp_name'], __DIR__ . '/../storage/' . $rel)) { $errors[] = $label . ' could not be saved.'; return null; }
    return $rel;
}

if (is_post()) {
    verify_csrf();
    $title = trim((string)$_POST['title']);
    $desc = trim((string)$_POST['description']);
    $url = trim((string)$_POST['video_url']);
    $dur = max(0, (int)$_POST['duration_minutes'] * 60 + (int)$_POST['duration_secs']);
    $required = isset($_POST['required']) ? 1 : 0;
    if ($title === '') $errors[] = 'Title is required.';
    if ($url !== '' && !preg_match('~^https?://~i', $url)) $errors[] = 'Video URL must start with http:// or https:// (a YouTube link or an MP4/WebM file).';
    if ($url !== '' && youtube_id($url) && empty($_FILES['video']['name']) && $dur === 0) $errors[] = 'For a YouTube video, enter its duration (shown under the video on YouTube).';

    $videoPath = $l['video_path'];
    $sourceChanged = false;
    if (!empty($_FILES['video']['name'])) {
        $p = store_upload($_FILES['video'], ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/ogg' => 'ogg', 'video/x-matroska' => 'webm'], MAX_VIDEO_MB * 1024 * 1024, 'videos', $errors, 'Video');
        if ($p) { $videoPath = $p; $sourceChanged = true; }
    }
    if (isset($_POST['remove_video'])) { $videoPath = null; $sourceChanged = true; }
    if ($url !== (string)$l['video_url']) $sourceChanged = true;

    $resPath = $l['resource_path'];
    if (!empty($_FILES['resource']['name'])) {
        $p = store_upload($_FILES['resource'], ['application/pdf' => 'pdf'], 20 * 1024 * 1024, 'resources', $errors, 'PDF notes');
        if ($p) $resPath = $p;
    }
    if (isset($_POST['remove_resource'])) $resPath = null;

    if (!$errors) {
        if ($id) {
            // Content-version policy: replacing the video means students must re-watch the NEW version to count
            // it as complete. Certificates already issued are not affected.
            $ver = (int)$l['content_version'] + ($sourceChanged ? 1 : 0);
            q("UPDATE lessons SET title=?,description=?,video_path=?,video_url=?,resource_path=?,duration_seconds=?,required=?,content_version=? WHERE id=?",
                [$title, $desc, $videoPath, $url ?: null, $resPath, $dur, $required, $ver, $id]);
            audit((int)$u['id'], 'lesson.update', 'lesson:' . $id, $sourceChanged ? ['new_version' => $ver] : []);
            flash('success', $sourceChanged ? 'Lesson saved. The video changed, so it is now version ' . $ver . ' and students must watch the new version.' : 'Lesson saved.');
        } else {
            q("INSERT INTO lessons (module_id,title,description,video_path,video_url,resource_path,duration_seconds,required,sort_order) VALUES (?,?,?,?,?,?,?,?,?)",
                [$moduleId, $title, $desc, $videoPath, $url ?: null, $resPath, $dur, $required, 1 + (int)scalar("SELECT COALESCE(MAX(sort_order),0) FROM lessons WHERE module_id=?", [$moduleId])]);
            audit((int)$u['id'], 'lesson.create', 'lesson:' . db()->lastInsertId());
            flash('success', 'Lesson added.');
        }
        redirect('admin/course_builder.php?id=' . (int)$module['course_id']);
    }
    $l = array_merge($l, ['title' => $title, 'description' => $desc, 'video_url' => $url, 'duration_seconds' => $dur, 'required' => $required]);
}
$preview = $id && $l['video_path'] ? url('stream.php?lesson=' . $id . '&v=' . (int)$l['content_version']) : ($l['video_url'] ?? '');
page_header($id ? 'Edit lesson' : 'Add lesson', 'admin/courses.php');
?>
<div class="container py-2" style="max-width:860px">
  <div class="small text-secondary"><a href="<?= url('admin/course_builder.php?id=' . (int)$module['course_id']) ?>"><?= e($module['course_title']) ?></a> / <?= e($module['title']) ?></div>
  <h1 class="section-title h3 mb-3"><?= $id ? 'Edit video lesson' : 'Add video lesson' ?></h1>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="card-soft p-4" id="lessonForm">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-12"><label class="form-label fw-semibold" for="title">Lesson title</label><input class="form-control" id="title" name="title" value="<?= e($l['title']) ?>" required maxlength="160"></div>
      <div class="col-12"><label class="form-label fw-semibold" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= e($l['description']) ?></textarea></div>
      <?php if ($preview): $pyt = $l['video_path'] ? null : youtube_id($preview); ?><div class="col-12"><div class="video-wrap" style="max-width:480px"><?php if ($pyt): ?><iframe src="https://www.youtube.com/embed/<?= e($pyt) ?>" style="width:100%;height:100%;border:0" allowfullscreen title="Lesson video preview"></iframe><?php else: ?><video src="<?= e($preview) ?>" controls preload="metadata"></video><?php endif; ?></div><div class="small text-secondary mt-1">Current video (version <?= (int)$l['content_version'] ?>)</div></div><?php endif; ?>
      <div class="col-md-7"><label class="form-label fw-semibold" for="video">Upload video (MP4/WebM, ≤ <?= MAX_VIDEO_MB ?> MB)</label><input class="form-control" type="file" id="video" name="video" accept="video/mp4,video/webm,video/ogg">
        <?php if ($l['video_path']): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="rv" name="remove_video"><label class="form-check-label small" for="rv">Remove uploaded video</label></div><?php endif; ?></div>
      <div class="col-md-5"><label class="form-label fw-semibold" for="video_url">…or direct video URL</label><input class="form-control" id="video_url" name="video_url" value="<?= e($l['video_url']) ?>" placeholder="https://…/lesson.mp4"><div class="form-text">A YouTube link (watch, youtu.be or shorts) or a direct MP4/WebM file. Watch progress is tracked for both.</div></div>
      <div class="col-12">
        <div class="border rounded-3 p-3 bg-light">
          <div class="fw-semibold small mb-1"><i class="bi bi-magic"></i> No video handy? Generate a short demo video in your browser</div>
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <label class="small" for="genSecs">Length (s)</label><input class="form-control form-control-sm" style="width:80px" type="number" id="genSecs" value="20" min="5" max="120">
            <button type="button" class="btn btn-sm btn-outline-primary" id="genBtn">Record demo video</button>
            <span class="small text-secondary" id="genStatus"></span>
          </div>
          <canvas id="genCanvas" width="960" height="540" class="d-none mt-2 rounded" style="max-width:100%"></canvas>
        </div>
      </div>
      <div class="col-6 col-md-3"><label class="form-label fw-semibold" for="dm">Duration (min)</label><input class="form-control" type="number" min="0" id="dm" name="duration_minutes" value="<?= intdiv((int)$l['duration_seconds'], 60) ?>"></div>
      <div class="col-6 col-md-3"><label class="form-label fw-semibold" for="ds">Seconds</label><input class="form-control" type="number" min="0" max="59" id="ds" name="duration_secs" value="<?= (int)$l['duration_seconds'] % 60 ?>"></div>
      <div class="col-md-6 d-flex align-items-end"><div class="form-text">Filled in automatically when you pick a file. If you leave it at 0, the first playback sets it.</div></div>
      <div class="col-md-7"><label class="form-label fw-semibold" for="resource">PDF notes (optional)</label><input class="form-control" type="file" id="resource" name="resource" accept="application/pdf">
        <?php if ($l['resource_path']): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="rr" name="remove_resource"><label class="form-check-label small" for="rr">Remove current PDF</label></div><?php endif; ?></div>
      <div class="col-md-5 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="required" name="required" <?= $l['required'] ? 'checked' : '' ?>><label class="form-check-label fw-semibold" for="required">Required for exam unlock</label></div></div>
    </div>
    <?php if ($id): ?><div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-info-circle"></i> If you replace the video, the lesson becomes a new version and students who completed it must watch the new video for it to count. Certificates already issued stay valid.</div><?php endif; ?>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-primary" id="saveBtn">Save lesson</button><a class="btn btn-light" href="<?= url('admin/course_builder.php?id=' . (int)$module['course_id']) ?>">Cancel</a></div>
  </form>
</div>
<script>
(function () {
  const fileInput = document.getElementById('video');
  function setDuration(sec) {
    sec = Math.round(sec);
    document.getElementById('dm').value = Math.floor(sec / 60);
    document.getElementById('ds').value = sec % 60;
  }
  function probe(file) {
    const v = document.createElement('video');
    v.preload = 'metadata';
    v.onloadedmetadata = () => {
      if (v.duration === Infinity) { // WebM from MediaRecorder: force duration calculation
        v.currentTime = 1e7;
        v.ontimeupdate = () => { v.ontimeupdate = null; setDuration(v.duration); URL.revokeObjectURL(v.src); };
      } else { setDuration(v.duration); URL.revokeObjectURL(v.src); }
    };
    v.src = URL.createObjectURL(file);
  }
  fileInput.addEventListener('change', () => { if (fileInput.files[0]) probe(fileInput.files[0]); });

  document.getElementById('genBtn').addEventListener('click', () => {
    const secs = Math.max(5, Math.min(120, +document.getElementById('genSecs').value || 20));
    const title = document.getElementById('title').value || 'Demo lesson';
    const cv = document.getElementById('genCanvas');
    const ctx = cv.getContext('2d');
    const status = document.getElementById('genStatus');
    const btn = document.getElementById('genBtn');
    cv.classList.remove('d-none');
    btn.disabled = true; document.getElementById('saveBtn').disabled = true;
    const stream = cv.captureStream(30);
    const type = MediaRecorder.isTypeSupported('video/webm;codecs=vp9') ? 'video/webm;codecs=vp9' : 'video/webm';
    const rec = new MediaRecorder(stream, { mimeType: type, videoBitsPerSecond: 800000 });
    const chunks = [];
    rec.ondataavailable = e => e.data.size && chunks.push(e.data);
    rec.onstop = () => {
      const file = new File([new Blob(chunks, { type: 'video/webm' })], 'demo-lesson.webm', { type: 'video/webm' });
      const dt = new DataTransfer(); dt.items.add(file); fileInput.files = dt.files;
      setDuration(secs);
      status.textContent = 'Done: ' + (file.size / 1024).toFixed(0) + ' KB demo video attached. Click Save lesson.';
      btn.disabled = false; document.getElementById('saveBtn').disabled = false;
    };
    const t0 = performance.now();
    function frame() {
      const t = (performance.now() - t0) / 1000;
      const g = ctx.createLinearGradient(0, 0, 960, 540);
      g.addColorStop(0, '#312e81'); g.addColorStop(1, '#0891b2');
      ctx.fillStyle = g; ctx.fillRect(0, 0, 960, 540);
      for (let i = 0; i < 6; i++) {
        ctx.beginPath(); ctx.fillStyle = 'rgba(255,255,255,0.08)';
        ctx.arc(480 + Math.cos(t * 0.8 + i) * 300, 270 + Math.sin(t * 1.1 + i * 2) * 160, 40 + i * 12, 0, Math.PI * 2); ctx.fill();
      }
      ctx.fillStyle = '#fff'; ctx.textAlign = 'center';
      ctx.font = 'bold 44px sans-serif'; ctx.fillText(title.slice(0, 40), 480, 240);
      ctx.font = '26px sans-serif'; ctx.fillText('<?= e(APP_NAME) ?> demo lesson', 480, 290);
      ctx.font = 'bold 64px monospace'; ctx.fillText(Math.min(t, secs).toFixed(1) + 's / ' + secs + 's', 480, 400);
      ctx.fillStyle = 'rgba(255,255,255,.3)'; ctx.fillRect(80, 470, 800, 10);
      ctx.fillStyle = '#fff'; ctx.fillRect(80, 470, 800 * Math.min(1, t / secs), 10);
      status.textContent = 'Recording… ' + Math.ceil(Math.max(0, secs - t)) + 's left';
      if (t < secs) requestAnimationFrame(frame); else rec.stop();
    }
    rec.start(500); frame();
  });
})();
</script>
<?php page_footer();
