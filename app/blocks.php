<?php
declare(strict_types=1);

/*
 * Page builder blocks: definitions (shared with the editor UI), validation
 * of saved data, and default layouts. Rendering lives in templates/blocks.php.
 */

function bf(string $name, string $type, string $label, array $extra = []): array
{
    return ['name' => $name, 'type' => $type, 'label' => $label] + $extra;
}

function block_types(): array
{
    $cols = fn($d) => bf('columns', 'select', 'עמודות', ['options' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4'], 'default' => (string)$d]);
    $align = bf('align', 'select', 'יישור', ['options' => ['left' => 'לתחילת השורה', 'center' => 'מרכז', 'right' => 'לסוף השורה'], 'default' => 'left']);
    $game = bf('game', 'game', 'משחק', ['help' => 'ריק = המשחק הראשי', 'default' => '']);

    return [
        // ---- Basic ----
        'heading' => ['label' => 'כותרת', 'icon' => 'H', 'group' => 'basic', 'fields' => [
            bf('eyebrow', 'text', 'טקסט קטן מעל', ['default' => '']),
            bf('text', 'text', 'כותרת', ['default' => 'New heading']),
            bf('sub', 'textarea', 'תת-כותרת', ['default' => '']),
            bf('size', 'select', 'גודל', ['options' => ['s' => 'קטן', 'm' => 'בינוני', 'l' => 'גדול', 'xl' => 'ענק'], 'default' => 'l']),
            $align,
        ]],
        'text' => ['label' => 'טקסט', 'icon' => '¶', 'group' => 'basic', 'fields' => [
            bf('body', 'richtext', 'טקסט', ['default' => '<p>Write something here. Use the toolbar for <strong>bold</strong>, <em>italic</em>, links, lists, images and video.</p>']),
            $align,
        ]],
        'image' => ['label' => 'תמונה', 'icon' => '🖼', 'group' => 'basic', 'fields' => [
            bf('image', 'image', 'תמונה', ['default' => '']),
            bf('alt', 'text', 'תיאור התמונה (נגישות)', ['default' => '']),
            bf('caption', 'text', 'כיתוב', ['default' => '']),
            bf('link', 'url', 'קישור בלחיצה', ['default' => '']),
            bf('size', 'select', 'רוחב', ['options' => ['s' => 'קטן', 'm' => 'בינוני', 'l' => 'מלא'], 'default' => 'l']),
            bf('rounded', 'bool', 'פינות מעוגלות', ['default' => true]),
        ]],
        'button' => ['label' => 'כפתור', 'icon' => '▭', 'group' => 'basic', 'fields' => [
            bf('text', 'text', 'טקסט', ['default' => 'Click here']),
            bf('url', 'url', 'קישור', ['default' => '#']),
            bf('text2', 'text', 'כפתור שני: טקסט', ['default' => '']),
            bf('url2', 'url', 'כפתור שני: קישור', ['default' => '']),
            bf('style', 'select', 'סגנון', ['options' => ['primary' => 'מלא', 'ghost' => 'מסגרת'], 'default' => 'primary']),
            bf('size', 'select', 'גודל', ['options' => ['m' => 'רגיל', 'l' => 'גדול'], 'default' => 'm']),
            bf('newtab', 'bool', 'לפתוח בלשונית חדשה', ['default' => false]),
            $align,
        ]],
        'image_text' => ['label' => 'תמונה + טקסט', 'icon' => '◧', 'group' => 'basic', 'fields' => [
            bf('image', 'image', 'תמונה', ['default' => '']),
            bf('title', 'text', 'כותרת', ['default' => 'A title for this section']),
            bf('body', 'richtext', 'טקסט', ['default' => '<p>Tell your story here.</p>']),
            bf('btn_text', 'text', 'טקסט כפתור', ['default' => '']),
            bf('btn_url', 'url', 'קישור כפתור', ['default' => '']),
            bf('side', 'select', 'צד התמונה', ['options' => ['left' => 'בתחילת השורה', 'right' => 'בסוף השורה'], 'default' => 'left']),
        ]],
        'hero' => ['label' => 'באנר ראשי', 'icon' => '★', 'group' => 'basic', 'fields' => [
            bf('eyebrow', 'text', 'טקסט קטן מעל', ['default' => '']),
            bf('title', 'text', 'כותרת', ['default' => 'Big bold headline']),
            bf('text', 'textarea', 'טקסט', ['default' => 'A short line that explains why people should care.']),
            bf('image', 'image', 'תמונת רקע', ['default' => '']),
            bf('btn1_text', 'text', 'כפתור 1: טקסט', ['default' => 'Learn more']),
            bf('btn1_url', 'url', 'כפתור 1: קישור', ['default' => '#']),
            bf('btn2_text', 'text', 'כפתור 2: טקסט', ['default' => '']),
            bf('btn2_url', 'url', 'כפתור 2: קישור', ['default' => '']),
            bf('height', 'select', 'גובה', ['options' => ['s' => 'נמוך', 'm' => 'בינוני', 'l' => 'גבוה', 'screen' => 'מסך מלא'], 'default' => 'm']),
            $align,
        ]],
        'columns' => ['label' => 'עמודות', 'icon' => '▥', 'group' => 'basic', 'fields' => [
            bf('count', 'select', 'מספר עמודות', ['options' => ['2' => '2', '3' => '3', '4' => '4'], 'default' => '2']),
            bf('ratio', 'select', 'רוחב העמודות', ['options' => ['equal' => 'שוות', 'wide-start' => 'הראשונה רחבה יותר', 'wide-end' => 'האחרונה רחבה יותר'], 'default' => 'equal', 'help' => 'ההבדל ברוחב חל על 2 עמודות']),
            bf('gap', 'select', 'רווח בין העמודות', ['options' => ['s' => 'קטן', 'm' => 'בינוני', 'l' => 'גדול'], 'default' => 'm']),
            bf('valign', 'select', 'יישור אנכי', ['options' => ['top' => 'למעלה', 'center' => 'למרכז'], 'default' => 'top']),
            bf('stack', 'bool', 'בנייד: עמודה מתחת לעמודה', ['default' => true]),
        ]],
        'features' => ['label' => 'כרטיסים', 'icon' => '▦', 'group' => 'basic', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => '']),
            bf('items', 'textarea', 'כרטיסים', ['help' => 'שורה לכל כרטיס: כותרת | טקסט', 'rows' => 6, 'default' => "Atmosphere | Hand-crafted worlds full of detail.\nStory | Narrative that reacts to your choices.\nSound | Audio design that keeps you on edge."]),
            $cols(3),
        ]],
        'video' => ['label' => 'וידאו', 'icon' => '▶', 'group' => 'basic', 'fields' => [
            bf('url', 'url', 'קישור YouTube / Vimeo', ['default' => '']),
            bf('title', 'text', 'כותרת', ['default' => '']),
        ]],
        'gallery' => ['label' => 'גלריה', 'icon' => '▤', 'group' => 'basic', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => '']),
            bf('images', 'images', 'תמונות', ['default' => []]),
            $cols(3),
        ]],
        'cta' => ['label' => 'קריאה לפעולה', 'icon' => '➜', 'group' => 'basic', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => 'Ready to play?']),
            bf('text', 'textarea', 'טקסט', ['default' => '']),
            bf('btn_text', 'text', 'טקסט כפתור', ['default' => 'Wishlist now']),
            bf('btn_url', 'url', 'קישור כפתור', ['default' => '#']),
        ]],
        'spacer' => ['label' => 'רווח / קו', 'icon' => '↕', 'group' => 'basic', 'fields' => [
            bf('size', 'select', 'גובה', ['options' => ['s' => 'קטן', 'm' => 'בינוני', 'l' => 'גדול'], 'default' => 'm']),
            bf('line', 'bool', 'להציג קו מפריד', ['default' => false]),
        ]],

        // ---- Studio ----
        'game_hero' => ['label' => 'משחק מוצג', 'icon' => '🎮', 'group' => 'studio', 'fields' => [
            $game,
            bf('height', 'select', 'גובה', ['options' => ['s' => 'נמוך', 'm' => 'בינוני', 'l' => 'גבוה', 'screen' => 'מסך מלא'], 'default' => 'm']),
            bf('buttons', 'bool', 'כפתורי חנויות', ['default' => true]),
        ]],
        'games' => ['label' => 'רשת משחקים', 'icon' => '▦', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => 'Our Games']),
            bf('limit', 'number', 'כמה משחקים', ['default' => 6, 'min' => 1, 'max' => 30]),
            $cols(3),
            bf('status', 'select', 'סינון לפי סטטוס', ['options' => ['' => 'הכול', 'announced' => 'הוכרז', 'in_development' => 'בפיתוח', 'early_access' => 'Early Access', 'released' => 'יצא לשוק'], 'default' => '']),
            bf('link', 'bool', 'קישור "All games"', ['default' => true]),
        ]],
        'posts' => ['label' => 'חדשות ו-Devlog', 'icon' => '📰', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => 'Latest News']),
            bf('limit', 'number', 'כמה פוסטים', ['default' => 3, 'min' => 1, 'max' => 30]),
            $cols(3),
            bf('category', 'select', 'קטגוריה', ['options' => ['' => 'הכול', 'news' => 'News', 'devlog' => 'Devlog', 'announcement' => 'Announcement'], 'default' => '']),
            bf('link', 'bool', 'קישור "All news"', ['default' => true]),
        ]],
        'game_media' => ['label' => 'טריילר וצילומי מסך', 'icon' => '🎞', 'group' => 'studio', 'fields' => [
            $game,
            bf('trailer', 'bool', 'טריילר', ['default' => true]),
            bf('gallery', 'bool', 'צילומי מסך', ['default' => true]),
        ]],
        'team' => ['label' => 'צוות', 'icon' => '👥', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => 'The Team']),
            $cols(4),
        ]],
        'jobs' => ['label' => 'משרות פתוחות', 'icon' => '💼', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => 'Open Positions']),
        ]],
        'about' => ['label' => 'אודות הסטודיו', 'icon' => 'ℹ', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => '', 'help' => 'ריק = שם הסטודיו']),
        ]],
        'newsletter' => ['label' => 'ניוזלטר', 'icon' => '✉', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => 'Join the newsletter']),
            bf('text', 'textarea', 'טקסט', ['default' => '', 'help' => 'ריק = הטקסט מההגדרות']),
        ]],
        'contact' => ['label' => 'טופס יצירת קשר', 'icon' => '✎', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => '']),
        ]],
        'socials' => ['label' => 'רשתות חברתיות', 'icon' => '#', 'group' => 'studio', 'fields' => [
            bf('title', 'text', 'כותרת', ['default' => 'Follow us']),
        ]],
    ];
}

/** Design settings every block has ("עיצוב" tab in the editor). */
function block_style_fields(): array
{
    return [
        bf('bg', 'select', 'רקע', ['options' => ['none' => 'ללא', 'alt' => 'כהה עדין', 'surface' => 'כרטיס', 'accent' => 'צבע המותג', 'custom' => 'צבע מותאם'], 'default' => 'none']),
        bf('bg_color', 'color', 'צבע רקע מותאם', ['default' => '#1d1d29', 'show_if' => ['bg', 'custom']]),
        bf('bg_image', 'image', 'תמונת רקע', ['default' => '']),
        bf('overlay', 'select', 'הכהיית תמונת הרקע', ['options' => ['0' => 'ללא', '30' => 'קלה', '55' => 'בינונית', '80' => 'חזקה'], 'default' => '55']),
        bf('text_color', 'select', 'צבע טקסט', ['options' => ['auto' => 'אוטומטי', 'light' => 'בהיר', 'dark' => 'כהה'], 'default' => 'auto']),
        bf('pad_top', 'select', 'ריווח למעלה', ['options' => ['0' => 'ללא', 's' => 'קטן', 'm' => 'בינוני', 'l' => 'גדול', 'xl' => 'ענק'], 'default' => 'm']),
        bf('pad_bottom', 'select', 'ריווח למטה', ['options' => ['0' => 'ללא', 's' => 'קטן', 'm' => 'בינוני', 'l' => 'גדול', 'xl' => 'ענק'], 'default' => 'm']),
        bf('width', 'select', 'רוחב התוכן', ['options' => ['narrow' => 'צר', 'normal' => 'רגיל', 'wide' => 'רחב', 'full' => 'מסך מלא'], 'default' => 'normal']),
        bf('anchor', 'text', 'מזהה עוגן (לקישור #)', ['default' => '', 'help' => 'אותיות באנגלית, לדוגמה: trailer']),
        bf('hide_mobile', 'bool', 'להסתיר בנייד', ['default' => false]),
        bf('hide_desktop', 'bool', 'להסתיר במחשב', ['default' => false]),
    ];
}

/** Defaults that differ per block type for style fields. */
function block_style_defaults(string $type): array
{
    $full = ['pad_top' => '0', 'pad_bottom' => '0', 'width' => 'full'];
    return match ($type) {
        'hero', 'game_hero' => $full,
        'spacer' => ['pad_top' => '0', 'pad_bottom' => '0'],
        'newsletter' => ['bg' => 'alt', 'pad_top' => 'l', 'pad_bottom' => 'l'],
        'cta' => ['bg' => 'surface', 'pad_top' => 'l', 'pad_bottom' => 'l'],
        'text', 'contact', 'jobs', 'about' => ['width' => 'narrow'],
        default => [],
    };
}

function block_defaults(string $type): array
{
    $types = block_types();
    $d = [];
    foreach (array_merge($types[$type]['fields'], block_style_fields()) as $f) $d[$f['name']] = $f['default'];
    return array_merge($d, block_style_defaults($type));
}

/** All blocks of a page including those inside columns: [[path], block]. path = [i] or [i, column, j]. */
function flatten_blocks(array $blocks): array
{
    $out = [];
    foreach ($blocks as $i => $b) {
        $out[] = [[$i], $b];
        if (($b['type'] ?? '') === 'columns') {
            foreach ($b['data']['cols'] ?? [] as $c => $kids) foreach ($kids as $j => $k) $out[] = [[$i, $c, $j], $k];
        }
    }
    return $out;
}

/** The content fields of a block type: texts, links and images (not layout options). */
function block_content_fields(string $type): array
{
    $out = [];
    foreach (block_types()[$type]['fields'] ?? [] as $f) {
        if (in_array($f['type'], ['text', 'textarea', 'richtext', 'markdown', 'url', 'image'], true)) $out[] = $f;
    }
    return $out;
}

/** Hebrew starting texts for new blocks (used by the editor in Hebrew mode). */
function block_defaults_he(string $type): array
{
    $he = [
        'heading'    => ['text' => 'כותרת חדשה'],
        'text'       => ['body' => '<p>כתבו כאן. בסרגל הכלים יש <strong>הדגשה</strong>, <em>נטוי</em>, קישורים, רשימות, תמונות וסרטונים.</p>'],
        'button'     => ['text' => 'לחצו כאן'],
        'image_text' => ['title' => 'כותרת לחלק הזה', 'body' => '<p>ספרו כאן את הסיפור שלכם.</p>'],
        'hero'       => ['title' => 'כותרת גדולה ומרשימה', 'text' => 'משפט קצר שמסביר למה כדאי להישאר.', 'btn1_text' => 'למידע נוסף'],
        'features'   => ['items' => "אווירה | עולמות עשירים בפרטים.
סיפור | עלילה שמגיבה לבחירות שלכם.
סאונד | עיצוב שמע שמחזיק במתח."],
        'cta'        => ['title' => 'מוכנים לשחק?', 'btn_text' => 'הוסיפו לרשימת המשאלות'],
        'gallery'    => [], 'video' => [],
    ];
    return array_merge(block_defaults($type), $he[$type] ?? []);
}

function new_block(string $type, array $data = []): array
{
    return ['id' => bin2hex(random_bytes(5)), 'type' => $type, 'data' => array_merge(block_defaults($type), $data)];
}

/* ---------------- Validation ---------------- */

/** Blocks that can't go inside columns. */
const NO_NEST = ['columns', 'hero', 'game_hero'];

function sanitize_blocks($raw, int $depth = 0): array
{
    if (!is_array($raw)) return [];
    $types = block_types();
    $out = [];
    foreach (array_slice($raw, 0, 150) as $b) {
        if (!is_array($b) || !is_string($b['type'] ?? null) || !isset($types[$b['type']])) continue;
        $type = $b['type'];
        if ($depth > 0 && in_array($type, NO_NEST, true)) continue;
        $in = is_array($b['data'] ?? null) ? $b['data'] : [];
        $defaults = block_defaults($type);
        $data = [];
        foreach (array_merge($types[$type]['fields'], block_style_fields()) as $f) {
            $data[$f['name']] = sanitize_block_value($f, array_key_exists($f['name'], $in) ? $in[$f['name']] : $defaults[$f['name']], $defaults[$f['name']]);
        }
        if ($type === 'columns') {
            // Each column is a list of blocks. Changing the count never loses content:
            // extra columns are merged into the last one.
            $n = max(2, min(4, (int)$data['count']));
            $cols = is_array($in['cols'] ?? null) ? array_values($in['cols']) : [];
            $cols = array_map(fn($c) => is_array($c) ? sanitize_blocks($c, $depth + 1) : [], $cols);
            for ($c = $n; $c < count($cols); $c++) $cols[$n - 1] = array_merge($cols[$n - 1] ?? [], $cols[$c]);
            $cols = array_slice(array_pad($cols, $n, []), 0, $n);
            $data['cols'] = $cols;
        }
        $id = preg_replace('/[^a-z0-9]/i', '', (string)($b['id'] ?? ''));
        $out[] = ['id' => $id !== '' ? substr($id, 0, 20) : bin2hex(random_bytes(5)), 'type' => $type, 'data' => $data];
    }
    return $out;
}

function sanitize_block_value(array $f, $v, $default)
{
    $str = function ($v, int $max) {
        if (!is_scalar($v)) return '';
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v) ?? '';
        return mb_substr($v, 0, $max);
    };
    $img = fn($p) => is_string($p) && preg_match('#^uploads/[A-Za-z0-9/_-]+\.(jpg|png|gif|webp)$#', $p) && !str_contains($p, '..') ? $p : '';

    switch ($f['type']) {
        case 'text':     return trim($str($v, 300));
        case 'textarea': return $str($v, 3000);
        case 'markdown': return $str($v, 30000);
        case 'richtext': return is_string($v) ? to_editor_html(mb_substr($v, 0, 100000)) : '';
        case 'url':
            $v = trim($str($v, 500));
            return ($v === '' || preg_match('#^(https?://|/|\#|mailto:)[^\s<>"]*$#i', $v)) ? $v : '';
        case 'image':    return $img($v);
        case 'images':
            if (!is_array($v)) return [];
            return array_values(array_filter(array_map($img, array_slice($v, 0, 60))));
        case 'select':   return array_key_exists((string)$v, $f['options']) ? (string)$v : (string)$default;
        case 'number':   return max($f['min'] ?? 0, min($f['max'] ?? 100, (int)$v));
        case 'color':    return is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $default;
        case 'bool':     return (bool)$v;
        case 'game':     return (is_numeric($v) && (int)$v > 0) ? (string)(int)$v : '';
        default:         return '';
    }
}

/* ---------------- Default pages ---------------- */

function default_home_blocks(): array
{
    return [
        new_block('game_hero'),
        new_block('games'),
        new_block('posts'),
        new_block('newsletter'),
    ];
}

/** Make sure a home page exists (also upgrades older installs). */
function ensure_home_page(): void
{
    if (row('pages', ['is_home' => 1])) return;
    insert_row('pages', ['title' => 'דף הבית', 'title_en' => 'Home', 'slug' => 'home', 'blocks' => json_encode(default_home_blocks(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'is_home' => 1, 'published' => 1, 'in_nav' => 0]);
}

/** Blocks of a page in a language. The Hebrew layout is the main one ("blocks");
 *  English ("blocks_en") falls back to it until it has its own. */
function page_blocks(array $page, ?string $lng = null): array
{
    $lng ??= lang();
    if ($lng === 'en') {
        $own = json_decode((string)($page['blocks_en'] ?? ''), true);
        if (is_array($own) && $own) return $own;
    }
    $b = json_decode((string)$page['blocks'], true);
    return is_array($b) ? $b : [];
}

function page_has_own_blocks(array $page, string $lng): bool
{
    if ($lng === 'he') return true;
    $own = json_decode((string)($page['blocks_en'] ?? ''), true);
    return is_array($own) && $own;
}

/** Slugs that belong to built-in routes and can't be used by pages. */
function reserved_slugs(): array
{
    return ['games', 'news', 'team', 'careers', 'press', 'contact', 'subscribe', 'feed.xml', 'sitemap.xml',
        'robots.txt', 'admin', 'assets', 'uploads', 'data', 'app', 'templates', 'index.php', '__rewrite_test', 'home', 'he', 'en'];
}
