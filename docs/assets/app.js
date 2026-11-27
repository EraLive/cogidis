(function () {
  var body = document.body;
  var header = document.querySelector('.site-header');

  // ombre de l'en-tête + bouton haut de page
  var back = document.querySelector('.back-top');
  function onScroll() {
    var y = window.scrollY;
    header && header.classList.toggle('scrolled', y > 10);
    back && back.classList.toggle('show', y > 500);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // menu mobile
  var burger = document.querySelector('.burger');
  burger && burger.addEventListener('click', function () {
    var open = body.classList.toggle('nav-open');
    burger.setAttribute('aria-expanded', open);
  });
  document.addEventListener('click', function (e) {
    if (body.classList.contains('nav-open') && !e.target.closest('.main-nav') && !e.target.closest('.burger')) {
      body.classList.remove('nav-open');
      burger.setAttribute('aria-expanded', false);
    }
  });
  document.querySelectorAll('.sub-toggle').forEach(function (b) {
    b.addEventListener('click', function () {
      var li = b.closest('.nav-item');
      var open = li.classList.toggle('open');
      b.setAttribute('aria-expanded', open);
    });
  });

  // carrousel d'accueil
  var car = document.querySelector('.carousel');
  if (car) {
    var DELAY = 5000; // 5 secondes par image
    var slides = car.querySelectorAll('.slide'), dots = car.querySelectorAll('.dot'), i = 0, timer;
    var bar = car.querySelector('.car-progress span');
    car.style.setProperty('--car-delay', DELAY + 'ms');
    function restartBar() {
      if (!bar) return;
      bar.classList.remove('run'); void bar.offsetWidth; bar.classList.add('run');
    }
    function go(n) {
      var prev = slides[i];
      prev.classList.remove('is-on'); dots[i].classList.remove('is-on');
      slides.forEach(function (s) { s.classList.remove('is-prev'); });
      prev.classList.add('is-prev');
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('is-on'); dots[i].classList.add('is-on');
      restartBar();
    }
    function play() { clearInterval(timer); timer = setInterval(function () { go(i + 1); }, DELAY); restartBar(); }
    dots.forEach(function (d, k) { d.addEventListener('click', function (e) { e.preventDefault(); if (k !== i) go(k); play(); }); });
    if (slides.length > 1) play();
  }

  // apparition au défilement
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
  }

  // recherche dans le site
  var modal = document.querySelector('.search-modal');
  var input = modal && modal.querySelector('input');
  var list = modal && modal.querySelector('.search-results');
  var idx = window.SEARCH_INDEX || [];
  var root = window.SITE_ROOT || '';
  function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  idx.forEach(function (p) { p._t = norm(p.t); p._x = norm(p.x); p._s = norm(p.s); });
  function escHtml(s) { return s.replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function snippet(p, q) {
    var k = p._x.indexOf(q);
    if (k < 0) return escHtml(p.x.slice(0, 120));
    var a = Math.max(0, k - 40), s = p.x.slice(a, k + q.length + 80);
    var off = k - a;
    return (a ? '… ' : '') + escHtml(s.slice(0, off)) + '<mark>' + escHtml(s.slice(off, off + q.length)) + '</mark>' + escHtml(s.slice(off + q.length));
  }
  function render() {
    var q = norm(input.value.trim());
    if (!q) {
      list.innerHTML = idx.slice(0, 8).map(function (p) { return '<li><a href="' + root + p.u + '"><strong>' + escHtml(p.t) + '</strong><small>' + escHtml(p.s) + '</small></a></li>'; }).join('');
      return;
    }
    var res = idx.map(function (p) {
      var sc = (p._t.indexOf(q) >= 0 ? 10 : 0) + (p._s.indexOf(q) >= 0 ? 4 : 0) + (p._x.indexOf(q) >= 0 ? 2 : 0);
      return { p: p, sc: sc };
    }).filter(function (r) { return r.sc > 0; }).sort(function (a, b) { return b.sc - a.sc; }).slice(0, 12);
    list.innerHTML = res.length ? res.map(function (r) {
      return '<li><a href="' + root + r.p.u + '"><strong>' + escHtml(r.p.t) + '</strong><small>' + escHtml(r.p.s) + '</small><span class="sr-x">' + snippet(r.p, q) + '</span></a></li>';
    }).join('') : '<li class="search-empty">Aucun résultat</li>';
  }
  function openSearch() { modal.hidden = false; input.value = ''; render(); setTimeout(function () { input.focus(); }, 30); }
  function closeSearch() { modal.hidden = true; }
  document.querySelectorAll('.search-open').forEach(function (b) { b.addEventListener('click', openSearch); });
  if (modal) {
    input.addEventListener('input', render);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeSearch(); });
    modal.querySelector('.search-close').addEventListener('click', closeSearch);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hidden) closeSearch();
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openSearch(); }
    });
  }
})();

// Transitions de page : secours en fondu pour les navigateurs sans View Transitions entre pages
(function () {
  var native = 'onpagereveal' in window;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (native || reduce) return;
  document.documentElement.classList.add('vt-fallback');
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.target && a.target !== '_self') return;
    if (a.origin !== location.origin || a.hasAttribute('download')) return;
    if (a.pathname === location.pathname && a.hash) return;
    if (/\.(pdf|jpe?g|png|mp4|zip)$/i.test(a.pathname)) return;
    e.preventDefault();
    document.documentElement.classList.add('vt-leaving');
    setTimeout(function () { location.href = a.href; }, 180);
  });
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) document.documentElement.classList.remove('vt-leaving');
  });
})();
