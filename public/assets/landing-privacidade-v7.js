/* Privacidade da landing · popup acessível com alternativa sem JavaScript. */
(() => {
  'use strict';
  function init() {
    const dialog = document.querySelector('.lp-privacy-dialog');
    const details = document.getElementById('privacidade');
    function open() {
      if (dialog && typeof dialog.showModal === 'function') {
        if (!dialog.open) dialog.showModal();
        document.body.classList.add('lp-privacy-open');
      } else if (details) {
        details.open = true; details.scrollIntoView({block: 'center'});
      }
    }
    document.querySelectorAll('a[href="#privacidade"]').forEach(link => {
      link.addEventListener('click', event => { event.preventDefault(); open(); });
    });
    if (dialog && typeof dialog.showModal === 'function') {
      dialog.querySelector('.lp-privacy-close').addEventListener('click', () => dialog.close());
      dialog.addEventListener('close', () => document.body.classList.remove('lp-privacy-open'));
      dialog.addEventListener('click', event => {
        const box = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom)) dialog.close();
      });
    }
    const fromHash = () => { if (location.hash === '#privacidade') open(); };
    window.addEventListener('hashchange', fromHash); fromHash();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
  else init();
})();
