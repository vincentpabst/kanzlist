/*!
 * Kanzlist – Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 * Allgemeine Helfer für alle Seiten (keine externen Abhängigkeiten).
 */
(() => {
  'use strict';

  // Formulare mit Sicherheitsabfrage: <form data-confirm="Wirklich?">
  document.addEventListener('submit', e => {
    const msg = e.target.dataset?.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
  });

  document.addEventListener('DOMContentLoaded', () => {
    // Liste neu laden, solange Jobs laufen
    const auto = document.querySelector('[data-autoreload]');
    if (auto) setTimeout(() => location.reload(), +auto.dataset.autoreload || 4000);
  });
})();
