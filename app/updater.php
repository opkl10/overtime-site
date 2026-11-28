<?php
declare(strict_types=1);

/*
 * Updates.
 *  - install_package(): installs a site-files.zip (never touches data/, uploads/, config.php)
 *  - check_for_update(): reads the signed manifest (update.json) from the update source
 *  - install_update():   downloads the new version, checks its hash, installs it
 *  - maybe_auto_update(): runs at most once a day after a page has been sent to the visitor
 *
 * A manifest is only trusted if it is signed with the release key whose public half is in
 * app/update_source.php. Without that signature nothing is installed.
 */

function update_source(): array
{
    $f = ROOT . '/app/update_source.php';
    $s = is_file($f) ? (require $f) : [];
    return ['manifest_url' => (string)($s['manifest_url'] ?? ''), 'public_key' => (string)($s['public_key'] ?? '')];
}

function update_mode(): string
{
    $m = setting('update_mode', 'auto');
    return in_array($m, ['auto', 'notify', 'off'], true) ? $m : 'auto';
}

/** Install a site-files.zip from disk. Returns true or an error message. */
function install_package(string $zipPath)
{
    if (!class_exists('ZipArchive')) return 'השרת לא תומך בקבצי ZIP.';
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) return 'הקובץ אינו ZIP תקין.';
    $entries = [];
    $hasCore = false;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string)$zip->getNameIndex($i);
        if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\') || preg_match('#^[A-Za-z]:#', $name)) {
            $zip->close();
            return 'הקובץ מכיל נתיב לא תקין.';
        }
        if ($name === 'app/bootstrap.php') $hasCore = true;
        if (preg_match('#^(data|uploads)/#', $name) || $name === 'config.php') continue; // keep content and settings
        $entries[] = $name;
    }
    if (!$hasCore) { $zip->close(); return 'זה לא קובץ עדכון של האתר (חסר app/bootstrap.php).'; }
    $ok = $zip->extractTo(ROOT, $entries);
    $zip->close();
    if (!$ok) return 'החילוץ נכשל. בדקו הרשאות כתיבה לתיקייה הראשית.';
    if (function_exists('studio_fix_perms')) studio_fix_perms(ROOT);
    if (function_exists('opcache_reset')) @opcache_reset();
    return true;
}

/** Simple HTTPS GET with redirects and a size limit. */
function http_fetch(string $url, int $maxBytes)
{
    $host = (string)parse_url($url, PHP_URL_HOST);
    $local = in_array($host, ['localhost', '127.0.0.1'], true);
    if (!str_starts_with($url, 'https://') && !($local && str_starts_with($url, 'http://'))) {
        throw new RuntimeException('Update URL must use https.');
    }
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $body = '';
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 60,
            CURLOPT_USERAGENT => 'studio-site-updater', CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | ($local ? CURLPROTO_HTTP : 0),
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS | ($local ? CURLPROTO_HTTP : 0),
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, $maxBytes) {
                $body .= $chunk;
                return strlen($body) > $maxBytes ? 0 : strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if (strlen($body) > $maxBytes) throw new RuntimeException('Download too large.');
        if ($ok === false || $code !== 200) throw new RuntimeException('Download failed (' . ($code ?: $err) . ').');
        return $body;
    }
    if (!ini_get('allow_url_fopen')) throw new RuntimeException('The server cannot download files (no curl / allow_url_fopen).');
    $ctx = stream_context_create(['http' => ['follow_location' => 1, 'max_redirects' => 5, 'timeout' => 60, 'user_agent' => 'studio-site-updater']]);
    $body = @file_get_contents($url, false, $ctx, 0, $maxBytes + 1);
    if ($body === false) throw new RuntimeException('Download failed.');
    if (strlen($body) > $maxBytes) throw new RuntimeException('Download too large.');
    return $body;
}

/** What the release key signs. */
function update_signed_message(string $version, string $sha256): string
{
    return "studio-site-update\n" . $version . "\n" . strtolower($sha256);
}

/** Fetch + verify the manifest. Returns the manifest if a newer, correctly signed version exists, else null. */
function check_for_update(): ?array
{
    $src = update_source();
    save_setting('update_last_check', (string)time());
    if ($src['manifest_url'] === '' || $src['public_key'] === '') {
        save_setting('update_available', '');
        return null;
    }
    try {
        if (!function_exists('sodium_crypto_sign_verify_detached')) throw new RuntimeException('The server is missing the sodium extension needed to verify updates.');
        $m = json_decode(http_fetch($src['manifest_url'] . (str_contains($src['manifest_url'], '?') ? '&' : '?') . 't=' . time(), 65536), true);
        if (!is_array($m) || !is_string($m['version'] ?? null) || !is_string($m['zip_url'] ?? null) || !is_string($m['sha256'] ?? null) || !is_string($m['signature'] ?? null)) {
            throw new RuntimeException('Invalid update manifest.');
        }
        if (!preg_match('/^\d+\.\d+\.\d+$/', $m['version']) || !preg_match('/^[a-f0-9]{64}$/i', $m['sha256'])) throw new RuntimeException('Invalid update manifest.');
        $sig = base64_decode($m['signature'], true);
        $pub = base64_decode($src['public_key'], true);
        if ($sig === false || $pub === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($pub) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || !sodium_crypto_sign_verify_detached($sig, update_signed_message($m['version'], $m['sha256']), $pub)) {
            throw new RuntimeException('Update signature is invalid. The update was rejected.');
        }
        save_setting('update_last_error', '');
        if (version_compare($m['version'], APP_VERSION, '>')) {
            save_setting('update_available', $m['version']);
            save_setting('update_notes', mb_substr((string)($m['notes'] ?? ''), 0, 2000));
            return $m;
        }
        save_setting('update_available', '');
        return null;
    } catch (Throwable $e) {
        save_setting('update_last_error', $e->getMessage());
        return null;
    }
}

/** Download, verify and install a manifest returned by check_for_update(). True or error message. */
function install_update(array $m)
{
    try {
        $zip = http_fetch($m['zip_url'], 50 * 1024 * 1024);
        if (!hash_equals(strtolower($m['sha256']), hash('sha256', $zip))) throw new RuntimeException('The downloaded file does not match the signed version. Update rejected.');
        $tmp = ROOT . '/data/update-' . bin2hex(random_bytes(6)) . '.zip';
        file_put_contents($tmp, $zip);
        $r = install_package($tmp);
        @unlink($tmp);
        if ($r !== true) throw new RuntimeException($r);
        save_setting('update_available', '');
        save_setting('update_last_error', '');
        save_setting('update_log', date('Y-m-d H:i') . ': ' . APP_VERSION . ' → ' . $m['version'] . "\n" . mb_substr(setting('update_log'), 0, 3000));
        return true;
    } catch (Throwable $e) {
        save_setting('update_last_error', $e->getMessage());
        return $e->getMessage();
    }
}

/** Once a day: check (and in "auto" mode install) after the visitor already got the page. */
function maybe_auto_update(): void
{
    if (update_mode() === 'off' || update_source()['manifest_url'] === '') return;
    if (time() - (int)setting('update_last_check', '0') < 86400) return;
    if (count_rows('users') === 0) return; // not set up yet
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    ignore_user_abort(true);
    @set_time_limit(120);
    try {
        $m = check_for_update();
        if ($m && update_mode() === 'auto') install_update($m);
    } catch (Throwable $e) {
        // never break the site because of an update problem
    }
}
