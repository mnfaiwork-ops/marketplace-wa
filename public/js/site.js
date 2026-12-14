(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  // Device-only memory of what was opened. Nothing here is sent to the server.
  const store = {
    get: () => { try { return JSON.parse(localStorage.getItem('seen')) || {}; } catch { return {}; } },
    set: v => { try { localStorage.setItem('seen', JSON.stringify(v)); } catch {} },
  };

  const back = $('[data-back]');
  if (back && document.referrer.startsWith(location.origin) && history.length > 1) {
    back.onclick = e => { e.preventDefault(); history.back(); };
  }

  const slides = $('.slides');
  if (slides) {
    const items = $$('.slide', slides);
    const count = $('[data-count]');
    const index = () => items.reduce((best, el, i) => Math.abs(el.offsetLeft - items[0].offsetLeft - slides.scrollLeft) < Math.abs(items[best].offsetLeft - items[0].offsetLeft - slides.scrollLeft) ? i : best, 0);
    const go = i => slides.scrollTo({ left: items[(i + items.length) % items.length].offsetLeft - items[0].offsetLeft });
    $('[data-prev]').onclick = () => go(index() - 1);
    $('[data-next]').onclick = () => go(index() + 1);
    slides.onscroll = () => { count.textContent = `${index() + 1} dari ${items.length}`; };
  }

  $$('[data-zoom]').forEach(b => b.onclick = () => {
    const d = $('#zoom');
    $('img', d).src = b.dataset.zoom;
    $('img', d).alt = b.dataset.alt;
    d.showModal();
  });

  $$('[data-tabs]').forEach(group => {
    const buttons = $$('[data-tab]', group);
    buttons.forEach(b => b.onclick = () => {
      buttons.forEach(x => x.setAttribute(x.hasAttribute('aria-selected') ? 'aria-selected' : 'aria-pressed', x === b));
      $$(`[data-panel^="${group.dataset.tabs}:"]`).forEach(p => p.hidden = p.dataset.panel !== `${group.dataset.tabs}:${b.dataset.tab}`);
    });
  });

  $$('select[data-autosubmit]').forEach(s => s.onchange = () => s.form.submit());

  const viewed = document.body.dataset.bundle;
  if (viewed) store.set({ slug: viewed });
  const resume = $(`[data-resume="${CSS.escape(store.get().slug || '')}"]`);
  if (resume) resume.hidden = false;

  const chapters = $$('[data-chapter]');
  if (chapters.length && 'IntersectionObserver' in window) {
    const seen = new Set();
    const io = new IntersectionObserver(entries => entries.forEach(e => {
      const n = e.target.dataset.chapter;
      if (!e.isIntersecting || seen.has(n)) return;
      seen.add(n);
      navigator.sendBeacon('/t', new URLSearchParams({ bundle: viewed, chapter: n }));
    }), { threshold: 0.5 });
    chapters.forEach(c => io.observe(c));
  }

  const notif = $('.notif');
  if (notif) {
    const rows = JSON.parse(notif.dataset.rows);
    let i = 0, off = false;
    const show = () => {
      if (off) return;
      $('span', notif).textContent = rows[i % rows.length];
      notif.hidden = false;
      i++;
      setTimeout(() => { notif.hidden = true; if (i < rows.length) setTimeout(show, 8000); }, 4000);
    };
    $('button', notif).onclick = () => { off = true; notif.hidden = true; };
    setTimeout(show, 8000);
  }
})();
