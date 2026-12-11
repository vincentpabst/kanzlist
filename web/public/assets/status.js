/*!
 * Kanzlist – Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 * Fortschrittsanzeige während der Verarbeitung.
 */
(() => {
  'use strict';
  const box = document.getElementById('status');
  if (!box) return;
  const bar = document.getElementById('bar');
  const msg = document.getElementById('msg');
  const pct = document.getElementById('pct');
  const hint = document.getElementById('hint');
  bar.style.width = (+bar.dataset.progress || 0) + '%';

  (function poll() {
    fetch(box.dataset.url, { headers: { Accept: 'application/json' } })
      .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(m => {
        if (m.status === 'done' || m.status === 'error') { location.reload(); return; }
        bar.style.width = (m.progress || 0) + '%';
        msg.textContent = m.message || '';
        pct.textContent = Math.round(m.progress || 0) + ' %';
        if (m.status === 'processing') hint.textContent = '';
        setTimeout(poll, 1500);
      })
      .catch(() => setTimeout(poll, 3000));
  })();
})();
