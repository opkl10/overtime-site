<?php
declare(strict_types=1);

/*
 * Game builds on GitHub Releases.
 *
 * The game file is too big for the host (1–2 GB), so it lives in a GitHub repository's
 * Releases. From the admin (מפתחות משחק → GitHub):
 *  - upload a build: the browser sends it in small pieces (the host only accepts small
 *    uploads), the site puts them together and sends the file to GitHub in the background;
 *  - the download buttons on the key pages always point to the newest build of each
 *    platform on GitHub, also builds published there some other way (e.g. from the Mac).
 *
 * Settings: gh_repo ("owner/name"), gh_token (fine-grained token, Contents: read and write),
 * gh_auto ("1" = download buttons follow GitHub).
 */

const GH_MAX_ASSET = 2147483648 - 1;         // GitHub's limit per file (2 GB)
const GH_PLATFORM_MATCH = [
    'mac'     => '/(mac|osx|darwin|\.dmg$|\.app\.zip$)/i',
    'windows' => '/(win|\.exe$|\.msi$)/i',
    'linux'   => '/(linux|\.appimage$|x86_64|\.tar\.gz$|\.deb$)/i',
];

function gh_repo(): string
{
    $r = trim(setting('gh_repo'));
    return preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $r) ? $r : '';
}
function gh_token(): string { return trim(setting('gh_token')); }
function gh_connected(): bool { return gh_repo() !== '' && gh_token() !== ''; }

function gh_api_base(): string
{
    global $config;
    return rtrim((string)($config['github_api_url'] ?? 'https://api.github.com'), '/');
}
function gh_upload_base(): string
{
    global $config;
    return rtrim((string)($config['github_upload_url'] ?? 'https://uploads.github.com'), '/');
}

/** Call the GitHub API. Returns ['status', 'json', 'raw']. */
function gh_request(string $method, string $url, ?array $body = null, bool $auth = true): array
{
    $headers = ['Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28', 'User-Agent: studio-site'];
    if ($auth && gh_token() !== '') $headers[] = 'Authorization: Bearer ' . gh_token();
    $ch = curl_init($url);
    $opts = [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => $headers];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) return ['status' => 0, 'json' => null, 'raw' => $err];
    return ['status' => $status, 'json' => json_decode((string)$raw, true), 'raw' => (string)$raw];
}

function gh_error(array $r): string
{
    $msg = (string)($r['json']['message'] ?? '');
    return match (true) {
        $r['status'] === 0 => 'אין חיבור ל-GitHub (' . mb_substr($r['raw'], 0, 100) . ').',
        $r['status'] === 401 => 'GitHub לא מכיר את ה-Token: ייתכן שהודבק רק חלק ממנו, שהוא נמחק או שפג תוקפו. צרו Token חדש והדביקו אותו שוב.',
        $r['status'] === 403 => 'ל-Token אין הרשאת כתיבה למאגר (צריך Contents: Read and write).' . ($msg ? ' (' . $msg . ')' : ''),
        $r['status'] === 404 => 'המאגר לא נמצא, או שה-Token לא מקבל גישה אליו.',
        $r['status'] === 422 => 'GitHub דחה את הבקשה: ' . $msg,
        default => 'שגיאה מ-GitHub (' . $r['status'] . '): ' . mb_substr($msg, 0, 200),
    };
}

/** Check repo + token. Returns null when fine, or a Hebrew error. */
function gh_test(): ?string
{
    if (!gh_connected()) return 'צריך למלא מאגר ו-Token.';
    $r = gh_request('GET', gh_api_base() . '/repos/' . gh_repo());
    if ($r['status'] !== 200) return gh_error($r);
    if (!empty($r['json']['private'])) return 'המאגר פרטי: אנשים לא יוכלו להוריד ממנו. הפכו אותו לציבורי (Settings → Danger Zone → Change visibility).';
    if (empty($r['json']['permissions']['push'])) return 'ל-Token אין הרשאת כתיבה למאגר (צריך Contents: Read and write).';
    return null;
}

/* ---------------- Newest build per platform ---------------- */

function gh_platform_of(string $name): ?string
{
    foreach (GH_PLATFORM_MATCH as $p => $re) if (preg_match($re, $name)) return $p;
    return null;
}

/** Newest asset of each platform across the latest releases (cached 10 minutes). */
function gh_latest_builds(bool $fresh = false): array
{
    if (gh_repo() === '') return [];
    $cache = json_decode(setting('gh_builds_cache'), true);
    if (!$fresh && is_array($cache) && ($cache['repo'] ?? '') === gh_repo() && time() - (int)($cache['at'] ?? 0) < 600) return $cache['builds'];
    $r = gh_request('GET', gh_api_base() . '/repos/' . gh_repo() . '/releases?per_page=20');
    if ($r['status'] !== 200 || !is_array($r['json'])) return is_array($cache['builds'] ?? null) ? $cache['builds'] : [];
    $builds = [];
    foreach ($r['json'] as $rel) {                 // newest release first
        if (!empty($rel['draft'])) continue;
        foreach ($rel['assets'] ?? [] as $a) {
            $p = gh_platform_of((string)$a['name']);
            if (!$p || isset($builds[$p]) || ($a['state'] ?? 'uploaded') !== 'uploaded') continue;
            $builds[$p] = ['url' => $a['browser_download_url'], 'name' => $a['name'], 'size' => (int)$a['size'],
                'version' => (string)($rel['name'] ?: $rel['tag_name']), 'date' => substr((string)($rel['published_at'] ?? ''), 0, 10)];
        }
    }
    save_setting('gh_builds_cache', json_encode(['repo' => gh_repo(), 'at' => time(), 'builds' => $builds], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $builds;
}

function human_size(int $b): string
{
    if ($b >= 1073741824) return round($b / 1073741824, 2) . 'GB';
    if ($b >= 1048576) return round($b / 1048576) . 'MB';
    return max(1, (int)round($b / 1024)) . 'KB';
}

/* ---------------- Upload in pieces, then push to GitHub ---------------- */

function gh_tmp_dir(): string
{
    $d = store_dir() . '/upload-tmp';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    // remove leftovers older than a day
    foreach (glob($d . '/*') ?: [] as $f) if (filemtime($f) < time() - 86400) @unlink($f);
    return $d;
}

/** Biggest piece the host accepts (from php.ini), with room for the form. */
function gh_chunk_size(): int
{
    $toBytes = function (string $v): int {
        $v = trim($v);
        $n = (int)$v;
        return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
    };
    $limit = min($toBytes((string)ini_get('upload_max_filesize')) ?: 2097152, $toBytes((string)ini_get('post_max_size')) ?: 8388608);
    return max(512 * 1024, min(8 * 1048576, $limit - 256 * 1024));
}

function gh_upload_id(string $id): string
{
    if (!preg_match('/^[a-f0-9]{16,40}$/', $id)) throw new RuntimeException('העלאה לא תקינה.');
    return $id;
}

function gh_status_write(string $id, array $s): void
{
    file_put_contents(gh_tmp_dir() . '/' . $id . '.status', json_encode($s + ['at' => time()], JSON_UNESCAPED_UNICODE));
}

function gh_status_read(string $id): array
{
    $s = json_decode((string)@file_get_contents(gh_tmp_dir() . '/' . gh_upload_id($id) . '.status'), true);
    return is_array($s) ? $s : ['state' => 'unknown'];
}

/** One piece of the file. The pieces must arrive in order. */
function gh_receive_chunk(string $id, int $index, int $total, int $size, string $name, array $file): array
{
    $id = gh_upload_id($id);
    if ($size <= 0 || $size > GH_MAX_ASSET) throw new RuntimeException('הקובץ גדול מ-2GB, המגבלה של GitHub לקובץ אחד. דחסו אותו או חלקו אותו.');
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('חלק מהקובץ לא הגיע. נסו שוב.');
    $dir = gh_tmp_dir();
    $part = $dir . '/' . $id . '.part';
    $metaFile = $dir . '/' . $id . '.json';
    $meta = $index === 0 ? ['next' => 0, 'size' => $size, 'total' => $total, 'name' => $name] : json_decode((string)@file_get_contents($metaFile), true);
    if (!is_array($meta) || $meta['size'] !== $size || $meta['total'] !== $total) throw new RuntimeException('ההעלאה התבלבלה. התחילו מחדש.');
    if ($index === $meta['next'] - 1) return ['ok' => true, 'next' => $meta['next']];     // a retry of a piece that already arrived
    if ($index !== $meta['next']) throw new RuntimeException('חלקים הגיעו בסדר הלא נכון. התחילו מחדש.');
    if ($index === 0) {
        if (disk_free_space($dir) !== false && disk_free_space($dir) < $size + 50 * 1048576) throw new RuntimeException('אין מספיק מקום פנוי בשרת לקובץ הזה (צריך ' . human_size($size) . ').');
        @unlink($part);
    }
    $in = fopen($file['tmp_name'], 'rb');
    $out = fopen($part, 'ab');
    stream_copy_to_stream($in, $out);
    fclose($in);
    fclose($out);
    clearstatcache(true, $part);
    $meta['next'] = $index + 1;
    file_put_contents($metaFile, json_encode($meta));
    if ($meta['next'] === $total && filesize($part) !== $size) {
        @unlink($part);
        throw new RuntimeException('הקובץ שהתקבל לא שלם. נסו שוב.');
    }
    return ['ok' => true, 'next' => $meta['next'], 'done' => $meta['next'] === $total];
}

/** After the last piece: queue the push to GitHub (runs after the response is sent). */
function gh_start_push(string $id, string $platform, string $version, string $notes): void
{
    $id = gh_upload_id($id);
    $meta = json_decode((string)@file_get_contents(gh_tmp_dir() . '/' . $id . '.json'), true);
    $part = gh_tmp_dir() . '/' . $id . '.part';
    if (!is_array($meta) || $meta['next'] !== $meta['total'] || !is_file($part)) throw new RuntimeException('הקובץ עוד לא הועלה עד הסוף.');
    if (!isset(CDKEY_PLATFORMS[$platform])) throw new RuntimeException('בחרו מערכת הפעלה.');
    $version = trim($version) !== '' ? mb_substr(trim($version), 0, 40) : date('Y.m.d-Hi');
    gh_status_write($id, ['state' => 'queued', 'pct' => 0]);
    register_shutdown_function('gh_push', $id, $platform, $version, mb_substr($notes, 0, 2000));
}

/** Create (or reuse) the release for this version and upload the file to it. */
function gh_push(string $id, string $platform, string $version, string $notes): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();   // let the admin keep working meanwhile
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    ignore_user_abort(true);
    @set_time_limit(0);
    $dir = gh_tmp_dir();
    $part = $dir . '/' . $id . '.part';
    $meta = json_decode((string)@file_get_contents($dir . '/' . $id . '.json'), true);
    try {
        $err = gh_test();
        if ($err) throw new RuntimeException($err);
        $repo = gh_repo();
        $tag = 'v' . preg_replace('/[^A-Za-z0-9._-]+/', '-', ltrim($version, 'vV'));

        // the release: reuse one with this tag (e.g. Mac and Windows of the same version), or make a new one
        $r = gh_request('GET', gh_api_base() . '/repos/' . $repo . '/releases/tags/' . rawurlencode($tag));
        if ($r['status'] === 200) {
            $rel = $r['json'];
        } else {
            $r = gh_request('POST', gh_api_base() . '/repos/' . $repo . '/releases', [
                'tag_name' => $tag, 'name' => $version, 'body' => $notes !== '' ? $notes : 'Build ' . $version, 'make_latest' => 'true',
            ]);
            if ($r['status'] !== 201) throw new RuntimeException(gh_error($r));
            $rel = $r['json'];
        }

        // file name says the platform, so the site knows which button it belongs to
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string)($meta['name'] ?? 'game'));
        $name = gh_platform_of($base) === $platform ? $base : $platform . '-' . $base;
        foreach ($rel['assets'] ?? [] as $a) {            // same name in this release: replace it
            if ($a['name'] === $name) gh_request('DELETE', gh_api_base() . '/repos/' . $repo . '/releases/assets/' . $a['id']);
        }

        $size = filesize($part);
        $fh = fopen($part, 'rb');
        $last = 0;
        $ch = curl_init(gh_upload_base() . '/repos/' . $repo . '/releases/' . $rel['id'] . '/assets?name=' . rawurlencode($name));
        curl_setopt_array($ch, [
            CURLOPT_UPLOAD => true, CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_INFILE => $fh, CURLOPT_INFILESIZE => $size, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_TIMEOUT => 0,
            CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json', 'User-Agent: studio-site', 'Authorization: Bearer ' . gh_token(),
                'Content-Type: application/octet-stream', 'Expect:'],
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => function ($c, $dlT, $dl, $upT, $up) use ($id, &$last, $size) {
                $pct = $size ? (int)floor($up * 100 / $size) : 0;
                if ($pct !== $last) { $last = $pct; gh_status_write($id, ['state' => 'pushing', 'pct' => $pct]); }
                return 0;
            },
        ]);
        gh_status_write($id, ['state' => 'pushing', 'pct' => 0]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);
        fclose($fh);
        if ($status !== 201) throw new RuntimeException(gh_error(['status' => $raw === false ? 0 : $status, 'json' => json_decode((string)$raw, true), 'raw' => $cerr]));
        $asset = json_decode((string)$raw, true);
        gh_latest_builds(true);
        if (setting('gh_auto') === '') save_setting('gh_auto', '1');
        gh_status_write($id, ['state' => 'done', 'pct' => 100, 'url' => (string)($asset['browser_download_url'] ?? ''), 'version' => $version]);
    } catch (Throwable $e) {
        gh_status_write($id, ['state' => 'error', 'msg' => $e->getMessage()]);
    } finally {
        @unlink($part);
        @unlink($dir . '/' . $id . '.json');
    }
}
