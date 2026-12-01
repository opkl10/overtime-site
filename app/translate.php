<?php
declare(strict_types=1);

/*
 * Automatic Hebrew → English translation with Claude.
 *
 * Writing stays in Hebrew. After a save, the item is queued and translated
 * after the page is sent (so saving stays fast). The whole item goes in one
 * request, with the studio's own description, so names and terms stay
 * consistent and the English reads like it was written for the site.
 *
 * Per field we remember [hash of the Hebrew, hash of the English we wrote].
 * A field is translated when its English is empty, or when the Hebrew changed
 * and the English is still the one we wrote. English someone edited by hand
 * is never overwritten (except by "translate again" in the admin).
 *
 * This host can't install packages (no Composer), so the API is called over HTTPS directly.
 */

const TR_MODEL = 'claude-opus-5-5';
const TR_API_VERSION = '2026-10-21';
const TR_KINDS = [
    'games' => 'a game page (one of the studio\'s games)', 'posts' => 'a blog post / news update',
    'team' => 'a team member profile', 'jobs' => 'a job listing', 'pages' => 'a page of the website',
    'settings' => 'site-wide texts (studio name, tagline, about, footer)',
];

function tr_api_key(): string { return trim(setting('ai_api_key')); }
function tr_auto(): bool { return tr_api_key() !== '' && setting('translate_auto', '1') === '1'; }
function has_hebrew(string $s): bool { return preg_match('/\p{Hebrew}/u', $s) === 1; }

/* ---------------- What needs translating ---------------- */

function tr_load(string $c, int $id): ?array
{
    if ($c === 'settings') return store_all('settings');
    return isset(translatable_fields()[$c]) ? row_by_id($c, $id) : null;
}

function tr_meta(string $c, array $row): array
{
    $m = json_decode($c === 'settings' ? setting('_tr_settings') : (string)($row['_tr'] ?? ''), true);
    return is_array($m) ? $m : [];
}

function tr_is_empty(string $field, string $v): bool
{
    if ($field === 'blocks') return (json_decode($v, true) ?: []) === [];
    return trim(strip_tags($v)) === '' && !preg_match('/<(img|iframe|video)/i', $v);
}

/** Fields of an item that should be (re)translated now. */
function tr_plan(string $c, array $row, bool $force): array
{
    $meta = tr_meta($c, $row);
    $out = [];
    foreach (translatable_fields()[$c] ?? [] as $f) {
        $he = (string)($row[$f] ?? '');
        $en = (string)($row[$f . '_en'] ?? '');
        if (tr_is_empty($f, $he)) continue;
        $m = $meta[$f] ?? null;
        if ($force || tr_is_empty($f, $en)
            || (is_array($m) && $m[1] === tr_out_hash($f, $en) && $m[0] !== md5($he))) $out[] = $f;
    }
    return $out;
}

/** Hash of the English we wrote: by its text, so the editor re-formatting the HTML doesn't count as a hand edit. */
function tr_out_hash(string $field, string $en): string
{
    if ($field === 'blocks') return md5($en);
    return md5(preg_replace('/\s+/u', ' ', trim(html_entity_decode(strip_tags(str_replace('<', ' <', $en)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
}

/** 'queued' | 'done' | 'manual' | 'none' — for the admin. */
function tr_status(string $c, array $row): string
{
    if (in_array($c . ':' . (int)($row['id'] ?? 0), tr_queue(), true)) return 'queued';
    $meta = tr_meta($c, $row);
    if (!$meta) return 'none';
    return tr_plan($c, $row, false) ? 'queued' : 'done';
}

/* ---------------- Translating one item ---------------- */

/**
 * Translate an item's Hebrew into its English fields and save.
 * Returns the number of fields written. Throws RuntimeException with a Hebrew message.
 */
function translate_item(string $c, int $id, bool $force = false): int
{
    $row = tr_load($c, $id);
    if (!$row) return 0;
    $fields = tr_plan($c, $row, $force);
    if (!$fields) return 0;

    // 1. Collect every piece of text, each with a key
    $units = [];      // key => ['text', 'kind']
    $blockTrees = []; // field => decoded Hebrew blocks
    foreach ($fields as $f) {
        $he = (string)$row[$f];
        if ($f === 'blocks') {
            $blocks = sanitize_blocks(json_decode($he, true));
            $blockTrees[$f] = $blocks;
            foreach (flatten_blocks($blocks) as [$path, $b]) {
                foreach (block_content_fields($b['type']) as $bf) {
                    if (!in_array($bf['type'], ['text', 'textarea', 'richtext', 'markdown'], true)) continue;
                    $v = $b['data'][$bf['name']] ?? '';
                    if (!is_string($v) || trim($v) === '') continue;
                    $units[$f . '|' . implode('.', $path) . '|' . $bf['name']] = ['text' => $v, 'kind' => tr_kind($bf['type'], $v)];
                }
            }
        } else {
            $units[$f] = ['text' => $he, 'kind' => tr_kind(tr_field_type($c, $f), $he)];
        }
    }

    // 2. Hebrew goes to Claude; anything else (already English, numbers, links) stays as is
    $result = [];
    $todo = [];
    foreach ($units as $k => $u) {
        if (has_hebrew($u['text'])) $todo[$k] = $u; else $result[$k] = $u['text'];
    }
    if ($todo) $result += claude_translate($todo, tr_context($c, $row));

    // 3. Put it back together
    $upd = [];
    foreach ($fields as $f) {
        if ($f === 'blocks') {
            $blocks = $blockTrees[$f];
            foreach (flatten_blocks($blocks) as [$path, $b]) {
                foreach (block_content_fields($b['type']) as $bf) {
                    $k = $f . '|' . implode('.', $path) . '|' . $bf['name'];
                    if (!isset($result[$k])) continue;
                    if (count($path) === 1) $blocks[$path[0]]['data'][$bf['name']] = $result[$k];
                    else $blocks[$path[0]]['data']['cols'][$path[1]][$path[2]]['data'][$bf['name']] = $result[$k];
                }
            }
            $upd[$f . '_en'] = json_encode(sanitize_blocks($blocks), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            $v = $result[$f] ?? '';
            $type = tr_field_type($c, $f);
            if ($type === 'richtext') $v = sanitize_html($v);
            elseif ($type !== 'markdown') $v = trim(strip_tags($v));
            $upd[$f . '_en'] = $v;
        }
    }

    // 4. Save, remembering what we wrote (so hand edits are recognised later)
    $meta = tr_meta($c, $row);
    foreach ($fields as $f) $meta[$f] = [md5((string)$row[$f]), tr_out_hash($f, $upd[$f . '_en'])];
    $meta['_at'] = date('Y-m-d H:i');
    $metaJson = json_encode($meta, JSON_UNESCAPED_SLASHES);
    if ($c === 'settings') {
        foreach ($upd as $k => $v) save_setting($k, $v);
        save_setting('_tr_settings', $metaJson);
    } else {
        update_row($c, $id, $upd + ['_tr' => $metaJson]);
    }
    return count($fields);
}

/** How the text is written: plain, html, or lines ("title | text" per line). */
function tr_kind(string $type, string $v): string
{
    if ($type === 'richtext' || ($type === 'markdown' && preg_match('/<[a-z][^>]*>/i', $v))) return 'html';
    if ($type === 'markdown') return 'markdown';
    if (str_contains($v, "\n")) return 'lines';
    return 'plain';
}

function tr_field_type(string $c, string $f): string
{
    static $types = [];
    if (!isset($types[$c])) {
        $types[$c] = [];
        $fields = $c === 'settings' ? admin_settings_fields_safe() : (admin_entities_safe()[$c]['fields'] ?? []);
        foreach ($fields as $d) $types[$c][$d['name']] = $d['type'];
    }
    return $types[$c][$f] ?? 'text';
}

function admin_entities_safe(): array
{
    if (!function_exists('admin_entities')) require_once ROOT . '/app/admin/entities.php';
    return admin_entities();
}

function admin_settings_fields_safe(): array
{
    if (!function_exists('admin_settings_fields')) require_once ROOT . '/app/admin/entities.php';
    return admin_settings_fields();
}

/** What Claude is told about the site and this item. */
function tr_context(string $c, array $row): string
{
    $about = trim(preg_replace('/\s+/u', ' ', strip_tags(str_replace('<', ' <', setting('about')))));
    $lines = [
        'Studio name: ' . (setting('studio_name_en') ?: setting('studio_name')),
        'Studio tagline (Hebrew): ' . setting('tagline'),
        'About the studio (Hebrew): ' . mb_substr($about, 0, 800),
        'This content is ' . (TR_KINDS[$c] ?? 'website content') . '.',
    ];
    $title = (string)($row['title'] ?? $row['name'] ?? '');
    if ($c !== 'settings' && $title !== '') $lines[] = 'Its Hebrew title: ' . $title . (!empty($row['title_en']) && !in_array('title', tr_plan($c, $row, false), true) ? ' (English title: ' . $row['title_en'] . ')' : '');
    if ($c === 'posts' && !empty($row['game_id']) && ($g = row_by_id('games', (int)$row['game_id']))) {
        $lines[] = 'It is about the game "' . ($g['title_en'] ?: $g['title']) . '".';
    }
    $games = array_map(fn($g) => $g['title'] . ($g['title_en'] ? ' = ' . $g['title_en'] : ''), rows('games', [], 'sort_order, id DESC'));
    if ($games) $lines[] = 'The studio\'s games (Hebrew = English, when known): ' . implode('; ', array_slice($games, 0, 30));
    $notes = trim(setting('translate_notes'));
    if ($notes !== '') $lines[] = "Instructions from the site owner (follow them):\n" . mb_substr($notes, 0, 3000);
    return implode("\n", $lines);
}

/* ---------------- The Claude request ---------------- */

/** Translate texts (key => ['text','kind']). Returns key => English. */
function claude_translate(array $units, string $context): array
{
    $out = [];
    $chunk = [];
    $size = 0;
    foreach ($units as $k => $u) {
        $len = strlen($u['text']);
        if ($chunk && ($size + $len > 24000 || count($chunk) >= 60)) { $out += claude_translate_chunk($chunk, $context); $chunk = []; $size = 0; }
        $chunk[$k] = $u;
        $size += $len;
    }
    if ($chunk) $out += claude_translate_chunk($chunk, $context);
    return $out;
}

function claude_translate_chunk(array $units, string $context): array
{
    $keys = array_keys($units);
    $items = [];
    $props = [];
    foreach ($keys as $i => $k) {
        $items['t' . $i] = ['format' => $units[$k]['kind'], 'hebrew' => $units[$k]['text']];
        $props['t' . $i] = ['type' => 'string'];
    }
    $system = <<<TXT
You translate the content of a game studio's website from Hebrew into English, for the English version of the same site.

About the site and this content:
$context

How to translate:
- Write natural, polished English that reads as if it was written in English for this site: the tone of good indie game marketing, not a word-for-word rendering. Keep the meaning, facts and tone.
- All items belong to the same piece of content: keep names and terms consistent between them.
- Names of people, the studio, games, characters and places are names: keep them (use the English names given above; otherwise transliterate). Don't invent English titles for games.
- format "html": keep every tag and attribute exactly as it is; translate only the visible text. format "lines": keep the line breaks and any " | " separators. format "markdown": keep the markdown syntax.
- Keep links, numbers, emoji and product names (Steam, PlayStation...). Write dates the English way.
- If an item is already in English, return it unchanged.
- Return only the translations, one for every item, with the same keys.
TXT;
    $body = [
        'model' => TR_MODEL,
        'max_tokens' => 16000,
        'system' => $system,
        'messages' => [['role' => 'user', 'content' => json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]],
        'output_config' => [
            'effort' => 'low',
            'format' => ['type' => 'json_schema', 'schema' => [
                'type' => 'object', 'properties' => $props, 'required' => array_keys($props), 'additionalProperties' => false,
            ]],
        ],
        // if a safety check declines a request, let the API retry it on another model
        'fallbacks' => 'default',
    ];
    $res = claude_request($body, ['server-side-fallback-2026-07-01']);
    if ($res['status'] === 400 && str_contains($res['raw'], 'fallback')) {
        unset($body['fallbacks']);                // not available for this account: plain request
        $res = claude_request($body, []);
    }
    $data = $res['json'];
    if ($res['status'] !== 200 || !is_array($data)) throw new RuntimeException(tr_http_error($res));
    $stop = (string)($data['stop_reason'] ?? '');
    if ($stop === 'refusal') throw new RuntimeException('Claude סירב לתרגם את התוכן הזה. אפשר לכתוב את האנגלית ידנית.');
    if ($stop === 'max_tokens') throw new RuntimeException('התוכן ארוך מדי לתרגום בבת אחת. נסו לחלק אותו.');
    $text = '';
    foreach ($data['content'] ?? [] as $b) if (($b['type'] ?? '') === 'text') $text .= $b['text'];
    $parsed = json_decode($text, true);
    if (!is_array($parsed)) throw new RuntimeException('התשובה מ-Claude לא הייתה תקינה. נסו שוב.');
    $out = [];
    foreach ($keys as $i => $k) {
        $v = $parsed['t' . $i] ?? null;
        if (!is_string($v) || trim($v) === '') throw new RuntimeException('חלק מהתרגום חסר בתשובה. נסו שוב.');
        $out[$k] = $v;
    }
    return $out;
}

/** POST to the Messages API. Returns ['status', 'json', 'raw']. */
function claude_request(array $body, array $betas): array
{
    global $config;
    $url = rtrim((string)($config['anthropic_base_url'] ?? 'https://api.anthropic.com'), '/') . '/v1/messages';
    $headers = [
        'content-type: application/json',
        'x-api-key: ' . tr_api_key(),
        'anthropic-version: ' . TR_API_VERSION,
    ];
    if ($betas) $headers[] = 'anthropic-beta: ' . implode(',', $betas);
    $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @set_time_limit(300);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 240,
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) return ['status' => 0, 'json' => null, 'raw' => $err];
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $payload,
            'timeout' => 240, 'ignore_errors' => true,
        ]]);
        $raw = @file_get_contents($url, false, $ctx);
        $status = 0;
        foreach ($http_response_header ?? [] as $h) if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $status = (int)$m[1];
        if ($raw === false) return ['status' => 0, 'json' => null, 'raw' => 'connection failed'];
    }
    return ['status' => $status, 'json' => json_decode((string)$raw, true), 'raw' => (string)$raw];
}

function tr_http_error(array $res): string
{
    $msg = (string)($res['json']['error']['message'] ?? '');
    return match (true) {
        $res['status'] === 0 => 'אין חיבור לשירות התרגום (' . mb_substr($res['raw'], 0, 120) . ').',
        $res['status'] === 401 => 'מפתח ה-API לא תקין. בדקו אותו בעמוד "תרגום לאנגלית".',
        $res['status'] === 403 => 'למפתח ה-API אין הרשאה לשימוש הזה.',
        $res['status'] === 402, str_contains($msg, 'credit') => 'נגמרה היתרה בחשבון ה-API של Claude.',
        $res['status'] === 429 => 'יותר מדי בקשות כרגע. התרגום יחזור לנסות בשמירה הבאה.',
        $res['status'] >= 500 => 'שירות התרגום עמוס או לא זמין כרגע. נסו שוב בעוד כמה דקות.',
        default => 'שגיאה בתרגום (' . $res['status'] . '): ' . mb_substr($msg, 0, 200),
    };
}

/* ---------------- Queue: translate after the page is sent ---------------- */

function tr_queue(): array
{
    $q = json_decode(setting('translate_queue', '[]'), true);
    return is_array($q) ? array_values(array_filter($q, 'is_string')) : [];
}

function translate_queue_add(string $c, int $id): void
{
    if (!tr_auto() || !isset(translatable_fields()[$c])) return;
    $k = $c . ':' . $id;
    store_mutate('settings', function (&$s) use ($k) {
        $q = json_decode((string)($s['translate_queue'] ?? '[]'), true) ?: [];
        if (!in_array($k, $q, true)) $q[] = $k;
        $s['translate_queue'] = json_encode(array_values($q));
    });
}

function translate_run_queue(): void
{
    if (!tr_auto() || !tr_queue()) return;
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    ignore_user_abort(true);
    @set_time_limit(600);
    $lock = @fopen(ROOT . '/data/translate.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return;   // another request is already translating
    try {
        for ($n = 0; $n < 15; $n++) {
            $k = null;
            store_mutate('settings', function (&$s) use (&$k) {
                $q = json_decode((string)($s['translate_queue'] ?? '[]'), true) ?: [];
                $k = array_shift($q);
                $s['translate_queue'] = json_encode(array_values($q));
            });
            if (!is_string($k)) break;
            [$c, $id] = explode(':', $k) + [1 => '0'];
            try {
                translate_item($c, (int)$id);
                save_setting('translate_last_error', '');
            } catch (Throwable $e) {
                save_setting('translate_last_error', date('d/m H:i') . ' · ' . $e->getMessage());
                if ($e instanceof RuntimeException && preg_match('/מפתח|יתרה|הרשאה/u', $e->getMessage())) break;
            }
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/** Everything that has Hebrew content, for "translate all". */
function tr_all_items(): array
{
    $out = [['settings', 0, 'הגדרות האתר (שם, סלוגן, אודות, כותרת תחתונה)']];
    $labels = ['pages' => 'עמוד', 'games' => 'משחק', 'posts' => 'פוסט', 'team' => 'צוות', 'jobs' => 'משרה'];
    foreach ($labels as $c => $l) {
        foreach (rows($c, [], 'id') as $r) $out[] = [$c, (int)$r['id'], $l . ': ' . ($r['title'] ?? $r['name'] ?? '#' . $r['id'])];
    }
    return $out;
}
