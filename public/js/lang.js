/**
 * Language system for Desa Punggul
 * Villager-facing pages only. Admin pages always Indonesian.
 *
 * Uses the same localStorage key ('lang') and data-en/data-id attribute
 * convention already used by home.blade.php/login.blade.php/register.blade.php
 * before this file existed, so any language already chosen keeps working
 * rather than silently resetting. Pages that had no i18n coverage at all
 * (chat, ticket create/confirmation) use the newer data-lang-key attribute
 * instead, resolved against the translations table below.
 */

const LANG_KEY = 'lang';
const DEFAULT_LANG = 'id';
// Default Indonesian since target is Indonesian village

const translations = {
  // Chat page
  'chat-suggest-label': { en: 'Ask about:', id: 'Tanya tentang:' },
  'chat-input-ph':  { en: 'Ask Sari anything...', id: 'Tanya Sari sesuatu...' },
  'chat-send':      { en: 'Send', id: 'Kirim' },
  'chat-back':      { en: 'Home', id: 'Beranda' },
  'chat-new':       { en: 'New', id: 'Baru' },

  // Ticket pages
  'ticket-title':   { en: 'Submit a Support Ticket', id: 'Hantar Aduan' },
  'ticket-name':    { en: 'Your Name', id: 'Nama' },
  'ticket-phone':   { en: 'Phone Number', id: 'Nombor Telefon' },
  'ticket-email':   { en: 'Email', id: 'Emel' },
  'ticket-subject': { en: 'Subject', id: 'Perkara Aduan' },
  'ticket-desc':    { en: 'Description', id: 'Butiran Aduan' },
  'ticket-btn':     { en: 'Submit Ticket', id: 'Hantar Aduan' },
  'ticket-back':    { en: 'Back to Chat', id: 'Kembali ke perbualan' },
  'confirm-title':  { en: 'Ticket Submitted', id: 'Aduan Anda Telah Diterima' },
  'confirm-back':   { en: 'Back to Chat', id: 'Kembali ke Sari' },
};

function getCurrentLang() {
  return localStorage.getItem(LANG_KEY) || DEFAULT_LANG;
}

function setLang(lang) {
  localStorage.setItem(LANG_KEY, lang);
  applyLang(lang);
  updateToggleUI(lang);
}

function applyLang(lang) {
  // Method 1: data-en / data-id attributes (existing system — home,
  // login, register already use this and need no other change)
  document.querySelectorAll('[data-en], [data-id]').forEach(el => {
    const text = el.getAttribute('data-' + lang);
    if (text) el.textContent = text;
  });

  // Method 2: data-lang-key (pages with no prior i18n coverage)
  document.querySelectorAll('[data-lang-key]').forEach(el => {
    const key = el.getAttribute('data-lang-key');
    const attr = el.getAttribute('data-lang-attr') || 'textContent';
    if (translations[key] && translations[key][lang]) {
      if (attr === 'placeholder') {
        el.placeholder = translations[key][lang];
      } else if (attr === 'value') {
        el.value = translations[key][lang];
      } else {
        el.textContent = translations[key][lang];
      }
    }
  });

  document.documentElement.lang = lang;
}

function updateToggleUI(lang) {
  document.querySelectorAll('[data-lang-toggle]').forEach(btn => {
    const btnLang = btn.getAttribute('data-lang-toggle');
    btn.classList.toggle('active', btnLang === lang);
  });
}

function initLang() {
  const lang = getCurrentLang();
  applyLang(lang);
  updateToggleUI(lang);

  document.querySelectorAll('[data-lang-toggle]').forEach(btn => {
    btn.addEventListener('click', () => {
      setLang(btn.getAttribute('data-lang-toggle'));
    });
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initLang);
} else {
  initLang();
}
