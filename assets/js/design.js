/* Admin → עיצוב האתר: live preview of the whole-site design.
 * The preview renders the site at a real device width (desktop/tablet/phone)
 * and scales it down to fit, so desktop-only options are visible. */
(function () {
  'use strict';
  var D = window.DESIGN;
  var form = document.getElementById('dz-form');
  var frame = document.getElementById('dz-frame');
  var stage = document.getElementById('dz-stage');
  var scaler = document.getElementById('dz-scaler');
  if (!D || !form || !frame) return;
  var deviceW = 1366;
  var logoUrl = null, logoRemoved = false;

  /* ---- preview size: real device width, scaled (fit) or zoomed ---- */
  var sizer = document.getElementById('dz-sizer');
  var zoomSel = document.getElementById('dz-zoom');
  function fit() {
    var sw = stage.clientWidth, sh = stage.clientHeight;
    var z = zoomSel ? zoomSel.value : 'fit';
    var scale = z === 'fit' ? Math.min(1, sw / deviceW) : +z;
    scaler.style.width = deviceW + 'px';
    scaler.style.height = (sh / scale) + 'px';
    scaler.style.transform = 'scale(' + scale + ')';
    sizer.style.width = Math.max(sw, deviceW * scale) + 'px';
    sizer.style.height = sh + 'px';
    scaler.style.left = Math.max(0, (sw - deviceW * scale) / 2) + 'px';
  }
  window.addEventListener('resize', fit);
  if (zoomSel) zoomSel.addEventListener('change', fit);
  document.querySelectorAll('.dz-devices [data-w]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.dz-devices [data-w]').forEach(function (x) { x.classList.toggle('active', x === b); });
      deviceW = +b.dataset.w;
      fit();
    });
  });

  /* ---- full-screen mode: hide the admin menu, preview takes the screen (remembered) ---- */
  var focusBtn = document.getElementById('dz-focus');
  function setFocus(on) {
    document.body.classList.toggle('dz-focus', on);
    if (focusBtn) focusBtn.textContent = on ? '⤡ יציאה ממסך מלא' : '⤢ מסך מלא';
    try { localStorage.setItem('dzFocus', on ? '1' : '0'); } catch (e) {}
    setTimeout(fit, 30);
  }
  if (focusBtn) focusBtn.addEventListener('click', function () { setFocus(!document.body.classList.contains('dz-focus')); });
  var savedFocus = '1';
  try { savedFocus = localStorage.getItem('dzFocus') || '1'; } catch (e) {}
  setFocus(savedFocus === '1');

  /* ---- read the form ---- */
  function values() {
    var v = {};
    D.keys.forEach(function (k) {
      var o = D.options[k];
      if (o.type === 'bool') {
        var cb = form.querySelector('input[type=checkbox][name="' + k + '"]');
        v[k] = cb && cb.checked ? '1' : '0';
      } else if (o.type === 'choice') {
        var c = form.querySelector('input[name="' + k + '"]:checked');
        v[k] = c ? c.value : o.default;
      } else {
        var el = form.querySelector('[name="' + k + '"]');
        v[k] = el ? el.value : o.default;
      }
    });
    return v;
  }

  /* ---- apply to the preview ---- */
  function apply() {
    var doc;
    try { doc = frame.contentDocument; } catch (e) { return; }
    if (!doc || !doc.body) return;
    var v = values(), classes = [], vars = {};
    D.keys.forEach(function (k) {
      var o = D.options[k], val = v[k];
      if (o['class']) classes.push(o['class'] + val);
      if (o.class_off && val !== '1') classes.push(o.class_off);
      if (o.class_on && val === '1') classes.push(o.class_on);
      if (o['var']) Object.keys(o['var']).forEach(function (name) { if (o['var'][name][val]) vars[name] = o['var'][name][val]; });
      if (o.type === 'range') vars[o.cssvar] = o.unit === '%' ? (+val / 100) : (val + o.unit);
    });
    var sc = D.schemes[v.scheme] || D.schemes.dark;
    classes.push('scheme-' + v.scheme, 'tone-' + sc.tone);
    Object.keys(sc.vars).forEach(function (n) { vars[n] = sc.vars[n]; });
    vars['--accent'] = v.accent;
    var fb = D.fonts[v.font_body] || D.fonts.system, fh = D.fonts[v.font_heading] || D.fonts.system;
    vars['--font'] = fb.css;
    vars['--font-heading'] = fh.css;

    var keep = Array.prototype.filter.call(doc.body.classList, function (c) {
      return !D.classPrefixes.some(function (p) { return c.indexOf(p) === 0; });
    });
    doc.body.className = keep.concat(classes).join(' ');
    Object.keys(vars).forEach(function (n) { doc.documentElement.style.setProperty(n, vars[n]); });

    var faces = [fb.face, fh.face].filter(function (x, i, a) { return x && a.indexOf(x) === i; }).join('');
    var st = doc.getElementById('dz-faces');
    if (!st) { st = doc.createElement('style'); st.id = 'dz-faces'; doc.head.appendChild(st); }
    if (st.textContent !== faces) st.textContent = faces;
    var fam = [fb.g, fh.g].filter(function (x, i, a) { return x && a.indexOf(x) === i; });
    var link = doc.getElementById('dz-fonts');
    if (fam.length) {
      if (!link) { link = doc.createElement('link'); link.id = 'dz-fonts'; link.rel = 'stylesheet'; doc.head.appendChild(link); }
      var href = 'https://fonts.googleapis.com/css2?family=' + fam.join('&family=') + '&display=swap';
      if (link.href !== href) link.href = href;
    }
    applyLogo(doc);
  }

  /* ---- logo: show a newly chosen file right away ---- */
  function applyLogo(doc) {
    doc.querySelectorAll('.brand').forEach(function (brand, i) {
      if (i > 0 && !brand.closest('.site-header')) return;      // footer brand stays text
      var img = brand.querySelector('img');
      if (logoRemoved) {
        if (img) img.remove();
        var nm = brand.querySelector('.brand-name');
        if (!brand.querySelector('.brand-mark')) brand.insertAdjacentHTML('afterbegin', '<span class="brand-mark" aria-hidden="true"></span>');
        if (!nm) brand.insertAdjacentHTML('beforeend', '<span>' + D.studio + '</span>');
        return;
      }
      if (!logoUrl) return;
      if (!img) {
        brand.innerHTML = '';
        img = doc.createElement('img'); img.alt = '';
        brand.appendChild(img);
        var n = doc.createElement('span'); n.className = 'brand-name'; n.textContent = D.studio;
        brand.appendChild(n);
      }
      img.src = logoUrl;
    });
  }
  var logoInput = form.querySelector('input[type=file][name="logo"]');
  if (logoInput) logoInput.addEventListener('change', function () {
    var f = logoInput.files[0];
    if (!f) return;
    logoUrl = URL.createObjectURL(f); logoRemoved = false;
    var rm = form.querySelector('input[name="logo__remove"]'); if (rm) rm.checked = false;
    apply();
  });
  var logoRemove = form.querySelector('input[name="logo__remove"]');
  if (logoRemove) logoRemove.addEventListener('change', function () { logoRemoved = logoRemove.checked; if (!logoRemoved) frame.contentWindow.location.reload(); apply(); });

  /* ---- sliders: live value, +/- buttons, reset ---- */
  function showVal(inp) {
    var out = document.getElementById(inp.id + '_out');
    if (out) out.textContent = inp.value + (inp.dataset.unit === 'px' ? 'px' : '%');
  }
  form.querySelectorAll('input[type=range]').forEach(function (inp) {
    inp.addEventListener('input', function () { showVal(inp); });
  });
  form.querySelectorAll('.dz-step, .dz-reset').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = document.getElementById(b.dataset.for);
      if (b.classList.contains('dz-reset')) inp.value = b.dataset.default;
      else inp.value = Math.min(+inp.max, Math.max(+inp.min, +inp.value + (+b.dataset.dir) * (+inp.step)));
      showVal(inp);
      inp.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });

  form.addEventListener('input', apply);
  form.addEventListener('change', apply);
  frame.addEventListener('load', function () { apply(); });
  document.getElementById('dz-page').addEventListener('change', function (e) { frame.src = e.target.value; });
  fit();
  apply();
})();
