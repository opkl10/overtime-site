<?php
declare(strict_types=1);

function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Public URL for a route, e.g. url('games/my-game'). */
function url(string $route = '', array $query = []): string
{
    return url_for_lang(lang(), $route, $query);
}

/** URL for a route in a given language (Hebrew pages live under /he). */
function url_for_lang(string $lang, string $route = '', array $query = []): string
{
    $route = trim($route, '/');
    if ($lang !== default_lang() && !preg_match('#^admin(/|$)#', $route)) $route = trim($lang . '/' . $route, '/');
    if (pretty_urls()) {
        $u = BASE . '/' . $route;
        return $u . ($query ? '?' . http_build_query($query) : '');
    }
    if ($route !== '') $query = ['route' => $route] + $query;
    return BASE . '/' . ($query ? 'index.php?' . http_build_query($query) : '');
}

function pretty_urls(): bool
{
    global $config;
    if (isset($config['pretty_urls']) && $config['pretty_urls'] !== null) return (bool)$config['pretty_urls'];
    return setting('pretty_urls', '1') === '1';
}

/** URL to a static file (assets/, uploads/). */
function asset(?string $path): string
{
    if (!$path) return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    $v = '';
    if (str_starts_with($path, 'assets/') && is_file(ROOT . '/' . $path)) {
        $v = '?v=' . filemtime(ROOT . '/' . $path);
    }
    return BASE . '/' . ltrim($path, '/') . $v;
}

function absolute_url(string $path): string
{
    $scheme = IS_HTTPS ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . $path;
}

function admin_url(string $section = '', array $query = []): string
{
    if ($section !== '') $query = ['s' => $section] + $query;
    return url('admin', $query);
}

function setting(string $key, string $default = ''): string
{
    $v = (string)(store_all('settings')[$key] ?? '');
    return $v !== '' ? $v : $default;
}

function save_setting(string $key, string $value): void
{
    store_mutate('settings', function (&$s) use ($key, $value) { $s[$key] = $value; });
}

function accent_color(): string
{
    $c = setting('accent_color', '#e63946');
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? $c : '#e63946';
}

/* ---------- Security ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit(t('Invalid or expired form. Please go back, refresh the page and try again.'));
    }
}

function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

/* ---------- Flash & redirects ---------- */

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}
function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}
/** Redirect back to the referring page if it is on this site. */
function redirect_back(string $fallback, string $hash = ''): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        $ref = preg_replace('/#.*$/', '', $ref);
        redirect($ref . $hash);
    }
    redirect($fallback . $hash);
}

/* ---------- Text ---------- */

function slugify(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s);
    $s = trim((string)$s, '-');
    return $s !== '' ? mb_substr($s, 0, 80) : 'item-' . time();
}

function unique_slug(string $table, string $slug, ?int $id = null): string
{
    $base = $slug;
    $i = 2;
    while (true) {
        $exists = row($table, fn($r) => $r['slug'] === $slug && (int)$r['id'] !== (int)$id);
        if (!$exists) return $slug;
        $slug = $base . '-' . $i++;
    }
}

function format_date(?string $d): string
{
    if (!$d) return '';
    $t = strtotime($d);
    if (!$t) return $d;
    return lang() === 'he' ? date('j.n.Y', $t) : date('M j, Y', $t);
}

function excerpt(string $text, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', rich($text))), ENT_QUOTES, 'UTF-8')));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len - 1) . '…' : $t;
}

function json_list(?string $s): array
{
    $a = json_decode((string)$s, true);
    return is_array($a) ? array_values(array_filter($a, 'is_string')) : [];
}

function youtube_embed(?string $url): ?string
{
    if (!$url) return null;
    if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0';
    }
    if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}

function is_safe_url(string $url): bool
{
    return (bool)preg_match('#^(https?://|/|mailto:)#i', $url) || !preg_match('#^[a-z][a-z0-9+.-]*:#i', $url);
}

/* ---------- Labels ---------- */

function game_statuses(): array
{
    return array_map('t', [
        'announced'      => 'Announced',
        'in_development' => 'In Development',
        'early_access'   => 'Early Access',
        'released'       => 'Out Now',
    ]);
}
function post_categories(): array
{
    return array_map('t', ['news' => 'News', 'devlog' => 'Devlog', 'announcement' => 'Announcement']);
}
function job_types(): array
{
    return array_map('t', ['full_time' => 'Full-time', 'part_time' => 'Part-time', 'contract' => 'Contract', 'internship' => 'Internship']);
}
function store_links(array $g): array
{
    $stores = [
        'steam_url'       => 'Steam',
        'epic_url'        => 'Epic Games',
        'itch_url'        => 'itch.io',
        'playstation_url' => 'PlayStation',
        'xbox_url'        => 'Xbox',
        'switch_url'      => 'Nintendo Switch',
        'appstore_url'    => 'App Store',
        'googleplay_url'  => 'Google Play',
    ];
    $out = [];
    foreach ($stores as $k => $label) {
        if (!empty($g[$k])) $out[] = ['label' => $label, 'url' => $g[$k], 'key' => $k];
    }
    return $out;
}
function contact_types(): array
{
    return array_map('t', ['general' => 'General', 'business' => 'Business / Publishing', 'press' => 'Press & Media', 'jobs' => 'Job application', 'support' => 'Player support']);
}

function social_links(): array
{
    $map = [
        'social_discord'   => 'Discord',
        'social_x'         => 'X / Twitter',
        'social_youtube'   => 'YouTube',
        'social_tiktok'    => 'TikTok',
        'social_instagram' => 'Instagram',
        'social_bluesky'   => 'Bluesky',
        'social_linkedin'  => 'LinkedIn',
        'social_steam'     => 'Steam',
    ];
    $out = [];
    foreach ($map as $k => $label) {
        $v = setting($k);
        if ($v !== '') $out[] = ['label' => $label, 'url' => $v];
    }
    return $out;
}

/* ---------- Uploads ---------- */

const IMAGE_MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
const FILE_MIMES  = ['application/zip' => 'zip', 'application/x-zip-compressed' => 'zip', 'application/pdf' => 'pdf'];

/**
 * Save one uploaded file. $kind = 'image' or 'file'.
 * Returns relative path (uploads/...) or throws RuntimeException.
 */
function save_upload(array $file, string $kind = 'image'): string
{
    global $config;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (code ' . (int)($file['error'] ?? -1) . '). The file may be too large for the server.');
    }
    $max = ((int)($config['max_upload_mb'] ?? 10)) * 1024 * 1024;
    if ($file['size'] > $max) throw new RuntimeException('File is too large (max ' . (int)$config['max_upload_mb'] . 'MB).');
    if (!is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Invalid upload.');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = $kind === 'image' ? IMAGE_MIMES : IMAGE_MIMES + FILE_MIMES;
    if (!isset($allowed[$mime])) throw new RuntimeException('File type not allowed: ' . $mime);
    if (isset(IMAGE_MIMES[$mime]) && @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Not a valid image.');
    }

    $dir = 'uploads/' . date('Y/m');
    if (!is_dir(ROOT . '/' . $dir)) {
        mkdir(ROOT . '/' . $dir, 0755, true);
        @chmod(ROOT . '/uploads/' . date('Y'), 0755);
        @chmod(ROOT . '/' . $dir, 0755);
    }
    $name = bin2hex(random_bytes(10)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], ROOT . '/' . $dir . '/' . $name)) {
        throw new RuntimeException('Could not save the file. Check that the uploads folder is writable.');
    }
    @chmod(ROOT . '/' . $dir . '/' . $name, 0644); // readable by the web server
    return $dir . '/' . $name;
}

/** Normalize $_FILES[name] for multiple uploads into a list of files. */
function files_list(string $name): array
{
    if (empty($_FILES[$name]) || !is_array($_FILES[$name]['name'])) return [];
    $out = [];
    foreach ($_FILES[$name]['name'] as $i => $n) {
        if (($_FILES[$name]['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $out[] = [
            'name' => $n,
            'type' => $_FILES[$name]['type'][$i],
            'tmp_name' => $_FILES[$name]['tmp_name'][$i],
            'error' => $_FILES[$name]['error'][$i],
            'size' => $_FILES[$name]['size'][$i],
        ];
    }
    return $out;
}

/* ---------- Rendering ---------- */

function render(string $template, array $vars = []): void
{
    extract($vars);
    ob_start();
    require ROOT . '/templates/' . $template . '.php';
    $content = ob_get_clean();
    require ROOT . '/templates/layout.php';
}

function not_found(): never
{
    http_response_code(404);
    render('404', ['page_title' => t('Page not found')]);
    exit;
}
