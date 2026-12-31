/* Gestock | Comportements de l'interface PHP. */
(() => {
  'use strict';

  function initialize() {
    const sidebar = document.getElementById('sidebar');
    const scrim = document.querySelector('.scrim');
    const toggle = document.querySelector('[data-menu]');
    const mobile = window.matchMedia('(max-width: 850px)');
    let open = false;

    function menu(next, restoreFocus = true) {
      if (!sidebar || !toggle) return;
      open = Boolean(next) && mobile.matches;
      sidebar.classList.toggle('open', open);
      scrim?.classList.toggle('show', open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-controls', sidebar.id);
      sidebar.inert = mobile.matches && !open;
      if (open) sidebar.querySelector('a[href], button')?.focus();
      else if (restoreFocus && mobile.matches) toggle.focus();
    }

    menu(false, false);
    mobile.addEventListener('change', () => menu(false, false));
    document.addEventListener('click', event => {
      if (event.target.closest('[data-menu]')) menu(!open);
      if (event.target.closest('[data-close-menu]')) menu(false);
      if (event.target.closest('[data-print]')) window.print();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && open) menu(false);
      if (event.key !== 'Tab' || !open || !sidebar) return;
      const focusable = [...sidebar.querySelectorAll('a[href], button:not(:disabled)')];
      const first = focusable[0], last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault(); last?.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault(); first?.focus();
      }
    });
    document.addEventListener('submit', event => {
      const message = event.target.dataset.confirm;
      if (message && !window.confirm(message)) event.preventDefault();
    });

    window.GestockCharts?.mount();

    // Le serveur reste seul responsable de l'expiration et des permissions.
    const target = document.body.dataset.sessionCheck;
    const seconds = Number(document.body.dataset.sessionDuration);
    if (!target || !Number.isFinite(seconds) || seconds <= 0) return;
    const url = new URL(target, location.href);
    if (url.origin !== location.origin) return;
    const deadline = Date.now() + seconds * 1000;
    const recheck = () => {
      if (Date.now() >= deadline) location.replace(url.href);
    };
    window.setTimeout(recheck, seconds * 1000);
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) recheck();
    });
    window.addEventListener('pageshow', recheck);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  } else {
    initialize();
  }
})();
