<?php
declare(strict_types=1);

// Local dev server (php -S localhost:8000 index.php): serve real files directly.
if (PHP_SAPI === 'cli-server') {
    $p = urldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (preg_match('#^/(app|data|templates)(/|$)|^/config\.php$#', $p)) { http_response_code(403); exit('Forbidden'); }
    $f = __DIR__ . $p;
    if ($p !== '/' && (is_file($f) || (is_dir($f) && is_file(rtrim($f, '/') . '/index.php')))) return false;
}

/*
 * Everything runs through this one file (site, admin panel, installer), so it
 * also works on hosts that block direct access to other PHP files.
 */

/** Make files readable by the web server (755 folders / 644 files). Some hosts
 *  create extracted/uploaded files as owner-only, which hides CSS and images. */
function studio_fix_perms(string $root): void
{
    foreach (['app', 'assets', 'templates', 'data', 'uploads'] as $d) {
        $path = $root . '/' . $d;
        if (!is_dir($path)) continue;
        @chmod($path, 0755);
        try {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
            foreach ($it as $f) @chmod($f->getPathname(), $f->isDir() ? 0755 : 0644);
        } catch (Throwable $e) {
        }
    }
    foreach (['index.php', 'config.php', '.htaccess'] as $f) if (is_file("$root/$f")) @chmod("$root/$f", 0644);
}

/** Move the contents of $from into $to (merging folders), then remove $from. */
function studio_move_up(string $from, string $to): void
{
    foreach (scandir($from) ?: [] as $name) {
        if ($name === '.' || $name === '..') continue;
        $src = "$from/$name";
        $dst = "$to/$name";
        if (is_dir($src) && is_dir($dst)) {
            studio_move_up($src, $dst);
        } else {
            if (is_file($dst)) @unlink($dst);
            @rename($src, $dst);
        }
    }
    @rmdir($from);
}

/* Step 0a: site-files.zip uploaded? Unpack it (also used to update the site). */
$zipFile = __DIR__ . '/site-files.zip';
$unpackError = '';
if (is_file($zipFile)) {
    if (!class_exists('ZipArchive')) {
        $unpackError = 'השרת לא תומך בפתיחת קבצי ZIP. פתחו את site-files.zip דרך מנהל הקבצים של האחסון ("חילוץ" / "Extract") ורעננו את העמוד.';
    } else {
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) {
            $unpackError = 'לא הצלחנו לפתוח את site-files.zip. ייתכן שהוא לא הועלה במלואו. העלו אותו שוב.';
        } else {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string)$zip->getNameIndex($i);
                if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\') || preg_match('#^[A-Za-z]:#', $name)) {
                    $unpackError = 'קובץ ה-ZIP מכיל נתיב לא תקין.';
                    break;
                }
            }
            if (!$unpackError && !$zip->extractTo(__DIR__)) $unpackError = 'החילוץ נכשל. בדקו שלתיקייה יש הרשאות כתיבה (755).';
            $zip->close();
            if (!$unpackError) {
                studio_fix_perms(__DIR__);
                if (!@unlink($zipFile)) @rename($zipFile, __DIR__ . '/data/site-files.zip.done');
                if (!is_file($zipFile)) {
                    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? '/'));
                    exit;
                }
            }
        }
    }
}

/* Step 0b: the ZIP was extracted into a subfolder (e.g. "site-files/")? Move it up. */
if (!is_file(__DIR__ . '/app/bootstrap.php')) {
    foreach (glob(__DIR__ . '/*/app/bootstrap.php') ?: [] as $found) {
        $sub = dirname($found, 2);
        if (in_array(basename($sub), ['data', 'uploads'], true)) continue;
        studio_move_up($sub, __DIR__);
        studio_fix_perms(__DIR__);
        break;
    }
}

/* Still no site files: explain what to upload. */
if (!is_file(__DIR__ . '/app/bootstrap.php')) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Setup</title>'
        . '<body style="font-family:system-ui,sans-serif;background:#14151c;color:#e8e9f0;margin:0;padding:60px 20px;line-height:1.65" dir="rtl">'
        . '<div style="max-width:600px;margin:auto;background:#fff;color:#1b1d26;border-radius:16px;padding:28px 32px">'
        . '<h1 style="margin-top:0">🎮 התקנת אתר הסטודיו</h1>'
        . ($unpackError ? '<p style="background:#fdecee;border:1px solid #f5b7bf;padding:12px 16px;border-radius:8px">' . htmlspecialchars($unpackError, ENT_QUOTES, 'UTF-8') . '</p>' : '')
        . '<p>חסרים קבצי האתר בשרת. העלו לתיקייה הראשית של האתר את <b>index.php</b> ואת <b>site-files.zip</b> (בלי לפתוח את ה-ZIP), ואז רעננו את העמוד.</p></div></body>';
    exit;
}

// Used by the installer to check whether clean URLs work on this server.
if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '__rewrite_test') && !isset($_GET['route'])) {
    header('Content-Type: text/plain');
    exit('rewrite-ok');
}

require_once __DIR__ . '/app/bootstrap.php';
require_once ROOT . '/templates/_partials.php';
require_once ROOT . '/templates/blocks.php';

// Work out the route
if (isset($_GET['route'])) {
    $route = (string)$_GET['route'];
} else {
    $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = rawurldecode($path);
    if (BASE !== '' && str_starts_with($path, BASE)) $path = substr($path, strlen(BASE));
    $path = preg_replace('#^/index\.php#', '', $path);
    $route = $path;
}
$route = trim($route, '/');

// Language: the main language is at /, the second one under /en (or /he)
lang(default_lang());
$second = second_lang();
$main = default_lang();
if ($route === $second || str_starts_with($route, $second . '/')) {
    $route = trim(substr($route, strlen($second)), '/');
    if (!bilingual_enabled()) redirect(url_for_lang($main, $route));
    lang($second);
} elseif ($route === $main || str_starts_with($route, $main . '/')) {
    // old links with the main-language prefix
    redirect(url_for_lang($main, trim(substr($route, strlen($main)), '/')));
}
$qs = $_GET;
unset($qs['route']);
current_route($route, $qs);

// Admin panel
if ($route === 'admin' || str_starts_with($route, 'admin/')) {
    require ROOT . '/app/admin/index.php';
    exit;
}

$parts = $route === '' ? [] : explode('/', $route);
$section = $parts[0] ?? '';
$slug = $parts[1] ?? null;
if (count($parts) > 2) not_found();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($section) {

case '':
    $home = row('pages', ['is_home' => 1]);
    render('page', ['page' => $home, 'blocks' => page_blocks($home), 'nav' => 'home', 'is_home' => true,
        'page_description' => tr($home, 'meta_description') ?: null]);
    break;

case 'games':
    if ($slug === null) {
        render('games', [
            'games' => rows('games', ['published' => 1], 'sort_order, id DESC'),
            'page_title' => t('Games'), 'nav' => 'games',
        ]);
        break;
    }
    $game = row('games', fn($r) => $r['slug'] === $slug && ($r['published'] || is_admin()));
    if (!$game) not_found();
    render('game', [
        'game'  => $game,
        'posts' => rows('posts', ['published' => 1, 'game_id' => $game['id']], 'published_at DESC, id DESC', 3),
        'page_title' => tr($game, 'title'),
        'page_description' => tr($game, 'tagline') ?: excerpt(tr($game, 'description')),
        'page_image' => $game['hero'] ?: $game['cover'],
        'nav' => 'games',
    ]);
    break;

case 'news':
    if ($slug === null) {
        $cats = post_categories();
        $cat = isset($cats[$_GET['category'] ?? '']) ? $_GET['category'] : '';
        $per = 9;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $where = $cat ? ['published' => 1, 'category' => $cat] : ['published' => 1];
        $total = count_rows('posts', $where);
        $posts = rows('posts', $where, 'published_at DESC, id DESC', $per, ($page - 1) * $per);
        render('news', [
            'posts' => $posts, 'category' => $cat, 'page' => $page, 'pages' => max(1, (int)ceil($total / $per)),
            'page_title' => $cat ? $cats[$cat] : t('News & Devlogs'), 'nav' => 'news',
        ]);
        break;
    }
    $post = row('posts', fn($r) => $r['slug'] === $slug && ($r['published'] || is_admin()));
    if (!$post) not_found();
    $pg = $post['game_id'] ? row_by_id('games', $post['game_id']) : null;
    $post['game_title'] = $pg && $pg['published'] ? tr($pg, 'title') : null;
    $post['game_slug'] = $pg ? $pg['slug'] : null;
    render('post', [
        'post' => $post,
        'more' => rows('posts', fn($r) => $r['published'] && $r['id'] !== $post['id'], 'published_at DESC, id DESC', 3),
        'page_title' => tr($post, 'title'),
        'page_description' => tr($post, 'excerpt') ?: excerpt(tr($post, 'body')),
        'page_image' => $post['cover'],
        'page_type' => 'article',
        'nav' => 'news',
    ]);
    break;

case 'team':
    if ($slug !== null) not_found();
    render('team', [
        'team' => rows('team', ['published' => 1], 'sort_order, id'),
        'page_title' => t('Team'), 'nav' => 'team',
    ]);
    break;

case 'careers':
    if ($slug === null) {
        render('careers', [
            'jobs' => rows('jobs', ['published' => 1], 'sort_order, id DESC'),
            'page_title' => t('Careers'), 'nav' => 'careers',
        ]);
        break;
    }
    $job = row('jobs', fn($r) => $r['slug'] === $slug && ($r['published'] || is_admin()));
    if (!$job) not_found();
    render('job', [
        'job' => $job,
        'page_title' => tr($job, 'title') . ' — ' . t('Careers'),
        'page_description' => tr($job, 'summary') ?: excerpt(tr($job, 'description')),
        'nav' => 'careers',
    ]);
    break;

case 'press':
    if ($slug !== null) not_found();
    render('press', [
        'games' => rows('games', ['published' => 1], 'sort_order, id DESC'),
        'page_title' => t('Press Kit'), 'nav' => 'press',
    ]);
    break;

case 'contact':
    if ($slug !== null) not_found();
    $types = contact_types();
    $errors = [];
    $old = ['name' => '', 'email' => '', 'type' => $_GET['type'] ?? 'general', 'subject' => $_GET['subject'] ?? '', 'body' => ''];

    if ($method === 'POST') {
        csrf_check();
        foreach ($old as $k => $_) $old[$k] = trim((string)($_POST[$k] ?? ''));
        // Honeypot: real people leave this empty
        if (!empty($_POST['website'])) { flash('success', t('Thanks! Your message has been sent.')); redirect(url('contact')); }

        if ($old['name'] === '' || mb_strlen($old['name']) > 100) $errors['name'] = t('Please enter your name.');
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = t('Please enter a valid email.');
        if (!isset($types[$old['type']])) $old['type'] = 'general';
        if (mb_strlen($old['subject']) > 200) $errors['subject'] = t('Subject is too long.');
        if (mb_strlen($old['body']) < 5 || mb_strlen($old['body']) > 10000) $errors['body'] = t('Please write a message (5–10,000 characters).');

        $since = date('Y-m-d H:i:s', time() - 3600);
        $recent = count_rows('messages', fn($r) => $r['ip'] === client_ip() && $r['created_at'] > $since);
        if ($recent >= 5) $errors['form'] = t('Too many messages from your connection. Please try again later.');

        if (!$errors) {
            insert_row('messages', ['name' => $old['name'], 'email' => $old['email'], 'type' => $old['type'],
                'subject' => $old['subject'], 'body' => $old['body'], 'ip' => client_ip()]);

            $to = setting('contact_email');
            if (setting('notify_on_message') === '1' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $subject = '[' . setting('studio_name', 'Website') . '] New message: ' . ($old['subject'] ?: $types[$old['type']]);
                $subject = '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $subject)) . '?=';
                $body = "From: {$old['name']} <{$old['email']}>\nType: {$types[$old['type']]}\n\n{$old['body']}";
                $headers = "Content-Type: text/plain; charset=UTF-8\r\nReply-To: " . str_replace(["\r", "\n"], '', $old['email']);
                @mail($to, $subject, $body, $headers);
            }
            flash('success', t('Thanks! Your message has been sent. We will get back to you soon.'));
            redirect(url('contact'));
        }
    }
    render('contact', ['types' => $types, 'errors' => $errors, 'old' => $old, 'page_title' => t('Contact'), 'nav' => 'contact']);
    break;

case 'subscribe':
    if ($method !== 'POST') redirect(url());
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    if (!empty($_POST['website'])) redirect_back(url(), '#newsletter');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 200) {
        flash('error', t('Please enter a valid email address.'));
    } else {
        $email = mb_strtolower($email);
        if (!row('subscribers', ['email' => $email])) {
            insert_row('subscribers', ['email' => $email, 'source' => mb_substr((string)($_POST['source'] ?? ''), 0, 100)]);
        }
        flash('success', t("You're on the list! Thanks for subscribing."));
    }
    redirect_back(url(), '#newsletter');

case 'api':
    // The game launcher: activate / check a CD key (app/cdkeys.php).
    if ($slug === 'activate' || $slug === 'check') cdkey_api($slug);
    not_found();

case 'key':
    // The page you send someone: their key, how to use it.
    $k = $slug ? row('cdkeys', ['token' => preg_replace('/[^a-f0-9]/', '', $slug)]) : null;
    if (!$k || (int)$k['revoked']) not_found();
    // /key/<token>?download=mac -> the build (only through a valid key page)
    $dl = (string)($_GET['download'] ?? '');
    if ($dl !== '' && isset(game_downloads()[$dl])) {
        header('Cache-Control: no-store');
        redirect(game_downloads()[$dl]['url']);
    }
    header('X-Robots-Tag: noindex');
    render('cdkey', ['k' => $k, 'used' => count(cdkey_activations($k)), 'page_title' => 'Northgate',
        'game' => row('games', ['published' => 1], 'featured DESC, sort_order, id DESC'), 'downloads' => game_downloads(), 'nav' => '']);
    break;

case 'feed.xml':
    $posts = rows('posts', ['published' => 1], 'published_at DESC, id DESC', 20);
    header('Content-Type: application/rss+xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<rss version="2.0"><channel>';
    echo '<title>' . e(setting_t('studio_name')) . '</title><link>' . e(absolute_url(url())) . '</link><description>' . e(setting_t('tagline')) . '</description>';
    foreach ($posts as $p) {
        $link = absolute_url(url('news/' . $p['slug']));
        echo '<item><title>' . e(tr($p, 'title')) . '</title><link>' . e($link) . '</link><guid>' . e($link) . '</guid>';
        echo '<pubDate>' . date(DATE_RSS, strtotime($p['published_at'] ?: $p['created_at']) ?: time()) . '</pubDate>';
        echo '<description>' . e(tr($p, 'excerpt') ?: excerpt(tr($p, 'body'), 300)) . '</description></item>';
    }
    echo '</channel></rss>';
    break;

case 'sitemap.xml':
    header('Content-Type: application/xml; charset=UTF-8');
    $urls = ['', 'games', 'news', 'team', 'careers', 'press', 'contact'];
    foreach (rows('pages', ['published' => 1, 'is_home' => 0]) as $r) $urls[] = $r['slug'];
    foreach (rows('games', ['published' => 1]) as $r) $urls[] = 'games/' . $r['slug'];
    foreach (rows('posts', ['published' => 1]) as $r) $urls[] = 'news/' . $r['slug'];
    foreach (rows('jobs', ['published' => 1]) as $r) $urls[] = 'careers/' . $r['slug'];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) {
        echo '<url><loc>' . e(absolute_url(url_for_lang(default_lang(), $u))) . '</loc></url>';
        if (bilingual_enabled()) echo '<url><loc>' . e(absolute_url(url_for_lang(second_lang(), $u))) . '</loc></url>';
    }
    echo '</urlset>';
    break;

case 'robots.txt':
    header('Content-Type: text/plain');
    echo "User-agent: *\nDisallow: /admin\nSitemap: " . absolute_url(url('sitemap.xml')) . "\n";
    break;

default:
    // Pages made with the page builder
    if ($slug === null) {
        $page = row('pages', fn($r) => $r['slug'] === $section && !$r['is_home'] && ($r['published'] || is_admin()));
        if ($page && ($page['mode'] ?? 'builder') === 'text') {
            render('textpage', ['page' => $page, 'nav' => $page['slug'],
                'page_title' => tr($page, 'title'), 'page_description' => tr($page, 'meta_description') ?: excerpt(tr($page, 'body'))]);
            break;
        }
        if ($page) {
            render('page', ['page' => $page, 'blocks' => page_blocks($page), 'nav' => $page['slug'],
                'page_title' => tr($page, 'title'), 'page_description' => tr($page, 'meta_description') ?: null]);
            break;
        }
    }
    not_found();
}
