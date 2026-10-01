/**
 * Keeps the server-side session locale in step with lang.js.
 *
 * lang.js (unchanged) owns the UI: it stores the choice in localStorage
 * and swaps text client-side. This file only mirrors that choice to the
 * server (POST /language/{lang}, no page reload) so Laravel's locale —
 * <html lang>, the ticket's language column — matches what the villager
 * sees. Loaded with defer AFTER lang.js, so lang.js has already applied
 * the language by the time this runs.
 */
(function () {
  const meta = name => document.querySelector('meta[name="' + name + '"]')?.content;
  const serverLang = meta('app-locale');
  const csrf = meta('csrf-token');
  const SUPPORTED = ['en', 'id'];

  function readStored() {
    try { return localStorage.getItem('lang'); } catch (e) { return null; }
  }

  function syncToServer(lang) {
    if (!csrf || !SUPPORTED.includes(lang)) return;
    fetch('/language/' + lang, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      credentials: 'same-origin',
      keepalive: true, // survives navigating away right after a click
    }).catch(() => {});
  }

  // Toggle clicks: lang.js switches the page, we tell the server
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-lang-toggle]');
    if (btn) syncToServer(btn.getAttribute('data-lang-toggle'));
  });

  // Reconcile on load (e.g. session expired, or chosen on another device)
  const stored = readStored();
  if (stored && SUPPORTED.includes(stored)) {
    if (stored !== serverLang) syncToServer(stored);
  } else if (serverLang && serverLang !== 'id' && typeof setLang === 'function') {
    setLang(serverLang); // nothing stored in this browser — adopt session's
  }

  // Language applied — reveal the page (see anti-flash guard in layouts/head)
  document.documentElement.classList.remove('lang-pending');
})();
