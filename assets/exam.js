(function () {
  const cfg = window.EXAM_CFG;
  const form = document.getElementById('examForm');
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const timerEl = document.getElementById('timer');
  const saveState = document.getElementById('saveState');
  const deadline = Date.now() + cfg.remaining * 1000; // server-provided remaining time
  let submitting = false;
  let queue = Promise.resolve();
  let failed = new Map();

  function countAnswered() {
    const n = new Set([...form.querySelectorAll('input[data-aq]:checked')].map(i => i.dataset.aq)).size;
    document.getElementById('answeredCount').textContent = n;
    return n;
  }
  countAnswered();

  // sends the full current selection for one question (one id for single-choice, several for multi-select)
  function selection(aq) { return [...form.querySelectorAll('input[data-aq="' + aq + '"]:checked')].map(i => +i.value); }
  function save(aq) {
    saveState.textContent = 'Saving…';
    queue = queue.then(async () => {
      try {
        const r = await fetch(cfg.saveUrl, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
          body: JSON.stringify({ csrf, attempt: cfg.attempt, aq: +aq, options: selection(aq) }) });
        const d = await r.json();
        if (!r.ok) throw new Error(d.error || 'Save failed');
        failed.delete(aq);
        saveState.textContent = 'All answers saved';
        if (d.closed) location.href = d.redirect;
      } catch (e) {
        failed.set(aq, true);
        saveState.innerHTML = '<span class="text-danger">⚠ Not saved. Check your connection; retrying…</span>';
      }
    });
  }
  setInterval(() => { failed.forEach((_, aq) => save(aq)); }, 8000);

  form.addEventListener('change', e => {
    const i = e.target;
    if (!i.dataset.aq) return;
    document.querySelector('[data-nav="' + i.dataset.aq + '"]').classList.toggle('answered', selection(i.dataset.aq).length > 0);
    countAnswered();
    save(i.dataset.aq);
  });

  form.addEventListener('submit', e => {
    if (submitting) return;
    const left = cfg.total - countAnswered();
    if (left > 0 && !confirm(left + ' question(s) unanswered. Submit anyway?')) { e.preventDefault(); return; }
    e.preventDefault();
    submitting = true;
    document.getElementById('submitBtn').disabled = true;
    queue.then(() => form.submit());
  });

  function tick() {
    const s = Math.max(0, Math.round((deadline - Date.now()) / 1000));
    timerEl.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
    timerEl.classList.toggle('low', s < 60);
    if (s <= 0 && !submitting) {
      submitting = true;
      saveState.textContent = 'Time is up — submitting…';
      queue.then(() => form.submit());
    }
  }
  tick();
  setInterval(tick, 1000);
})();
