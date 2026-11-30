<?php
declare(strict_types=1);

/*
 * Uploaded fonts. A "family" is a name plus one or more files (regular, bold,
 * italic...). Files live in uploads/fonts/, the list in the "custom_fonts" setting.
 * Each family shows up in the font lists of "עיצוב האתר" as "up:<id>".
 */

const FONT_EXT = ['woff2' => 'woff2', 'woff' => 'woff', 'ttf' => 'truetype', 'otf' => 'opentype'];

const FONT_WEIGHTS = [
    100 => 'דק מאוד (100)', 200 => 'דק (200)', 300 => 'קל (300)', 400 => 'רגיל (400)', 500 => 'בינוני (500)',
    600 => 'חצי מודגש (600)', 700 => 'מודגש (700)', 800 => 'מודגש מאוד (800)', 900 => 'שחור (900)',
];

/** All uploaded families: [id => ['name', 'fallback' => sans|serif, 'files' => [[path, ext, weight, italic, orig]]]] */
function custom_fonts(): array
{
    $list = json_decode(setting('custom_fonts', '{}'), true);
    if (!is_array($list)) return [];
    $out = [];
    foreach ($list as $id => $f) {
        if (!is_array($f) || !preg_match('/^[a-z0-9]{6,20}$/', (string)$id) || empty($f['files'])) continue;
        $out[$id] = $f;
    }
    return $out;
}

function save_custom_fonts(array $fonts): void
{
    save_setting('custom_fonts', json_encode((object)$fonts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** A safe CSS family name for an uploaded family (never clashes with Google Fonts names). */
function font_css_family(string $id, array $f): string
{
    $name = preg_replace('/[^\p{L}\p{N} _-]/u', '', (string)($f['name'] ?? '')) ?: 'Custom';
    return $name . ' ' . $id;
}

/** Font format from the file's first bytes (the extension alone can't be trusted). */
function font_sniff(string $file): ?string
{
    $h = (string)@file_get_contents($file, false, null, 0, 4);
    return match (true) {
        $h === 'wOF2' => 'woff2',
        $h === 'wOFF' => 'woff',
        $h === 'OTTO' => 'otf',
        $h === "\x00\x01\x00\x00", $h === 'true' => 'ttf',
        default => null,
    };
}

/** Weight and italic guessed from a file name such as "Heebo-SemiBoldItalic.woff2". */
function font_guess_style(string $filename): array
{
    $n = strtolower(preg_replace('/\.[a-z0-9]+$/i', '', $filename));
    $n = str_replace([' ', '_', '-'], '', $n);
    $italic = str_contains($n, 'italic') || str_contains($n, 'oblique');
    $map = [
        'extralight' => 200, 'ultralight' => 200, 'semibold' => 600, 'demibold' => 600,
        'extrabold' => 800, 'ultrabold' => 800, 'hairline' => 100, 'thin' => 100, 'light' => 300,
        'medium' => 500, 'bold' => 700, 'heavy' => 900, 'black' => 900, 'regular' => 400, 'book' => 400,
    ];
    $w = 400;
    foreach ($map as $k => $v) if (str_contains($n, $k)) { $w = $v; break; }
    return [$w, $italic];
}

/** Family name guessed from file names ("Heebo-Bold.woff2" → "Heebo"). */
function font_guess_family(array $names): string
{
    $n = (string)($names[0] ?? 'Custom');
    $n = preg_replace('/\.[a-z0-9]+$/i', '', $n);
    $n = preg_replace('/[-_ ]?(extra|ultra|semi|demi)?(thin|hairline|light|regular|book|medium|bold|heavy|black|italic|oblique|variable|vf)+.*$/i', '', $n);
    $n = trim(preg_replace('/[-_]+/', ' ', $n));
    return $n !== '' ? $n : 'Custom';
}

/** Store one uploaded font file. Returns [path, ext]. */
function save_font_file(array $file): array
{
    global $config;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('ההעלאה נכשלה (ייתכן שהקובץ גדול מדי לשרת).');
    $max = ((int)($config['max_upload_mb'] ?? 10)) * 1024 * 1024;
    if ($file['size'] > $max) throw new RuntimeException('הקובץ ' . $file['name'] . ' גדול מדי.');
    if (!is_uploaded_file($file['tmp_name'])) throw new RuntimeException('העלאה לא תקינה.');
    $ext = font_sniff($file['tmp_name']);
    if (!$ext) throw new RuntimeException('הקובץ ' . $file['name'] . ' אינו קובץ גופן (WOFF2, WOFF, TTF או OTF).');

    $dir = 'uploads/fonts';
    if (!is_dir(ROOT . '/' . $dir)) { mkdir(ROOT . '/' . $dir, 0755, true); @chmod(ROOT . '/' . $dir, 0755); }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], ROOT . '/' . $dir . '/' . $name)) {
        throw new RuntimeException('לא הצלחתי לשמור את הקובץ. בדקו שאפשר לכתוב לתיקיית uploads.');
    }
    @chmod(ROOT . '/' . $dir . '/' . $name, 0644);
    return [$dir . '/' . $name, $ext];
}

/** Add an uploaded family (files from a multi-file input). Returns the new id. */
function add_custom_font(string $name, string $fallback, array $files): string
{
    $list = [];
    foreach ((array)($files['name'] ?? []) as $i => $n) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $list[] = ['name' => (string)$n, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
    }
    if (!$list) throw new RuntimeException('לא נבחרו קבצים.');
    if (count($list) > 18) throw new RuntimeException('אפשר להעלות עד 18 קבצים למשפחה.');
    $name = trim($name) !== '' ? mb_substr(trim($name), 0, 60) : font_guess_family(array_column($list, 'name'));

    $saved = [];
    try {
        foreach ($list as $f) {
            [$path, $ext] = save_font_file($f);
            [$w, $it] = font_guess_style($f['name']);
            $saved[] = ['path' => $path, 'ext' => $ext, 'weight' => $w, 'italic' => $it ? 1 : 0, 'orig' => mb_substr((string)$f['name'], 0, 120)];
        }
    } catch (RuntimeException $e) {
        foreach ($saved as $s) @unlink(ROOT . '/' . $s['path']);
        throw $e;
    }
    $fonts = custom_fonts();
    $id = bin2hex(random_bytes(4));
    $fonts[$id] = ['name' => $name, 'fallback' => $fallback === 'serif' ? 'serif' : 'sans', 'files' => $saved];
    save_custom_fonts($fonts);
    return $id;
}

function delete_custom_font(string $id): void
{
    $fonts = custom_fonts();
    if (!isset($fonts[$id])) return;
    foreach ($fonts[$id]['files'] as $f) {
        $p = (string)($f['path'] ?? '');
        if (str_starts_with($p, 'uploads/fonts/') && !str_contains($p, '..')) @unlink(ROOT . '/' . $p);
    }
    unset($fonts[$id]);
    save_custom_fonts($fonts);
    // anything that used it goes back to the default font
    foreach (['font_heading', 'font_body'] as $k) if (setting('design_' . $k) === 'up:' . $id) save_setting('design_' . $k, 'system');
}

/** Entries for design_fonts(): key "up:<id>" with css stack and @font-face rules. */
function custom_font_entries(): array
{
    $out = [];
    foreach (custom_fonts() as $id => $f) {
        $fam = font_css_family($id, $f);
        $faces = '';
        foreach ($f['files'] as $file) {
            $ext = (string)($file['ext'] ?? '');
            if (!isset(FONT_EXT[$ext])) continue;
            $faces .= '@font-face{font-family:"' . $fam . '";src:url("' . asset((string)$file['path']) . '") format("' . FONT_EXT[$ext] . '");'
                . 'font-weight:' . (int)($file['weight'] ?? 400) . ';font-style:' . (!empty($file['italic']) ? 'italic' : 'normal') . ';font-display:swap}';
        }
        $stack = ($f['fallback'] ?? 'sans') === 'serif' ? 'Georgia, serif' : 'system-ui, sans-serif';
        $out['up:' . $id] = ['label' => '⬆ ' . $f['name'] . ' (הועלה)', 'css' => '"' . $fam . '", ' . $stack, 'g' => '', 'face' => $faces];
    }
    return $out;
}
