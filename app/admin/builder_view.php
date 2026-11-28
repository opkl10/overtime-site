<?php
// Full-screen drag-and-drop page editor.

function view_builder(array $page, string $blang = 'en'): void
{
    $ownLayout = page_has_own_blocks($page, $blang);
    $games = [['value' => '', 'label' => 'אוטומטי (המשחק הראשי)']];
    foreach (rows('games', [], 'title') as $g) $games[] = ['value' => (string)$g['id'], 'label' => $g['title']];

    $types = [];
    foreach (block_types() as $k => $t) {
        $types[$k] = ['label' => $t['label'], 'icon' => $t['icon'], 'group' => $t['group'], 'fields' => $t['fields'],
            'defaults' => $blang === 'he' ? block_defaults_he($k) : block_defaults($k)];
    }
    $config = [
        'page'     => ['id' => (int)$page['id'], 'title' => $page['title'], 'isHome' => (bool)$page['is_home']],
        'lang'     => $blang,
        'blocks'   => sanitize_blocks(page_blocks($page, $blang)),
        'mainBlocks' => $blang === 'he' ? null : sanitize_blocks(page_blocks($page, 'he')),
        'copiedFromEnglish' => !$ownLayout,
        'types'    => $types,
        'style'    => block_style_fields(),
        'games'    => $games,
        'csrf'     => csrf_token(),
        'urls'     => [
            'save'     => admin_url('pages', ['a' => 'save', 'id' => $page['id'], 'lang' => $blang]),
            'preview'  => admin_url('pages', ['a' => 'preview', 'id' => $page['id'], 'lang' => $blang]),
            'upload'   => admin_url('upload'),
            'view'     => url_for_lang($blang, $page['is_home'] ? '' : $page['slug']),
            'back'     => admin_url('designer'),
            'settings' => admin_url('pages', ['a' => 'edit', 'id' => $page['id']]),
            'base'     => BASE . '/',
        ],
    ];
    ?><!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>עורך: <?= e($page['title']) ?></title>
<link rel="stylesheet" href="<?= e(asset('assets/css/builder.css')) ?>">
<style>:root{--accent:<?= accent_color() ?>}</style>
</head>
<body>
<div class="bd">
    <header class="bd-top">
        <div class="bd-top-start">
            <a class="bd-icon-btn" href="<?= e(admin_url('designer')) ?>" title="חזרה לבונה העמודים" data-leave>→</a>
            <div class="bd-title"><strong><?= e($page['title']) ?></strong><span id="bd-status" class="bd-status">שמור</span></div>
        </div>
        <div class="bd-langs" role="group" aria-label="שפה">
            <?php foreach (LANGS as $code => $info): ?>
                <a class="bd-lang<?= $code === $blang ? ' active' : '' ?>" href="<?= e(admin_url('pages', ['a' => 'builder', 'id' => $page['id'], 'lang' => $code])) ?>" data-leave><?= $code === 'en' ? 'English' : 'עברית' ?></a>
            <?php endforeach; ?>
        </div>
        <div class="bd-devices" role="group" aria-label="תצוגה">
            <button class="bd-dev active" data-device="desktop" title="מחשב">🖥</button>
            <button class="bd-dev" data-device="tablet" title="טאבלט">▯</button>
            <button class="bd-dev" data-device="mobile" title="נייד">📱</button>
        </div>
        <div class="bd-top-end">
            <button class="bd-icon-btn" id="bd-undo" title="ביטול (Ctrl+Z)" disabled>↶</button>
            <button class="bd-icon-btn" id="bd-redo" title="חזרה (Ctrl+Shift+Z)" disabled>↷</button>
            <a class="bd-btn" href="<?= e(admin_url('pages', ['a' => 'content', 'id' => $page['id'], 'lang' => $blang])) ?>" data-leave>✍️ עריכת תוכן</a>
            <a class="bd-btn" href="<?= e($config['urls']['settings']) ?>" data-leave>הגדרות עמוד</a>
            <a class="bd-btn" href="<?= e($config['urls']['view']) ?>" target="_blank">צפייה באתר ↗</a>
            <button class="bd-btn bd-primary" id="bd-save">שמירה</button>
        </div>
    </header>

    <aside class="bd-panel" id="bd-panel">
        <!-- Tabs -->
        <div class="bd-view" id="bd-view-main">
            <div class="bd-tabs">
                <button class="bd-tab active" data-tab="add">+ רכיבים</button>
                <button class="bd-tab" data-tab="layers">☰ מבנה העמוד</button>
            </div>
            <?php if ($blang !== 'he'): ?>
            <div class="bd-langnote" id="bd-langnote">
                <?php if (!$ownLayout): ?><p><strong>הגרסה באנגלית של העמוד.</strong> כרגע זה העתק של העמוד בעברית. תרגמו את הטקסטים ושמרו, ואז לעמוד באנגלית יהיה עיצוב משלו.</p>
                <?php else: ?><p><strong>הגרסה באנגלית של העמוד.</strong> יש לה עיצוב נפרד.</p><?php endif; ?>
                <button class="bd-btn" id="bd-copy-en" type="button">העתקה מחדש מהעברית</button>
                <p class="bd-hint">רכיבים כמו משחקים, חדשות וצוות מציגים אוטומטית את התוכן באנגלית מהפאנל.</p>
            </div>
            <?php endif; ?>
            <div class="bd-tabpane" id="bd-pane-add">
                <input class="bd-search" id="bd-search" type="search" placeholder="חיפוש רכיב...">
                <p class="bd-hint">גררו רכיב אל העמוד, או לחצו עליו כדי להוסיף אותו.</p>
                <div id="bd-palette"></div>
            </div>
            <div class="bd-tabpane" id="bd-pane-layers" hidden>
                <p class="bd-hint">גררו כדי לשנות את הסדר. לחיצה בוחרת רכיב לעריכה.</p>
                <ol class="bd-layers" id="bd-layers"></ol>
            </div>
        </div>
        <!-- Block editor -->
        <div class="bd-view" id="bd-view-edit" hidden>
            <div class="bd-edit-head">
                <button class="bd-icon-btn" id="bd-edit-back" title="חזרה">→</button>
                <strong id="bd-edit-title"></strong>
                <div class="bd-edit-actions">
                    <button class="bd-icon-btn" id="bd-dup" title="שכפול">⧉</button>
                    <button class="bd-icon-btn bd-danger" id="bd-del" title="מחיקה">🗑</button>
                </div>
            </div>
            <div class="bd-tabs">
                <button class="bd-tab active" data-etab="content">תוכן</button>
                <button class="bd-tab" data-etab="style">עיצוב</button>
            </div>
            <div class="bd-fields" id="bd-fields-content"></div>
            <div class="bd-fields" id="bd-fields-style" hidden></div>
        </div>
    </aside>

    <main class="bd-canvas" id="bd-canvas">
        <div class="bd-frame-wrap" id="bd-frame-wrap">
            <iframe id="bd-frame" title="תצוגה מקדימה" src="about:blank"></iframe>
        </div>
        <div class="bd-loading" id="bd-loading" hidden>טוען…</div>
    </main>
</div>
<div class="bd-toast" id="bd-toast" hidden></div>
<script>window.BUILDER = <?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= e(asset('assets/js/rte.js')) ?>"></script>
<script src="<?= e(asset('assets/js/builder.js')) ?>"></script>
</body>
</html><?php
}
