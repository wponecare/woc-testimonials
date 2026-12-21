(function () {
  'use strict';
  function initialize(root) {
    if (!root || root.dataset.wocetInit === '1') return;
    root.dataset.wocetInit = '1';
    const track = root.querySelector('.wocet-track');
    if (!track) return;
    const slides = Array.from(track.querySelectorAll('.wocet-item'));
    let interval = null, page = 0, total = 1, paused = false;
    const dots = root.querySelector('.wocet-dots');
    const prev = root.querySelector('.wocet-prev');
    const next = root.querySelector('.wocet-next');
    const carousel = root.classList.contains('wocet--carousel');
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function visibleCount() {
      if (!slides.length) return 1;
      const width = slides[0].getBoundingClientRect().width;
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      return width > 0 ? Math.max(1, Math.round((track.clientWidth + gap) / (width + gap))) : 1;
    }
    function pageCount() { return Math.max(1, Math.ceil(slides.length / visibleCount())); }
    function go(to) {
      page = Math.max(0, Math.min(total - 1, to));
      const idx = Math.min(page * visibleCount(), slides.length - 1);
      const card = slides[idx];
      if (card) track.scrollTo({ left: card.offsetLeft - slides[0].offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' });
      updateControls();
    }
    function updateControls() {
      if (prev) prev.disabled = page === 0;
      if (next) next.disabled = page >= total - 1;
      if (dots) Array.from(dots.children).forEach((el, i) => {
        el.setAttribute('aria-current', i === page ? 'true' : 'false');
        el.style.width = i === page ? 'calc(var(--woct-dot-size, 8px) * 3)' : 'var(--woct-dot-size, 8px)';
        el.style.background = i === page ? 'var(--woct-accent, #4f46e5)' : 'var(--woct-unfilled, #cbd5e1)';
        el.setAttribute('aria-label', 'Go to testimonial page ' + (i + 1));
      });
    }
    function rebuild() {
      if (!carousel) return;
      total = pageCount();
      page = Math.min(page, total - 1);
      if (dots) {
        dots.replaceChildren();
        for (let i = 0; i < total; i++) {
          const b = document.createElement('button');
          b.type = 'button'; b.className = 'wocet-dot';
          // Guard the first paint from large theme button defaults, even when
          // an optimizer delays the full stylesheet.
          b.style.cssText = 'display:inline-block;width:var(--woct-dot-size,8px);height:var(--woct-dot-size,8px);min-width:0!important;min-height:0!important;max-width:none;padding:0!important;margin:0;border:0!important;border-radius:999px!important;box-shadow:none!important;background:var(--woct-unfilled,#cbd5e1);flex:none;';
          b.addEventListener('click', () => { go(i); restart(); });
          dots.appendChild(b);
        }
      }
      go(page);
    }
    function stop() { if (interval) { window.clearInterval(interval); interval = null; } }
    function start() {
      if (!carousel || reduceMotion || root.dataset.autoplay !== '1' || total < 2 || paused) return;
      stop();
      interval = window.setInterval(() => {
        if (!document.hidden && !paused) go((page + 1) % total);
      }, Math.max(1500, Number(root.dataset.delay) || 5500));
    }
    function restart() { stop(); start(); }
    if (carousel) {
      if (prev) prev.addEventListener('click', () => { go(page - 1); restart(); });
      if (next) next.addEventListener('click', () => { go(page + 1); restart(); });
      track.addEventListener('keydown', e => {
        if (e.target !== track) return;
        if (e.key === 'ArrowLeft') { e.preventDefault(); go(page - 1); restart(); }
        if (e.key === 'ArrowRight') { e.preventDefault(); go(page + 1); restart(); }
      });
      let scrollTimer;
      track.addEventListener('scroll', () => {
        window.clearTimeout(scrollTimer);
        scrollTimer = window.setTimeout(() => {
          const width = slides[0]?.getBoundingClientRect().width || 1;
          const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
          page = Math.max(0, Math.min(total - 1, Math.round(track.scrollLeft / ((width + gap) * visibleCount()))));
          updateControls();
        }, 100);
      }, { passive: true });
      root.addEventListener('mouseenter', () => { paused = true; stop(); });
      root.addEventListener('mouseleave', () => { paused = false; start(); });
      root.addEventListener('focusin', () => { paused = true; stop(); });
      root.addEventListener('focusout', e => { if (!root.contains(e.relatedTarget)) { paused = false; start(); } });
      if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => { rebuild(); restart(); });
        observer.observe(track);
      } else window.addEventListener('resize', () => { rebuild(); restart(); });
      rebuild(); start();
    }
    root.querySelectorAll('.wocet-readmore').forEach(button => {
      const review = button.previousElementSibling;
      if (!review) return;
      const lineMode = review.classList.contains('wocet-line-clamp');
      if (lineMode) {
        const check = () => {
          if (!review.classList.contains('is-expanded')) button.hidden = review.scrollHeight <= review.clientHeight + 2;
        };
        requestAnimationFrame(check);
        if (typeof ResizeObserver !== 'undefined') new ResizeObserver(check).observe(review);
      }
      button.addEventListener('click', () => {
        const expanded = button.getAttribute('aria-expanded') === 'true';
        if (lineMode) review.classList.toggle('is-expanded', !expanded);
        else review.textContent = expanded ? review.dataset.short : review.dataset.full;
        button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        button.textContent = expanded ? button.dataset.more : button.dataset.less;
      });
    });
  }
  function boot(node) { (node || document).querySelectorAll('.wocet').forEach(initialize); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => boot(document));
  else boot(document);
})();
