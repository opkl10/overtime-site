/* Drag-and-drop page editor.
 * State lives here; the preview is rendered by the server (same templates as
 * the live site) and written into the iframe after every change. */
(function () {
  'use strict';
  var C = window.BUILDER;
  if (!C) return;

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  var state = { blocks: C.blocks || [], sel: null, dirty: false, device: 'desktop', etab: 'content' };
  var hist = { undo: [], redo: [], last: 0 };
  var drag = null; // {kind:'new', type} | {kind:'move', id}

  var GROUPS = { basic: 'רכיבים בסיסיים', studio: 'רכיבי סטודיו' };

  /* ---------------- helpers ---------------- */
  function uid() { return Math.random().toString(36).slice(2, 12); }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function idx(id) { for (var i = 0; i < state.blocks.length; i++) if (state.blocks[i].id === id) return i; return -1; }
  function cur() { var i = idx(state.sel); return i < 0 ? null : state.blocks[i]; }
  function h(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) {
      if (k === 'text') n.textContent = attrs[k];
      else if (k === 'html') n.innerHTML = attrs[k];
      else if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), attrs[k]);
      else if (attrs[k] === true) n.setAttribute(k, '');
      else if (attrs[k] !== false && attrs[k] != null) n.setAttribute(k, attrs[k]);
    });
    (kids || []).forEach(function (c) { if (c) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  function toast(msg, bad) {
    var t = $('#bd-toast');
    t.textContent = msg; t.hidden = false; t.className = 'bd-toast' + (bad ? ' bad' : '');
    clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, 2600);
  }
  function blockSummary(b) {
    var d = b.data || {};
    var s = d.title || d.text || d.eyebrow || '';
    if (!s && d.body) s = String(d.body).replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ').replace(/[#*_\[\]()>`-]/g, '').replace(/\s+/g, ' ').trim();
    if (!s && b.type === 'game_hero' || !s && b.type === 'game_media') {
      var g = C.games.filter(function (x) { return x.value === (d.game || ''); })[0];
      s = g ? g.label : '';
    }
    return String(s).split('\n')[0].slice(0, 40);
  }

  /* ---------------- history ---------------- */
  function checkpoint(coalesce) {
    var now = Date.now();
    if (coalesce && now - hist.last < 1200) { hist.last = now; return; }
    hist.undo.push(JSON.stringify(state.blocks));
    if (hist.undo.length > 100) hist.undo.shift();
    hist.redo = [];
    hist.last = coalesce ? now : 0;
    updateHistBtns();
  }
  function undo() {
    if (!hist.undo.length) return;
    hist.redo.push(JSON.stringify(state.blocks));
    state.blocks = JSON.parse(hist.undo.pop());
    hist.last = 0; afterStructural();
  }
  function redo() {
    if (!hist.redo.length) return;
    hist.undo.push(JSON.stringify(state.blocks));
    state.blocks = JSON.parse(hist.redo.pop());
    hist.last = 0; afterStructural();
  }
  function updateHistBtns() {
    $('#bd-undo').disabled = !hist.undo.length;
    $('#bd-redo').disabled = !hist.redo.length;
  }

  /* ---------------- mutations ---------------- */
  function markDirty() {
    state.dirty = true;
    var s = $('#bd-status'); s.textContent = 'שינויים לא שמורים'; s.className = 'bd-status dirty';
  }
  function afterStructural() {
    if (state.sel && idx(state.sel) < 0) state.sel = null;
    updateHistBtns(); markDirty(); renderLayers(); renderEditor(); refresh(true);
  }
  function addBlock(type, at) {
    if (!C.types[type]) return;
    checkpoint();
    var b = { id: uid(), type: type, data: clone(C.types[type].defaults) };
    if (at == null) { var si = idx(state.sel); at = si >= 0 ? si + 1 : state.blocks.length; }
    state.blocks.splice(at, 0, b);
    state.sel = b.id; state.etab = 'content';
    afterStructural();
    pendingScroll = b.id;
  }
  function moveBlock(id, to) {
    var from = idx(id);
    if (from < 0) return;
    if (to > from) to--;
    if (to === from) return;
    checkpoint();
    var b = state.blocks.splice(from, 1)[0];
    state.blocks.splice(to, 0, b);
    afterStructural();
  }
  function moveBy(id, delta) {
    var i = idx(id), j = i + delta;
    if (i < 0 || j < 0 || j >= state.blocks.length) return;
    moveBlock(id, delta > 0 ? j + 1 : j);
  }
  function dupBlock(id) {
    var i = idx(id); if (i < 0) return;
    checkpoint();
    var b = clone(state.blocks[i]); b.id = uid();
    state.blocks.splice(i + 1, 0, b); state.sel = b.id;
    afterStructural();
  }
  function delBlock(id) {
    var i = idx(id); if (i < 0) return;
    checkpoint();
    state.blocks.splice(i, 1);
    if (state.sel === id) state.sel = null;
    afterStructural();
    toast('הרכיב נמחק. אפשר לבטל עם ↶');
  }
  function setField(name, value, coalesce) {
    var b = cur(); if (!b) return;
    checkpoint(coalesce);
    b.data[name] = value;
    markDirty(); refresh(); renderLayerLabels();
  }
  function select(id, scroll) {
    state.sel = id;
    if (id) state.etab = state.etab || 'content';
    renderEditor(); renderLayers(); markSelInFrame(scroll);
  }

  /* ---------------- preview ---------------- */
  var refreshTimer = null, reqSeq = 0, pendingScroll = null;
  function refresh(now) {
    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(doRefresh, now ? 0 : 350);
  }
  function doRefresh() {
    var seq = ++reqSeq;
    var fd = new FormData();
    fd.append('_csrf', C.csrf);
    fd.append('blocks', JSON.stringify(state.blocks));
    var lt = setTimeout(function () { $('#bd-loading').hidden = false; }, 500);
    fetch(C.urls.preview, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.text().then(function (t) { if (!r.ok) throw new Error(t); return t; }); })
      .then(function (html) {
        if (seq !== reqSeq) return;
        var frame = $('#bd-frame');
        var y = frame.contentWindow ? frame.contentWindow.scrollY : 0;
        var doc = frame.contentDocument;
        doc.open(); doc.write(html); doc.close();
        setupFrame(doc);
        frame.contentWindow.scrollTo(0, y);
        frame.contentWindow.addEventListener('load', function () {
          if (!pendingScroll) frame.contentWindow.scrollTo(0, y);
          markSelInFrame(!!pendingScroll); pendingScroll = null;
        }, { once: true });
        markSelInFrame(!!pendingScroll);
      })
      .catch(function (e) { toast('שגיאה בטעינת התצוגה. ייתכן שפג תוקף ההתחברות.', true); console.error(e); })
      .then(function () { clearTimeout(lt); $('#bd-loading').hidden = true; });
  }

  var FRAME_CSS =
    '[data-bi]{cursor:pointer;scroll-margin-top:90px}' +
    '[data-bi]:hover{outline:2px dashed ' + 'var(--accent)' + ';outline-offset:-2px}' +
    '[data-bi].bd-sel{outline:2px solid var(--accent);outline-offset:-2px}' +
    '[data-bi]:hover>.bd-lbl,[data-bi].bd-sel>.bd-lbl{display:block}' +
    '.bd-lbl{display:none;position:absolute;top:0;left:0;z-index:60;background:var(--accent);color:#fff;font:600 12px/1 system-ui;padding:5px 8px;border-radius:0 0 6px 0;pointer-events:none;direction:rtl}' +
    '.bd-tb{position:absolute;top:0;right:0;z-index:61;display:flex;gap:2px;background:var(--accent);border-radius:0 0 0 8px;padding:3px}' +
    '.bd-tb button{all:unset;cursor:pointer;color:#fff;font:600 14px/1 system-ui;width:28px;height:26px;display:grid;place-items:center;border-radius:5px}' +
    '.bd-tb button:hover{background:rgba(0,0,0,.25)}' +
    '.bd-drop{position:absolute;left:12px;right:12px;height:4px;margin-top:-2px;background:var(--accent);border-radius:4px;z-index:99;pointer-events:none;box-shadow:0 0 0 3px rgba(255,255,255,.35)}' +
    '.bd-drop::before{content:"שחררו כאן";position:absolute;left:50%;top:-12px;transform:translateX(-50%);background:var(--accent);color:#fff;font:600 12px/1 system-ui;padding:5px 10px;border-radius:99px;direction:rtl}' +
    '@media (min-width:761px){.hide-d{display:block!important;opacity:.35}}' +
    '@media (max-width:760px){.hide-m{display:block!important;opacity:.35}}' +
    '.site-header{position:relative!important}' +
    '@media (max-width:760px){.site-nav{display:none!important}}';

  function setupFrame(doc) {
    var st = doc.createElement('style'); st.textContent = FRAME_CSS; doc.head.appendChild(st);

    $$('[data-bi]', doc).forEach(function (sec) {
      sec.setAttribute('draggable', 'true');
      var lbl = doc.createElement('div'); lbl.className = 'bd-lbl'; lbl.textContent = sec.getAttribute('data-bl');
      sec.appendChild(lbl);
    });

    // Clicks select blocks; nothing navigates or submits inside the editor
    doc.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      var act = e.target.closest && e.target.closest('[data-act]');
      var sec = e.target.closest && e.target.closest('[data-bi]');
      if (act && sec) {
        var id = state.blocks[+sec.dataset.bi].id;
        var a = act.dataset.act;
        if (a === 'up') moveBy(id, -1);
        if (a === 'down') moveBy(id, 1);
        if (a === 'dup') dupBlock(id);
        if (a === 'del') delBlock(id);
        return;
      }
      if (sec) select(state.blocks[+sec.dataset.bi].id, false);
      else select(null);
    }, true);
    doc.addEventListener('submit', function (e) { e.preventDefault(); }, true);
    doc.addEventListener('keydown', onKey);

    // Drag existing blocks inside the preview
    doc.addEventListener('dragstart', function (e) {
      var sec = e.target.closest && e.target.closest('[data-bi]');
      if (!sec) return;
      drag = { kind: 'move', id: state.blocks[+sec.dataset.bi].id };
      e.dataTransfer.effectAllowed = 'move';
      try { e.dataTransfer.setData('text/plain', 'move'); } catch (x) {}
    });
    doc.addEventListener('dragover', function (e) {
      if (!drag) return;
      e.preventDefault();
      e.dataTransfer.dropEffect = drag.kind === 'new' ? 'copy' : 'move';
      showLine(doc, frameIndex(doc, e.clientY));
    });
    doc.addEventListener('dragleave', function (e) { if (!e.relatedTarget) hideLine(doc); });
    doc.addEventListener('drop', function (e) {
      if (!drag) return;
      e.preventDefault();
      var i = frameIndex(doc, e.clientY);
      hideLine(doc); applyDrop(i);
    });
    doc.addEventListener('dragend', function () { hideLine(doc); drag = null; });
  }

  function visibleSections(doc) {
    return $$('[data-bi]', doc).filter(function (s) { return s.getBoundingClientRect().height > 0; });
  }
  function frameIndex(doc, y) {
    var secs = visibleSections(doc);
    for (var i = 0; i < secs.length; i++) {
      var r = secs[i].getBoundingClientRect();
      if (y < r.top + r.height / 2) return +secs[i].dataset.bi;
    }
    return state.blocks.length;
  }
  function showLine(doc, i) {
    var line = doc.querySelector('.bd-drop');
    if (!line) { line = doc.createElement('div'); line.className = 'bd-drop'; doc.body.appendChild(line); }
    var win = doc.defaultView, top;
    var target = doc.querySelector('[data-bi="' + i + '"]');
    if (target && target.getBoundingClientRect().height > 0) top = target.getBoundingClientRect().top;
    else {
      var secs = visibleSections(doc), empty = doc.querySelector('[data-empty]');
      if (secs.length) top = secs[secs.length - 1].getBoundingClientRect().bottom;
      else if (empty) top = empty.getBoundingClientRect().top + 40;
      else top = 80;
    }
    line.style.top = (top + win.scrollY) + 'px';
  }
  function hideLine(doc) { var l = doc.querySelector('.bd-drop'); if (l) l.remove(); }
  function applyDrop(i) {
    var d = drag; drag = null;
    if (!d) return;
    if (d.kind === 'new') addBlock(d.type, i);
    else moveBlock(d.id, i);
  }

  function markSelInFrame(scroll) {
    var doc = $('#bd-frame').contentDocument;
    if (!doc || !doc.body) return;
    $$('.bd-sel', doc).forEach(function (s) { s.classList.remove('bd-sel'); });
    $$('.bd-tb', doc).forEach(function (t) { t.remove(); });
    var i = idx(state.sel);
    if (i < 0) return;
    var sec = doc.querySelector('[data-bi="' + i + '"]');
    if (!sec) return;
    sec.classList.add('bd-sel');
    var tb = doc.createElement('div');
    tb.className = 'bd-tb';
    tb.innerHTML = '<button data-act="up" title="למעלה">↑</button><button data-act="down" title="למטה">↓</button>' +
      '<button data-act="dup" title="שכפול">⧉</button><button data-act="del" title="מחיקה">✕</button>';
    sec.appendChild(tb);
    if (scroll) sec.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  /* ---------------- panel: palette ---------------- */
  function renderPalette() {
    var box = $('#bd-palette');
    box.innerHTML = '';
    var q = ($('#bd-search').value || '').trim().toLowerCase();
    Object.keys(GROUPS).forEach(function (g) {
      var items = Object.keys(C.types).filter(function (k) {
        var t = C.types[k];
        return t.group === g && (!q || t.label.toLowerCase().indexOf(q) >= 0 || k.indexOf(q) >= 0);
      });
      if (!items.length) return;
      box.appendChild(h('h3', { class: 'bd-group', text: GROUPS[g] }));
      var grid = h('div', { class: 'bd-items' });
      items.forEach(function (k) {
        var t = C.types[k];
        grid.appendChild(h('button', {
          class: 'bd-item', draggable: 'true', title: 'גררו לעמוד או לחצו להוספה',
          ondragstart: function (e) { drag = { kind: 'new', type: k }; e.dataTransfer.effectAllowed = 'copy'; try { e.dataTransfer.setData('text/plain', k); } catch (x) {} },
          ondragend: function () { drag = null; var d = $('#bd-frame').contentDocument; if (d) hideLine(d); clearLayerDrop(); },
          onclick: function () { addBlock(k); }
        }, [h('span', { class: 'bd-item-icon', text: t.icon }), h('span', { text: t.label })]));
      });
      box.appendChild(grid);
    });
  }

  /* ---------------- panel: layers ---------------- */
  function renderLayers() {
    var ol = $('#bd-layers');
    ol.innerHTML = '';
    if (!state.blocks.length) ol.appendChild(h('li', { class: 'bd-layer-empty', text: 'העמוד ריק. הוסיפו רכיבים מהלשונית "רכיבים".' }));
    state.blocks.forEach(function (b, i) {
      var t = C.types[b.type];
      var li = h('li', {
        class: 'bd-layer' + (b.id === state.sel ? ' active' : ''), draggable: 'true', 'data-i': i,
        onclick: function (e) { if (!e.target.closest('button')) select(b.id, true); },
        ondragstart: function (e) { drag = { kind: 'move', id: b.id }; e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', 'move'); } catch (x) {} },
        ondragend: function () { drag = null; clearLayerDrop(); }
      }, [
        h('span', { class: 'bd-handle', text: '⠿' }),
        h('span', { class: 'bd-layer-icon', text: t.icon }),
        h('span', { class: 'bd-layer-text' }, [h('strong', { text: t.label }), h('small', { class: 'bd-sum', text: blockSummary(b) })]),
        h('button', { class: 'bd-mini', title: 'שכפול', text: '⧉', onclick: function () { dupBlock(b.id); } }),
        h('button', { class: 'bd-mini bd-danger', title: 'מחיקה', text: '✕', onclick: function () { delBlock(b.id); } })
      ]);
      ol.appendChild(li);
    });
  }
  function renderLayerLabels() {
    $$('#bd-layers .bd-layer').forEach(function (li) {
      var b = state.blocks[+li.dataset.i];
      if (b) $('.bd-sum', li).textContent = blockSummary(b);
    });
  }
  function layerIndex(y) {
    var lis = $$('#bd-layers .bd-layer');
    for (var i = 0; i < lis.length; i++) {
      var r = lis[i].getBoundingClientRect();
      if (y < r.top + r.height / 2) return i;
    }
    return lis.length;
  }
  function clearLayerDrop() { $$('#bd-layers .drop-before, #bd-layers.drop-end').forEach(function (n) { n.classList.remove('drop-before', 'drop-end'); }); }
  (function () {
    var ol = $('#bd-layers');
    ol.addEventListener('dragover', function (e) {
      if (!drag) return;
      e.preventDefault();
      clearLayerDrop();
      var i = layerIndex(e.clientY), lis = $$('.bd-layer', ol);
      if (lis[i]) lis[i].classList.add('drop-before'); else ol.classList.add('drop-end');
    });
    ol.addEventListener('dragleave', function (e) { if (!ol.contains(e.relatedTarget)) clearLayerDrop(); });
    ol.addEventListener('drop', function (e) {
      if (!drag) return;
      e.preventDefault();
      var i = layerIndex(e.clientY);
      clearLayerDrop(); applyDrop(i);
    });
  })();

  /* ---------------- panel: block editor ---------------- */
  function renderEditor() {
    var b = cur();
    $('#bd-view-main').hidden = !!b;
    $('#bd-view-edit').hidden = !b;
    if (!b) return;
    var t = C.types[b.type];
    $('#bd-edit-title').textContent = t.icon + '  ' + t.label;
    $$('[data-etab]').forEach(function (x) { x.classList.toggle('active', x.dataset.etab === state.etab); });
    $('#bd-fields-content').hidden = state.etab !== 'content';
    $('#bd-fields-style').hidden = state.etab !== 'style';
    fillFields($('#bd-fields-content'), t.fields, b);
    fillFields($('#bd-fields-style'), C.style, b);
  }

  function fillFields(box, fields, b) {
    box.innerHTML = '';
    fields.forEach(function (f) { box.appendChild(fieldRow(f, b)); });
    applyShowIf(box, b);
  }
  function applyShowIf(box, b) {
    $$('[data-show-if]', box).forEach(function (row) {
      var c = row.dataset.showIf.split('=');
      row.hidden = String(b.data[c[0]]) !== c[1];
    });
  }

  function fieldRow(f, b) {
    var v = b.data[f.name];
    var id = 'f_' + f.name;
    var row = h('div', { class: 'bd-field bd-f-' + f.type });
    if (f.show_if) row.setAttribute('data-show-if', f.show_if[0] + '=' + f.show_if[1]);
    var label = h('label', { for: id, text: f.label });
    var input;
    var onText = function (e) { setField(f.name, e.target.value, true); };

    switch (f.type) {
      case 'richtext':
        input = h('textarea', { id: id, dir: C.lang === 'he' ? 'rtl' : 'ltr', oninput: onText });
        input.value = v || '';
        row.appendChild(label);
        row.appendChild(input);
        if (window.RTE) window.RTE.attach(input, { csrf: C.csrf, upload: C.urls.upload, compact: true });
        return withHelp(row, f);
      case 'textarea':
      case 'markdown':
        input = h('textarea', { id: id, rows: f.rows || (f.type === 'markdown' ? 8 : 3), dir: 'auto', oninput: onText });
        input.value = v || '';
        break;
      case 'select':
        input = h('select', { id: id, onchange: function (e) { setField(f.name, e.target.value); applyShowIf(row.parentNode, b); } });
        Object.keys(f.options).forEach(function (k) {
          var o = h('option', { value: k, text: f.options[k] }); if (String(v) === k) o.selected = true; input.appendChild(o);
        });
        break;
      case 'game':
        input = h('select', { id: id, onchange: function (e) { setField(f.name, e.target.value); } });
        C.games.forEach(function (g) { var o = h('option', { value: g.value, text: g.label }); if (String(v || '') === g.value) o.selected = true; input.appendChild(o); });
        break;
      case 'number':
        input = h('input', { id: id, type: 'number', min: f.min, max: f.max, oninput: function (e) { var n = parseInt(e.target.value, 10); if (!isNaN(n)) setField(f.name, n, true); } });
        input.value = v;
        break;
      case 'bool':
        input = h('input', { id: id, type: 'checkbox', onchange: function (e) { setField(f.name, e.target.checked); } });
        input.checked = !!v;
        return h('div', { class: 'bd-field bd-f-bool' }, [h('label', { class: 'bd-switch' }, [input, h('span', { class: 'bd-switch-ui' }), h('span', { text: f.label })])]);
      case 'color':
        input = h('input', { id: id, type: 'color', oninput: function (e) { setField(f.name, e.target.value, true); } });
        input.value = v || '#000000';
        break;
      case 'image':
        return withHelp(imageField(f, b, label), f);
      case 'images':
        return withHelp(imagesField(f, b, label), f);
      case 'url':
        input = h('input', { id: id, type: 'text', dir: 'ltr', placeholder: 'https://', oninput: onText });
        input.value = v || '';
        break;
      default:
        input = h('input', { id: id, type: 'text', dir: 'auto', oninput: onText });
        input.value = v || '';
    }
    row.appendChild(label); row.appendChild(input);
    if (f.type === 'markdown') row.appendChild(h('p', { class: 'bd-help', text: '## כותרת · **מודגש** · *נטוי* · - רשימה · [קישור](https://...) · שורה ריקה = פסקה חדשה' }));
    return withHelp(row, f);
  }
  function withHelp(row, f) { if (f.help) row.appendChild(h('p', { class: 'bd-help', text: f.help })); return row; }

  function upload(file) {
    var fd = new FormData();
    fd.append('_csrf', C.csrf); fd.append('file', file);
    return fetch(C.urls.upload, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (!j.ok) throw new Error(j.error || 'ההעלאה נכשלה'); return j.path; });
  }
  function fileInput(multiple, onFiles) {
    return h('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif', multiple: multiple, hidden: true,
      onchange: function (e) { var files = Array.prototype.slice.call(e.target.files); e.target.value = ''; if (files.length) onFiles(files); } });
  }
  function imageField(f, b, label) {
    var row = h('div', { class: 'bd-field bd-f-image' }, [label]);
    var v = b.data[f.name];
    var fi = fileInput(false, function (files) {
      row.classList.add('busy');
      upload(files[0]).then(function (p) { setField(f.name, p); renderEditor(); })
        .catch(function (e) { toast(e.message, true); row.classList.remove('busy'); });
    });
    var preview = v ? h('img', { src: C.urls.base + v, alt: '' }) : h('div', { class: 'bd-img-empty', text: 'אין תמונה' });
    row.appendChild(h('div', { class: 'bd-img' }, [preview]));
    row.appendChild(h('div', { class: 'bd-img-actions' }, [
      h('button', { class: 'bd-btn', type: 'button', text: v ? 'החלפה' : 'העלאת תמונה', onclick: function () { fi.click(); } }),
      v ? h('button', { class: 'bd-btn bd-danger', type: 'button', text: 'הסרה', onclick: function () { setField(f.name, ''); renderEditor(); } }) : null,
      fi
    ]));
    return row;
  }
  function imagesField(f, b, label) {
    var row = h('div', { class: 'bd-field bd-f-images' }, [label]);
    var list = (b.data[f.name] || []).slice();
    var grid = h('div', { class: 'bd-thumbs' });
    list.forEach(function (p, i) {
      grid.appendChild(h('div', { class: 'bd-thumb' }, [
        h('img', { src: C.urls.base + p, alt: '' }),
        h('button', { type: 'button', title: 'הסרה', text: '✕', onclick: function () { var l = list.slice(); l.splice(i, 1); setField(f.name, l); renderEditor(); } })
      ]));
    });
    var fi = fileInput(true, function (files) {
      row.classList.add('busy');
      var added = [];
      files.reduce(function (p, file) {
        return p.then(function () { return upload(file).then(function (path) { added.push(path); }); });
      }, Promise.resolve())
        .catch(function (e) { toast(e.message, true); })
        .then(function () { if (added.length) setField(f.name, (b.data[f.name] || []).concat(added)); renderEditor(); });
    });
    row.appendChild(grid);
    row.appendChild(h('button', { class: 'bd-btn', type: 'button', text: '+ הוספת תמונות', onclick: function () { fi.click(); } }));
    row.appendChild(fi);
    return row;
  }

  /* ---------------- save ---------------- */
  var saving = false;
  function save() {
    if (saving) return;
    saving = true;
    var btn = $('#bd-save'); btn.disabled = true; btn.textContent = 'שומר…';
    var fd = new FormData();
    fd.append('_csrf', C.csrf); fd.append('blocks', JSON.stringify(state.blocks));
    fetch(C.urls.save, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) throw new Error();
        state.dirty = false;
        var s = $('#bd-status'); s.textContent = 'נשמר'; s.className = 'bd-status';
        toast('העמוד נשמר ✓');
      })
      .catch(function () { toast('השמירה נכשלה. בדקו שאתם עדיין מחוברים.', true); })
      .then(function () { saving = false; btn.disabled = false; btn.textContent = 'שמירה'; });
  }

  /* ---------------- keyboard & chrome ---------------- */
  function isTyping(e) { var t = e.target; return t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable); }
  function onKey(e) {
    var mod = e.metaKey || e.ctrlKey;
    if (mod && e.key.toLowerCase() === 's') { e.preventDefault(); save(); return; }
    if (isTyping(e)) return;
    if (mod && e.key.toLowerCase() === 'z') { e.preventDefault(); if (e.shiftKey) redo(); else undo(); return; }
    if (mod && e.key.toLowerCase() === 'y') { e.preventDefault(); redo(); return; }
    if (e.key === 'Escape') select(null);
    if ((e.key === 'Delete' || e.key === 'Backspace') && state.sel) { e.preventDefault(); delBlock(state.sel); }
  }
  document.addEventListener('keydown', onKey);

  $$('[data-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      $$('[data-tab]').forEach(function (x) { x.classList.toggle('active', x === btn); });
      $('#bd-pane-add').hidden = btn.dataset.tab !== 'add';
      $('#bd-pane-layers').hidden = btn.dataset.tab !== 'layers';
    });
  });
  $$('[data-etab]').forEach(function (btn) {
    btn.addEventListener('click', function () { state.etab = btn.dataset.etab; renderEditor(); });
  });
  $$('[data-device]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      $$('[data-device]').forEach(function (x) { x.classList.toggle('active', x === btn); });
      $('#bd-frame-wrap').className = 'bd-frame-wrap dev-' + btn.dataset.device;
    });
  });
  $('#bd-edit-back').addEventListener('click', function () { select(null); });
  $('#bd-dup').addEventListener('click', function () { if (state.sel) dupBlock(state.sel); });
  $('#bd-del').addEventListener('click', function () { if (state.sel) delBlock(state.sel); });
  $('#bd-undo').addEventListener('click', undo);
  $('#bd-redo').addEventListener('click', redo);
  $('#bd-save').addEventListener('click', save);
  $('#bd-search').addEventListener('input', renderPalette);
  var copyBtn = $('#bd-copy-en');
  if (copyBtn) copyBtn.addEventListener('click', function () {
    if (!C.englishBlocks) return;
    if (state.blocks.length && !confirm('העיצוב בעברית יוחלף בהעתק של העיצוב באנגלית. להמשיך? (אפשר לבטל עם ↶)')) return;
    checkpoint();
    state.blocks = C.englishBlocks.map(function (b) { var c = clone(b); c.id = uid(); return c; });
    state.sel = null;
    afterStructural();
  });
  window.addEventListener('beforeunload', function (e) { if (state.dirty) { e.preventDefault(); e.returnValue = ''; } });

  // Dropping on the canvas margins (outside the iframe) appends to the end
  $('#bd-canvas').addEventListener('dragover', function (e) { if (drag && e.target.id === 'bd-canvas') e.preventDefault(); });
  $('#bd-canvas').addEventListener('drop', function (e) { if (drag && e.target.id === 'bd-canvas') { e.preventDefault(); applyDrop(state.blocks.length); } });

  renderPalette();
  renderLayers();
  renderEditor();
  updateHistBtns();
  refresh(true);
})();
