/*!
 * Kanzlist – Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 * Upload mit Fortschrittsanzeige und Drag & Drop.
 */
(() => {
  'use strict';
  const form = document.getElementById('upload');
  if (!form) return;
  const file = document.getElementById('file');
  const drop = document.getElementById('drop');
  const dropText = document.getElementById('drop-text');
  const bar = document.getElementById('up-progress');
  const txt = document.getElementById('up-text');
  const btn = document.getElementById('submit');

  const showName = () => {
    if (file.files[0]) { dropText.textContent = file.files[0].name; drop.classList.add('has-file'); }
  };
  file.addEventListener('change', showName);
  ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
  ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', e => { if (e.dataTransfer.files.length) { file.files = e.dataTransfer.files; showName(); } });

  form.addEventListener('submit', e => {
    e.preventDefault();
    if (!file.files.length) { txt.textContent = 'Bitte eine Datei auswählen.'; return; }
    const xhr = new XMLHttpRequest();
    xhr.open('POST', form.action);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.onprogress = ev => {
      if (ev.lengthComputable) {
        const p = Math.round(ev.loaded / ev.total * 100);
        bar.firstElementChild.style.width = p + '%';
        txt.textContent = p < 100 ? `Lade hoch … ${p} %` : 'Wird gespeichert …';
      }
    };
    xhr.onload = () => {
      let res = {};
      try { res = JSON.parse(xhr.responseText); } catch (_) { /* keine JSON-Antwort */ }
      if (xhr.status === 200 && res.url) { location.href = res.url; return; }
      if (xhr.status === 401 || xhr.responseURL.includes('/login')) { location.reload(); return; }
      txt.textContent = res.error || `Upload fehlgeschlagen (HTTP ${xhr.status})`;
      btn.disabled = false;
    };
    xhr.onerror = () => { txt.textContent = 'Netzwerkfehler'; btn.disabled = false; };
    btn.disabled = true;
    bar.classList.remove('d-none');
    xhr.send(new FormData(form));
  });
})();
