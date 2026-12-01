<?php
// Admin panel HTML (Hebrew, RTL).

function admin_head(string $title, string $active = ''): void
{
    $unread = count_rows('messages', ['is_read' => 0]);
    $nav = [
        'dashboard'   => 'לוח בקרה',
        'design'      => 'עיצוב האתר',
        'fonts'       => 'גופנים',
        'pages'       => 'עמודים',
        'designer'    => 'בונה עמודים',
        'games'       => 'משחקים',
        'posts'       => 'בלוג ועדכונים',
        'team'        => 'צוות',
        'jobs'        => 'משרות',
        'messages'    => 'הודעות',
        'subscribers' => 'ניוזלטר',
        'cdkeys'      => 'מפתחות משחק',
        'settings'    => 'הגדרות האתר',
        'translate'   => 'תרגום לאנגלית',
        'users'       => 'משתמשים',
        'update'      => 'עדכון מערכת',
    ];
    ?><!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · ניהול <?= e(setting('studio_name')) ?></title>
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
<style>:root{--accent:<?= accent_color() ?>}</style>
</head>
<body>
<div class="admin">
    <aside class="sidebar">
        <a class="sb-brand" href="<?= e(admin_url()) ?>"><span class="dot"></span><?= e(setting('studio_name')) ?></a>
        <button class="sb-toggle" aria-label="תפריט" onclick="document.body.classList.toggle('nav-open')">☰</button>
        <nav>
            <?php foreach ($nav as $k => $label): ?>
                <a href="<?= e(admin_url($k === 'dashboard' ? '' : $k)) ?>"<?= $active === $k ? ' class="active"' : '' ?>>
                    <?= e($label) ?>
                    <?php if ($k === 'messages' && $unread): ?><span class="count"><?= $unread ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sb-foot">
            <a href="<?= e(url()) ?>" target="_blank">← צפייה באתר</a>
            <form method="post" action="<?= e(admin_url('logout')) ?>"><?= csrf_field() ?>
                <button class="linklike">התנתקות (<?= e($_SESSION['admin_name'] ?? '') ?>)</button></form>
        </div>
    </aside>
    <main class="content">
    <?php foreach (take_flashes() as [$type, $msg]): ?>
        <div class="flash flash-<?= e($type) ?>"><?= e($msg) ?></div>
    <?php endforeach;
}

function admin_foot(): void
{
    ?>
    </main>
</div>
<script>window.RTE_UPLOAD_URL = <?= json_encode(admin_url('upload')) ?>;</script>
<script src="<?= e(asset('assets/js/rte.js')) ?>"></script>
<script src="<?= e(asset('assets/js/admin.js')) ?>"></script>
</body>
</html><?php
}

function view_login(string $error): void
{
    ?><!doctype html>
<html lang="he" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>כניסה לניהול</title><link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
<style>:root{--accent:<?= accent_color() ?>}</style></head>
<body class="login-page">
<form method="post" action="<?= e(admin_url('login')) ?>" class="login-box">
    <h1><?= e(setting('studio_name')) ?></h1>
    <p class="muted">כניסה לפאנל הניהול</p>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label>שם משתמש<input name="username" required autofocus autocomplete="username" dir="ltr"></label>
    <label>סיסמה<input type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
    <button class="btn btn-primary btn-block">כניסה</button>
    <a class="small muted" href="<?= e(url()) ?>">← חזרה לאתר</a>
</form>
</body></html><?php
}

function view_setup(array $errors): void
{
    ?><!doctype html>
<html lang="he" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>כניסה ראשונה</title>
<style><?= str_replace('</', '<\\/', (string)@file_get_contents(ROOT . '/assets/css/admin.css')) ?></style>
<style>:root{--accent:<?= accent_color() ?>}</style></head>
<body class="login-page">
<form method="post" action="<?= e(admin_url('setup')) ?>" class="login-box">
    <h1>🎮 ברוכים הבאים</h1>
    <p class="muted">זו הכניסה הראשונה לניהול האתר. בחרו שם משתמש וסיסמה. איתם תיכנסו מעכשיו.</p>
    <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="pretty" id="pretty" value="0">
    <label>שם משתמש<input name="username" value="<?= e($_POST['username'] ?? 'admin') ?>" required dir="ltr" autocomplete="username"></label>
    <label>סיסמה (לפחות 10 תווים)<input type="password" name="password" required minlength="10" dir="ltr" autocomplete="new-password"></label>
    <label>אימות סיסמה<input type="password" name="password2" required minlength="10" dir="ltr" autocomplete="new-password"></label>
    <button class="btn btn-primary btn-block">כניסה לניהול</button>
    <a class="small muted" href="<?= e(url()) ?>">← לאתר</a>
</form>
<script>
fetch(<?= json_encode(BASE . '/__rewrite_test') ?>, {cache: 'no-store'}).then(function (r) { return r.ok ? r.text() : ''; })
  .then(function (t) { if (t.trim() === 'rewrite-ok') document.getElementById('pretty').value = '1'; }).catch(function () {});
</script>
</body></html><?php
}

function view_dashboard(): void
{
    admin_head('לוח בקרה', 'dashboard');
    $stats = [
        ['games', 'משחקים', count_rows('games')],
        ['posts', 'פוסטים', count_rows('posts')],
        ['messages', 'הודעות שלא נקראו', count_rows('messages', ['is_read' => 0])],
        ['subscribers', 'מנויים לניוזלטר', count_rows('subscribers')],
        ['jobs', 'משרות פתוחות', count_rows('jobs', ['published' => 1])],
        ['team', 'חברי צוות', count_rows('team')],
    ];
    $msgs = rows('messages', [], 'id DESC', 5);
    ?>
    <div class="page-head"><h1>שלום, <?= e($_SESSION['admin_name'] ?? '') ?> 👋</h1></div>
    <?php $av = setting('update_available'); if ($av !== '' && version_compare($av, APP_VERSION, '>')): ?>
        <div class="flash flash-success">גרסה חדשה של האתר זמינה (<?= e($av) ?>). <a href="<?= e(admin_url('update')) ?>">לעדכון</a></div>
    <?php endif; ?>
    <div class="stats">
        <?php foreach ($stats as [$k, $label, $n]): ?>
            <a class="stat" href="<?= e(admin_url($k)) ?>"><strong><?= $n ?></strong><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
    </div>
    <div class="cols">
        <section class="card">
            <h2>פעולות מהירות</h2>
            <div class="quick">
                <?php $homeId = (int)(row('pages', ['is_home' => 1])['id'] ?? 0); ?>
                <a class="btn btn-primary" href="<?= e(admin_url('design')) ?>">🎨 עיצוב האתר</a>
                <a class="btn" href="<?= e(admin_url('pages', ['a' => 'new', 'mode' => 'text'])) ?>">📄 עמוד חדש</a>
                <a class="btn" href="<?= e(admin_url('designer')) ?>">🧩 בונה עמודים</a>
                <a class="btn" href="<?= e(admin_url('posts', ['a' => 'new'])) ?>">✍️ פוסט חדש בבלוג</a>
                <a class="btn" href="<?= e(admin_url('games', ['a' => 'new'])) ?>">+ משחק חדש</a>
                <a class="btn" href="<?= e(admin_url('jobs', ['a' => 'new'])) ?>">+ משרה חדשה</a>
                <a class="btn" href="<?= e(admin_url('settings')) ?>">עריכת מיתוג והגדרות</a>
            </div>
        </section>
        <section class="card">
            <h2>הודעות אחרונות</h2>
            <?php if (!$msgs): ?><p class="muted">אין הודעות עדיין.</p><?php endif; ?>
            <ul class="msg-mini">
                <?php foreach ($msgs as $m): ?>
                    <li class="<?= $m['is_read'] ? '' : 'unread' ?>"><a href="<?= e(admin_url('messages', ['a' => 'view', 'id' => $m['id']])) ?>">
                        <strong><?= e($m['name']) ?></strong> · <?= e($m['subject'] ?: mb_substr($m['body'], 0, 50)) ?>
                        <span class="muted small"><?= e($m['created_at']) ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
    <?php
    admin_foot();
}

function cell(string $key, $value, string $type, string $section): string
{
    if ($type === 'image') {
        return $value ? '<img class="thumb" src="' . e(asset($value)) . '" alt="">' : '<span class="thumb thumb-empty"></span>';
    }
    if (in_array($key, ['published', 'featured'], true)) {
        return $value ? '<span class="pill pill-on">כן</span>' : '<span class="pill">לא</span>';
    }
    if ($key === 'status') return e(admin_game_statuses()[$value] ?? $value);
    if ($key === 'mode' && $section === 'pages') return $value === 'text' ? '<span class="pill">📄 טקסט</span>' : '<span class="pill pill-on">🧩 מעוצב</span>';
    if ($key === 'category') return e(['news' => 'חדשות', 'devlog' => 'Devlog', 'announcement' => 'הכרזה'][$value] ?? $value);
    if ($key === 'type' && $section === 'jobs') return e(['full_time' => 'מלאה', 'part_time' => 'חלקית', 'contract' => 'פרילנס', 'internship' => 'התמחות'][$value] ?? $value);
    return e($value);
}

function view_entity_list(string $s, array $ent, array $rows): void
{
    admin_head($ent['label'], $s);
    ?>
    <div class="page-head">
        <h1><?= e($ent['label']) ?></h1>
        <?php if ($s === 'pages'): ?>
            <div><a class="btn btn-primary" href="<?= e(admin_url('pages', ['a' => 'new', 'mode' => 'text'])) ?>">✍️ עמוד חדש לכתיבה</a>
                <a class="btn" href="<?= e(admin_url('pages', ['a' => 'new', 'mode' => 'builder'])) ?>">🧩 עמוד מעוצב חדש</a></div>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= e(admin_url($s, ['a' => 'new'])) ?>">+ <?= e($ent['singular']) ?> חדש</a>
        <?php endif; ?>
    </div>
    <?php if ($s === 'pages'): ?><p class="muted small">📄 <strong>עמוד טקסט</strong>: כותבים כמו מסמך (אודות, תקנון, שאלות נפוצות). 🧩 <strong>עמוד מעוצב</strong>: בונים בגרירה ב"בונה עמודים" (כמו דף הבית).</p><?php endif; ?>
    <div class="card no-pad">
    <?php if (!$rows): ?><p class="empty muted">אין עדיין פריטים. לחצו על "<?= e($ent['singular']) ?> חדש" כדי להתחיל.</p><?php else: ?>
    <table class="table">
        <thead><tr>
            <?php foreach ($ent['list'] as $k => $label): ?><th><?= $label === 'image' ? '' : e($label) ?></th><?php endforeach; ?>
            <th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $editUrl = admin_url($s, ['a' => 'edit', 'id' => $r['id']]); ?>
            <tr>
                <?php foreach ($ent['list'] as $k => $label): ?>
                    <td><?php if ($k === $ent['title_field']): ?><a href="<?= e($editUrl) ?>"><strong><?= e($r[$k]) ?></strong></a><?php else: ?><?= cell($k, $r[$k] ?? '', $label === 'image' ? 'image' : 'text', $s) ?><?php endif; ?></td>
                <?php endforeach; ?>
                <td class="actions">
                    <?php if (!empty($ent['builder']) && ($r['mode'] ?? 'builder') === 'builder'): ?>
                        <a class="btn btn-primary btn-sm" href="<?= e(admin_url($s, ['a' => 'content', 'id' => $r['id']])) ?>">עריכת תוכן</a>
                        <a href="<?= e(admin_url($s, ['a' => 'builder', 'id' => $r['id']])) ?>">עיצוב בבונה</a>
                        <a href="<?= e($editUrl) ?>">הגדרות</a>
                    <?php elseif (!empty($ent['builder'])): ?>
                        <a class="btn btn-primary btn-sm" href="<?= e($editUrl) ?>">כתיבה ועריכה</a>
                    <?php else: ?>
                        <a href="<?= e($editUrl) ?>">עריכה</a>
                    <?php endif; ?>
                    <?php if ($ent['public'] !== null && !empty($r['slug'])): ?><a href="<?= e(url(!empty($r['is_home']) ? '' : $ent['public'] . $r['slug'])) ?>" target="_blank">צפייה</a><?php endif; ?>
                    <?php if (empty($r['is_home'])): ?><?= delete_button(admin_url($s, ['a' => 'delete', 'id' => $r['id']]), 'למחוק את "' . ($r[$ent['title_field']] ?? '') . '"?') ?><?php else: ?><span class="pill">דף הבית</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    </div>
    <?php
    admin_foot();
}

function delete_button(string $action, string $confirm, string $label = 'מחיקה'): string
{
    return '<form method="post" action="' . e($action) . '" class="inline" data-confirm="' . e($confirm) . '">'
        . csrf_field() . '<button class="linklike danger">' . e($label) . '</button></form>';
}

function view_entity_form(string $s, array $ent, ?array $row, array $errors): void
{
    $isNew = empty($row['id']);
    admin_head(($isNew ? 'חדש: ' : 'עריכה: ') . $ent['singular'], $s);
    ?>
    <div class="page-head">
        <h1><?= $isNew ? e($ent['singular']) . ' חדש' : e($row[$ent['title_field']] ?? '') ?></h1>
        <div>
            <?php if (!$isNew && !empty($ent['builder']) && ($ent['page_mode'] ?? '') === 'builder'): ?>
                <a class="btn btn-primary" href="<?= e(admin_url($s, ['a' => 'content', 'id' => $row['id']])) ?>">✍️ עריכת תוכן</a>
                <a class="btn" href="<?= e(admin_url($s, ['a' => 'builder', 'id' => $row['id']])) ?>">🧩 עיצוב בבונה</a>
            <?php endif; ?>
            <?php if (!$isNew && $ent['public'] && !empty($row['slug'])): ?><a class="btn" href="<?= e(url($ent['public'] . $row['slug'])) ?>" target="_blank">צפייה באתר ↗</a><?php endif; ?>
            <a class="btn" href="<?= e(admin_url($s)) ?>">← חזרה לרשימה</a>
        </div>
    </div>
    <?php if ($errors): ?><div class="flash flash-error">יש שגיאות בטופס. בדקו את השדות המסומנים.</div><?php endif; ?>
    <?php if (!$isNew && !empty($row['slug']) && $ent['public'] !== null): $pubUrl = absolute_url(url(!empty($row['is_home']) ? '' : $ent['public'] . $row['slug'])); ?>
        <p class="small">🔗 כתובת באתר: <a href="<?= e($pubUrl) ?>" target="_blank" dir="ltr"><?= e($pubUrl) ?></a> <span class="muted">(נבחרת אוטומטית)</span></p>
    <?php endif; ?>
    <?php if (tr_auto()): ?>
    <p class="muted small">💡 כותבים בעברית. הגרסה <strong>באנגלית</strong> נכתבת אוטומטית אחרי השמירה (בקבוצה "English" למטה). אפשר לתקן בה ידנית, והתיקון שלכם יישמר.</p>
    <?php else: ?>
    <p class="muted small">💡 כותבים בעברית בשדות הרגילים. את הגרסה <strong>באנגלית</strong> (לא חובה) כותבים בקבוצה "English" למטה. שדה באנגלית שנשאר ריק יוצג מתוך הטקסט בעברית.</p>
    <?php endif; ?>
    <?php if (!$isNew) translate_bar($s, $row); ?>
    <?php if ($s === 'pages' && ($ent['page_mode'] ?? '') === 'builder'): ?>
        <div class="flash flash-success">🧩 זה עמוד מעוצב. את הטקסטים והתמונות עורכים ב<a href="<?= e(admin_url('pages', ['a' => 'content', 'id' => $row['id']])) ?>"><strong>עריכת תוכן</strong></a>, ואת הסידור והמראה ב<strong>בונה העמודים</strong>. כאן רק ההגדרות שלו.</div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= e(admin_url($s, $isNew ? ['a' => 'new'] + ($s === 'pages' ? ['mode' => $ent['page_mode'] ?? 'text'] : []) : ['a' => 'edit', 'id' => $row['id']])) ?>" class="edit-form<?= $s === 'pages' && ($ent['page_mode'] ?? '') === 'text' ? ' writing-form' : '' ?>">
        <?= csrf_field() ?>
        <?php render_fields($ent['fields'], $row ?? [], $errors); ?>
        <div class="form-actions sticky">
            <button class="btn btn-primary">שמירה</button>
            <a class="btn" href="<?= e(admin_url($s)) ?>">ביטול</a>
        </div>
    </form>
    <?php if (!$isNew && $s === 'pages' && ($ent['page_mode'] ?? '') === 'text'): ?>
        <form method="post" action="<?= e(admin_url('pages', ['a' => 'convert', 'id' => $row['id']])) ?>" class="card convert-box" data-confirm="להעביר את העמוד לבונה העמודים? מעכשיו תערכו אותו בגרירה ולא כמסמך.">
            <?= csrf_field() ?>
            <strong>רוצים לעצב את העמוד הזה בגרירה?</strong>
            <p class="muted small">העמוד יעבור לבונה העמודים עם הכותרת והתוכן שכתבתם, ושם תוכלו להוסיף באנרים, גלריות, משחקים ועוד.</p>
            <button class="btn">🧩 העברה לבונה העמודים</button>
        </form>
    <?php endif; ?>
    <?php
    admin_foot();
}

function render_fields(array $fields, array $values, array $errors): void
{
    $groups = [];
    foreach ($fields as $f) $groups[$f['group'] ?? ''][] = $f;
    foreach ($groups as $g => $list) {
        echo '<fieldset class="card">';
        if ($g !== '') echo '<legend>' . e($g) . '</legend>';
        foreach ($list as $f) {
            $has = array_key_exists($f['name'], $values) && $values[$f['name']] !== null;
            render_field($f, $has ? $values[$f['name']] : ($f['default'] ?? ''), $errors[$f['name']] ?? null);
        }
        echo '</fieldset>';
    }
}

function render_field(array $f, $value, ?string $error): void
{
    $n = $f['name'];
    $id = 'f_' . $n;
    $req = !empty($f['required']) ? ' required' : '';
    $value = (string)$value;
    echo '<div class="field field-' . e($f['type']) . (!empty($f['big']) ? ' field-big' : '') . ($error ? ' has-error' : '') . '">';

    if ($f['type'] === 'bool') {
        echo '<label class="check"><input type="checkbox" name="' . e($n) . '" value="1"' . ($value === '1' ? ' checked' : '') . '> ' . e($f['label']) . '</label>';
    } else {
        echo '<label for="' . e($id) . '">' . e($f['label']) . (!empty($f['required']) ? ' <span class="req">*</span>' : '') . '</label>';
        switch ($f['type']) {
            case 'textarea':
                echo '<textarea id="' . e($id) . '" name="' . e($n) . '" rows="' . (int)($f['rows'] ?? 4) . '"' . $req . '>' . e($value) . '</textarea>';
                break;
            case 'richtext':
                $rdir = $f['dir'] ?? (str_ends_with($n, '_en') ? 'ltr' : 'rtl');
                echo '<textarea class="rte-source' . (!empty($f['tall']) ? ' rte-tall' : '') . '" id="' . e($id) . '" name="' . e($n) . '" dir="' . e($rdir) . '">' . e(to_editor_html($value)) . '</textarea>';
                break;
            case 'markdown':
                echo '<textarea class="md" dir="auto" id="' . e($id) . '" name="' . e($n) . '" rows="' . (int)($f['rows'] ?? 10) . '"' . $req . '>' . e($value) . '</textarea>';
                echo '<details class="md-help"><summary>עזרה בעיצוב טקסט</summary><code>## כותרת</code> · <code>**מודגש**</code> · <code>*נטוי*</code> · <code>- פריט ברשימה</code> · <code>[טקסט](https://link)</code> · <code>![תיאור](https://image.jpg)</code> · קישור YouTube בשורה נפרדת יוטמע כסרטון. שורה ריקה = פסקה חדשה.</details>';
                break;
            case 'select':
                echo '<select id="' . e($id) . '" name="' . e($n) . '">';
                foreach ($f['options'] as $k => $label) {
                    echo '<option value="' . e($k) . '"' . ((string)$k === $value ? ' selected' : '') . '>' . e($label) . '</option>';
                }
                echo '</select>';
                break;
            case 'image':
            case 'file':
                if ($value !== '') {
                    echo '<div class="current-file">';
                    echo $f['type'] === 'image'
                        ? '<img src="' . e(asset($value)) . '" alt="">'
                        : '<a href="' . e(asset($value)) . '" target="_blank">' . e(basename($value)) . '</a>';
                    echo '<label class="check small"><input type="checkbox" name="' . e($n) . '__remove" value="1"> הסרה</label>';
                    echo '<input type="hidden" name="' . e($n) . '__keep" value="' . e($value) . '"></div>';
                }
                $accept = $f['type'] === 'image' ? 'image/jpeg,image/png,image/webp,image/gif' : '.zip,.pdf,image/*';
                echo '<input type="file" id="' . e($id) . '" name="' . e($n) . '" accept="' . $accept . '" data-preview>';
                break;
            case 'gallery':
                $list = json_list($value);
                if ($list) {
                    echo '<div class="gallery-edit">';
                    foreach ($list as $p) {
                        echo '<label class="g-item"><img src="' . e(asset($p)) . '" alt=""><span><input type="checkbox" name="' . e($n) . '__remove[]" value="' . e($p) . '"> הסרה</span>'
                            . '<input type="hidden" name="' . e($n) . '__keep[]" value="' . e($p) . '"></label>';
                    }
                    echo '</div>';
                }
                echo '<input type="file" id="' . e($id) . '" name="' . e($n) . '[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">';
                break;
            case 'color':
                echo '<input type="color" id="' . e($id) . '" name="' . e($n) . '" value="' . e($value ?: '#e63946') . '">';
                break;
            default:
                $type = ['url' => 'url', 'email' => 'email', 'number' => 'number', 'date' => 'date'][$f['type']] ?? 'text';
                $dir = in_array($f['type'], ['url', 'email', 'slug', 'urltext'], true) ? ' dir="ltr"' : ' dir="auto"';
                $extra = $f['type'] === 'slug' ? ' data-slug' : '';
                echo '<input type="' . $type . '" id="' . e($id) . '" name="' . e($n) . '" value="' . e($value) . '"' . $req . $dir . $extra . '>';
        }
    }
    if (!empty($f['help'])) echo '<p class="help">' . e($f['help']) . '</p>';
    if ($error) echo '<p class="error">' . e($error) . '</p>';
    echo '</div>';
}

function view_messages(array $rows): void
{
    admin_head('הודעות', 'messages');
    $types = ['general' => 'כללי', 'business' => 'עסקי', 'press' => 'עיתונות', 'jobs' => 'מועמדות', 'support' => 'תמיכה'];
    ?>
    <div class="page-head"><h1>הודעות מטופס יצירת הקשר</h1></div>
    <div class="card no-pad">
    <?php if (!$rows): ?><p class="empty muted">אין הודעות עדיין.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>מאת</th><th>נושא</th><th>סוג</th><th>תאריך</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $m): ?>
            <tr class="<?= $m['is_read'] ? '' : 'unread' ?>">
                <td><a href="<?= e(admin_url('messages', ['a' => 'view', 'id' => $m['id']])) ?>"><?= e($m['name']) ?></a><br><span class="muted small" dir="ltr"><?= e($m['email']) ?></span></td>
                <td><?= e($m['subject'] ?: mb_substr($m['body'], 0, 60) . '…') ?></td>
                <td><span class="pill"><?= e($types[$m['type']] ?? $m['type']) ?></span></td>
                <td class="small"><?= e($m['created_at']) ?></td>
                <td class="actions"><a href="<?= e(admin_url('messages', ['a' => 'view', 'id' => $m['id']])) ?>">פתיחה</a>
                    <?= delete_button(admin_url('messages', ['a' => 'delete', 'id' => $m['id']]), 'למחוק את ההודעה?') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    </div>
    <?php
    admin_foot();
}

function view_message(array $m): void
{
    admin_head('הודעה', 'messages');
    $reply = 'mailto:' . rawurlencode($m['email']) . '?subject=' . rawurlencode('Re: ' . ($m['subject'] ?: setting('studio_name')));
    ?>
    <div class="page-head"><h1><?= e($m['subject'] ?: 'הודעה ללא נושא') ?></h1><a class="btn" href="<?= e(admin_url('messages')) ?>">← כל ההודעות</a></div>
    <div class="card">
        <p><strong><?= e($m['name']) ?></strong> · <a href="mailto:<?= e($m['email']) ?>" dir="ltr"><?= e($m['email']) ?></a></p>
        <p class="muted small"><?= e($m['created_at']) ?> · סוג: <?= e($m['type']) ?></p>
        <div class="message-body" dir="auto"><?= nl2br(e($m['body'])) ?></div>
        <div class="form-actions">
            <a class="btn btn-primary" href="<?= e($reply) ?>">מענה במייל</a>
            <form method="post" class="inline" action="<?= e(admin_url('messages', ['a' => 'unread', 'id' => $m['id']])) ?>"><?= csrf_field() ?><button class="btn">סימון כלא נקרא</button></form>
            <?= delete_button(admin_url('messages', ['a' => 'delete', 'id' => $m['id']]), 'למחוק את ההודעה?') ?>
        </div>
    </div>
    <?php
    admin_foot();
}

function view_subscribers(array $rows): void
{
    admin_head('ניוזלטר', 'subscribers');
    ?>
    <div class="page-head"><h1>מנויים לניוזלטר (<?= count($rows) ?>)</h1>
        <a class="btn btn-primary" href="<?= e(admin_url('subscribers', ['a' => 'export'])) ?>">ייצוא ל-CSV</a></div>
    <p class="muted">אפשר לייבא את קובץ ה-CSV ל-Mailchimp, Brevo או כל שירות דיוור אחר כדי לשלוח עדכונים.</p>
    <div class="card no-pad">
    <?php if (!$rows): ?><p class="empty muted">עדיין אין מנויים.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>אימייל</th><th>מקור</th><th>תאריך</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td dir="ltr" class="ltr-cell"><?= e($r['email']) ?></td><td class="small"><?= e($r['source']) ?></td><td class="small"><?= e($r['created_at']) ?></td>
                <td class="actions"><?= delete_button(admin_url('subscribers', ['a' => 'delete', 'id' => $r['id']]), 'להסיר את המנוי?', 'הסרה') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    </div>
    <?php
    admin_foot();
}

function view_cdkeys(array $rows, array $fresh): void
{
    admin_head('מפתחות משחק', 'cdkeys');
    ?>
    <div class="page-head"><h1>מפתחות משחק (<?= count($rows) ?>)</h1></div>
    <p class="muted">כל מפתח עובד על <?= CDKEY_SEATS ?> מחשבים: מי שמקבל אותו, ועוד חבר אחד שהוא מזמין. שולחים לאנשים את <b>קישור העמוד</b> של המפתח: שם הוא מופיע עם הוראות.</p>
    <div class="card">
        <form method="post" action="<?= e(admin_url('cdkeys', ['a' => 'create'])) ?>" class="row" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end">
            <?= csrf_field() ?>
            <label style="flex:2;min-width:12rem">בשביל מי (לא חובה)<input type="text" name="label" maxlength="120" placeholder="למשל: דני, בודקי בטא"></label>
            <label style="flex:1;min-width:6rem">כמה מפתחות<input type="number" name="count" value="1" min="1" max="200"></label>
            <button class="btn btn-primary" type="submit">יצירת מפתחות</button>
        </form>
    </div>
    <?php view_gh_builds(); ?>
    <details class="card">
        <summary><b>🔗 קישורי הורדה ידניים</b> <span class="muted small">· במקום GitHub, או למערכת שאין לה גרסה שם</span></summary>
        <p class="muted small">אפשר גם להדביק קישור הורדה ישיר משירות אחר (Google Drive, Dropbox…). אם יש גרסה ב-GitHub לאותה מערכת, היא קודמת.
            כפתור ההורדה מופיע רק בעמוד של מפתח. הקישור עצמו לא סודי, אבל המשחק לא נפתח בלי מפתח תקין.</p>
        <form method="post" action="<?= e(admin_url('cdkeys', ['a' => 'downloads'])) ?>">
            <?= csrf_field() ?>
            <?php foreach (CDKEY_PLATFORMS as $p => $l): ?>
                <div class="field"><label><?= e($l) ?></label>
                    <input type="url" name="download_<?= e($p) ?>" dir="ltr" value="<?= e(setting('download_' . $p)) ?>" placeholder="https://...">
                    <input type="text" name="download_<?= e($p) ?>_note" value="<?= e(setting('download_' . $p . '_note')) ?>" placeholder="הערה קצרה (לא חובה), למשל: macOS 13 ומעלה, 1.6GB" style="margin-top:.35rem"></div>
            <?php endforeach; ?>
            <button class="btn btn-primary">שמירת קישורים</button>
        </form>
    </details>
    <?php if ($fresh): ?>
    <div class="flash flash-success">
        <b>נוצרו <?= count($fresh) ?> מפתחות:</b>
        <?php foreach ($fresh as $f): ?>
            <div dir="ltr" style="font-family:ui-monospace,Menlo,monospace;margin-top:.35rem"><?= e($f['key']) ?> &nbsp; <a href="<?= e(absolute_url(url('key/' . $f['token']))) ?>" target="_blank"><?= e(absolute_url(url('key/' . $f['token']))) ?></a></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="card no-pad">
    <?php if (!$rows): ?><p class="empty muted">עדיין אין מפתחות.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>מפתח</th><th>בשביל</th><th>הופעל</th><th>עמוד המפתח</th><th>נוצר</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $acts = cdkey_activations($r); ?>
            <tr<?= (int)$r['revoked'] ? ' style="opacity:.5"' : '' ?>>
                <td dir="ltr" class="ltr-cell" style="font-family:ui-monospace,Menlo,monospace;white-space:nowrap"><?= e($r['key']) ?><?= (int)$r['revoked'] ? ' <span class="badge">בוטל</span>' : '' ?></td>
                <td class="small"><?= e($r['label']) ?></td>
                <td class="small" title="<?= e(implode("\n", array_map(fn($a) => ($a['at'] ?? '') . '  ' . ($a['ip'] ?? ''), $acts))) ?>"><?= count($acts) ?> / <?= (int)$r['seats'] ?></td>
                <td class="small"><a href="<?= e(url('key/' . $r['token'])) ?>" target="_blank">פתיחה</a>
                    · <a href="#" onclick="navigator.clipboard.writeText('<?= e(absolute_url(url('key/' . $r['token']))) ?>');this.textContent='הועתק';return false">העתקת קישור</a></td>
                <td class="small"><?= e($r['created_at']) ?></td>
                <td class="actions">
                    <form method="post" action="<?= e(admin_url('cdkeys', ['a' => 'reset', 'id' => $r['id']])) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" onclick="return confirm('לאפס את ההפעלות של המפתח? הוא יעבוד שוב על <?= (int)$r['seats'] ?> מחשבים חדשים.')">איפוס</button></form>
                    <form method="post" action="<?= e(admin_url('cdkeys', ['a' => 'revoke', 'id' => $r['id']])) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn-ghost btn-sm"><?= (int)$r['revoked'] ? 'החזרה' : 'ביטול' ?></button></form>
                    <?= delete_button(admin_url('cdkeys', ['a' => 'delete', 'id' => $r['id']]), 'למחוק את המפתח? מי שהפעיל אותו ייחסם בבדיקה הבאה.', 'מחיקה') ?>
                </td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    </div>
    <?php
    admin_foot();
}

function view_settings(array $fields, array $values, array $errors): void
{
    admin_head('הגדרות האתר', 'settings');
    ?>
    <div class="page-head"><h1>הגדרות האתר</h1></div>
    <?php if ($errors): ?><div class="flash flash-error">יש שגיאות בטופס. בדקו את השדות המסומנים.</div><?php endif; ?>
    <?php translate_bar('settings', store_all('settings') + ['id' => 0]); ?>
    <form method="post" enctype="multipart/form-data" action="<?= e(admin_url('settings')) ?>" class="edit-form">
        <?= csrf_field() ?>
        <?php render_fields($fields, $values, $errors); ?>
        <div class="form-actions sticky"><button class="btn btn-primary">שמירת הגדרות</button></div>
    </form>
    <?php
    admin_foot();
}

function view_update(string $error): void
{
    admin_head('עדכון מערכת', 'update');
    $src = update_source();
    $mode = update_mode();
    $avail = setting('update_available');
    $last = (int)setting('update_last_check', '0');
    ?>
    <div class="page-head"><h1>עדכון מערכת</h1><span class="pill">גרסה נוכחית: <?= e(APP_VERSION) ?></span></div>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

    <div class="cols">
    <section class="card">
        <h2>עדכונים אוטומטיים</h2>
        <?php if ($src['manifest_url'] === ''): ?>
            <p class="muted">מקור העדכונים עוד לא הוגדר. הוא יוגדר בגרסה הבאה שתקבלו.</p>
        <?php else: ?>
            <?php if ($avail !== '' && version_compare($avail, APP_VERSION, '>')): ?>
                <div class="flash flash-success"><strong>גרסה חדשה זמינה: <?= e($avail) ?></strong>
                    <?php if (setting('update_notes')): ?><br><span dir="auto"><?= nl2br(e(setting('update_notes'))) ?></span><?php endif; ?></div>
                <form method="post" action="<?= e(admin_url('update', ['a' => 'install'])) ?>"><?= csrf_field() ?><button class="btn btn-primary">התקנה עכשיו</button></form>
            <?php else: ?>
                <p>✓ האתר מעודכן.</p>
            <?php endif; ?>
            <p class="muted small">בדיקה אחרונה: <?= $last ? e(date('d.m.Y H:i', $last)) : 'עוד לא' ?></p>
            <?php if (setting('update_last_error')): ?><p class="error">שגיאה בבדיקה האחרונה: <?= e(setting('update_last_error')) ?></p><?php endif; ?>
            <form method="post" action="<?= e(admin_url('update', ['a' => 'check'])) ?>" class="inline"><?= csrf_field() ?><button class="btn">בדיקה עכשיו</button></form>
            <hr style="border:0;border-top:1px solid var(--border);margin:1.2rem 0">
            <form method="post" action="<?= e(admin_url('update', ['a' => 'mode'])) ?>">
                <?= csrf_field() ?>
                <div class="field"><label>מה לעשות כשיש גרסה חדשה?</label>
                    <select name="mode">
                        <option value="auto"<?= $mode === 'auto' ? ' selected' : '' ?>>להתקין אוטומטית (מומלץ)</option>
                        <option value="notify"<?= $mode === 'notify' ? ' selected' : '' ?>>רק להודיע לי, אני אתקין</option>
                        <option value="off"<?= $mode === 'off' ? ' selected' : '' ?>>לא לבדוק עדכונים</option>
                    </select>
                    <p class="help">האתר בודק פעם ביום. רק גרסאות עם חתימה דיגיטלית תקינה מותקנות. התוכן, התמונות וההגדרות לא משתנים.</p>
                </div>
                <button class="btn">שמירה</button>
            </form>
        <?php endif; ?>
        <?php if (setting('update_log')): ?><h3 style="margin-top:1.2rem">היסטוריה</h3><pre class="small muted" style="white-space:pre-wrap;margin:0" dir="ltr"><?= e(setting('update_log')) ?></pre><?php endif; ?>
    </section>
    <form method="post" enctype="multipart/form-data" action="<?= e(admin_url('update', ['a' => 'upload'])) ?>" class="card">
        <?= csrf_field() ?>
        <h2>עדכון ידני מקובץ</h2>
        <p class="muted small">יש לכם קובץ <code>site-files.zip</code>? אפשר להעלות אותו כאן.</p>
        <div class="field"><input type="file" name="package" accept=".zip,application/zip" required></div>
        <button class="btn btn-primary">עדכון</button>
    </form>
    </div>
    <?php
    admin_foot();
}

function view_page_content(array $page, string $lang, array $items, array $defs, array $values, array $errors): void
{
    admin_head('עריכת תוכן: ' . $page['title'], 'pages');
    $types = block_types();
    $hasOwnEn = page_has_own_blocks($page, 'en');
    ?>
    <div class="page-head">
        <h1>✍️ <?= e($page['title']) ?></h1>
        <div>
            <a class="btn" href="<?= e(admin_url('pages', ['a' => 'builder', 'id' => $page['id'], 'lang' => $lang])) ?>">🧩 עיצוב בבונה</a>
            <a class="btn" href="<?= e(url_for_lang($lang, $page['is_home'] ? '' : $page['slug'])) ?>" target="_blank">צפייה באתר ↗</a>
        </div>
    </div>
    <div class="content-tabs">
        <a class="<?= $lang === 'he' ? 'active' : '' ?>" href="<?= e(admin_url('pages', ['a' => 'content', 'id' => $page['id'], 'lang' => 'he'])) ?>">עברית</a>
        <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= e(admin_url('pages', ['a' => 'content', 'id' => $page['id'], 'lang' => 'en'])) ?>">English</a>
    </div>
    <p class="muted small">כאן עורכים רק את התוכן של העמוד: טקסטים, כפתורים, קישורים ותמונות, לפי הסדר שבו הם מופיעים בעמוד. את הסידור והמראה משנים בבונה העמודים.</p>
    <?php if ($lang === 'en' && !$hasOwnEn): ?><div class="flash flash-success">לעמוד עוד אין גרסה באנגלית. מה שמופיע כאן הוא התוכן בעברית: תרגמו ושמרו, ותיווצר גרסה באנגלית עם אותו עיצוב.</div><?php endif; ?>
    <?php translate_bar('pages', $page); ?>
    <?php if ($errors): ?><div class="flash flash-error">יש שגיאות בטופס. בדקו את השדות המסומנים.</div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= e(admin_url('pages', ['a' => 'content', 'id' => $page['id'], 'lang' => $lang])) ?>" class="edit-form content-form">
        <?= csrf_field() ?>
        <?php $num = 0; foreach ($items as $i => [$path, $b]): $t = $types[$b['type']]; $nested = count($path) > 1; if (!$nested) $num++; ?>
            <?php if ($b['type'] === 'columns'): ?>
                <div class="content-cols-head"><span class="cb-num"><?= $num ?></span> <?= e($t['icon']) ?> <strong><?= e($t['label']) ?></strong> <span class="muted small">(<?= count($b['data']['cols'] ?? []) ?> עמודות)</span></div>
                <?php continue; endif; ?>
            <fieldset class="card content-block<?= $nested ? ' nested' : '' ?>">
                <legend><?php if ($nested): ?><span class="pill">עמודה <?= $path[1] + 1 ?></span><?php else: ?><span class="cb-num"><?= $num ?></span><?php endif; ?> <?= e($t['icon'] . ' ' . $t['label']) ?></legend>
                <?php if (empty($defs[$i])): ?>
                    <p class="muted small">רכיב אוטומטי: מציג תוכן מהפאנל (משחקים, חדשות, צוות וכו'), אין כאן טקסט לעריכה.</p>
                <?php else: foreach ($defs[$i] as $d) render_field($d, $values[$d['name']] ?? '', $errors[$d['name']] ?? null); endif; ?>
            </fieldset>
        <?php endforeach; ?>
        <?php if (!$items): ?><p class="muted">העמוד ריק. הוסיפו רכיבים בבונה העמודים.</p><?php endif; ?>
        <div class="form-actions sticky"><button class="btn btn-primary">שמירת התוכן</button>
            <a class="btn" href="<?= e(admin_url('pages')) ?>">חזרה לעמודים</a></div>
    </form>
    <?php
    admin_foot();
}

function view_designer(array $pages): void
{
    admin_head('בונה עמודים', 'designer');
    ?>
    <div class="page-head"><h1>🧩 בונה עמודים</h1>
        <a class="btn btn-primary" href="<?= e(admin_url('pages', ['a' => 'new', 'mode' => 'builder'])) ?>">+ עמוד מעוצב חדש</a></div>
    <p class="muted">עמודים שבונים בגרירה: באנרים, משחקים, גלריות, טפסים ועוד. את המראה הכללי של האתר (צבעים, גופנים, כותרות) קובעים ב<a href="<?= e(admin_url('design')) ?>">עיצוב האתר</a>, ועמודי טקסט רגילים כותבים ב<a href="<?= e(admin_url('pages')) ?>">עמודים</a>.</p>
    <div class="designer-grid">
        <?php foreach ($pages as $p): ?>
            <div class="card designer-card">
                <div class="designer-thumb"><span><?= $p['is_home'] ? '🏠' : '🧩' ?></span></div>
                <h2><?= e($p['title']) ?></h2>
                <p class="muted small" dir="ltr"><?= e(url($p['is_home'] ? '' : $p['slug'])) ?></p>
                <div class="quick">
                    <a class="btn btn-primary" href="<?= e(admin_url('pages', ['a' => 'builder', 'id' => $p['id']])) ?>">פתיחה בבונה</a>
                    <a class="btn" href="<?= e(admin_url('pages', ['a' => 'content', 'id' => $p['id']])) ?>">עריכת תוכן</a>
                    <a class="btn" href="<?= e(url($p['is_home'] ? '' : $p['slug'])) ?>" target="_blank">צפייה ↗</a>
                    <a class="btn" href="<?= e(admin_url('pages', ['a' => 'edit', 'id' => $p['id']])) ?>">הגדרות</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    admin_foot();
}

function view_design(array $imgFields, array $imgValues, array $errors): void
{
    admin_head('עיצוב האתר', 'design');
    $opts = design_options();
    $cur = design_current();
    $groups = [];
    foreach ($opts as $k => $o) $groups[$o['group']][$k] = $o;
    $order = ['לוגו', 'צבעים', 'טיפוגרפיה', 'כותרת עליונה ותפריט', 'מבנה ופריסה', 'כותרת תחתונה'];
    $firstGame = row('games', ['published' => 1], 'sort_order, id DESC');
    $firstPost = row('posts', ['published' => 1], 'published_at DESC, id DESC');
    $previews = array_filter([
        'דף הבית' => url(), 'משחקים' => url('games'),
        'עמוד משחק' => $firstGame ? url('games/' . $firstGame['slug']) : null,
        'חדשות' => url('news'), 'פוסט' => $firstPost ? url('news/' . $firstPost['slug']) : null,
        'צוות' => url('team'), 'צור קשר' => url('contact'),
    ]);
    $js = [
        'options' => $opts, 'keys' => array_keys($opts), 'schemes' => design_schemes(), 'fonts' => design_fonts(),
        'classPrefixes' => ['hdr-', 'hdrs-', 'hd-', 'cards-', 'ftr-', 'scheme-', 'tone-', 'logo-with-name'],
        'studio' => setting_t('studio_name', 'Studio'),
    ];
    $logoField = null; $otherImages = [];
    foreach ($imgFields as $f) { if ($f['name'] === 'logo') $logoField = $f; else $otherImages[] = $f; }
    ?>
    <div class="page-head"><h1>עיצוב האתר</h1>
        <div><span class="muted small">המבנה והמראה של כל האתר. את התוכן של כל עמוד עורכים ב"עמודים".</span>
            <a class="btn btn-sm dz-back" href="<?= e(admin_url()) ?>">→ חזרה לניהול</a></div></div>
    <?php if ($errors): ?><div class="flash flash-error">יש שגיאות בטופס. בדקו את השדות המסומנים.</div><?php endif; ?>
    <div class="dz">
        <form method="post" enctype="multipart/form-data" action="<?= e(admin_url('design')) ?>" id="dz-form" class="dz-controls edit-form">
            <?= csrf_field() ?>
            <?php foreach ($order as $g): if (empty($groups[$g])) continue; ?>
                <fieldset class="card"><legend><?= e($g) ?></legend>
                <?php if ($g === 'לוגו' && $logoField) render_field($logoField, $imgValues['logo'] ?? '', $errors['logo'] ?? null); ?>
                <?php if ($g === 'טיפוגרפיה'): ?><p class="small"><a href="<?= e(admin_url('fonts')) ?>">⬆ העלאת גופן משלכם</a> <span class="muted">· גופנים שהעליתם מופיעים ברשימות למטה</span></p><?php endif; ?>
                <?php foreach ($groups[$g] as $k => $o): $v = $cur[$k]; ?>
                    <div class="field">
                    <?php if ($o['type'] === 'bool'): ?>
                        <label class="check"><input type="hidden" name="<?= e($k) ?>" value="0"><input type="checkbox" name="<?= e($k) ?>" value="1"<?= $v === '1' ? ' checked' : '' ?>> <?= e($o['label']) ?></label>
                    <?php elseif ($o['type'] === 'range'): ?>
                        <label for="dz_<?= e($k) ?>"><?= e($o['label']) ?> <output class="dz-out" id="dz_<?= e($k) ?>_out"><?= e($v . ($o['unit'] === 'px' ? 'px' : '%')) ?></output></label>
                        <div class="dz-range">
                            <button type="button" class="dz-step" data-for="dz_<?= e($k) ?>" data-dir="-1" aria-label="הקטנה">−</button>
                            <input type="range" id="dz_<?= e($k) ?>" name="<?= e($k) ?>" min="<?= e($o['min']) ?>" max="<?= e($o['max']) ?>" step="<?= e($o['step']) ?>" value="<?= e($v) ?>" data-unit="<?= e($o['unit']) ?>">
                            <button type="button" class="dz-step" data-for="dz_<?= e($k) ?>" data-dir="1" aria-label="הגדלה">+</button>
                            <button type="button" class="dz-reset" data-for="dz_<?= e($k) ?>" data-default="<?= e($o['default']) ?>" title="ברירת מחדל">↺</button>
                        </div>
                    <?php elseif ($o['type'] === 'choice'): ?>
                        <label><?= e($o['label']) ?></label>
                        <div class="dz-chips">
                            <?php foreach ($o['options'] as $ov => $ol): ?>
                                <label class="dz-chip<?= $k === 'scheme' ? ' dz-swatch' : '' ?>"><input type="radio" name="<?= e($k) ?>" value="<?= e($ov) ?>"<?= $v === (string)$ov ? ' checked' : '' ?>>
                                    <?php if ($k === 'scheme'): $sv = design_schemes()[$ov]['vars']; ?><span class="dz-dot" style="background:<?= e($sv['--bg']) ?>;border-color:<?= e($sv['--border']) ?>"></span><?php endif; ?>
                                    <span><?= e($ol) ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($o['type'] === 'font'): ?>
                        <label for="dz_<?= e($k) ?>"><?= e($o['label']) ?></label>
                        <select id="dz_<?= e($k) ?>" name="<?= e($k) ?>">
                            <?php foreach ($o['options'] as $ov => $ol): ?><option value="<?= e($ov) ?>"<?= $v === $ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
                        </select>
                    <?php elseif ($o['type'] === 'color'): ?>
                        <label for="dz_<?= e($k) ?>"><?= e($o['label']) ?></label>
                        <input type="color" id="dz_<?= e($k) ?>" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <?php render_fields(array_map(fn($f) => $f + ['group' => 'תמונות נוספות'], $otherImages), $imgValues, $errors); ?>
            <div class="form-actions sticky"><button class="btn btn-primary">שמירת העיצוב</button><span class="muted small">התצוגה מתעדכנת מיד. האתר עצמו משתנה רק אחרי שמירה.</span></div>
        </form>
        <div class="dz-preview">
            <div class="dz-preview-bar">
                <select id="dz-page"><?php foreach ($previews as $label => $u): ?><option value="<?= e($u) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
                <div class="dz-devices">
                    <button type="button" class="btn btn-sm active" data-w="1366">🖥 מחשב</button>
                    <button type="button" class="btn btn-sm" data-w="820">טאבלט</button>
                    <button type="button" class="btn btn-sm" data-w="390">📱 נייד</button>
                </div>
                <select id="dz-zoom" title="זום">
                    <option value="fit">התאמה למסך</option>
                    <option value="1">100%</option>
                    <option value="0.75">75%</option>
                    <option value="0.5">50%</option>
                </select>
                <button type="button" class="btn btn-sm" id="dz-focus" title="להסתיר את תפריט הניהול ולהגדיל את התצוגה">⤢ מסך מלא</button>
            </div>
            <div class="dz-stage" id="dz-stage"><div class="dz-sizer" id="dz-sizer"><div class="dz-scaler" id="dz-scaler"><iframe id="dz-frame" src="<?= e(url()) ?>" title="תצוגה מקדימה"></iframe></div></div></div>
        </div>
    </div>
    <script>window.DESIGN = <?= json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
    <script src="<?= e(asset('assets/js/design.js')) ?>"></script>
    <?php
    admin_foot();
}

function view_users(array $users, array $errors): void
{
    admin_head('משתמשים', 'users');
    ?>
    <div class="page-head"><h1>משתמשי ניהול</h1></div>
    <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
    <div class="cols">
        <section class="card no-pad">
            <table class="table">
                <thead><tr><th>שם משתמש</th><th>נוצר</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr><td dir="ltr" class="ltr-cell"><?= e($u['username']) ?></td><td class="small"><?= e($u['created_at']) ?></td>
                        <td class="actions"><?php if ((int)$u['id'] !== (int)$_SESSION['admin_id']): ?><?= delete_button(admin_url('users', ['a' => 'delete', 'id' => $u['id']]), 'למחוק את המשתמש ' . $u['username'] . '?') ?><?php else: ?><span class="muted small">(את/ה)</span><?php endif; ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <div>
            <form method="post" action="<?= e(admin_url('users', ['a' => 'add'])) ?>" class="card">
                <h2>הוספת משתמש</h2>
                <?= csrf_field() ?>
                <div class="field"><label>שם משתמש</label><input name="username" required dir="ltr" autocomplete="off"></div>
                <div class="field"><label>סיסמה (לפחות 10 תווים)</label><input type="password" name="password" required minlength="10" dir="ltr" autocomplete="new-password"></div>
                <button class="btn btn-primary">הוספה</button>
            </form>
            <form method="post" action="<?= e(admin_url('users', ['a' => 'password'])) ?>" class="card">
                <h2>שינוי הסיסמה שלי</h2>
                <?= csrf_field() ?>
                <div class="field"><label>סיסמה נוכחית</label><input type="password" name="current_password" required dir="ltr" autocomplete="current-password"></div>
                <div class="field"><label>סיסמה חדשה</label><input type="password" name="new_password" required minlength="10" dir="ltr" autocomplete="new-password"></div>
                <div class="field"><label>אימות סיסמה חדשה</label><input type="password" name="confirm_password" required minlength="10" dir="ltr" autocomplete="new-password"></div>
                <button class="btn btn-primary">עדכון סיסמה</button>
            </form>
        </div>
    </div>
    <?php
    admin_foot();
}


/** Translation status + "translate now" for one item (above its form). */
function translate_bar(string $c, array $row): void
{
    if (!isset(translatable_fields()[$c])) return;
    $back = $_SERVER['REQUEST_URI'] ?? admin_url();
    if (tr_api_key() === '') {
        echo '<p class="tr-bar muted small">🌐 רוצים שהאנגלית תיכתב לבד? <a href="' . e(admin_url('translate')) . '">מפעילים תרגום אוטומטי</a>.</p>';
        return;
    }
    $st = tr_status($c, $row);
    $meta = tr_meta($c, $row);
    $label = match ($st) {
        'queued' => '⏳ התרגום לאנגלית מתעדכן ברקע (רעננו בעוד רגע)',
        'done'   => '✓ האנגלית מתורגמת ומעודכנת' . (!empty($meta['_at']) ? ' · ' . $meta['_at'] : ''),
        default  => tr_auto() ? '🌐 יתורגם לאנגלית אוטומטית בשמירה' : '🌐 התרגום האוטומטי כבוי',
    };
    ?>
    <div class="tr-bar card">
        <span class="small"><?= e($label) ?></span>
        <form method="post" action="<?= e(admin_url('translate', ['a' => 'run'])) ?>" class="inline" data-busy="מתרגם…">
            <?= csrf_field() ?><input type="hidden" name="c" value="<?= e($c) ?>"><input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
            <input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-sm" name="force" value="0" title="מתרגם רק מה שחסר או השתנה בעברית">🌐 לתרגם עכשיו</button>
            <button class="btn btn-sm" name="force" value="1" data-confirm="לתרגם מחדש את כל הפריט? גם אנגלית שתיקנתם ידנית תוחלף." title="דורס גם אנגלית שנכתבה ידנית">↻ לתרגם הכול מחדש</button>
        </form>
    </div>
    <?php
}

function view_fonts(): void
{
    admin_head('גופנים', 'fonts');
    $fonts = custom_fonts();
    $entries = custom_font_entries();
    $cur = ['heading' => design_value('font_heading'), 'body' => design_value('font_body')];
    ?>
    <div class="page-head"><h1>גופנים</h1><a class="btn" href="<?= e(admin_url('design')) ?>">🎨 לעיצוב האתר</a></div>
    <p class="muted small">מעלים קובץ גופן אחד או משפחה שלמה (רגיל, מודגש, נטוי…), ובוחרים אם הוא לכותרות, לטקסט או לשניהם. אפשר להחליף בכל רגע גם ב"עיצוב האתר".
        מומלץ WOFF2 (הכי קל ומהיר). גם WOFF, TTF ו-OTF עובדים. ודאו שיש לכם רישיון לשימוש בגופן באתר.</p>
    <?php if ($entries): ?><style><?= implode('', array_column($entries, 'face')) ?></style><?php endif; ?>
    <div class="cols">
        <div>
        <?php if (!$fonts): ?><section class="card"><p class="muted">עוד לא הועלו גופנים. כרגע האתר משתמש בגופנים המובנים.</p></section><?php endif; ?>
        <?php foreach ($fonts as $id => $f): $key = 'up:' . $id; $css = $entries[$key]['css'] ?? 'inherit'; ?>
            <section class="card font-card">
                <div class="font-head">
                    <h2 style="font-family:<?= e($css) ?>"><?= e($f['name']) ?></h2>
                    <?php if ($cur['heading'] === $key): ?><span class="pill">בכותרות</span><?php endif; ?>
                    <?php if ($cur['body'] === $key): ?><span class="pill">בטקסט</span><?php endif; ?>
                </div>
                <p class="font-sample" style="font-family:<?= e($css) ?>">משחק חדש בדרך! A new game is coming · 0123456789</p>
                <p class="font-sample" style="font-family:<?= e($css) ?>;font-weight:700">כותרת מודגשת · Bold headline</p>
                <form method="post" action="<?= e(admin_url('fonts', ['a' => 'use'])) ?>" class="font-use">
                    <?= csrf_field() ?><input type="hidden" name="font" value="<?= e($id) ?>">
                    <span class="small">להשתמש באתר:</span>
                    <button class="btn btn-sm" name="use" value="heading">לכותרות</button>
                    <button class="btn btn-sm" name="use" value="body">לטקסט</button>
                    <button class="btn btn-sm btn-primary" name="use" value="both">לשניהם</button>
                </form>
                <details>
                    <summary class="small">קבצים במשפחה (<?= count($f['files']) ?>) · עובי ונטוי</summary>
                    <form method="post" action="<?= e(admin_url('fonts', ['a' => 'files'])) ?>">
                        <?= csrf_field() ?><input type="hidden" name="font" value="<?= e($id) ?>">
                        <div class="field"><label>שם המשפחה</label><input name="name" value="<?= e($f['name']) ?>"></div>
                        <table class="table">
                            <thead><tr><th>קובץ</th><th>עובי</th><th>נטוי</th></tr></thead>
                            <tbody>
                            <?php foreach ($f['files'] as $i => $file): ?>
                                <tr><td dir="ltr" class="ltr-cell small"><?= e($file['orig'] ?? basename($file['path'])) ?></td>
                                    <td><select name="weight[<?= $i ?>]"><?php foreach (FONT_WEIGHTS as $w => $wl): ?><option value="<?= $w ?>"<?= (int)$file['weight'] === $w ? ' selected' : '' ?>><?= e($wl) ?></option><?php endforeach; ?></select></td>
                                    <td><input type="checkbox" name="italic[<?= $i ?>]" value="1"<?= !empty($file['italic']) ? ' checked' : '' ?>></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="field"><label>גופן גיבוי (אם הקובץ לא נטען)</label>
                            <select name="fallback"><option value="sans">בלי תגים (Sans)</option><option value="serif"<?= ($f['fallback'] ?? '') === 'serif' ? ' selected' : '' ?>>עם תגים (Serif)</option></select></div>
                        <button class="btn btn-sm">שמירה</button>
                    </form>
                </details>
                <form method="post" action="<?= e(admin_url('fonts', ['a' => 'delete'])) ?>" data-confirm="למחוק את הגופן <?= e($f['name']) ?>? מקומות שמשתמשים בו יחזרו לגופן המכשיר." class="font-del">
                    <?= csrf_field() ?><input type="hidden" name="font" value="<?= e($id) ?>"><button class="linklike danger small">מחיקת הגופן</button>
                </form>
            </section>
        <?php endforeach; ?>
        </div>
        <form method="post" enctype="multipart/form-data" action="<?= e(admin_url('fonts', ['a' => 'upload'])) ?>" class="card">
            <h2>העלאת גופן</h2>
            <?= csrf_field() ?>
            <div class="field"><label>קבצי הגופן</label>
                <input type="file" name="files[]" multiple required accept=".woff2,.woff,.ttf,.otf">
                <p class="help">אפשר לבחור כמה קבצים יחד (למשל Regular, Bold ו-Italic של אותו גופן). העובי מזוהה לפי שם הקובץ, ואפשר לתקן אחר כך.</p></div>
            <div class="field"><label>שם הגופן (לא חובה)</label><input name="name" placeholder="יזוהה משם הקובץ"></div>
            <div class="field"><label>גופן גיבוי</label>
                <select name="fallback"><option value="sans">בלי תגים (Sans)</option><option value="serif">עם תגים (Serif)</option></select></div>
            <div class="field"><label>להשתמש בו מיד</label>
                <select name="use"><option value="">עוד לא</option><option value="heading">לכותרות</option><option value="body">לטקסט</option><option value="both">לכותרות ולטקסט</option></select></div>
            <button class="btn btn-primary">⬆ העלאה</button>
        </form>
    </div>
    <?php
    admin_foot();
}

function view_translate(): void
{
    admin_head('תרגום לאנגלית', 'translate');
    $key = tr_api_key();
    $err = setting('translate_last_error');
    $items = tr_all_items();
    ?>
    <div class="page-head"><h1>תרגום אוטומטי לאנגלית</h1></div>
    <p class="muted">כותבים רק בעברית. אחרי כל שמירה המערכת מזהה מה השתנה בעברית ומתרגמת לחלק האנגלי של האתר, עם הקשר:
        היא יודעת מה הסטודיו, על איזה משחק מדובר ואיזה סוג תוכן זה, ושומרת על שמות ומונחים אחידים.
        אנגלית שתיקנתם ידנית לא נדרסת.</p>
    <?php if ($err): ?><div class="flash flash-error">התרגום האחרון נכשל: <?= e($err) ?></div><?php endif; ?>
    <div class="cols">
        <form method="post" action="<?= e(admin_url('translate')) ?>" class="card" autocomplete="off">
            <h2>הגדרות</h2>
            <?= csrf_field() ?>
            <div class="field"><label>מפתח API של Claude</label>
                <?php if ($key !== ''): ?><p class="small">✓ מפתח שמור (מסתיים ב-<span dir="ltr"><?= e(substr($key, -4)) ?></span>). להחלפה, הדביקו מפתח חדש.</p><?php endif; ?>
                <input type="password" name="ai_api_key" dir="ltr" placeholder="sk-ant-..." autocomplete="new-password">
                <p class="help">יוצרים מפתח באתר <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener" dir="ltr">platform.claude.com</a> (צריך חשבון עם יתרה; תרגום של פוסט עולה בערך סנטים בודדים).
                    המפתח נשמר בשרת שלכם בלבד, בתיקייה שחסומה לגישה מבחוץ.</p>
                <?php if ($key !== ''): ?><label class="check small"><input type="checkbox" name="remove_key" value="1"> למחוק את המפתח השמור</label><?php endif; ?>
            </div>
            <div class="field"><label class="check"><input type="checkbox" name="translate_auto" value="1"<?= setting('translate_auto', '1') === '1' ? ' checked' : '' ?>> לתרגם אוטומטית בכל שמירה</label></div>
            <div class="field"><label>הנחיות לתרגום (לא חובה)</label>
                <textarea name="translate_notes" rows="5" placeholder="למשל: את שם הסטודיו לא מתרגמים. &quot;אימה פסיכולוגית&quot; = psychological horror. לפנות לקוראים בגוף שני, בטון קליל."><?= e(setting('translate_notes')) ?></textarea>
                <p class="help">מילון מונחים, טון, שמות. ההנחיות נשלחות עם כל תרגום.</p></div>
            <button class="btn btn-primary">שמירה</button>
        </form>
        <div>
            <?php if ($key !== ''): ?>
            <form method="post" action="<?= e(admin_url('translate', ['a' => 'test'])) ?>" class="card" data-busy="בודק…">
                <?= csrf_field() ?><h2>בדיקת חיבור</h2>
                <p class="muted small">מתרגם משפט אחד לדוגמה.</p>
                <button class="btn">🔌 בדיקה</button>
            </form>
            <section class="card" id="tr-all" data-url="<?= e(admin_url('translate', ['a' => 'run'])) ?>" data-csrf="<?= e(csrf_token()) ?>">
                <h2>תרגום כל התוכן הקיים</h2>
                <p class="muted small">עובר על כל העמודים, המשחקים, הפוסטים, הצוות והמשרות (<?= count($items) ?> פריטים) ומתרגם את מה שחסר או השתנה. אפשר להשאיר את העמוד פתוח עד הסוף.</p>
                <label class="check small"><input type="checkbox" id="tr-force"> לתרגם הכול מחדש (גם אנגלית שנכתבה ידנית תוחלף)</label>
                <p><button type="button" class="btn btn-primary" id="tr-go">🌐 להתחיל</button></p>
                <ol class="tr-list small">
                    <?php foreach ($items as [$c, $id, $label]): ?><li data-c="<?= e($c) ?>" data-id="<?= (int)$id ?>"><?= e($label) ?> <span class="tr-st muted"></span></li><?php endforeach; ?>
                </ol>
            </section>
            <?php else: ?>
            <section class="card"><h2>איך מתחילים</h2>
                <ol class="small"><li>נכנסים ל-<span dir="ltr">platform.claude.com</span>, נרשמים ומוסיפים יתרה.</li>
                    <li>ב-API Keys יוצרים מפתח חדש ומעתיקים אותו.</li>
                    <li>מדביקים כאן בשדה "מפתח API" ושומרים.</li>
                    <li>לוחצים "תרגום כל התוכן הקיים". מעכשיו כל שמירה מתורגמת לבד.</li></ol></section>
            <?php endif; ?>
        </div>
    </div>
    <script>
    (function () {
      var box = document.getElementById('tr-all'); if (!box) return;
      var go = document.getElementById('tr-go');
      go.addEventListener('click', async function () {
        go.disabled = true;
        var items = box.querySelectorAll('li'), done = 0, failed = 0;
        for (var i = 0; i < items.length; i++) {
          var li = items[i], st = li.querySelector('.tr-st');
          st.textContent = '⏳ מתרגם…';
          var fd = new FormData();
          fd.append('_csrf', box.dataset.csrf); fd.append('c', li.dataset.c); fd.append('id', li.dataset.id);
          if (document.getElementById('tr-force').checked) fd.append('force', '1');
          try {
            var r = await fetch(box.dataset.url, { method: 'POST', body: fd, credentials: 'same-origin' });
            var j = await r.json();
            if (j.ok) { st.textContent = j.fields ? '✓ תורגם (' + j.fields + ' שדות)' : '✓ כבר מעודכן'; done++; }
            else { st.textContent = '✗ ' + j.error; failed++; if (/מפתח|יתרה|הרשאה/.test(j.error)) break; }
          } catch (e) { st.textContent = '✗ שגיאת רשת'; failed++; }
        }
        go.disabled = false;
        go.textContent = failed ? '↻ לנסות שוב' : '✓ הסתיים';
      });
    })();
    </script>
    <?php
    admin_foot();
}


/** GitHub connection + build upload (inside מפתחות משחק). */
function view_gh_builds(): void
{
    $repo = gh_repo();
    $connected = gh_connected();
    $builds = $connected ? gh_latest_builds() : [];
    ?>
    <section class="card" id="gh">
        <h2>⬇ קובץ המשחק (GitHub)</h2>
        <?php if (!$connected): ?>
            <p class="muted small">קובץ המשחק גדול מדי לאחסון של האתר, אז הוא נשמר ב-GitHub Releases (חינם, עד 2GB לקובץ). מחברים פעם אחת, ומכאן מעלים גרסאות. כפתור ההורדה בעמודי המפתחות מתעדכן לבד לגרסה האחרונה.</p>
            <ol class="small">
                <li>ב-GitHub יוצרים מאגר <b>ציבורי</b> לגרסאות המשחק (למשל <span dir="ltr">northgate-builds</span>), עם קובץ README.</li>
                <li>ב-GitHub: Settings → Developer settings → Fine-grained tokens → Generate new token. בוחרים רק את המאגר הזה, ובהרשאות <span dir="ltr">Contents: Read and write</span>.</li>
                <li>מדביקים כאן את שם המאגר ואת ה-Token ושומרים.</li>
            </ol>
        <?php else: ?>
            <p class="small">מחובר למאגר <a href="https://github.com/<?= e($repo) ?>/releases" target="_blank" rel="noopener" dir="ltr"><?= e($repo) ?></a>
                <?= setting('gh_auto') === '1' ? '· כפתורי ההורדה מתעדכנים לגרסה האחרונה' : '· <b>עדכון אוטומטי של כפתורי ההורדה כבוי</b>' ?></p>
            <?php if ($builds): ?>
                <table class="table"><thead><tr><th>מערכת</th><th>גרסה אחרונה</th><th>קובץ</th><th>גודל</th></tr></thead><tbody>
                <?php foreach ($builds as $p => $b): ?>
                    <tr><td><?= e(CDKEY_PLATFORMS[$p] ?? $p) ?></td><td><?= e($b['version']) ?> <span class="muted small"><?= e($b['date']) ?></span></td>
                        <td dir="ltr" class="ltr-cell small"><a href="<?= e($b['url']) ?>"><?= e($b['name']) ?></a></td><td class="small"><?= e(human_size($b['size'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            <?php else: ?><p class="muted small">עוד אין גרסאות במאגר.</p><?php endif; ?>

            <div class="gh-up" id="gh-up" data-chunk="<?= gh_chunk_size() ?>" data-csrf="<?= e(csrf_token()) ?>"
                 data-chunk-url="<?= e(admin_url('cdkeys', ['a' => 'gh_chunk'])) ?>" data-push-url="<?= e(admin_url('cdkeys', ['a' => 'gh_push'])) ?>" data-status-url="<?= e(admin_url('cdkeys', ['a' => 'gh_status'])) ?>">
                <h3>העלאת גרסה חדשה</h3>
                <div class="field"><label>הקובץ (מומלץ ZIP, עד 2GB)</label><input type="file" id="gh-file"></div>
                <div class="field"><label>מערכת הפעלה</label>
                    <select id="gh-platform"><?php foreach (CDKEY_PLATFORMS as $p => $l): ?><option value="<?= e($p) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label>מספר גרסה</label><input id="gh-version" dir="ltr" placeholder="למשל 1.0.2 (ריק = לפי התאריך)">
                    <p class="help">אותו מספר גרסה ל-Mac ול-Windows שם את שניהם באותה גרסה.</p></div>
                <div class="field"><label>מה חדש (לא חובה)</label><textarea id="gh-notes" rows="2"></textarea></div>
                <button type="button" class="btn btn-primary" id="gh-go">⬆ העלאה ל-GitHub</button>
                <div class="gh-progress" hidden><div class="gh-bar"><span></span></div><p class="small gh-msg"></p></div>
                <p class="muted small">משאירים את העמוד פתוח עד שההעלאה מהמחשב מסתיימת. אחר כך האתר ממשיך לשלוח את הקובץ ל-GitHub לבד, גם אם סוגרים.</p>
            </div>
        <?php endif; ?>
        <details<?= $connected ? '' : ' open' ?>>
            <summary class="small">הגדרות חיבור</summary>
            <form method="post" action="<?= e(admin_url('cdkeys', ['a' => 'gh_save'])) ?>" autocomplete="off">
                <?= csrf_field() ?>
                <div class="field"><label>מאגר</label><input name="gh_repo" dir="ltr" value="<?= e($repo) ?>" placeholder="opkl10/northgate-builds"></div>
                <div class="field"><label>Token</label>
                    <?php if (gh_token() !== ''): ?><p class="small">✓ שמור: <span dir="ltr"><?= e(substr(gh_token(), 0, 11) . '…' . substr(gh_token(), -4)) ?></span> (<?= strlen(gh_token()) ?> תווים). להחלפה, הדביקו חדש.</p><?php endif; ?>
                    <input type="text" name="gh_token" dir="ltr" placeholder="github_pat_..." autocomplete="off" spellcheck="false" data-lpignore="true" data-1p-ignore class="masked">
                    <?php if (gh_token() !== ''): ?><label class="check small"><input type="checkbox" name="gh_remove" value="1"> למחוק את ה-Token</label><?php endif; ?></div>
                <div class="field"><label class="check"><input type="checkbox" name="gh_auto" value="1"<?= setting('gh_auto', '1') !== '0' ? ' checked' : '' ?>> כפתורי ההורדה מצביעים תמיד לגרסה האחרונה ב-GitHub</label>
                    <p class="help">גם גרסה שמעלים ישירות ל-GitHub (בלי האתר) תופיע תוך כמה דקות. שם הקובץ צריך לכלול mac, win או linux.</p></div>
                <button class="btn">שמירה ובדיקה</button>
            </form>
        </details>
    </section>
    <script>
    (function () {
      var box = document.getElementById('gh-up'); if (!box) return;
      var go = document.getElementById('gh-go'), prog = box.querySelector('.gh-progress'), bar = box.querySelector('.gh-bar span'), msg = box.querySelector('.gh-msg');
      function show(pct, text) { prog.hidden = false; bar.style.width = pct + '%'; msg.textContent = text; }
      function post(url, data) {
        var fd = new FormData(); fd.append('_csrf', box.dataset.csrf);
        Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
      }
      go.addEventListener('click', async function () {
        var f = document.getElementById('gh-file').files[0];
        if (!f) { alert('בחרו קובץ'); return; }
        if (f.size > 2147483647) { alert('הקובץ גדול מ-2GB, המגבלה של GitHub. דחסו אותו (ZIP) או חלקו אותו.'); return; }
        go.disabled = true;
        var id = Array.from(crypto.getRandomValues(new Uint8Array(12))).map(function (b) { return b.toString(16).padStart(2, '0'); }).join('');
        var size = +box.dataset.chunk, total = Math.max(1, Math.ceil(f.size / size));
        try {
          for (var i = 0; i < total; i++) {
            var tries = 0, r;
            while (true) {
              try { r = await post(box.dataset.chunkUrl, { upload: id, index: i, total: total, size: f.size, name: f.name, chunk: f.slice(i * size, (i + 1) * size) }); }
              catch (e) { r = { ok: false, error: 'שגיאת רשת', retry: true }; }
              if (r.ok || !r.retry || ++tries > 4) break;
              await new Promise(function (ok) { setTimeout(ok, 2000 * tries); });
            }
            if (!r.ok) throw new Error(r.error);
            show(Math.round((i + 1) * 50 / total), 'מעלה מהמחשב לאתר… ' + Math.round((i + 1) * 100 / total) + '%');
          }
          var p = await post(box.dataset.pushUrl, { upload: id, platform: document.getElementById('gh-platform').value,
            version: document.getElementById('gh-version').value, notes: document.getElementById('gh-notes').value });
          if (!p.ok) throw new Error(p.error);
          while (true) {
            await new Promise(function (ok) { setTimeout(ok, 2500); });
            var s = await post(box.dataset.statusUrl, { upload: id });
            if (s.state === 'error') throw new Error(s.msg);
            if (s.state === 'done') { show(100, '✓ הגרסה ' + s.version + ' עלתה ל-GitHub. כפתורי ההורדה כבר מצביעים אליה.'); setTimeout(function () { location.reload(); }, 2500); return; }
            show(50 + Math.round((s.pct || 0) / 2), 'שולח מהאתר ל-GitHub… ' + (s.pct || 0) + '%');
          }
        } catch (e) {
          show(0, '✗ ' + e.message); go.disabled = false;
        }
      });
    })();
    </script>
    <?php
}
