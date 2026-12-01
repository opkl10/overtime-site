<?php
declare(strict_types=1);

/*
 * CD keys for the studio's games.
 *
 * Each key is good for SEATS computers: the person you give it to, and one friend they
 * invite with the same key. The game's launcher sends the key and an anonymous machine id
 * to /api/activate; the site remembers which machines used it. A machine that already
 * activated can always activate again (reinstall). Keys can be revoked or reset in the
 * admin panel (מפתחות משחק).
 *
 * Every key also has a share page, /key/<token>, that shows the key with instructions:
 * send that link to the person instead of the bare key.
 */

const CDKEY_SEATS = 2;
const CDKEY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no 0/O, 1/I

function cdkey_new(): string
{
    $groups = [];
    for ($g = 0; $g < 4; $g++) {
        $s = '';
        for ($i = 0; $i < 5; $i++) $s .= CDKEY_ALPHABET[random_int(0, strlen(CDKEY_ALPHABET) - 1)];
        $groups[] = $s;
    }
    return 'NGTE-' . implode('-', $groups);
}

function cdkey_normalize(string $k): string
{
    $k = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $k) ?? '');
    if (strlen($k) !== 24 || !str_starts_with($k, 'NGTE')) return '';
    return 'NGTE-' . implode('-', str_split(substr($k, 4), 5));
}

/** Make `$count` new keys for `$label` (who they're for); returns the new rows. */
function cdkey_create(int $count, string $label, int $seats = CDKEY_SEATS): array
{
    $out = [];
    for ($i = 0; $i < max(1, min($count, 200)); $i++) {
        do { $k = cdkey_new(); } while (row('cdkeys', ['key' => $k]));
        $id = insert_row('cdkeys', [
            'key' => $k, 'label' => mb_substr($label, 0, 120), 'seats' => max(1, min($seats, 10)),
            'token' => bin2hex(random_bytes(12)), 'activations' => '[]', 'revoked' => 0,
        ]);
        $out[] = row_by_id('cdkeys', $id);
    }
    return $out;
}

function cdkey_activations(array $row): array
{
    $a = json_decode((string)($row['activations'] ?? '[]'), true);
    return is_array($a) ? $a : [];
}

/** The secret the site signs activations with (made once, kept in the settings). */
function cdkey_secret(): string
{
    $s = setting('cdkey_secret');
    if ($s === '') {
        $s = bin2hex(random_bytes(32));
        save_setting('cdkey_secret', $s);
    }
    return $s;
}

function cdkey_sign(string $key, string $machine): string
{
    return hash_hmac('sha256', $key . '|' . $machine, cdkey_secret());
}

/** Too many tries from one address? (guessing keys) - 40 per hour. */
function cdkey_throttled(): bool
{
    $ip = client_ip();
    $since = time() - 3600;
    delete_rows('cdkey_attempts', fn($r) => (int)$r['at'] < $since);
    if (count_rows('cdkey_attempts', ['ip' => $ip]) >= 40) return true;
    insert_row('cdkey_attempts', ['ip' => $ip, 'at' => time()]);
    return false;
}

function cdkey_json(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * POST /api/activate  key, machine   -> {ok, seat, seats, token}  or {ok:false, error}
 * POST /api/check     key, machine, token -> {ok}  (is this activation still good?)
 * errors: bad_request, throttled, unknown_key, revoked, full, not_activated
 */
function cdkey_api(string $action): never
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') cdkey_json(['ok' => false, 'error' => 'bad_request'], 405);
    $body = $_POST;
    if (!$body) {
        $raw = json_decode((string)file_get_contents('php://input'), true);
        if (is_array($raw)) $body = $raw;
    }
    $key = cdkey_normalize((string)($body['key'] ?? ''));
    $machine = preg_replace('/[^a-f0-9]/', '', strtolower((string)($body['machine'] ?? ''))) ?? '';
    if ($key === '' || strlen($machine) < 16 || strlen($machine) > 64) cdkey_json(['ok' => false, 'error' => 'bad_request'], 400);
    if (cdkey_throttled()) cdkey_json(['ok' => false, 'error' => 'throttled'], 429);
    $row = row('cdkeys', ['key' => $key]);
    if (!$row) cdkey_json(['ok' => false, 'error' => 'unknown_key'], 404);
    if ((int)$row['revoked']) cdkey_json(['ok' => false, 'error' => 'revoked'], 403);
    $acts = cdkey_activations($row);
    $mine = null;
    foreach ($acts as $i => $a) if (($a['machine'] ?? '') === $machine) $mine = $i;

    if ($action === 'check') {
        $ok = $mine !== null && hash_equals(cdkey_sign($key, $machine), (string)($body['token'] ?? ''));
        cdkey_json($ok ? ['ok' => true] : ['ok' => false, 'error' => 'not_activated']);
    }
    // activate: check and take a seat in one locked step, so two computers at the same moment can't both get the last seat
    $seats = (int)$row['seats'];
    if ($mine === null) {
        $mine = store_mutate('cdkeys', function (&$rows) use ($row, $machine, $seats) {
            foreach ($rows as &$r) {
                if ((int)$r['id'] !== (int)$row['id']) continue;
                $acts = cdkey_activations($r);
                foreach ($acts as $i => $a) if (($a['machine'] ?? '') === $machine) return $i;
                if (count($acts) >= $seats) return null;
                $acts[] = ['machine' => $machine, 'at' => date('Y-m-d H:i'), 'ip' => client_ip()];
                $r['activations'] = json_encode($acts);
                return count($acts) - 1;
            }
            return null;
        });
        if ($mine === null) cdkey_json(['ok' => false, 'error' => 'full', 'seats' => $seats], 403);
    }
    cdkey_json(['ok' => true, 'seat' => $mine + 1, 'seats' => $seats, 'token' => cdkey_sign($key, $machine),
        'label' => (string)$row['label']]);
}


/* ---------------- Download ---------------- */

/** Download links by platform (set in the admin). The key is what protects the game: it won't run without one. */
const CDKEY_PLATFORMS = ['mac' => 'Mac', 'windows' => 'Windows', 'linux' => 'Linux'];

function game_downloads(): array
{
    $out = [];
    // newest builds on GitHub first (when connected), then links typed in by hand
    if (setting('gh_auto') === '1' && function_exists('gh_latest_builds')) {
        foreach (gh_latest_builds() as $p => $b) {
            if (!isset(CDKEY_PLATFORMS[$p])) continue;
            $note = trim(setting('download_' . $p . '_note'));
            $out[$p] = ['label' => CDKEY_PLATFORMS[$p], 'url' => $b['url'],
                'note' => trim($b['version'] . ' · ' . human_size($b['size']) . ($note !== '' ? ' · ' . $note : ''), ' ·')];
        }
    }
    foreach (CDKEY_PLATFORMS as $p => $label) {
        if (isset($out[$p])) continue;
        $u = trim(setting('download_' . $p));
        if ($u !== '' && preg_match('#^https?://#i', $u)) $out[$p] = ['label' => $label, 'url' => $u, 'note' => setting('download_' . $p . '_note')];
    }
    return $out;
}
