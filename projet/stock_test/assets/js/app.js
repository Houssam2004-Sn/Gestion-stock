/* Gestock | Comportements de l'interface PHP. */
(() => {
  'use strict';

  function initialize() {
    document.addEventListener('click', event => {
      const el = event.target.closest('button');
      if (!el) return;
      if (el.hasAttribute('data-help')) document.getElementById('help-dialog')?.showModal();
      if (el.hasAttribute('data-dismiss')) el.closest('dialog')?.close();
      if (el.dataset.password) {
        const input = document.getElementById(el.dataset.password);
        if (!input) return;
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        el.setAttribute('aria-pressed', String(visible));
        el.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        el.querySelector('i')?.classList.toggle('bi-eye-slash', visible);
        el.querySelector('i')?.classList.toggle('bi-eye', !visible);
      }
      if (el.dataset.remove) {
        const dialog = document.getElementById('remove-dialog');
        if (!dialog) return;
        const form = dialog.querySelector('form');
        form.elements.namedItem('type').value = el.dataset.remove;
        form.elements.namedItem('id').value = el.dataset.id;
        form.elements.namedItem('version').value = el.dataset.version;
        document.getElementById('remove-description').textContent = el.dataset.remove === 'article'
          ? `Supprimer « ${el.dataset.label} » et toutes ses sorties ? Cette action est irréversible. Le journal sera conservé.`
          : `Supprimer la sortie ${el.dataset.label} ? Sa quantité sera remise en stock et son bon ne sera plus disponible.`;
        dialog.showModal();
        dialog.querySelector('[data-dismiss]').focus();
      }
    });
    document.querySelector('[data-out-quantity]')?.addEventListener('input', event => {
      const out = document.querySelector('[data-projected]');
      if (out) out.textContent = (Number(out.dataset.available) - Number(event.target.value || 0)).toLocaleString('fr-FR') + ' unités';
    });
    const deadline = Number(document.body.dataset.deadline || 0) * 1000;
    if (deadline && document.body.dataset.checkUrl) {
      const check = () => { if (Date.now() >= deadline) location.replace(document.body.dataset.checkUrl); };
      setTimeout(check, Math.max(100, deadline - Date.now()));
      document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
      window.addEventListener('pageshow', check);
    }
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

  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  } else {
    initialize();
  }
})();