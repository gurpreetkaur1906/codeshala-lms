// Lesson player: records only continuously-played segments and syncs them to the server.
// Works with an uploaded file (<video>) or an embedded YouTube video (IFrame API, polled).
(function () {
  const cfg = window.PLAYER_CFG;
  if (!cfg) return;
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const strip = document.getElementById('coverage');
  const msg = document.getElementById('syncMsg');

  let serverRanges = cfg.ranges || [];
  let pending = [];          // closed ranges not yet acknowledged by the server
  let curStart = null, curEnd = null, lastT = null;
  let duration = cfg.duration || 0;
  let sending = false;
  let wasCourseComplete = document.getElementById('examCard').classList.contains('unlocked');
  let mediaEnd = 0, endPending = false;
  let m = null;              // adapter: { time(), isPaused(), mediaDuration() }

  // ---------- shared tracking logic
  function extend(t, maxStep) {
    if (lastT !== null && t >= lastT && t - lastT <= maxStep) {
      if (curStart === null) curStart = lastT;
      curEnd = t;
    } else {
      closeRange();
    }
    lastT = t;
  }
  function closeRange() {
    if (curStart !== null && curEnd !== null && curEnd - curStart >= 0.2) pending.push([curStart, curEnd]);
    curStart = curEnd = null;
  }
  function cut() { // close the open range but keep the playing segment continuous
    if (curStart !== null && curEnd !== null && curEnd - curStart >= 0.2) { pending.push([curStart, curEnd]); curStart = curEnd; }
  }
  function onEnded(endTime) {
    mediaEnd = endTime;
    endPending = true;
    if (lastT !== null && mediaEnd > lastT && mediaEnd - lastT <= 1.5) pending.push([lastT, mediaEnd]);
    closeRange(); flush();
  }
  function resumeNote(t) { msg.textContent = 'Resumed from ' + fmt(t) + '.'; }

  async function flush(beacon) {
    if (!m || (sending && !beacon)) return;
    const batch = pending.slice();
    if (!batch.length && !beacon && !endPending && m.isPaused()) return;
    const sentEnd = endPending;
    const md = m.mediaDuration();
    const body = JSON.stringify({
      csrf, token: cfg.token, lesson_id: cfg.lessonId, ranges: batch,
      position: m.time(), media_duration: isFinite(md) ? md : 0, media_end: mediaEnd
    });
    sending = true;
    try {
      const res = await fetch(cfg.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body, keepalive: !!beacon, credentials: 'same-origin' });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Sync failed');
      pending = pending.slice(batch.length);
      if (sentEnd) endPending = false;
      serverRanges = data.ranges;
      duration = data.duration;
      update(data);
    } catch (e) {
      msg.textContent = '⚠ ' + e.message + ' Your watched time is kept and will retry.';
      msg.className = 'small mt-1 text-danger';
    } finally {
      sending = false;
      draw();
    }
  }

  function update(d) {
    document.getElementById('lessonPct').textContent = Math.round(d.lesson_pct) + '%';
    msg.className = 'small mt-1 text-secondary';
    msg.textContent = d.anomaly
      ? 'Some playback could not be credited (it looked like skipping). Keep watching normally.'
      : 'Progress saved ' + new Date().toLocaleTimeString() + '.';
    if (d.completed) {
      const st = document.getElementById('lessonStatus');
      st.className = 'chip chip-success';
      st.innerHTML = '<i class="bi bi-check-circle-fill"></i> Completed';
      const dot = document.querySelector('[data-lesson-dot="' + cfg.lessonId + '"]');
      if (dot) { dot.classList.add('done'); dot.innerHTML = '<i class="bi bi-check-lg"></i>'; }
    }
    const c = d.course;
    document.getElementById('courseCount').textContent = c.done + '/' + c.total + ' required';
    document.getElementById('coursePct').textContent = c.pct;
    document.querySelector('#courseBar .progress-bar').style.width = c.pct + '%';
    if (!wasCourseComplete && c.complete) {
      msg.textContent = '🎉 All required videos complete. The Final Exam is now unlocked!';
      setTimeout(() => location.reload(), 1800);
    }
    wasCourseComplete = c.complete;
  }

  function draw() {
    if (!strip) return;
    const d = duration || (m && m.mediaDuration());
    if (!d || !isFinite(d)) return;
    strip.innerHTML = '';
    serverRanges.concat(pending).forEach(([s, e]) => {
      const i = document.createElement('i');
      i.style.left = (s / d * 100) + '%';
      i.style.width = Math.max(0.3, (e - s) / d * 100) + '%';
      strip.appendChild(i);
    });
  }
  function fmt(s) { s = Math.floor(s); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); }

  // used by lesson notes: read current time / jump to a timestamp
  window.CS_PLAYER = { time: () => (m ? m.time() : 0), seek: (t) => { if (m && m.seek) m.seek(t); } };

  document.addEventListener('visibilitychange', () => { if (document.hidden) { cut(); flush(true); } });
  window.addEventListener('pagehide', () => { cut(); flush(true); });
  setInterval(() => { cut(); flush(); }, 5000);
  draw();

  // ---------- adapter 1: HTML5 <video> (uploaded file / direct URL)
  const video = document.getElementById('player');
  if (video) {
    m = { time: () => video.currentTime, isPaused: () => video.paused, mediaDuration: () => video.duration, seek: (t) => { video.currentTime = t; video.play(); } };
    video.addEventListener('loadedmetadata', () => {
      if (!duration && isFinite(video.duration)) duration = video.duration;
      if (cfg.resumeAt > 1 && cfg.resumeAt < (duration || video.duration) - 2) { video.currentTime = cfg.resumeAt; resumeNote(cfg.resumeAt); }
      draw();
    });
    video.addEventListener('ratechange', () => { if (video.playbackRate > cfg.maxRate) video.playbackRate = cfg.maxRate; });
    video.addEventListener('timeupdate', () => {
      if (video.paused || video.seeking) { closeRange(); lastT = video.currentTime; return; }
      extend(video.currentTime, 1.5 * (video.playbackRate || 1) + 0.5);
    });
    video.addEventListener('seeking', () => { closeRange(); lastT = null; });
    video.addEventListener('seeked', () => { lastT = video.currentTime; });
    video.addEventListener('play', () => { lastT = video.currentTime; });
    video.addEventListener('pause', () => { closeRange(); flush(); });
    video.addEventListener('ended', () => onEnded(video.currentTime));
    return;
  }

  // ---------- adapter 2: YouTube embed (polled every 250 ms)
  const host = document.getElementById('ytplayer');
  if (!host || !cfg.youtube) return;
  let yt = null, lastPoll = 0, lastState = -1, endedHandled = false;
  window.onYouTubeIframeAPIReady = function () {
    yt = new YT.Player('ytplayer', {
      videoId: cfg.youtube, width: '100%', height: '100%',
      playerVars: { rel: 0, modestbranding: 1, playsinline: 1, origin: location.origin },
      events: {
        onReady: () => {
          m = { time: () => yt.getCurrentTime() || 0, isPaused: () => yt.getPlayerState() !== 1, mediaDuration: () => yt.getDuration() || 0, seek: (t) => { yt.seekTo(t, true); yt.playVideo(); } };
          if (!duration) duration = yt.getDuration();
          if (cfg.resumeAt > 1 && cfg.resumeAt < duration - 2) { yt.seekTo(cfg.resumeAt, true); yt.pauseVideo(); resumeNote(cfg.resumeAt); }
          draw();
          setInterval(poll, 250);
        },
        onPlaybackRateChange: () => { if (yt.getPlaybackRate() > cfg.maxRate) yt.setPlaybackRate(cfg.maxRate); },
      }
    });
  };
  function poll() {
    const now = performance.now();
    const realStep = lastPoll ? (now - lastPoll) / 1000 : 0.25;
    lastPoll = now;
    const st = yt.getPlayerState(), t = yt.getCurrentTime() || 0;
    if (st === 1) {            // playing: credit only advances consistent with real time elapsed
      endedHandled = false;
      extend(t, realStep * (yt.getPlaybackRate() || 1) + 0.6);
    } else {
      if (lastState === 1) { closeRange(); flush(); }
      if (st === 0 && !endedHandled) { endedHandled = true; onEnded(yt.getDuration()); }
      lastT = null;            // paused/buffering/seeking breaks the continuous segment
    }
    lastState = st;
  }
  const s = document.createElement('script');
  s.src = 'https://www.youtube.com/iframe_api';
  document.head.appendChild(s);
})();
