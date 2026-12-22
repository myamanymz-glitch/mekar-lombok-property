(function () {
  'use strict';
  var ML = window.ML || {};
  var T = function (s) { return (ML.i18n && ML.i18n[s]) || s; };
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Mobile sidebar */
  var sideBtn = $('#sideBtn');
  if (sideBtn) sideBtn.addEventListener('click', function (e) { e.stopPropagation(); document.body.classList.toggle('side-open'); });
  document.addEventListener('click', function (e) {
    if (document.body.classList.contains('side-open') && !e.target.closest('.side')) document.body.classList.remove('side-open');
  });

  /* Confirmations */
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  $$('[data-confirm-click]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!confirm(b.getAttribute('data-confirm-click'))) e.preventDefault(); });
  });

  /* Flash fades */
  var flash = $('.flash');
  if (flash) setTimeout(function () { flash.style.transition = 'opacity .5s'; flash.style.opacity = '0'; setTimeout(function () { flash.remove(); }, 600); }, 5000);

  var form = $('#editForm');
  if (!form) return;

  /* Language tabs */
  $$('[data-tabs] button').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-tabs] button').forEach(function (x) { x.classList.toggle('on', x === b); });
      $$('[data-pane]').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== b.getAttribute('data-tab'); });
    });
  });

  /* Hide building fields for land, lease years for freehold */
  var typeSel = $('#typeSel'), tenureSel = $('#tenureSel');
  function syncFields() {
    var land = typeSel.value === 'land';
    $$('.not-land').forEach(function (el) { el.style.display = land ? 'none' : ''; });
    $$('.lease-only').forEach(function (el) { el.style.display = tenureSel.value === 'leasehold' || form.offer.value === 'lease' ? '' : 'none'; });
  }
  typeSel.addEventListener('change', syncFields);
  tenureSel.addEventListener('change', syncFields);
  form.offer.addEventListener('change', syncFields);
  syncFields();

  /* Price: thousand separators + readable preview */
  var priceIn = $('#priceIn'), prev = $('#pricePreview');
  function fmtShort(n) {
    var id = ML.lang === 'id', cur = id ? 'Rp ' : 'IDR ';
    function num(x, d) { var v = +x.toFixed(d); return id ? v.toLocaleString('id-ID') : String(v); }
    if (n >= 1e9) return cur + num(n / 1e9, 2) + ' ' + T('billion') + (id ? '' : ' (' + num(n / 1e9, 2) + ' M)');
    if (n >= 1e6) return cur + num(n / 1e6, 1) + ' ' + T('million') + (id ? '' : ' (' + num(n / 1e6, 1) + ' jt)');
    return cur + n.toLocaleString(id ? 'id-ID' : 'en-US');
  }
  function updatePrice() {
    var digits = priceIn.value.replace(/\D+/g, '');
    if (!digits) { prev.textContent = T('Shown as “Price on request”'); return; }
    var n = parseInt(digits, 10);
    var pos = priceIn.value.length - priceIn.selectionStart;
    priceIn.value = n.toLocaleString('en-US');
    try { priceIn.setSelectionRange(priceIn.value.length - pos, priceIn.value.length - pos); } catch (e) {}
    var usd = Math.round(n / (ML.usdRate || 16500));
    prev.textContent = '= ' + fmtShort(n) + ' ≈ $' + usd.toLocaleString('en-US');
  }
  priceIn.addEventListener('input', updatePrice);
  updatePrice();

  /* Google Maps link -> coordinates */
  var mapsLink = $('#mapsLink');
  mapsLink.addEventListener('input', function () {
    var s = decodeURIComponent(mapsLink.value);
    var m = s.match(/@(-?\d+\.\d+),\s*(-?\d+\.\d+)/) || s.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/) ||
            s.match(/[?&](?:q|ll|query|destination)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/) || s.match(/^\s*(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)\s*$/);
    if (m) {
      $('#lat').value = (+m[1]).toFixed(6); $('#lng').value = (+m[2]).toFixed(6);
      mapsLink.style.borderColor = 'var(--sea)';
    } else if (s.length > 10) {
      mapsLink.style.borderColor = '';
      if (/goo\.gl|maps\.app/.test(s)) mapsLink.title = T('Short links have no coordinates. Open the link, then copy the long address from the browser bar.');
    }
  });

  /* Unsaved changes warning */
  var dirty = false, note = $('#dirtyNote');
  form.addEventListener('input', function (e) { if (e.target.id !== 'mapsLink') { dirty = true; note.textContent = T('You have unsaved changes'); } });
  form.addEventListener('submit', function (e) {
    if ($$('.photo.uploading').length && !confirm(T('Some photos are still uploading. Save anyway?'))) { e.preventDefault(); return; }
    dirty = false;
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  /* ---------- Photos ---------- */
  var grid = $('#photos'), addTile = $('#dropZone'), input = $('#photoInput'), orderIn = $('#photoOrder');
  var listingId = form.getAttribute('data-listing'), token = form.getAttribute('data-token');

  function syncOrder() {
    orderIn.value = $$('.photo[data-id]', grid).map(function (p) { return p.getAttribute('data-id'); }).join(',');
  }

  // Resize in the browser before uploading (fast uploads, no server size limits)
  function shrink(file) {
    return new Promise(function (resolve) {
      if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) return resolve(file);
      createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
        var max = 2000, s = Math.min(1, max / Math.max(bmp.width, bmp.height));
        if (s === 1 && file.size < 2.5e6) return resolve(file);
        var c = document.createElement('canvas');
        c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
        var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
        ctx.drawImage(bmp, 0, 0, c.width, c.height);
        c.toBlob(function (b) { resolve(b ? new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.86);
      }).catch(function () { resolve(file); });
    });
  }

  function makeTile(previewUrl) {
    var t = document.createElement('div');
    t.className = 'photo uploading';
    t.innerHTML = '<img alt=""><span class="bar"><i></i></span>';
    if (previewUrl) t.querySelector('img').src = previewUrl;
    grid.insertBefore(t, addTile);
    return t;
  }

  function upload(file) {
    var tile = makeTile(URL.createObjectURL(file));
    return shrink(file).then(function (small) {
      return new Promise(function (resolve) {
        var fd = new FormData();
        fd.append('photo', small);
        fd.append('csrf', ML.csrf);
        fd.append('listing_id', listingId);
        fd.append('token', token);
        var xhr = new XMLHttpRequest();
        xhr.open('POST', ML.base + '/admin/photos/upload');
        xhr.upload.onprogress = function (e) { if (e.lengthComputable) tile.querySelector('.bar i').style.width = (e.loaded / e.total * 100) + '%'; };
        xhr.onload = function () {
          var res = {};
          try { res = JSON.parse(xhr.responseText); } catch (e) {}
          if (xhr.status === 200 && res.id) {
            tile.className = 'photo';
            tile.draggable = true;
            tile.setAttribute('data-id', res.id);
            tile.innerHTML = '<img alt=""><button type="button" class="photo-del" title="' + T('Delete photo') + '">×</button>';
            tile.querySelector('img').src = res.thumb;
            syncOrder();
          } else {
            tile.className = 'photo failed';
            tile.innerHTML += '<span class="err">' + (res.error || T('Upload failed')) + '</span><button type="button" class="photo-del">×</button>';
            var bar = tile.querySelector('.bar'); if (bar) bar.remove();
          }
          resolve();
        };
        xhr.onerror = function () { tile.className = 'photo failed'; tile.innerHTML += '<span class="err">Network error</span><button type="button" class="photo-del">×</button>'; resolve(); };
        xhr.send(fd);
      });
    });
  }

  function uploadAll(files) {
    var list = Array.prototype.filter.call(files, function (f) { return /^image\//.test(f.type); });
    // two at a time
    var i = 0;
    function next() { if (i >= list.length) return Promise.resolve(); var f = list[i++]; return upload(f).then(next); }
    return Promise.all([next(), next()]);
  }

  input.addEventListener('change', function () { uploadAll(input.files); input.value = ''; });
  ['dragenter', 'dragover'].forEach(function (ev) {
    addTile.addEventListener(ev, function (e) { if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') > -1) { e.preventDefault(); addTile.classList.add('over'); } });
  });
  ['dragleave', 'drop'].forEach(function (ev) { addTile.addEventListener(ev, function () { addTile.classList.remove('over'); }); });
  addTile.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { e.preventDefault(); uploadAll(e.dataTransfer.files); } });

  // Delete
  grid.addEventListener('click', function (e) {
    var del = e.target.closest('.photo-del');
    if (!del) return;
    var tile = del.closest('.photo');
    var id = tile.getAttribute('data-id');
    if (!id) { tile.remove(); return; }
    if (!confirm(T('Delete this photo?'))) return;
    var fd = new FormData(); fd.append('csrf', ML.csrf); fd.append('id', id);
    tile.style.opacity = '.4';
    fetch(ML.base + '/admin/photos/delete', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); tile.remove(); syncOrder(); })
      .catch(function () { tile.style.opacity = ''; alert(T('The photo could not be deleted. Please reload the page and try again.')); });
  });

  // Drag to reorder
  var dragged = null;
  grid.addEventListener('dragstart', function (e) {
    var t = e.target.closest('.photo[data-id]');
    if (!t) return;
    dragged = t; t.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
    try { e.dataTransfer.setData('text/plain', t.getAttribute('data-id')); } catch (x) {}
  });
  grid.addEventListener('dragover', function (e) {
    if (!dragged) return;
    e.preventDefault();
    var over = e.target.closest('.photo[data-id]');
    if (!over || over === dragged) return;
    var r = over.getBoundingClientRect();
    var after = (e.clientX - r.left) > r.width / 2;
    grid.insertBefore(dragged, after ? over.nextSibling : over);
  });
  grid.addEventListener('dragend', function () {
    if (dragged) { dragged.classList.remove('dragging'); dragged = null; syncOrder(); dirty = true; note.textContent = T('Photo order changed. Save to keep it.'); }
  });
})();

/* Users: suggest an easy-to-type password */
(function () {
  var chars = 'abcdefghjkmnpqrstuvwxyz23456789';
  document.querySelectorAll('[data-suggest-pw]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = b.parentNode.querySelector('[data-pw]'), out = '', buf = new Uint32Array(12);
      (window.crypto || window.msCrypto).getRandomValues(buf);
      for (var i = 0; i < 12; i++) { out += chars[buf[i] % chars.length]; if (i === 3 || i === 7) out += '-'; }
      input.value = out; input.focus(); input.select();
    });
  });
})();

/* Photo pickers (Settings, Areas): show the chosen file and a preview */
(function () {
  document.querySelectorAll('.file-pick').forEach(function (box) {
    var input = box.querySelector('input[type=file]'), label = box.querySelector('b'), empty = label.textContent;
    var prev = box.closest('.hero-edit') && box.closest('.hero-edit').querySelector('.hero-prev');
    ['dragenter', 'dragover'].forEach(function (ev) { box.addEventListener(ev, function () { box.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { box.addEventListener(ev, function () { box.classList.remove('over'); }); });
    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      label.textContent = f ? f.name : empty;
      box.classList.toggle('chosen', !!f);
      if (f && prev && /^image\//.test(f.type)) {
        var img = prev.querySelector('img') || prev.appendChild(document.createElement('img'));
        img.src = URL.createObjectURL(f); img.alt = '';
      }
    });
  });
})();

/* Settings: highlight the section you are looking at in the menu */
(function () {
  var nav = document.querySelector('.section-nav');
  if (!nav || !('IntersectionObserver' in window)) return;
  var links = {};
  nav.querySelectorAll('a').forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (!en.isIntersecting || !links[en.target.id]) return;
      nav.querySelectorAll('a.on').forEach(function (a) { a.classList.remove('on'); });
      links[en.target.id].classList.add('on');
    });
  }, { rootMargin: '-20% 0px -70% 0px' });
  Object.keys(links).forEach(function (id) { var el = document.getElementById(id); if (el) io.observe(el); });
})();
