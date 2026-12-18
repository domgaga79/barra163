(() => {
  'use strict';
  const fix = () => {
    const link = document.getElementById('public-requests-nav');
    if (!link) return;
    const svg='<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18m5 5 2 2 4-4"/></svg>';
    const direct = link.querySelector(':scope > svg');
    const holder = link.querySelector(':scope > [data-icon]');
    if (direct) { direct.outerHTML=svg; }
    else if (holder) { holder.dataset.icon='calendar'; holder.innerHTML=svg; }
  };
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fix,{once:true});else fix();
})();
