<?php
declare(strict_types=1);
// Included by the root index.php for the /admin route.
defined('ROOT') || exit;
define('IN_ADMIN', true);
require_once __DIR__ . '/entities.php';
require __DIR__ . '/view.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');


$s = (string)($_GET['s'] ?? 'dashboard');
$a = (string)($_GET['a'] ?? 'list');
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

/* ---------------- First visit: choose the admin password ---------------- */
if (count_rows('users') === 0) {
    $errors = [];
    if ($post && $s === 'setup') {
        csrf_check();
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/', $u)) $errors[] = 'שם משתמש: 3–50 תווים באנגלית, מספרים או _ . @ -';
        if (mb_strlen($p) < 10) $errors[] = 'הסיסמה חייבת להכיל לפחות 10 תווים.';
        if ($p !== ($_POST['password2'] ?? '')) $errors[] = 'אימות הסיסמה לא תואם.';
        if (!$errors && count_rows('users') === 0) {
            $uid = insert_row('users', ['username' => $u, 'password_hash' => password_hash($p, PASSWORD_DEFAULT)]);
            save_setting('pretty_urls', ($_POST['pretty'] ?? '') === '1' ? '1' : '0');
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $uid;
            $_SESSION['admin_name'] = $u;
            flash('success', 'ברוכים הבאים! מכאן מנהלים את כל האתר. התחילו מ"הגדרות האתר" כדי לקבוע שם ומיתוג.');
            redirect(admin_url());
        }
    }
    view_setup($errors);
    exit;
}

/* ---------------- Login ---------------- */
if (!is_admin()) {
    $error = '';
    if ($post && $s === 'login') {
        csrf_check();
        $ip = client_ip();
        delete_rows('login_attempts', fn($r) => (int)$r['at'] < time() - 900);
        $fails = count_rows('login_attempts', ['ip' => $ip]);
        if ($fails >= 8) {
            $error = 'יותר מדי ניסיונות כושלים. נסו שוב בעוד 15 דקות.';
        } else {
            $u = row('users', ['username' => trim((string)($_POST['username'] ?? ''))]);
            if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$u['id'];
                $_SESSION['admin_name'] = $u['username'];
                delete_rows('login_attempts', ['ip' => $ip]);
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                    update_row('users', (int)$u['id'], ['password_hash' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT)]);
                }
                redirect(admin_url());
            }
            insert_row('login_attempts', ['ip' => $ip, 'at' => time()]);
            $error = 'שם משתמש או סיסמה שגויים.';
        }
    }
    view_login($error);
    exit;
}

/* ---------------- Logged in ---------------- */
if (!row_by_id('users', $_SESSION['admin_id'])) { $_SESSION = []; redirect(admin_url()); }
if ($s === 'logout') {
    if ($post) { csrf_check(); $_SESSION = []; session_destroy(); }
    redirect(admin_url());
}

$entities = admin_entities();

/* ---------- Image upload (used by the page builder) ---------- */
if ($s === 'upload') {
    header('Content-Type: application/json; charset=UTF-8');
    if (!$post) { echo json_encode(['ok' => false, 'error' => 'POST only']); exit; }
    csrf_check();
    try {
        if (empty($_FILES['file'])) throw new RuntimeException('לא נבחר קובץ.');
        $path = save_upload($_FILES['file'], 'image');
        echo json_encode(['ok' => true, 'path' => $path, 'url' => asset($path)]);
    } catch (RuntimeException $ex) {
        echo json_encode(['ok' => false, 'error' => $ex->getMessage()]);
    }
    exit;
}

/* ---------- Page builder ---------- */
if ($s === 'pages' && in_array($a, ['builder', 'preview', 'save'], true)) {
    $page = row_by_id('pages', $id);
    if (!$page) { flash('error', 'העמוד לא נמצא.'); redirect(admin_url('pages')); }
    $blang = (string)($_GET['lang'] ?? default_lang());
    if (!isset(LANGS[$blang])) $blang = 'en';
    $blocksField = $blang === 'he' ? 'blocks' : 'blocks_en';

    if ($a === 'builder') {
        require __DIR__ . '/builder_view.php';
        view_builder($page, $blang);
        exit;
    }
    if (!$post) redirect(admin_url('pages'));
    csrf_check();
    $blocks = sanitize_blocks(json_decode((string)($_POST['blocks'] ?? '[]'), true));

    if ($a === 'save') {
        header('Content-Type: application/json; charset=UTF-8');
        update_row('pages', $id, [$blocksField => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => date('Y-m-d H:i:s')]);
        if ($blang === 'he') translate_queue_add('pages', $id);
        echo json_encode(['ok' => true, 'blocks' => $blocks]);
        exit;
    }
    // preview: render the public page with these (unsaved) blocks
    require_once ROOT . '/templates/_partials.php';
    require_once ROOT . '/templates/blocks.php';
    lang($blang);
    current_route($page['is_home'] ? '' : $page['slug'], []);
    render('page', ['page' => $page, 'blocks' => $blocks, 'builder_preview' => true, 'nav' => $page['is_home'] ? 'home' : $page['slug'],
        'page_title' => $page['is_home'] ? null : tr($page, 'title')]);
    exit;
}

/* ---------- Generic CRUD: games / posts / team / jobs ---------- */
if (isset($entities[$s])) {
    $ent = $entities[$s];
    $row = row_by_id($s, $id);
    if ($id && !$row) { flash('error', 'הפריט לא נמצא.'); redirect(admin_url($s)); }

    if ($a === 'delete' && $post && $row) {
        csrf_check();
        if ($s === 'pages' && $row['is_home']) { flash('error', 'אי אפשר למחוק את דף הבית.'); redirect(admin_url('pages')); }
        delete_rows($s, ['id' => $id]);
        if ($s === 'games') update_rows('posts', ['game_id' => $id], ['game_id' => null]);
        flash('success', $ent['singular'] . ' נמחק.');
        redirect(admin_url($s));
    }

    if ($s === 'pages') {
        $pageMode = $row ? ($row['mode'] ?? 'builder') : ((($_GET['mode'] ?? 'text') === 'builder') ? 'builder' : 'text');
        if ($pageMode === 'builder') $ent['fields'] = array_values(array_filter($ent['fields'], fn($f) => empty($f['text_only'])));
        $ent['page_mode'] = $pageMode;
    }

    // Content editing for designed pages: all texts, links and images as one document
    if ($s === 'pages' && $a === 'content' && $row) {
        if (($row['mode'] ?? 'builder') === 'text') redirect(admin_url('pages', ['a' => 'edit', 'id' => $id]));
        $clang = ($_GET['lang'] ?? 'he') === 'en' ? 'en' : 'he';
        $blocks = sanitize_blocks(page_blocks($row, $clang));
        $defs = [];
        $values = [];
        $orig = [];
        $items = flatten_blocks($blocks);   // includes blocks inside columns
        foreach ($items as $i => [$path, $b]) {
            foreach (block_content_fields($b['type']) as $f) {
                $name = 'c' . implode('_', $path) . '__' . $f['name'];
                $type = $f['type'] === 'url' ? 'urltext' : ($f['type'] === 'markdown' ? 'richtext' : $f['type']);
                $defs[$i][] = ['name' => $name, 'type' => $type, 'label' => $f['label'], 'help' => $f['help'] ?? '',
                    'dir' => $clang === 'en' ? 'ltr' : 'rtl', 'field' => $f['name']];
                $val = $b['data'][$f['name']] ?? '';
                $orig[$name] = $val;
                // default titles are stored in English and translated on the site; show them as the site does
                if ($clang === 'he' && is_string($val) && isset(i18n_he()[$val])) $val = i18n_he()[$val];
                $values[$name] = $val;
            }
        }
        $errors = [];
        if ($post) {
            csrf_check();
            $flat = array_merge(...array_values($defs ?: [[]]));
            [$data, $errors] = collect_fields($flat, $values, null, null);
            if (!$errors) {
                foreach ($defs as $i => $list) {
                    $path = $items[$i][0];
                    foreach ($list as $d) {
                        $v = $data[$d['name']];
                        // untouched default title: keep the original (translated automatically per language)
                        if ($values[$d['name']] === $v && ($orig[$d['name']] ?? null) !== $v && is_string($orig[$d['name']] ?? null)) $v = $orig[$d['name']];
                        if (count($path) === 1) $blocks[$path[0]]['data'][$d['field']] = $v;
                        else $blocks[$path[0]]['data']['cols'][$path[1]][$path[2]]['data'][$d['field']] = $v;
                    }
                }
                $blocks = sanitize_blocks($blocks);
                update_row('pages', $id, [($clang === 'he' ? 'blocks' : 'blocks_en') => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => date('Y-m-d H:i:s')]);
                if ($clang === 'he') translate_queue_add('pages', $id);
                flash('success', 'התוכן נשמר.');
                redirect(admin_url('pages', ['a' => 'content', 'id' => $id, 'lang' => $clang]));
            }
            $values = array_merge($values, $data);
        }
        view_page_content($row, $clang, $items, $defs, $values, $errors);
        exit;
    }

    // Turn a written page into a designed (drag-and-drop) page
    if ($s === 'pages' && $a === 'convert' && $post && $row && ($row['mode'] ?? 'builder') === 'text') {
        csrf_check();
        $mk = function (string $title, string $body): string {
            $blocks = [new_block('heading', ['text' => $title, 'size' => 'xl'])];
            if (trim($body) !== '') $blocks[] = new_block('text', ['body' => $body]);
            return json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        };
        $upd = ['mode' => 'builder', 'blocks' => $mk((string)$row['title'], (string)$row['body'])];
        if (trim((string)$row['body_en']) !== '' || trim((string)$row['title_en']) !== '') {
            $upd['blocks_en'] = $mk((string)($row['title_en'] ?: $row['title']), (string)($row['body_en'] ?: $row['body']));
        }
        update_row('pages', $id, $upd);
        flash('success', 'העמוד הועבר לבונה העמודים. מעכשיו עורכים אותו בגרירה.');
        redirect(admin_url('pages', ['a' => 'builder', 'id' => $id]));
    }

    if ($a === 'edit' || $a === 'new') {
        $errors = [];
        if ($post) {
            csrf_check();
            [$data, $errors] = collect_fields($ent['fields'], $row ?? [], $s, $id);
            // Addresses are chosen automatically (in English)
            if (in_array($s, ['pages', 'games', 'posts', 'jobs'], true)) {
                $data['slug'] = ($s === 'pages' && $row && $row['is_home']) ? 'home' : auto_slug($s, $data + ($row ?? []), $id, (string)($row['slug'] ?? ''));
            }
            if (!$errors) {
                if ($row) {
                    update_row($s, $id, $data);
                } else {
                    $id = insert_row($s, $data);
                }
                translate_queue_add($s, $id);
                if ($s === 'games' && !empty($data['featured'])) {
                    update_rows('games', fn($r) => $r['id'] !== $id, ['featured' => 0]);
                }
                if ($s === 'pages' && !$row) {
                    if ($ent['page_mode'] === 'builder') {
                        update_row('pages', $id, ['mode' => 'builder', 'blocks' => json_encode([new_block('heading', ['text' => $data['title'], 'size' => 'xl']), new_block('text', block_defaults_he('text'))], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                        redirect(admin_url('pages', ['a' => 'builder', 'id' => $id]));
                    }
                    update_row('pages', $id, ['mode' => 'text']);
                    flash('success', 'העמוד נוצר. אפשר להמשיך לכתוב, או לצפות בו באתר.');
                    redirect(admin_url('pages', ['a' => 'edit', 'id' => $id]));
                }
                flash('success', 'נשמר בהצלחה.');
                redirect(admin_url($s, ['a' => 'edit', 'id' => $id]));
            }
            $row = array_merge($row ?? [], $data);
        }
        view_entity_form($s, $ent, $row, $errors);
        exit;
    }

    $rows = rows($s, [], $ent['order']);
    view_entity_list($s, $ent, $rows);
    exit;
}

/* ---------- Other sections ---------- */
switch ($s) {

case 'dashboard':
    view_dashboard();
    break;

case 'messages':
    if ($a === 'delete' && $post) {
        csrf_check();
        delete_rows('messages', ['id' => $id]);
        flash('success', 'ההודעה נמחקה.');
        redirect(admin_url('messages'));
    }
    if ($a === 'unread' && $post) {
        csrf_check();
        update_row('messages', (int)$id, ['is_read' => 0]);
        redirect(admin_url('messages'));
    }
    if ($a === 'view' && $id) {
        $m = row_by_id('messages', $id);
        if (!$m) redirect(admin_url('messages'));
        if (!$m['is_read']) update_row('messages', (int)$id, ['is_read' => 1]);
        view_message($m);
        break;
    }
    view_messages(rows('messages', [], 'id DESC', 500));
    break;

case 'subscribers':
    if ($a === 'export') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['email', 'source', 'subscribed_at'], ',', '"', '\\');
        foreach (rows('subscribers') as $r) {
            $r = ['email' => $r['email'], 'source' => $r['source'], 'created_at' => $r['created_at']];
            // Prevent spreadsheet formula injection
            $r = array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v, $r);
            fputcsv($out, array_values($r), ',', '"', '\\');
        }
        exit;
    }
    if ($a === 'delete' && $post) {
        csrf_check();
        delete_rows('subscribers', ['id' => $id]);
        flash('success', 'המנוי הוסר.');
        redirect(admin_url('subscribers'));
    }
    view_subscribers(rows('subscribers', [], 'id DESC'));
    break;

case 'cdkeys':
    $fresh = [];
    if ($post) {
        csrf_check();
        if ($a === 'create') {
            $fresh = cdkey_create((int)($_POST['count'] ?? 1), trim((string)($_POST['label'] ?? '')));
            flash('success', 'המפתחות נוצרו.');
        } elseif ($a === 'revoke' && ($r = row_by_id('cdkeys', $id))) {
            update_row('cdkeys', (int)$id, ['revoked' => (int)$r['revoked'] ? 0 : 1]);
            flash('success', (int)$r['revoked'] ? 'המפתח הוחזר.' : 'המפתח בוטל.');
            redirect(admin_url('cdkeys'));
        } elseif ($a === 'reset') {
            update_row('cdkeys', (int)$id, ['activations' => '[]']);
            flash('success', 'ההפעלות אופסו.');
            redirect(admin_url('cdkeys'));
        } elseif ($a === 'downloads') {
            foreach (CDKEY_PLATFORMS as $p => $l) {
                $u = trim((string)($_POST['download_' . $p] ?? ''));
                if ($u !== '' && !preg_match('#^https?://#i', $u)) { flash('error', 'קישור ההורדה ל-' . $l . ' צריך להתחיל ב-https://'); redirect(admin_url('cdkeys')); }
                save_setting('download_' . $p, $u);
                save_setting('download_' . $p . '_note', mb_substr(trim((string)($_POST['download_' . $p . '_note'] ?? '')), 0, 200));
            }
            flash('success', 'קישורי ההורדה נשמרו. הם מופיעים בעמוד של כל מפתח.');
            redirect(admin_url('cdkeys'));
        } elseif (in_array($a, ['gh_chunk', 'gh_push', 'gh_status'], true)) {
            header('Content-Type: application/json; charset=UTF-8');
            try {
                if (!gh_connected()) throw new RuntimeException('קודם מחברים את GitHub.');
                $uid = (string)($_POST['upload'] ?? '');
                $res = match ($a) {
                    'gh_chunk' => gh_receive_chunk($uid, (int)($_POST['index'] ?? -1), (int)($_POST['total'] ?? 0), (int)($_POST['size'] ?? 0),
                        mb_substr((string)($_POST['name'] ?? 'game'), 0, 120), $_FILES['chunk'] ?? []),
                    'gh_push' => (function () use ($uid) {
                        gh_start_push($uid, (string)($_POST['platform'] ?? ''), (string)($_POST['version'] ?? ''), (string)($_POST['notes'] ?? ''));
                        return ['ok' => true];
                    })(),
                    'gh_status' => ['ok' => true] + gh_status_read($uid),
                };
                echo json_encode($res, JSON_UNESCAPED_UNICODE);
            } catch (Throwable $e) {
                echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            }
            exit;
        } elseif ($a === 'gh_save') {
            $repo = trim((string)($_POST['gh_repo'] ?? ''));
            $repo = preg_replace('#^https?://github\.com/#i', '', rtrim($repo, '/'));
            $repo = preg_replace('#\.git$#', '', $repo);
            if ($repo !== '' && !preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo)) { flash('error', 'המאגר צריך להיות בצורה owner/name, למשל opkl10/northgate-builds.'); redirect(admin_url('cdkeys')); }
            save_setting('gh_repo', $repo);
            $tok = preg_replace('/\s+/', '', (string)($_POST['gh_token'] ?? ''));
            if (!empty($_POST['gh_remove'])) save_setting('gh_token', '');
            elseif ($tok !== '') {
                // a GitHub token starts with github_pat_ (fine-grained) or ghp_ (classic); anything else is usually the browser filling in a saved password
                if (!preg_match('/^(github_pat_[A-Za-z0-9_]{60,}|ghp_[A-Za-z0-9]{30,})$/', $tok)) {
                    save_setting('gh_repo', $repo);
                    flash('error', 'זה לא Token של GitHub: הוא צריך להתחיל ב-github_pat_ ולהיות ארוך (בערך 90 תווים). ייתכן שהדפדפן מילא כאן סיסמה שמורה, או שהודבק רק חלק. העתיקו את ה-Token שוב מ-GitHub והדביקו.');
                    redirect(admin_url('cdkeys') . '#gh');
                }
                save_setting('gh_token', $tok);
            }
            save_setting('gh_auto', !empty($_POST['gh_auto']) ? '1' : '0');
            save_setting('gh_builds_cache', '');
            $err = gh_connected() ? gh_test() : null;
            if ($err) flash('error', 'נשמר, אבל החיבור לא עובד: ' . $err);
            else flash('success', gh_connected() ? 'GitHub מחובר ✓' : 'נשמר.');
            redirect(admin_url('cdkeys'));
        } elseif ($a === 'delete') {
            delete_rows('cdkeys', ['id' => $id]);
            flash('success', 'המפתח נמחק.');
            redirect(admin_url('cdkeys'));
        }
    }
    view_cdkeys(rows('cdkeys', [], 'id DESC'), $fresh);
    break;

case 'settings':
    $fields = admin_settings_fields();
    $current = [];
    foreach ($fields as $f) $current[$f['name']] = setting($f['name'], (string)($f['default'] ?? ''));
    $errors = [];
    if ($post) {
        csrf_check();
        [$data, $errors] = collect_fields($fields, $current, null, null);
        if (!$errors) {
            foreach ($data as $k => $v) save_setting($k, (string)$v);
            translate_queue_add('settings', 0);
            flash('success', 'ההגדרות נשמרו.');
            redirect(admin_url('settings'));
        }
        $current = array_merge($current, $data);
    }
    view_settings($fields, $current, $errors);
    break;

case 'update':
    $error = '';
    if ($post) {
        csrf_check();
        if ($a === 'mode') {
            $mode = (string)($_POST['mode'] ?? 'auto');
            save_setting('update_mode', in_array($mode, ['auto', 'notify', 'off'], true) ? $mode : 'auto');
            flash('success', 'ההגדרה נשמרה.');
            redirect(admin_url('update'));
        }
        if ($a === 'check' || $a === 'install') {
            $m = check_for_update();
            if ($a === 'install' && $m) {
                $r = install_update($m);
                if ($r === true) { flash('success', 'האתר עודכן לגרסה ' . $m['version'] . '. התוכן נשאר כמו שהיה.'); redirect(admin_url('update')); }
                $error = $r;
            } elseif (!$m) {
                $le = setting('update_last_error');
                if ($le !== '') $error = $le; else { flash('success', 'האתר מעודכן לגרסה האחרונה.'); redirect(admin_url('update')); }
            } else {
                redirect(admin_url('update'));
            }
        }
        if ($a === 'upload') {
            $f = $_FILES['package'] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) $error = 'לא נבחר קובץ, או שההעלאה נכשלה.';
            else {
                $r = install_package($f['tmp_name']);
                if ($r === true) { flash('success', 'המערכת עודכנה בהצלחה. התוכן, התמונות וההגדרות נשארו כמו שהיו.'); redirect(admin_url('update')); }
                $error = $r;
            }
        }
    }
    view_update($error);
    break;

case 'fonts':
    if ($post) {
        csrf_check();
        $fid = (string)($_POST['font'] ?? '');
        try {
            if ($a === 'upload') {
                $fid = add_custom_font((string)($_POST['name'] ?? ''), (string)($_POST['fallback'] ?? 'sans'), $_FILES['files'] ?? []);
                $use = (string)($_POST['use'] ?? '');
                foreach (['heading' => 'font_heading', 'body' => 'font_body'] as $u => $k) {
                    if ($use === $u || $use === 'both') save_setting('design_' . $k, 'up:' . $fid);
                }
                flash('success', 'הגופן הועלה' . ($use ? ' ומופיע עכשיו באתר.' : '. בחרו איפה להשתמש בו.'));
            } elseif ($a === 'use' && isset(custom_fonts()[$fid])) {
                $use = (string)($_POST['use'] ?? '');
                foreach (['heading' => 'font_heading', 'body' => 'font_body'] as $u => $k) {
                    if ($use === $u || $use === 'both') save_setting('design_' . $k, 'up:' . $fid);
                }
                flash('success', 'הגופן הוגדר באתר.');
            } elseif ($a === 'files' && isset(custom_fonts()[$fid])) {
                $fonts = custom_fonts();
                foreach ($fonts[$fid]['files'] as $i => &$file) {
                    $w = (int)($_POST['weight'][$i] ?? 400);
                    $file['weight'] = isset(FONT_WEIGHTS[$w]) ? $w : 400;
                    $file['italic'] = !empty($_POST['italic'][$i]) ? 1 : 0;
                }
                unset($file);
                $n = trim((string)($_POST['name'] ?? ''));
                if ($n !== '') $fonts[$fid]['name'] = mb_substr($n, 0, 60);
                $fonts[$fid]['fallback'] = ($_POST['fallback'] ?? '') === 'serif' ? 'serif' : 'sans';
                save_custom_fonts($fonts);
                flash('success', 'הגופן עודכן.');
            } elseif ($a === 'delete') {
                delete_custom_font($fid);
                flash('success', 'הגופן נמחק. מקומות שהשתמשו בו חזרו לגופן המכשיר.');
            }
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        redirect(admin_url('fonts'));
    }
    view_fonts();
    break;

case 'translate':
    if ($post) {
        csrf_check();
        if ($a === 'run') {                     // translate one item now (JSON, or back to a form)
            $c = (string)($_POST['c'] ?? '');
            $tid = (int)($_POST['id'] ?? 0);
            $force = !empty($_POST['force']);
            $back = (string)($_POST['back'] ?? '');
            try {
                if (tr_api_key() === '') throw new RuntimeException('צריך להגדיר מפתח API בעמוד "תרגום לאנגלית".');
                if (!isset(translatable_fields()[$c])) throw new RuntimeException('פריט לא מוכר.');
                $n = translate_item($c, $tid, $force);
                $res = ['ok' => true, 'fields' => $n];
                $msg = $n ? 'התרגום לאנגלית מוכן (' . $n . ' שדות). אפשר לבדוק ולתקן בקבוצה "English".' : 'האנגלית כבר מעודכנת. אין מה לתרגם.';
            } catch (Throwable $e) {
                $res = ['ok' => false, 'error' => $e->getMessage()];
                $msg = $e->getMessage();
            }
            if ($back !== '' && str_starts_with($back, admin_url())) { flash($res['ok'] ? 'success' : 'error', $msg); redirect($back); }
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($a === 'test') {
            try {
                if (tr_api_key() === '') throw new RuntimeException('קודם שומרים מפתח API.');
                $r = claude_translate(['x' => ['text' => 'ברוכים הבאים לאתר שלנו!', 'kind' => 'plain']], 'A test sentence.');
                flash('success', 'החיבור עובד ✓ ("ברוכים הבאים לאתר שלנו!" → "' . $r['x'] . '")');
            } catch (Throwable $e) {
                flash('error', $e->getMessage());
            }
            redirect(admin_url('translate'));
        }
        // settings
        $key = trim((string)($_POST['ai_api_key'] ?? ''));
        if (!empty($_POST['remove_key'])) save_setting('ai_api_key', '');
        elseif ($key !== '') {
            if (!preg_match('/^sk-ant-[A-Za-z0-9_\-]{20,}$/', $key)) { flash('error', 'זה לא נראה כמו מפתח API של Claude (מתחיל ב-sk-ant-).'); redirect(admin_url('translate')); }
            save_setting('ai_api_key', $key);
        }
        save_setting('translate_auto', !empty($_POST['translate_auto']) ? '1' : '0');
        save_setting('translate_notes', mb_substr((string)($_POST['translate_notes'] ?? ''), 0, 3000));
        flash('success', 'ההגדרות נשמרו.');
        redirect(admin_url('translate'));
    }
    view_translate();
    break;

case 'designer':
    view_designer(rows('pages', fn($r) => ($r['mode'] ?? 'builder') === 'builder', 'is_home DESC, sort_order, id'));
    break;

case 'design':
    $imgFields = admin_design_image_fields();
    $imgValues = [];
    foreach ($imgFields as $f) $imgValues[$f['name']] = setting($f['name']);
    $errors = [];
    if ($post) {
        csrf_check();
        design_save($_POST);
        [$data, $errors] = collect_fields($imgFields, $imgValues, null, null);
        if (!$errors) {
            foreach ($data as $k => $v) save_setting($k, (string)$v);
            flash('success', 'העיצוב נשמר ומופיע עכשיו בכל האתר.');
            redirect(admin_url('design'));
        }
    }
    view_design($imgFields, $imgValues, $errors);
    break;

case 'users':
    $errors = [];
    if ($post && $a === 'add') {
        csrf_check();
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/', $u)) $errors[] = 'שם משתמש: 3–50 תווים באנגלית, מספרים או _ . @ -';
        if (mb_strlen($p) < 10) $errors[] = 'הסיסמה חייבת להכיל לפחות 10 תווים.';
        if (!$errors && row('users', ['username' => $u])) $errors[] = 'שם המשתמש כבר קיים.';
        if (!$errors) {
            insert_row('users', ['username' => $u, 'password_hash' => password_hash($p, PASSWORD_DEFAULT)]);
            flash('success', 'המשתמש נוסף.');
            redirect(admin_url('users'));
        }
    }
    if ($post && $a === 'delete') {
        csrf_check();
        if ($id === (int)$_SESSION['admin_id']) {
            flash('error', 'אי אפשר למחוק את המשתמש שאתם מחוברים איתו.');
        } else {
            delete_rows('users', ['id' => $id]);
            flash('success', 'המשתמש נמחק.');
        }
        redirect(admin_url('users'));
    }
    if ($post && $a === 'password') {
        csrf_check();
        $me = row_by_id('users', $_SESSION['admin_id']);
        $new = (string)($_POST['new_password'] ?? '');
        if (!$me || !password_verify((string)($_POST['current_password'] ?? ''), $me['password_hash'])) $errors[] = 'הסיסמה הנוכחית שגויה.';
        elseif (mb_strlen($new) < 10) $errors[] = 'הסיסמה החדשה חייבת להכיל לפחות 10 תווים.';
        elseif ($new !== ($_POST['confirm_password'] ?? '')) $errors[] = 'אימות הסיסמה לא תואם.';
        if (!$errors) {
            update_row('users', (int)$me['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            flash('success', 'הסיסמה עודכנה.');
            redirect(admin_url('users'));
        }
    }
    view_users(rows('users'), $errors);
    break;

default:
    redirect(admin_url());
}

/* ---------------- Field collection & validation ---------------- */

/**
 * Read submitted values for $fields. $existing = current values (for images).
 * Returns [data, errors].
 */
function collect_fields(array $fields, array $existing, ?string $table, ?int $id): array
{
    $data = [];
    $errors = [];
    $titleField = $fields[0]['name'];
    $pending = array_slice((array)($_SESSION['pending_uploads'] ?? []), -50);
    $_SESSION['pending_uploads'] = $pending;

    foreach ($fields as $f) {
        $n = $f['name'];
        $v = $_POST[$n] ?? '';
        if (!is_string($v)) $v = '';
        $v = trim($v);

        switch ($f['type']) {
            case 'bool':
                $data[$n] = isset($_POST[$n]) ? 1 : 0;
                break;
            case 'number':
                $data[$n] = (int)$v;
                break;
            case 'url':
                if ($v !== '' && !preg_match('#^https?://[^\s<>"]+$#i', $v)) {
                    $errors[$n] = 'כתובת לא תקינה. חייבת להתחיל ב-https://';
                }
                $data[$n] = $v;
                break;
            case 'email':
                if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[$n] = 'אימייל לא תקין.';
                $data[$n] = $v;
                break;
            case 'color':
                $data[$n] = preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : '#e63946';
                break;
            case 'date':
                if ($v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $errors[$n] = 'תאריך לא תקין.';
                $data[$n] = $v;
                break;
            case 'select':
                $data[$n] = array_key_exists($v, $f['options']) ? $v : (string)array_key_first($f['options']);
                if ($n === 'game_id') $data[$n] = $data[$n] === '' ? null : (int)$data[$n];
                break;
            case 'slug':
                $data[$n] = $v; // finalized below
                break;
            case 'image':
            case 'file':
                $data[$n] = (string)($existing[$n] ?? '');
                // A file uploaded in an earlier attempt that failed validation
                $keep = (string)($_POST[$n . '__keep'] ?? '');
                if ($keep !== '' && in_array($keep, $pending, true)) $data[$n] = $keep;
                if (!empty($_POST[$n . '__remove'])) $data[$n] = '';
                if (!empty($_FILES[$n]) && ($_FILES[$n]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    try {
                        $data[$n] = save_upload($_FILES[$n], $f['type']);
                        $_SESSION['pending_uploads'][] = $data[$n];
                    } catch (RuntimeException $ex) {
                        $errors[$n] = $ex->getMessage();
                    }
                }
                break;
            case 'gallery':
                $existingList = json_list($existing[$n] ?? '[]');
                $list = $existingList;
                if (isset($_POST[$n . '__keep']) && is_array($_POST[$n . '__keep'])) {
                    $list = array_values(array_filter(array_map('strval', $_POST[$n . '__keep']),
                        fn($p) => in_array($p, $existingList, true) || in_array($p, $pending, true)));
                }
                $remove = array_map('strval', (array)($_POST[$n . '__remove'] ?? []));
                $list = array_values(array_filter($list, fn($p) => !in_array($p, $remove, true)));
                foreach (files_list($n) as $file) {
                    try {
                        $list[] = $p = save_upload($file, 'image');
                        $_SESSION['pending_uploads'][] = $p;
                    } catch (RuntimeException $ex) {
                        $errors[$n] = $ex->getMessage();
                    }
                }
                $data[$n] = json_encode($list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                break;
            case 'richtext':
                $data[$n] = sanitize_html(mb_substr((string)($_POST[$n] ?? ''), 0, 300000));
                break;
            default: // text, textarea, markdown
                $data[$n] = $v;
        }

        if (!empty($f['required']) && ($data[$n] === '' || $data[$n] === null)) {
            $errors[$n] = 'שדה חובה.';
        }
    }


    return [$data, $errors];
}
