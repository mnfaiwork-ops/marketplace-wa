(() => {
  const root = document.querySelector('.gd');
  if (!root) return;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  root.querySelectorAll('.gd-panel').forEach(panel => {
    const scroller = panel.querySelector('.gd-scroll');
    const scenes = [...scroller.querySelectorAll('.scene')];
    const dots = [...panel.querySelectorAll('.gd-dots i')];
    const status = panel.querySelector('[data-status]');
    const next = panel.querySelector('[data-next]');
    const total = +panel.dataset.steps;
    const unit = panel.dataset.unit || 'Langkah';
    const lastLabel = panel.dataset.last || 'Lihat tips';

    const index = () => Math.round(scroller.scrollTop / scroller.clientHeight);
    const paint = () => {
      const i = Math.min(index(), scenes.length - 1);
      dots.forEach((d, n) => d.classList.toggle('on', n === i));
      panel.classList.toggle('done', scenes[i].classList.contains('know'));
      status.textContent = `${unit} ${Math.min(i + 1, total)} dari ${total}`;
      next.textContent = i === total - 1 && scenes.length > total ? lastLabel : (i >= scenes.length - 1 ? 'Selesai' : 'Lanjut');
    };
    scroller.addEventListener('scroll', () => requestAnimationFrame(paint), { passive: true });
    next.addEventListener('click', () => {
      const i = index();
      const top = i >= scenes.length - 1 ? 0 : (i + 1) * scroller.clientHeight;
      scroller.scrollTo({ top, behavior: reduce ? 'auto' : 'smooth' });
    });
    panel.paint = paint;
    paint();
  });

  // site.js swaps the visible panel. This keeps the sky in step and starts each time of day from step one.
  root.querySelectorAll('.gd-tabs [data-tab]').forEach(b => b.addEventListener('click', () => {
    root.dataset.time = b.dataset.tab;
    const panel = root.querySelector(`.gd-panel[data-time="${b.dataset.tab}"]`);
    panel.querySelector('.gd-scroll').scrollTop = 0;
    panel.paint();
  }));
})();
