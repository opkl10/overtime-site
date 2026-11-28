/* Visual text editor for the admin panel (no external libraries).
 * Turns every <textarea class="rte-source"> into a WYSIWYG editor. The HTML is
 * cleaned again on the server, so this only has to be convenient, not secure. */
(function () {
  'use strict';
  var sources = document.querySelectorAll('textarea.rte-source');

  var ALLOWED = { P:1, H2:1, H3:1, H4:1, BLOCKQUOTE:1, UL:1, OL:1, LI:1, BR:1, HR:1, STRONG:1, B:1, EM:1, I:1, U:1, S:1, DEL:1,
    CODE:1, PRE:1, A:1, IMG:1, FIGURE:1, FIGCAPTION:1, DIV:1, IFRAME:1, MARK:1, TABLE:1, THEAD:1, TBODY:1, TR:1, TH:1, TD:1 };
  var DROP = { SCRIPT:1, STYLE:1, META:1, LINK:1, TITLE:1, OBJECT:1, EMBED:1, FORM:1, INPUT:1, BUTTON:1, SELECT:1, TEXTAREA:1, NOSCRIPT:1, SVG:1 };

  function ytEmbed(url) {
    var m = String(url).match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
    if (m) return 'https://www.youtube-nocookie.com/embed/' + m[1] + '?rel=0';
    m = String(url).match(/vimeo\.com\/(?:video\/)?(\d+)/);
    return m ? 'https://player.vimeo.com/video/' + m[1] : null;
  }

  /** Clean pasted HTML (Word, Google Docs, websites) down to simple formatting. */
  function cleanPasted(html) {
    var doc = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html');
    var root = doc.body.firstChild;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 3) return;
        if (n.nodeType !== 1) { n.remove(); return; }
        var tag = n.tagName;
        if (DROP[tag]) { n.remove(); return; }
        if (tag === 'H1') { var h = doc.createElement('h2'); while (n.firstChild) h.appendChild(n.firstChild); n.replaceWith(h); n = h; tag = 'H2'; }
        if (!ALLOWED[tag] || tag === 'IFRAME' || tag === 'DIV') {
          walk(n);
          var isBlock = /^(DIV|SECTION|ARTICLE|HEADER|FOOTER|TABLE|TR)$/.test(tag);
          while (n.firstChild) n.parentNode.insertBefore(n.firstChild, n);
          if (isBlock) n.parentNode.insertBefore(doc.createElement('br'), n);
          n.remove();
          return;
        }
        Array.prototype.slice.call(n.attributes).forEach(function (a) {
          if (!((tag === 'A' && a.name === 'href') || (tag === 'IMG' && (a.name === 'src' || a.name === 'alt')))) n.removeAttribute(a.name);
        });
        walk(n);
      });
    })(root);
    return root.innerHTML;
  }

  function btn(label, title, onClick, cls) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'rte-btn' + (cls ? ' ' + cls : '');
    b.innerHTML = label;
    b.title = title;
    b.setAttribute('aria-label', title);
    b.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the text selection
    b.addEventListener('click', onClick);
    return b;
  }

  /** Turn a textarea into a visual editor. opts: {csrf, upload, compact} */
  function attach(ta, opts) {
    opts = opts || {};
    var csrf = opts.csrf || (document.querySelector('input[name="_csrf"]') || {}).value || '';
    var upload = opts.upload || window.RTE_UPLOAD_URL || '';
    var dir = ta.getAttribute('dir') || 'auto';
    var wrap = document.createElement('div');
    wrap.className = 'rte';
    var bar = document.createElement('div');
    bar.className = 'rte-bar';
    var ed = document.createElement('div');
    ed.className = 'rte-area prose-admin';
    ed.contentEditable = 'true';
    ed.setAttribute('dir', dir);
    ed.setAttribute('role', 'textbox');
    ed.setAttribute('aria-multiline', 'true');
    ed.dataset.placeholder = 'כתבו כאן…';
    ed.innerHTML = ta.value;
    var status = document.createElement('div');
    status.className = 'rte-status';
    ta.style.display = 'none';
    ta.parentNode.insertBefore(wrap, ta);
    wrap.appendChild(bar);
    wrap.appendChild(ed);
    wrap.appendChild(ta);
    wrap.appendChild(status);
    var sourceMode = false;

    function protectEmbeds() { ed.querySelectorAll('.video').forEach(function (v) { v.contentEditable = 'false'; }); }
    protectEmbeds();

    function sync(silent) {
      if (sourceMode) return;
      var clone = ed.cloneNode(true);
      clone.querySelectorAll('[contenteditable]').forEach(function (n) { n.removeAttribute('contenteditable'); });
      var html = clone.innerHTML.replace(/<p><br><\/p>\s*$/i, '').trim();
      if (html === '<br>') html = '';
      if (ta.value !== html) {
        ta.value = html;
        if (silent !== true) ta.dispatchEvent(new Event('input', { bubbles: true })); // marks the form as changed
      }
      var words = (ed.innerText || '').trim().split(/\s+/).filter(Boolean).length;
      status.textContent = words + ' מילים';
      wrap.classList.toggle('is-empty', !ed.textContent.trim() && !ed.querySelector('img,iframe,hr'));
    }
    function cmd(name, value) { ed.focus(); document.execCommand(name, false, value || null); sync(); }
    function block(tag) {
      ed.focus();
      var cur = currentBlock();
      if (cur && cur.tagName.toLowerCase() === tag) tag = 'p'; // toggle off
      document.execCommand('formatBlock', false, '<' + tag + '>');
      sync();
    }
    function currentBlock() {
      var sel = window.getSelection();
      if (!sel.rangeCount) return null;
      var n = sel.anchorNode;
      while (n && n !== ed) {
        if (n.nodeType === 1 && /^(P|H2|H3|H4|BLOCKQUOTE|LI|FIGURE|PRE)$/.test(n.tagName)) return n;
        n = n.parentNode;
      }
      return null;
    }
    function align(cls) {
      var b = currentBlock();
      if (!b) { cmd('formatBlock', '<p>'); b = currentBlock(); }
      if (!b) return;
      if (b.tagName === 'LI') b = b.closest('ul,ol') || b;
      ['ta-left', 'ta-center', 'ta-right'].forEach(function (c) { b.classList.remove(c); });
      if (cls) b.classList.add(cls);
      if (!b.className) b.removeAttribute('class');
      sync();
    }
    function link() {
      var sel = window.getSelection();
      var existing = sel.anchorNode && sel.anchorNode.parentElement && sel.anchorNode.parentElement.closest('a');
      var url = prompt('כתובת הקישור (https://...)', existing ? existing.getAttribute('href') : 'https://');
      if (url === null) return;
      url = url.trim();
      if (!url || url === 'https://') { cmd('unlink'); return; }
      if (!/^(https?:\/\/|mailto:|\/|#)/i.test(url)) url = 'https://' + url;
      if (sel.isCollapsed && !existing) {
        cmd('insertHTML', '<a href="' + url.replace(/"/g, '&quot;') + '">' + url.replace(/</g, '&lt;') + '</a>&nbsp;');
      } else {
        cmd('createLink', url);
      }
    }
    function highlight() {
      ed.focus();
      var sel = window.getSelection();
      if (!sel.rangeCount) return;
      var anc = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement);
      var mark = anc && anc.closest('mark');
      if (mark && ed.contains(mark)) {           // remove highlight
        while (mark.firstChild) mark.parentNode.insertBefore(mark.firstChild, mark);
        mark.remove();
      } else if (!sel.isCollapsed) {
        var r = sel.getRangeAt(0), m = document.createElement('mark');
        try { r.surroundContents(m); } catch (e) { m.appendChild(r.extractContents()); r.insertNode(m); }
      }
      sync();
    }
    function lead() {
      var b = currentBlock();
      if (!b || b.tagName !== 'P') { cmd('formatBlock', '<p>'); b = currentBlock(); }
      if (b) { b.classList.toggle('lead'); if (!b.className) b.removeAttribute('class'); }
      sync();
    }
    function buttonLink() {
      var sel = window.getSelection();
      var text = sel && !sel.isCollapsed ? sel.toString() : '';
      text = prompt('הטקסט על הכפתור', text || 'למידע נוסף');
      if (!text) return;
      var url = prompt('לאן הכפתור מוביל? (https://...)', 'https://');
      if (!url || url === 'https://') return;
      if (!/^(https?:\/\/|mailto:|\/|#)/i.test(url)) url = 'https://' + url;
      var esc = function (s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;'); };
      cmd('insertHTML', '<p><a class="btn btn-primary" href="' + esc(url) + '">' + esc(text) + '</a></p><p><br></p>');
    }
    function table() {
      var spec = prompt('כמה שורות ועמודות? (שורות x עמודות)', '3x3');
      if (!spec) return;
      var m = String(spec).match(/(\d+)\s*[x×*]\s*(\d+)/i);
      var rows = Math.min(30, Math.max(1, m ? +m[1] : 3)), cols = Math.min(8, Math.max(1, m ? +m[2] : 3));
      var h = '<table><thead><tr>';
      for (var c = 0; c < cols; c++) h += '<th>כותרת</th>';
      h += '</tr></thead><tbody>';
      for (var r = 1; r < rows; r++) { h += '<tr>'; for (var c2 = 0; c2 < cols; c2++) h += '<td><br></td>'; h += '</tr>'; }
      h += '</tbody></table><p><br></p>';
      cmd('insertHTML', h);
    }
    function uploadImage() {
      var input = document.createElement('input');
      input.type = 'file';
      input.accept = 'image/jpeg,image/png,image/webp,image/gif';
      input.onchange = function () {
        var file = input.files[0];
        if (!file) return;
        var range = window.getSelection().rangeCount ? window.getSelection().getRangeAt(0).cloneRange() : null;
        status.textContent = 'מעלה תמונה…';
        wrap.classList.add('busy');
        var fd = new FormData();
        fd.append('_csrf', csrf);
        fd.append('file', file);
        fetch(upload, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            if (!j.ok) throw new Error(j.error || 'ההעלאה נכשלה');
            ed.focus();
            if (range) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(range); }
            var alt = (prompt('תיאור קצר של התמונה (לנגישות ולגוגל)', '') || '').replace(/"/g, '&quot;').replace(/</g, '&lt;');
            document.execCommand('insertHTML', false, '<figure><img src="' + j.path + '" alt="' + alt + '"><figcaption>' + '</figcaption></figure><p><br></p>');
            sync();
          })
          .catch(function (e) { alert(e.message); })
          .then(function () { wrap.classList.remove('busy'); sync(); });
      };
      input.click();
    }
    function video() {
      var url = prompt('קישור ל-YouTube או Vimeo');
      if (!url) return;
      var src = ytEmbed(url);
      if (!src) { alert('זה לא נראה כמו קישור של YouTube או Vimeo.'); return; }
      cmd('insertHTML', '<div class="video" contenteditable="false"><iframe src="' + src + '" allowfullscreen></iframe></div><p><br></p>');
      protectEmbeds();
    }
    function toggleSource() {
      sourceMode = !sourceMode;
      if (sourceMode) {
        sync();
        ta.style.display = '';
        ta.classList.add('rte-code');
        ed.style.display = 'none';
      } else {
        ed.innerHTML = ta.value;
        protectEmbeds();
        ta.style.display = 'none';
        ed.style.display = '';
        sync();
      }
      wrap.classList.toggle('source', sourceMode);
    }

    var groups = [
      [btn('¶', 'פסקה רגילה', function () { block('p'); }), btn('H2', 'כותרת', function () { block('h2'); }), btn('H3', 'כותרת משנה', function () { block('h3'); })],
      [btn('<b>B</b>', 'מודגש (Ctrl+B)', function () { cmd('bold'); }), btn('<i>I</i>', 'נטוי (Ctrl+I)', function () { cmd('italic'); }),
        btn('<u>U</u>', 'קו תחתון (Ctrl+U)', function () { cmd('underline'); }), btn('<s>S</s>', 'קו חוצה', function () { cmd('strikeThrough'); })],
      [btn('<mark>A</mark>', 'הדגשה בצבע (סמנו טקסט)', highlight), btn('A+', 'פסקת פתיחה גדולה', lead)],
      [btn('•≡', 'רשימה', function () { cmd('insertUnorderedList'); }), btn('1.', 'רשימה ממוספרת', function () { cmd('insertOrderedList'); }),
        btn('❝', 'ציטוט', function () { block('blockquote'); }), btn('▦', 'טבלה', table)],
      [btn('⇤', 'יישור לתחילת השורה', function () { align(''); }), btn('↔', 'יישור למרכז', function () { align('ta-center'); }), btn('⇥', 'יישור לסוף השורה', function () { align('ta-right'); })],
      [btn('🔗', 'קישור (Ctrl+K)', link), btn('⛓̸', 'הסרת קישור', function () { cmd('unlink'); }), btn('⬭', 'כפתור עם קישור', buttonLink)],
      [btn('🖼', 'הוספת תמונה', uploadImage), btn('▶', 'הוספת סרטון YouTube / Vimeo', video), btn('―', 'קו מפריד', function () { cmd('insertHorizontalRule'); })],
      [btn('↶', 'ביטול (Ctrl+Z)', function () { cmd('undo'); }), btn('↷', 'חזרה', function () { cmd('redo'); }), btn('⌫', 'ניקוי עיצוב', function () { cmd('removeFormat'); cmd('formatBlock', '<p>'); })],
      [btn('&lt;/&gt;', 'עריכת HTML', toggleSource, 'rte-src-btn')]
    ];
    groups.forEach(function (g) {
      var grp = document.createElement('div');
      grp.className = 'rte-group';
      g.forEach(function (b) { grp.appendChild(b); });
      bar.appendChild(grp);
    });

    ed.addEventListener('input', function () { sync(); });
    ed.addEventListener('blur', function () { sync(); });
    ed.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); link(); }
    });
    ed.addEventListener('paste', function (e) {
      var cd = e.clipboardData;
      if (!cd) return;
      var html = cd.getData('text/html');
      var text = cd.getData('text/plain');
      e.preventDefault();
      if (html) document.execCommand('insertHTML', false, cleanPasted(html));
      else if (/^https?:\/\/\S+$/.test(text.trim()) && ytEmbed(text.trim())) {
        document.execCommand('insertHTML', false, '<div class="video" contenteditable="false"><iframe src="' + ytEmbed(text.trim()) + '" allowfullscreen></iframe></div><p><br></p>');
        protectEmbeds();
      } else document.execCommand('insertText', false, text);
      sync();
    });
    ed.addEventListener('drop', function (e) {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) e.preventDefault(); // use the image button for files
    });
    ta.addEventListener('input', function () { if (sourceMode) { /* edited as HTML */ } });
    var form = ta.form;
    if (form) form.addEventListener('submit', function () { if (sourceMode) toggleSource(); sync(); });
    document.execCommand('defaultParagraphSeparator', false, 'p');
    if (opts.compact) wrap.classList.add('rte-compact');
    if (ta.classList.contains('rte-tall')) wrap.classList.add('rte-tall');
    sync(true);
    return { wrap: wrap, area: ed, sync: sync };
  }

  window.RTE = { attach: attach };
  Array.prototype.forEach.call(sources, function (ta) { attach(ta); });
})();
