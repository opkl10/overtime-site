/* Live preview for Admin → עיצוב האתר: applies the chosen design to the preview frame instantly. */
(function () {
  'use strict';
  var D = window.DESIGN;
  var form = document.getElementById('dz-form');
  var frame = document.getElementById('dz-frame');
  if (!D || !form || !frame) return;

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

  function apply() {
    var doc;
    try { doc = frame.contentDocument; } catch (e) { return; }
    if (!doc || !doc.body) return;
    var v = values(), classes = [], vars = {};
    D.keys.forEach(function (k) {
      var o = D.options[k], val = v[k];
      if (o['class']) classes.push(o['class'] + val);
      if (o.class_off && val !== '1') classes.push(o.class_off);
      if (o['var']) Object.keys(o['var']).forEach(function (name) { if (o['var'][name][val]) vars[name] = o['var'][name][val]; });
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

    var fam = [fb.g, fh.g].filter(function (x, i, a) { return x && a.indexOf(x) === i; });
    var link = doc.getElementById('dz-fonts');
    if (fam.length) {
      if (!link) { link = doc.createElement('link'); link.id = 'dz-fonts'; link.rel = 'stylesheet'; doc.head.appendChild(link); }
      var href = 'https://fonts.googleapis.com/css2?family=' + fam.join('&family=') + '&display=swap';
      if (link.href !== href) link.href = href;
    }
  }

  form.addEventListener('input', apply);
  form.addEventListener('change', apply);
  frame.addEventListener('load', apply);
  document.getElementById('dz-page').addEventListener('change', function (e) { frame.src = e.target.value; });
  document.querySelectorAll('.dz-devices [data-w]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.dz-devices [data-w]').forEach(function (x) { x.classList.toggle('active', x === b); });
      frame.parentNode.style.maxWidth = b.dataset.w;
    });
  });
  apply();
})();
