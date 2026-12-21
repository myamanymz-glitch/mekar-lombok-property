(function () {
  'use strict';
  var doc = document.documentElement;
  doc.classList.add('js');

  /* Header: solid after scrolling (on the hero page) */
  var header = document.getElementById('siteHeader');
  function onScroll() {
    if (header) header.classList.toggle('scrolled', window.scrollY > 40);
    document.body.classList.toggle('show-wa', window.scrollY > window.innerHeight * 0.6);
  }
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* Mobile menu */
  var menuBtn = document.getElementById('menuBtn');
  function setMenu(open) {
    document.body.classList.toggle('nav-open', open);
    if (menuBtn) {
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuBtn.querySelector('use').setAttribute('href', open ? '#i-close' : '#i-menu');
    }
  }
  if (menuBtn) {
    menuBtn.addEventListener('click', function () { setMenu(!document.body.classList.contains('nav-open')); });
    document.querySelectorAll('#mainNav a').forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
    window.addEventListener('resize', function () { if (window.innerWidth > 1080) setMenu(false); });
  }

  /* Currency IDR / USD */
  function setCur(c) {
    doc.dataset.cur = c;
    try { localStorage.setItem('mlp_cur', c); } catch (e) {}
    document.querySelectorAll('select.price-select option[data-' + c + ']').forEach(function (o) {
      o.textContent = o.getAttribute('data-' + c);
    });
  }
  document.querySelectorAll('.cur-switch button').forEach(function (b) {
    b.addEventListener('click', function () { setCur(b.getAttribute('data-cur')); });
  });
  setCur(doc.dataset.cur === 'usd' ? 'usd' : 'idr');

  /* Reveal on scroll */
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    reveals.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  /* Horizontal rails */
  document.querySelectorAll('[data-scroll]').forEach(function (b) {
    b.addEventListener('click', function () {
      var rail = document.querySelector(b.getAttribute('data-scroll'));
      if (rail) rail.scrollBy({ left: rail.clientWidth * 0.8 * Number(b.getAttribute('data-dir')), behavior: 'smooth' });
    });
  });

  /* Filters drawer (mobile) + auto-submit sort */
  document.querySelectorAll('[data-open-filters]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.add('filters-open-state'); });
  });
  document.querySelectorAll('[data-close-filters]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.remove('filters-open-state'); });
  });
  document.querySelectorAll('[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });
  // Don't send empty fields (keeps URLs clean)
  document.querySelectorAll('form[method="get"]').forEach(function (f) {
    f.addEventListener('submit', function () {
      f.querySelectorAll('input, select').forEach(function (el) {
        if (el.name && el.value === '' && el.type !== 'radio') el.disabled = true;
        if (el.type === 'radio' && el.checked && el.value === '') el.disabled = true;
      });
      setTimeout(function () { f.querySelectorAll('[disabled]').forEach(function (el) { el.disabled = false; }); }, 500);
    });
  });

  /* Maps load on click (faster pages, no tracking until asked) */
  document.querySelectorAll('.map[data-map] .map-load').forEach(function (b) {
    b.addEventListener('click', function () {
      var box = b.parentNode;
      var f = document.createElement('iframe');
      f.src = box.getAttribute('data-map');
      f.loading = 'lazy';
      f.referrerPolicy = 'no-referrer-when-downgrade';
      f.title = 'Map';
      box.innerHTML = '';
      box.appendChild(f);
    });
  });

  /* Copy link */
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var done = function () {
        var old = b.getAttribute('aria-label');
        b.setAttribute('aria-label', b.getAttribute('data-copied'));
        b.style.background = 'var(--sea)'; b.style.color = '#fff';
        setTimeout(function () { b.style.background = ''; b.style.color = ''; b.setAttribute('aria-label', old); }, 1500);
      };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () { prompt('', text); });
      else prompt('', text);
    });
  });

  /* Gallery lightbox */
  var dataEl = document.getElementById('galleryData');
  var lb = document.getElementById('lightbox');
  if (dataEl && lb) {
    var photos = [];
    try { photos = JSON.parse(dataEl.textContent) || []; } catch (e) {}
    var img = lb.querySelector('img'), cap = lb.querySelector('figcaption'), idx = 0, lastFocus = null;
    var show = function (i) {
      if (!photos.length) return;
      idx = (i + photos.length) % photos.length;
      img.src = photos[idx];
      cap.textContent = (idx + 1) + ' / ' + photos.length;
      // preload next
      var n = new Image(); n.src = photos[(idx + 1) % photos.length];
    };
    var open = function (i) {
      if (!photos.length) return;
      lastFocus = document.activeElement;
      lb.hidden = false; document.body.style.overflow = 'hidden'; show(i);
      lb.querySelector('.lb-close').focus();
    };
    var close = function () { lb.hidden = true; document.body.style.overflow = ''; if (lastFocus) lastFocus.focus(); };
    document.querySelectorAll('[data-open]').forEach(function (b) {
      b.addEventListener('click', function () { open(Number(b.getAttribute('data-open'))); });
    });
    lb.querySelector('.lb-close').addEventListener('click', close);
    lb.querySelector('.lb-prev').addEventListener('click', function () { show(idx - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { show(idx + 1); });
    lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
    document.addEventListener('keydown', function (e) {
      if (lb.hidden) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') show(idx - 1);
      if (e.key === 'ArrowRight') show(idx + 1);
    });
    var sx = null;
    lb.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
      sx = null;
    });
  }
})();

/* Hero search: the button shows how many listings match, updated as you choose */
(function () {
  var form = document.querySelector('.search-card');
  var btn = form && form.querySelector('[data-count-url]');
  if (!btn || !window.fetch) return;
  var label = btn.querySelector('.bs-label'), timer = null, seq = 0;
  function update() {
    var params = new URLSearchParams();
    new FormData(form).forEach(function (v, k) { if (v !== '') params.append(k, v); });
    var mine = ++seq;
    fetch(btn.getAttribute('data-count-url') + '?' + params.toString(), { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (mine !== seq || typeof d.n !== 'number') return;
        label.textContent = d.n === 0 ? btn.getAttribute('data-none') : d.n === 1 ? btn.getAttribute('data-one') : btn.getAttribute('data-many').replace(':n', d.n);
        btn.classList.toggle('is-empty', d.n === 0);
      })
      .catch(function () {});
  }
  form.addEventListener('change', update);
  form.addEventListener('input', function (e) { if (e.target.name === 'q') { clearTimeout(timer); timer = setTimeout(update, 300); } });
})();
