/*
 * Optimize Master – reviews slider
 * ------------------------------------------------------------------
 * Add ONLY real client reviews here (copy them from Fiverr, Legiit,
 * Kwork, PeoplePerHour, Google, etc.). Each review needs real text.
 * Entries with an empty "text" are skipped, so the page keeps its
 * static fallback until at least one real review is added.
 *
 *   { name: 'Client Name', source: 'Fiverr', rating: 5,
 *     text: 'The review text, exactly as the client wrote it.',
 *     stat: '+280%', statLabel: 'organic traffic in 60 days' }   // stat is optional
 * ------------------------------------------------------------------
 */
window.OM_REVIEWS = [
  { name: 'Makayla Kent', source: '', rating: 5, text: '' },
  { name: 'Vlad Mckein',  source: '', rating: 5, text: '' },
  { name: 'Abdel Rani',   source: '', rating: 5, text: '' },
  { name: 'TechGrow',     source: '', rating: 5, text: '', stat: '+280%', statLabel: 'organic traffic in 60 days' }
];

(function () {
  var data = (window.OM_REVIEWS || []).filter(function (r) { return r && r.text && r.text.trim(); });
  var root = document.getElementById('reviews-slider');
  if (!root || !data.length) return;

  var css = document.createElement('style');
  css.textContent =
    '.rv-track{display:flex;gap:20px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;-webkit-overflow-scrolling:touch;padding:6px 2px 22px;scrollbar-width:none}' +
    '.rv-track::-webkit-scrollbar{display:none}' +
    '.rv-card{flex:0 0 min(400px,86%);scroll-snap-align:start;border-radius:24px;padding:30px;display:flex;flex-direction:column;gap:16px;background:#FFFFFF;border:1.5px solid #E2E8F0;box-shadow:0 14px 36px rgba(10,16,51,.06);transition:transform .25s,box-shadow .25s}' +
    '.rv-card:hover{transform:translateY(-4px);box-shadow:0 22px 44px rgba(10,16,51,.1)}' +
    '.rv-card.rv-stat{background:#FDE047;border-color:#FDE047}' +
    '.rv-btn{width:48px;height:48px;border-radius:50%;border:1.5px solid #CBD5E1;background:#FFFFFF;color:#0A1033;font-size:20px;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s,color .2s,border-color .2s}' +
    '.rv-btn:hover{background:#1D4ED8;color:#FFFFFF;border-color:#1D4ED8}.rv-btn:focus-visible,.rv-track:focus-visible{outline:3px solid #FDE047;outline-offset:2px}' +
    '@media(prefers-reduced-motion:reduce){.rv-track{scroll-behavior:auto}.rv-card{transition:none}.rv-card:hover{transform:none}}';
  document.head.appendChild(css);

  function el(tag, style, text) { var e = document.createElement(tag); if (style) e.style.cssText = style; if (text != null) e.textContent = text; return e; }
  function initials(n) { return n.split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0).toUpperCase(); }).join(''); }

  var avg = data.reduce(function (a, r) { return a + (Number(r.rating) || 5); }, 0) / data.length;

  var wrap = el('div', 'display:flex;flex-direction:column;gap:20px');
  wrap.setAttribute('role', 'region'); wrap.setAttribute('aria-roledescription', 'carousel'); wrap.setAttribute('aria-label', 'Client reviews');

  var top = el('div', 'display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:16px');
  var sum = el('div', 'display:flex;align-items:center;gap:12px;font-weight:700;color:#0A1033');
  sum.appendChild(el('span', 'color:#B45309;font-size:20px;letter-spacing:2px', '★★★★★'));
  sum.appendChild(el('span', '', avg.toFixed(1) + ' average · ' + data.length + ' client review' + (data.length > 1 ? 's' : '')));
  var nav = el('div', 'display:flex;gap:10px');
  var prev = el('button', '', '←'), next = el('button', '', '→');
  [prev, next].forEach(function (b) { b.type = 'button'; b.className = 'rv-btn'; });
  prev.setAttribute('aria-label', 'Previous reviews'); next.setAttribute('aria-label', 'Next reviews');
  nav.appendChild(prev); nav.appendChild(next); top.appendChild(sum); top.appendChild(nav);

  var track = el('div'); track.className = 'rv-track'; track.tabIndex = 0; track.setAttribute('aria-label', 'Reviews, scroll horizontally');
  data.forEach(function (r, i) {
    var c = el('figure'); c.className = 'rv-card' + (r.stat ? ' rv-stat' : ''); c.style.margin = '0';
    c.setAttribute('role', 'group'); c.setAttribute('aria-roledescription', 'slide'); c.setAttribute('aria-label', (i + 1) + ' of ' + data.length);
    if (r.stat) {
      c.appendChild(el('span', 'font-size:52px;font-weight:800;line-height:1;letter-spacing:-.04em;color:#0A1033', r.stat));
      if (r.statLabel) c.appendChild(el('span', 'font-size:16px;font-weight:700;color:#0A1033', r.statLabel));
    } else {
      var n = Math.max(1, Math.min(5, Math.round(Number(r.rating) || 5)));
      var st = el('span', 'color:#B45309;font-size:18px;letter-spacing:2px', '★★★★★'.slice(0, n)); st.setAttribute('aria-label', n + ' out of 5 stars'); c.appendChild(st);
    }
    var q = el('blockquote', 'margin:0;font-size:16.5px;line-height:1.65;color:#0A1033;flex-grow:1', '“' + r.text.trim() + '”'); c.appendChild(q);
    var who = el('figcaption', 'display:flex;align-items:center;gap:12px');
    who.appendChild(el('span', 'flex:none;width:44px;height:44px;border-radius:50%;background:' + (r.stat ? '#0A1033' : '#1D4ED8') + ';color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center', initials(r.name)));
    var meta = el('span', 'display:flex;flex-direction:column;line-height:1.3');
    meta.appendChild(el('span', 'font-weight:800;color:#0A1033', r.name));
    if (r.source) meta.appendChild(el('span', 'font-size:13px;font-weight:600;color:' + (r.stat ? '#0A1033' : '#475569'), r.source));
    who.appendChild(meta); c.appendChild(who); track.appendChild(c);
  });

  var bar = el('div', 'height:4px;border-radius:999px;background:#E2E8F0;overflow:hidden'); var fill = el('div', 'height:100%;width:0;background:#1D4ED8;border-radius:999px;transition:width .2s'); bar.appendChild(fill);
  wrap.appendChild(top); wrap.appendChild(track); wrap.appendChild(bar);
  root.replaceChildren(wrap);

  function step() { var c = track.querySelector('.rv-card'); return c ? c.getBoundingClientRect().width + 20 : 300; }
  function atEnd() { return track.scrollLeft + track.clientWidth >= track.scrollWidth - 4; }
  function go(dir) { if (dir > 0 && atEnd()) track.scrollTo({ left: 0 }); else track.scrollBy({ left: dir * step() }); }
  prev.addEventListener('click', function () { go(-1); }); next.addEventListener('click', function () { go(1); });
  function progress() { var m = track.scrollWidth - track.clientWidth; fill.style.width = (m > 0 ? Math.max(8, track.scrollLeft / m * 100) : 100) + '%'; }
  track.addEventListener('scroll', progress, { passive: true }); window.addEventListener('resize', progress); progress();
  track.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { e.preventDefault(); go(1); } if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); } });

  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && data.length > 1) {
    var paused = false, t;
    ['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) { wrap.addEventListener(ev, function () { paused = true; }, { passive: true }); });
    ['mouseleave', 'focusout', 'touchend'].forEach(function (ev) { wrap.addEventListener(ev, function () { paused = false; }, { passive: true }); });
    t = setInterval(function () { if (!paused && !document.hidden) go(1); }, 5000);
  }
})();
