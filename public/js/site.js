(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  // Device-only memory of what was opened. Nothing here is sent to the server.
  const store = {
    get: () => { try { return JSON.parse(localStorage.getItem('seen')) || {}; } catch { return {}; } },
    set: v => { try { localStorage.setItem('seen', JSON.stringify(v)); } catch {} },
  };

  const cookie = document.querySelector('.cookie');
  if (cookie) {
    try { cookie.hidden = localStorage.getItem('cookie-ok') === '1'; } catch { cookie.hidden = false; }
    cookie.querySelector('button').addEventListener('click', () => {
      cookie.hidden = true;
      try { localStorage.setItem('cookie-ok', '1'); } catch {}
    });
  }

  // Anonymous page analytics. The server ties these to random cookie ids only.
  const pv = document.body.dataset.pv;
  const beacon = data => { if (pv && navigator.sendBeacon) navigator.sendBeacon('/t', new URLSearchParams({ pv, ...data })); };
  const ui = a => beacon({ k: 'ui', a });
  if (pv) {
    let depth = 0, active = 0, since = document.hidden ? null : Date.now();
    const measure = () => {
      const h = document.documentElement.scrollHeight - innerHeight;
      const seen = h <= 0 ? 100 : Math.round(scrollY / h * 100);
      depth = Math.max(depth, [100, 75, 50, 25, 0].find(b => seen >= b));
    };
    measure();
    addEventListener('scroll', measure, { passive: true });
    const flush = () => {
      if (since !== null) { active += Date.now() - since; since = null; }
      beacon({ k: 'end', depth, active: Math.round(active / 1000) });
    };
    document.addEventListener('visibilitychange', () => document.hidden ? flush() : (since = Date.now()));
    addEventListener('pagehide', flush);
  }

  const back = $('[data-back]');
  if (back && document.referrer.startsWith(location.origin) && history.length > 1) {
    back.onclick = e => { e.preventDefault(); ui('back'); history.back(); };
  } else if (back) {
    back.addEventListener('click', () => ui('back'));
  }

  const slides = $('.slides');
  if (slides) {
    const items = $$('.slide', slides);
    const count = $('[data-count]');
    const index = () => items.reduce((best, el, i) => Math.abs(el.offsetLeft - items[0].offsetLeft - slides.scrollLeft) < Math.abs(items[best].offsetLeft - items[0].offsetLeft - slides.scrollLeft) ? i : best, 0);
    const go = i => slides.scrollTo({ left: items[(i + items.length) % items.length].offsetLeft - items[0].offsetLeft });
    $('[data-prev]').onclick = () => go(index() - 1);
    $('[data-next]').onclick = () => go(index() + 1);
    let swiped = false;
    slides.onscroll = () => {
      count.textContent = `${index() + 1} dari ${items.length}`;
      if (!swiped && index() > 0) { swiped = true; ui('slide'); }
    };
  }

  $$('[data-zoom]').forEach(b => b.onclick = () => {
    const d = $('#zoom');
    $('img', d).src = b.dataset.zoom;
    $('img', d).alt = b.dataset.alt;
    d.showModal();
    ui('zoom');
  });

  $$('[data-tabs]').forEach(group => {
    const buttons = $$('[data-tab]', group);
    buttons.forEach(b => b.onclick = () => {
      buttons.forEach(x => x.setAttribute(x.hasAttribute('aria-selected') ? 'aria-selected' : 'aria-pressed', x === b));
      $$(`[data-panel^="${group.dataset.tabs}:"]`).forEach(p => p.hidden = p.dataset.panel !== `${group.dataset.tabs}:${b.dataset.tab}`);
      ui('tab');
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
      navigator.sendBeacon('/t', new URLSearchParams({ bundle: viewed, chapter: n, ...(pv ? { pv } : {}) }));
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
