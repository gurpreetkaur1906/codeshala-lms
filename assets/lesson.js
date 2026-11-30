// Timestamped lesson notes.
(function () {
  const cfg = window.NOTES_CFG;
  const form = document.getElementById('noteForm');
  if (!cfg || !form) return;
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const list = document.getElementById('noteList');
  const atEl = document.getElementById('noteAt');
  const fmt = s => { s = Math.floor(s); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60; return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(x).padStart(2, '0'); };
  const now = () => (window.CS_PLAYER ? window.CS_PLAYER.time() : 0);
  setInterval(() => { atEl.textContent = fmt(now()); }, 500);

  async function call(payload) {
    const r = await fetch(cfg.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(Object.assign({ csrf, lesson_id: cfg.lessonId }, payload)) });
    const d = await r.json();
    if (!r.ok) throw new Error(d.error || 'Could not save note');
    return d.notes;
  }
  function render(notes) {
    list.innerHTML = '';
    if (!notes.length) { list.innerHTML = '<div class="text-secondary small mb-2">No notes yet for this lesson.</div>'; return; }
    notes.forEach(n => {
      const div = document.createElement('div');
      div.className = 'note-item d-flex gap-2 align-items-start';
      const ts = document.createElement('button');
      ts.type = 'button'; ts.className = 'ts-link'; ts.textContent = fmt(n.at); ts.title = 'Jump to ' + fmt(n.at);
      ts.onclick = () => window.CS_PLAYER && window.CS_PLAYER.seek(n.at);
      const body = document.createElement('span'); body.className = 'flex-grow-1'; body.style.whiteSpace = 'pre-line'; body.textContent = n.body;
      const del = document.createElement('button');
      del.type = 'button'; del.className = 'btn btn-sm p-0 text-secondary'; del.innerHTML = '<i class="bi bi-x-lg"></i>'; del.setAttribute('aria-label', 'Delete note');
      del.onclick = async () => render(await call({ action: 'delete', id: n.id }));
      div.append(ts, body, del);
      list.appendChild(div);
    });
  }
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const inp = document.getElementById('noteBody');
    try { render(await call({ action: 'add', at: now(), body: inp.value })); inp.value = ''; }
    catch (err) { alert(err.message); }
  });
  call({ action: 'list' }).then(render).catch(() => {});
})();
