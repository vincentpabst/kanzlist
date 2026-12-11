/*!
 * Kanzlist – Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 * Transkript-Editor (keine externen Abhängigkeiten).
 */
(() => {
  'use strict';

  const app = document.getElementById('app');
  if (!app) return;
  const SAVE_URL = app.dataset.saveUrl;
  const CSRF = app.dataset.csrf;
  const T = JSON.parse(document.getElementById('data').textContent);
  T.speakers = T.speakers || {};
  T.segments = T.segments || [];
  T.protocol = T.protocol || {};

  const COLORS = ['#2563eb', '#db2777', '#059669', '#d97706', '#7c3aed', '#0891b2', '#dc2626', '#65a30d', '#9333ea', '#475569'];
  const audio = document.getElementById('audio');
  const segBox = document.getElementById('segments');
  const spkBox = document.getElementById('speakers');
  const saveState = document.getElementById('save-state');

  let activeIdx = -1;     // Absatz mit Fokus (für Tastenkürzel)
  let playingIdx = -1;    // Absatz, der gerade abgespielt wird

  const $ = (tag, attrs = {}, ...kids) => {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'class') el.className = v;
      else if (k === 'style') el.style.cssText = v; // CSSOM statt Attribut -> CSP-konform
      else if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (v !== false && v != null) el.setAttribute(k, v === true ? '' : v);
    }
    kids.flat().forEach(c => el.append(c instanceof Node ? c : document.createTextNode(c)));
    return el;
  };
  const ICONS = {
    merge: '<path d="M12 10l0 10"/><path d="M12 10l4 4"/><path d="M12 10l-4 4"/><path d="M4 4l16 0"/>',
    split: '<path d="M3 7a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/><path d="M3 17a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/><path d="M8.6 8.6l10.4 10.4"/><path d="M8.6 15.4l10.4 -10.4"/>',
    trash: '<path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/>',
    x: '<path d="M18 6l-12 12"/><path d="M6 6l12 12"/>',
  };
  // Tabler Icons (MIT) als SVG, ohne innerHTML aus Nutzerdaten
  const icon = name => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'icon m-0');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    for (const a of ['fill:none', 'stroke:currentColor', 'stroke-width:2', 'stroke-linecap:round', 'stroke-linejoin:round']) {
      const [k, v] = a.split(':'); svg.setAttribute(k, v);
    }
    const tpl = document.createElementNS('http://www.w3.org/2000/svg', 'g');
    tpl.innerHTML = ICONS[name]; // statische Konstante oben
    svg.append(...tpl.childNodes);
    return svg;
  };
  const speakerKeys = () => Object.keys(T.speakers);
  const color = key => COLORS[Math.max(0, speakerKeys().indexOf(key)) % COLORS.length];
  const fmt = s => {
    s = Math.max(0, s || 0);
    const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), sec = Math.floor(s % 60);
    return (h ? String(h).padStart(2, '0') + ':' : '') + String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
  };
  const newId = () => 's' + Math.random().toString(36).slice(2, 9);

  // ------------------------------------------------------------ Speichern
  let saveTimer = null, saving = null, dirty = false;
  function changed() {
    dirty = true;
    saveState.textContent = 'Ungespeichert …';
    saveState.className = 'save text-secondary';
    clearTimeout(saveTimer);
    saveTimer = setTimeout(save, 700);
  }
  async function save() {
    clearTimeout(saveTimer);
    if (!dirty) return saving;
    dirty = false;
    saveState.textContent = 'Speichert …';
    saving = fetch(SAVE_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify(T),
    }).then(r => {
      if (r.redirected || r.status === 401) { saveState.textContent = 'Sitzung abgelaufen – bitte neu anmelden'; saveState.className = 'save text-danger'; dirty = true; return; }
      if (!r.ok) throw new Error(r.status);
      saveState.textContent = 'Gespeichert ✓';
      saveState.className = 'save text-success';
    }).catch(() => {
      dirty = true;
      saveState.textContent = 'Fehler beim Speichern – erneuter Versuch …';
      saveState.className = 'save text-danger';
      saveTimer = setTimeout(save, 3000);
    });
    return saving;
  }
  window.addEventListener('beforeunload', e => { if (dirty) { save(); e.preventDefault(); e.returnValue = ''; } });

  // ------------------------------------------------------------ Protokoll-Felder
  const bind = (id, key) => {
    const el = document.getElementById(id);
    el.value = T.protocol[key] || '';
    el.addEventListener('input', () => { T.protocol[key] = el.value; changed(); });
  };
  bind('p-title', 'title');
  bind('p-date', 'date');
  bind('p-location', 'location');
  bind('p-notes', 'notes');

  // ------------------------------------------------------------ Sprecher
  function renderSpeakers() {
    spkBox.innerHTML = '';
    const counts = {};
    T.segments.forEach(s => counts[s.speaker] = (counts[s.speaker] || 0) + 1);
    speakerKeys().forEach((key, i) => {
      const input = $('input', {
        type: 'text', class: 'form-control form-control-sm', value: T.speakers[key], 'aria-label': 'Name von Sprecher ' + (i + 1),
        oninput: e => { T.speakers[key] = e.target.value; refreshSpeakerLabels(); changed(); },
      });
      const merge = $('select', {
        class: 'form-select form-select-sm',
        title: 'Alle Absätze dieses Sprechers einem anderen zuordnen',
        onchange: e => {
          const target = e.target.value;
          if (!target) return;
          if (!confirm(`Alle Absätze von „${T.speakers[key]}“ an „${T.speakers[target]}“ übergeben und „${T.speakers[key]}“ entfernen?`)) { e.target.value = ''; return; }
          T.segments.forEach(s => { if (s.speaker === key) s.speaker = target; });
          delete T.speakers[key];
          renderAll(); changed();
        },
      }, $('option', { value: '' }, '↪ an …'),
        speakerKeys().filter(k => k !== key).map(k => $('option', { value: k }, T.speakers[k])));
      const del = !counts[key] && speakerKeys().length > 1
        ? $('button', { type: 'button', class: 'btn btn-sm btn-icon btn-ghost-danger', title: 'Entfernen', 'aria-label': 'Sprecher entfernen', onclick: () => { delete T.speakers[key]; renderAll(); changed(); } }, icon('x'))
        : $('span');
      spkBox.append($('div', { class: 'speaker' },
        $('span', { class: 'swatch', style: `background:${color(key)}` }, String(i + 1)),
        input,
        $('span', { class: 'badge bg-secondary-lt count', title: 'Absätze' }, String(counts[key] || 0)),
        merge, del));
    });
  }
  document.getElementById('add-speaker').addEventListener('click', () => {
    let n = speakerKeys().length;
    let key;
    do { key = 'SPEAKER_X' + (n++); } while (T.speakers[key]);
    T.speakers[key] = 'Sprecher ' + (speakerKeys().length + 1);
    renderAll(); changed();
    spkBox.querySelector('.speaker:last-child input').select();
  });

  function refreshSpeakerLabels() {
    segBox.querySelectorAll('select.spk').forEach(sel => {
      [...sel.options].forEach(o => { o.textContent = T.speakers[o.value] ?? o.value; });
    });
    spkBox.querySelectorAll('.speaker select option[value]').forEach(o => {
      if (o.value) o.textContent = T.speakers[o.value] ?? o.value;
    });
  }

  // ------------------------------------------------------------ Absätze
  function caretOffset(el) {
    const sel = window.getSelection();
    if (!sel.rangeCount || !el.contains(sel.anchorNode)) return null;
    const r = sel.getRangeAt(0).cloneRange();
    r.selectNodeContents(el);
    r.setEnd(sel.anchorNode, sel.anchorOffset);
    return r.toString().length;
  }

  function splitAt(i, offset) {
    const s = T.segments[i];
    const text = s.text;
    if (offset == null || offset <= 0 || offset >= text.length) return;
    const ratio = offset / text.length;
    const t = +(s.start + (s.end - s.start) * ratio).toFixed(2);
    const a = text.slice(0, offset).trim(), b = text.slice(offset).trim();
    if (!a || !b) return;
    T.segments.splice(i, 1,
      { ...s, text: a, end: t },
      { id: newId(), start: t, end: s.end, speaker: s.speaker, text: b });
    renderAll(); changed();
    focusSeg(i + 1, 0);
  }

  function mergeWithPrev(i) {
    if (i <= 0) return;
    const p = T.segments[i - 1], s = T.segments[i];
    const pos = p.text.length + 1;
    p.text = (p.text + ' ' + s.text).trim();
    p.end = s.end;
    T.segments.splice(i, 1);
    renderAll(); changed();
    focusSeg(i - 1, pos);
  }

  function removeSeg(i) {
    if (!confirm('Absatz löschen?')) return;
    T.segments.splice(i, 1);
    renderAll(); changed();
  }

  function setSpeaker(i, key) {
    T.segments[i].speaker = key;
    const row = segBox.children[i];
    row.style.setProperty('--c', color(key));
    row.querySelector('select.spk').value = key;
    renderSpeakers(); changed();
  }

  function focusSeg(i, offset) {
    const el = segBox.children[i]?.querySelector('.text');
    if (!el) return;
    el.focus();
    if (offset != null && el.firstChild) {
      const r = document.createRange();
      r.setStart(el.firstChild, Math.min(offset, el.firstChild.length));
      r.collapse(true);
      const sel = window.getSelection();
      sel.removeAllRanges(); sel.addRange(r);
    }
  }

  function seek(t, play = true) {
    audio.currentTime = Math.max(0, t - 0.15);
    if (play) audio.play();
  }

  function segRow(s, i) {
    const text = $('div', {
      class: 'text', contenteditable: 'true', spellcheck: 'true',
      oninput: e => { T.segments[i].text = e.target.innerText.replace(/\s*\n\s*/g, ' '); changed(); },
      onfocus: () => { activeIdx = i; segBox.querySelectorAll('.seg.active').forEach(x => x.classList.remove('active')); row.classList.add('active'); },
      onpaste: e => { e.preventDefault(); document.execCommand('insertText', false, (e.clipboardData.getData('text/plain') || '').replace(/\s+/g, ' ')); },
      onkeydown: e => {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); splitAt(i, caretOffset(e.target)); }
        else if (e.key === 'Enter') { e.preventDefault(); }
        else if (e.key === 'Backspace' && caretOffset(e.target) === 0 && window.getSelection().isCollapsed && i > 0) { e.preventDefault(); mergeWithPrev(i); }
      },
    });
    text.textContent = s.text;

    const sel = $('select', { class: 'form-select form-select-sm spk', 'aria-label': 'Sprecher', onchange: e => setSpeaker(i, e.target.value) },
      speakerKeys().map(k => $('option', { value: k, selected: k === s.speaker }, T.speakers[k])));

    const row = $('div', { class: 'seg', 'data-i': i, style: `--c:${color(s.speaker)}` },
      $('div', { class: 'meta' },
        $('button', { type: 'button', class: 'time', title: 'Ab hier abspielen', onclick: () => seek(s.start) }, fmt(s.start)),
        sel),
      text,
      $('div', { class: 'tools' },
        $('button', { type: 'button', class: 'btn btn-sm btn-icon btn-ghost-secondary', title: 'Mit vorherigem Absatz zusammenführen', disabled: i === 0, onclick: () => mergeWithPrev(i) }, icon('merge')),
        $('button', { type: 'button', class: 'btn btn-sm btn-icon btn-ghost-secondary', title: 'Am Cursor teilen (Strg+Enter)', onclick: () => splitAt(i, caretOffset(text) ?? Math.floor(s.text.length / 2)) }, icon('split')),
        $('button', { type: 'button', class: 'btn btn-sm btn-icon btn-ghost-danger', title: 'Absatz löschen', onclick: () => removeSeg(i) }, icon('trash'))));
    return row;
  }

  function renderSegments() {
    const frag = document.createDocumentFragment();
    T.segments.forEach((s, i) => frag.append(segRow(s, i)));
    segBox.replaceChildren(frag);
    playingIdx = -1;
    highlightFind();
  }

  function renderAll() { renderSpeakers(); renderSegments(); }

  // ------------------------------------------------------------ Wiedergabe-Highlight
  audio.addEventListener('timeupdate', () => {
    const t = audio.currentTime;
    let idx = -1;
    // Segmente sind zeitlich sortiert -> binäre Suche
    let lo = 0, hi = T.segments.length - 1;
    while (lo <= hi) {
      const mid = (lo + hi) >> 1;
      if (T.segments[mid].start <= t) { idx = mid; lo = mid + 1; } else hi = mid - 1;
    }
    if (idx === playingIdx) return;
    segBox.children[playingIdx]?.classList.remove('playing');
    playingIdx = idx;
    const row = segBox.children[idx];
    if (!row) return;
    row.classList.add('playing');
    if (document.getElementById('follow').checked && !audio.paused && !row.contains(document.activeElement)) {
      row.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
  });
  document.getElementById('rate').addEventListener('change', e => { audio.playbackRate = +e.target.value; });

  // ------------------------------------------------------------ Tastenkürzel
  document.addEventListener('keydown', e => {
    if (e.ctrlKey && e.code === 'Space') { e.preventDefault(); audio.paused ? audio.play() : audio.pause(); }
    else if (e.altKey && e.key === 'ArrowLeft') { e.preventDefault(); audio.currentTime = Math.max(0, audio.currentTime - 5); }
    else if (e.altKey && e.key === 'ArrowRight') { e.preventDefault(); audio.currentTime += 5; }
    else if (e.altKey && /^Digit[1-9]$/.test(e.code) && activeIdx >= 0) {
      const key = speakerKeys()[+e.code.slice(5) - 1];
      if (key) { e.preventDefault(); setSpeaker(activeIdx, key); }
    }
  });

  // ------------------------------------------------------------ Suchen & Ersetzen
  const find = document.getElementById('find');
  const repl = document.getElementById('replace');
  function highlightFind() {
    const q = find.value.trim().toLowerCase();
    let first = null, n = 0;
    [...segBox.children].forEach((row, i) => {
      const hit = q && T.segments[i].text.toLowerCase().includes(q);
      row.classList.toggle('hit', !!hit);
      if (hit) { n++; first = first || row; }
    });
    find.title = q ? `${n} Treffer` : '';
    return first;
  }
  find.addEventListener('input', () => highlightFind());
  find.addEventListener('keydown', e => { if (e.key === 'Enter') highlightFind()?.scrollIntoView({ block: 'center' }); });
  document.getElementById('replace-all').addEventListener('click', () => {
    const q = find.value;
    if (!q) return;
    const re = new RegExp(q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'gi');
    let n = 0;
    T.segments.forEach(s => { s.text = s.text.replace(re, () => { n++; return repl.value; }); });
    renderSegments(); changed();
    alert(`${n} Stelle(n) ersetzt.`);
  });

  // ------------------------------------------------------------ Export
  document.querySelectorAll('.exports a').forEach(a => {
    a.addEventListener('click', async e => {
      e.preventDefault();
      await save();
      const q = new URLSearchParams({
        merge: document.getElementById('x-merge').checked ? '1' : '0',
        timestamps: document.getElementById('x-ts').checked ? '1' : '0',
      });
      const url = a.getAttribute('href') + '?' + q;
      if (a.target === '_blank') window.open(url, '_blank', 'noopener'); else location.href = url;
    });
  });

  renderAll();
})();
