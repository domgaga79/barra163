/* Hostel Barra 163 · digitação e efeitos visuais, sem interferir na reserva */
(() => {
  'use strict';
  const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
  const controllers = [];
  const counterFrames = new Map();

  function makeTypewriter(title) {
    let phrases;
    try { phrases = JSON.parse(title.dataset.phrases); } catch (_) { return; }
    if (!Array.isArray(phrases) || phrases.length !== 3 || !phrases.every(p => Array.isArray(p) && p.length === 3 && p.every(s => typeof s === 'string' && s.length <= 80))) return;
    const lines = [...title.querySelectorAll('.lp-type-visual .lp-type-line')];
    if (lines.length !== 3) return;
    const letters = phrases.map(p => p.map(s => Array.from(s)));
    let timer = 0, index = 0, line = 0, count = 0, phase = 'typing', visible = false, enabled = false;
    const canRun = () => enabled && visible && !document.hidden;
    const stop = () => { window.clearTimeout(timer); timer = 0; };
    const cursor = active => lines.forEach((node, i) => node.classList.toggle('lp-typing', i === active));
    const schedule = delay => { stop(); if (canRun()) timer = window.setTimeout(tick, delay); };
    const showFirst = () => { lines.forEach((node, i) => { node.textContent = phrases[0][i]; }); cursor(-1); title.dataset.typingPhase = 'static'; title.dataset.phraseIndex = '0'; };

    function tick() {
      timer = 0;
      if (!canRun()) return;
      title.dataset.phraseIndex = String(index);
      title.dataset.typingPhase = phase;
      if (phase === 'typing') {
        cursor(line);
        count += 1;
        lines[line].textContent = letters[index][line].slice(0, count).join('');
        if (count < letters[index][line].length) schedule(65);
        else if (line < 2) { line += 1; count = 0; schedule(180); }
        else { phase = 'hold'; title.dataset.typingPhase = 'hold'; cursor(-1); schedule(1900); }
      } else if (phase === 'hold') {
        phase = 'erase'; line = 2; count = letters[index][line].length; schedule(35);
      } else if (phase === 'erase') {
        cursor(line);
        count -= 1;
        lines[line].textContent = letters[index][line].slice(0, Math.max(0, count)).join('');
        if (count > 0) schedule(25);
        else if (line > 0) { line -= 1; count = letters[index][line].length; schedule(65); }
        else { phase = 'gap'; cursor(-1); schedule(260); }
      } else {
        index = (index + 1) % phrases.length;
        phase = 'typing'; line = 0; count = 0;
        lines.forEach(node => { node.textContent = ''; });
        schedule(65);
      }
    }

    const controller = {
      enable(value) {
        stop(); enabled = value;
        if (!value) showFirst();
        else {
          index = 0; line = 0; count = 0; phase = 'typing';
          lines.forEach(node => { node.textContent = ''; });
          title.dataset.typingPhase = 'typing'; title.dataset.phraseIndex = '0';
          schedule(450);
        }
      },
      visibility(value) { visible = value; if (canRun()) schedule(120); else { stop(); cursor(-1); } },
      documentVisibility() { if (canRun()) schedule(120); else { stop(); cursor(-1); } }
    };
    controllers.push(controller);
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(entries => controller.visibility(entries[0].isIntersecting), {threshold: .1}).observe(title);
    } else { visible = true; }
    controller.enable(!preference.matches);
  }

  function countUp(node) {
    const target = Number(node.dataset.count);
    if (!Number.isFinite(target) || node.dataset.countDone === 'true') return;
    node.dataset.countDone = 'true';
    if (preference.matches) { node.textContent = String(target); return; }
    const started = performance.now();
    const frame = now => {
      const progress = Math.min(1, (now - started) / 700);
      node.textContent = String(Math.round(target * (1 - Math.pow(1 - progress, 3))));
      if (progress < 1) counterFrames.set(node, requestAnimationFrame(frame));
      else counterFrames.delete(node);
    };
    counterFrames.set(node, requestAnimationFrame(frame));
  }

  function init() {
    document.querySelectorAll('.lp-type-title').forEach(makeTypewriter);
    document.querySelectorAll('.lp-header,.lp-hero-copy,.lp-hero-photo').forEach(node => node.classList.add('lp-enter'));
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('lp-in-view');
          if (entry.target.hasAttribute('data-count')) countUp(entry.target);
          observer.unobserve(entry.target);
        });
      }, {threshold: .12});
      document.querySelectorAll('.lp-values article,.lp-beach-card').forEach((node, i) => {
        node.classList.add('lp-stagger-item'); node.style.transitionDelay = `${(i % 3) * 85}ms`; observer.observe(node);
      });
      document.querySelectorAll('.lp-route-art,[data-count]').forEach(node => observer.observe(node));
    }
    const progress = document.createElement('div');
    progress.className = 'lp-scroll-progress'; progress.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progress);
    let frame = 0;
    const updateProgress = () => {
      frame = 0;
      const total = document.documentElement.scrollHeight - innerHeight;
      const ratio = total > 0 ? Math.max(0, Math.min(1, scrollY / total)) : 0;
      progress.style.transform = `scaleX(${ratio})`;
    };
    const requestProgress = () => { if (!frame) frame = requestAnimationFrame(updateProgress); };
    window.addEventListener('scroll', requestProgress, {passive: true});
    window.addEventListener('resize', requestProgress, {passive: true});
    updateProgress();
    const motion = () => {
      document.body.classList.toggle('lp-effects', !preference.matches);
      controllers.forEach(controller => controller.enable(!preference.matches));
      if (preference.matches) {
        counterFrames.forEach((id, node) => { cancelAnimationFrame(id); node.textContent = node.dataset.count; });
        counterFrames.clear();
      }
    };
    motion();
    if (typeof preference.addEventListener === 'function') preference.addEventListener('change', motion);
    else if (typeof preference.addListener === 'function') preference.addListener(motion);
    document.addEventListener('visibilitychange', () => controllers.forEach(controller => controller.documentVisibility()));
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
  else init();
})();
