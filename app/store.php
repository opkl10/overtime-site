<?php
declare(strict_types=1);

/*
 * File storage: no database. Each collection is one file in /data:
 *   data/games.php, data/posts.php, ...
 * The files start with "<?php exit; ?>" so the web server never shows their
 * contents, even on hosts that ignore .htaccess. The rest is JSON.
 */

const STORE_HEADER = "<?php http_response_code(404); exit; ?>\n";

/** Default fields for each collection (missing fields get these values). */
function store_schema(string $c): array
{
    static $s = null;
    $s ??= [
        'games' => [
            'title' => '', 'slug' => '', 'tagline' => '', 'genre' => '', 'status' => 'in_development', 'release_date' => '',
            'platforms' => '', 'description' => '', 'features' => '', 'cover' => '', 'hero' => '', 'logo' => '', 'gallery' => '[]',
            'trailer_url' => '', 'steam_url' => '', 'itch_url' => '', 'epic_url' => '', 'playstation_url' => '', 'xbox_url' => '',
            'switch_url' => '', 'appstore_url' => '', 'googleplay_url' => '', 'presskit_file' => '', 'featured' => 0,
            'published' => 1, 'sort_order' => 0, 'created_at' => '',
            'title_en' => '', 'tagline_en' => '', 'genre_en' => '', 'release_date_en' => '', 'description_en' => '', 'features_en' => '',
        ],
        'posts' => [
            'title' => '', 'slug' => '', 'category' => 'news', 'game_id' => null, 'excerpt' => '', 'body' => '', 'cover' => '',
            'published' => 1, 'published_at' => '', 'created_at' => '',
            'title_en' => '', 'excerpt_en' => '', 'body_en' => '',
        ],
        'team' => ['name' => '', 'role' => '', 'bio' => '', 'photo' => '', 'link_url' => '', 'published' => 1, 'sort_order' => 0, 'created_at' => '',
            'name_en' => '', 'role_en' => '', 'bio_en' => ''],
        'jobs' => [
            'title' => '', 'slug' => '', 'department' => '', 'location' => '', 'type' => 'full_time', 'summary' => '', 'description' => '',
            'apply_url' => '', 'published' => 1, 'sort_order' => 0, 'created_at' => '',
            'title_en' => '', 'department_en' => '', 'location_en' => '', 'summary_en' => '', 'description_en' => '',
        ],
        'pages' => [
            'title' => '', 'slug' => '', 'blocks' => '[]', 'meta_description' => '', 'is_home' => 0, 'in_nav' => 1, 'published' => 1,
            'sort_order' => 0, 'created_at' => '', 'updated_at' => '',
            'title_en' => '', 'meta_description_en' => '', 'blocks_en' => '',
            'mode' => 'builder', 'body' => '', 'body_en' => '',   // mode: 'text' = written page, 'builder' = drag-and-drop
        ],
        'messages' => ['name' => '', 'email' => '', 'type' => 'general', 'subject' => '', 'body' => '', 'ip' => '', 'is_read' => 0, 'created_at' => ''],
        'subscribers' => ['email' => '', 'source' => '', 'created_at' => ''],
        'users' => ['username' => '', 'password_hash' => '', 'created_at' => ''],
        'login_attempts' => ['ip' => '', 'at' => 0],
        // Game CD keys (app/cdkeys.php): who it's for, how many computers, who used it.
        'cdkeys' => ['key' => '', 'label' => '', 'seats' => 2, 'token' => '', 'activations' => '[]', 'revoked' => 0, 'created_at' => ''],
        'cdkey_attempts' => ['ip' => '', 'at' => 0],
        'settings' => [],
    ];
    return $s[$c] ?? [];
}

function store_dir(): string
{
    return ROOT . '/data';
}

function store_file(string $c): string
{
    if (!preg_match('/^[a-z_]+$/', $c)) throw new InvalidArgumentException('Bad collection name');
    return store_dir() . '/' . $c . '.php';
}

/** Raw read from disk (no cache). */
function store_read(string $c): array
{
    $f = store_file($c);
    if (!is_file($f)) return [];
    $raw = (string)file_get_contents($f);
    $pos = strpos($raw, "\n");
    $json = str_starts_with($raw, '<?php') && $pos !== false ? substr($raw, $pos + 1) : $raw;
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

/** Atomic write. */
function store_write(string $c, array $data): void
{
    $f = store_file($c);
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false || file_put_contents($tmp, STORE_HEADER . $json, LOCK_EX) === false) {
        @unlink($tmp);
        throw new RuntimeException('Cannot write to the data folder. Check its permissions (755).');
    }
    @chmod($tmp, 0644);
    if (!@rename($tmp, $f)) {
        @unlink($tmp);
        throw new RuntimeException('Cannot save data file.');
    }
}

/** In-request cache. */
function &store_cache(): array
{
    static $cache = [];
    return $cache;
}

/** All rows of a collection, with default fields filled in. */
function store_all(string $c): array
{
    $cache = &store_cache();
    if (!isset($cache[$c])) {
        $schema = store_schema($c);
        $rows = store_read($c);
        if ($c !== 'settings') {
            $rows = array_values(array_map(fn($r) => array_merge(['id' => 0], $schema, is_array($r) ? $r : []), $rows));
        }
        $cache[$c] = $rows;
    }
    return $cache[$c];
}

/**
 * Change a collection safely: locks, re-reads from disk, applies $fn to the
 * rows (by reference), writes back. Returns whatever $fn returns.
 */
function store_mutate(string $c, callable $fn)
{
    $lock = fopen(store_dir() . '/.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    try {
        $cache = &store_cache();
        unset($cache[$c]);
        $rows = store_all($c);
        $result = $fn($rows);
        store_write($c, $rows);
        $cache[$c] = $c === 'settings' ? $rows : array_values($rows);
        return $result;
    } finally {
        if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    }
}

/* ---------------- Query helpers ---------------- */

/** $where: ['field' => value, ...] (loose equality) or a callable($row): bool */
function store_match(array $row, $where): bool
{
    if ($where instanceof Closure) return (bool)$where($row);
    foreach ($where as $k => $v) {
        if ((string)($row[$k] ?? '') !== (string)$v) return false;
    }
    return true;
}

/** $order: e.g. 'sort_order, id DESC' */
function store_sort(array $rows, string $order): array
{
    $keys = [];
    foreach (array_filter(array_map('trim', explode(',', $order))) as $part) {
        $bits = preg_split('/\s+/', $part);
        $keys[] = [$bits[0], strtoupper($bits[1] ?? 'ASC') === 'DESC' ? -1 : 1];
    }
    usort($rows, function ($a, $b) use ($keys) {
        foreach ($keys as [$k, $dir]) {
            $x = $a[$k] ?? ''; $y = $b[$k] ?? '';
            $cmp = (is_numeric($x) && is_numeric($y)) ? ($x <=> $y) : strcmp((string)$x, (string)$y);
            if ($cmp !== 0) return $cmp * $dir;
        }
        return 0;
    });
    return $rows;
}

function rows(string $c, $where = [], string $order = 'id', int $limit = 0, int $offset = 0): array
{
    $out = array_values(array_filter(store_all($c), fn($r) => store_match($r, $where)));
    $out = store_sort($out, $order);
    return $limit > 0 || $offset > 0 ? array_slice($out, $offset, $limit ?: null) : $out;
}

function row(string $c, $where, string $order = 'id'): ?array
{
    return rows($c, $where, $order, 1)[0] ?? null;
}

function row_by_id(string $c, $id): ?array
{
    return $id ? row($c, ['id' => (int)$id]) : null;
}

function count_rows(string $c, $where = []): int
{
    return count(array_filter(store_all($c), fn($r) => store_match($r, $where)));
}

function insert_row(string $c, array $data): int
{
    return store_mutate($c, function (&$rows) use ($c, $data) {
        $id = 1;
        foreach ($rows as $r) $id = max($id, (int)$r['id'] + 1);
        $row = array_merge(store_schema($c), $data, ['id' => $id]);
        if (array_key_exists('created_at', $row) && !$row['created_at']) $row['created_at'] = date('Y-m-d H:i:s');
        $rows[] = $row;
        return $id;
    });
}

function update_rows(string $c, $where, array $data): int
{
    return store_mutate($c, function (&$rows) use ($where, $data) {
        $n = 0;
        foreach ($rows as &$r) {
            if (store_match($r, $where)) { $r = array_merge($r, $data); $n++; }
        }
        unset($r);
        return $n;
    });
}

function update_row(string $c, int $id, array $data): void
{
    update_rows($c, ['id' => $id], $data);
}

function delete_rows(string $c, $where): int
{
    return store_mutate($c, function (&$rows) use ($where) {
        $before = count($rows);
        $rows = array_values(array_filter($rows, fn($r) => !store_match($r, $where)));
        return $before - count($rows);
    });
}

/* ---------------- First run: sample content ---------------- */

function store_ready(): void
{
    $dir = store_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_writable($dir)) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        exit('<!doctype html><meta charset="utf-8"><body dir="rtl" style="font-family:system-ui;max-width:600px;margin:60px auto;padding:0 20px;line-height:1.6">'
            . '<h1>אין הרשאת כתיבה</h1><p>האתר שומר את התוכן בתיקייה <b>data</b>. במנהל הקבצים של האחסון תנו לתיקיות <b>data</b> ו-<b>uploads</b> הרשאה 755 (ואם זה לא עובד, 775) ורעננו את העמוד.</p></body>');
    }
    if (!is_file(store_file('settings'))) store_seed();
    if ((store_all('settings')['content_base'] ?? '') !== 'he') migrate_content_to_hebrew();
    if ((store_all('settings')['slugs_ascii'] ?? '') !== '1') migrate_ascii_slugs();
}

function store_seed(): void
{
    // Content is stored in Hebrew (the main language); English goes in the *_en fields.
    store_write('settings', [
        'content_base'     => 'he',
        'studio_name'      => 'Studio Name',
        'tagline'          => 'אנחנו יוצרים משחקים שנשארים איתך.',
        'tagline_en'       => 'We make games that stay with you.',
        'meta_description' => 'סטודיו עצמאי לפיתוח משחקים.',
        'meta_description_en' => 'Independent game development studio.',
        'accent_color'     => '#e63946',
        'about'            => '<p>אנחנו סטודיו עצמאי קטן שיוצר משחקים אטמוספריים מונעי סיפור.</p><p>כל פרויקט מתחיל מתחושה שאנחנו רוצים שהשחקנים ייקחו איתם הרבה אחרי שהקרדיטים נגמרים.</p>',
        'about_en'         => '<p>We are a small independent studio crafting atmospheric, story-driven games.</p><p>Every project starts with a feeling we want players to carry with them long after the credits roll.</p>',
        'founded'          => date('Y'),
        'location'         => '', 'team_size' => '', 'contact_email' => '', 'press_email' => '',
        'notify_on_message'=> '0',
        'newsletter_text'  => 'יומני פיתוח, חדשות על השקות והזמנות לבדיקות מוקדמות. בלי ספאם.',
        'newsletter_text_en' => 'Get devlogs, release news and early playtest invites. No spam.',
        'press_description'=> '<p>מותר להשתמש בכל החומרים בעמוד הזה בסיקור שלכם. למפתחות, ראיונות וכל דבר אחר, פנו אלינו באימייל לעיתונאים.</p>',
        'press_description_en' => '<p>Use any of the assets on this page in your coverage. For keys, interviews or anything else, contact us using the press email below.</p>',
        'footer_text'      => '',
        'lang_he'          => '1',
        'default_lang'     => 'he',
    ]);
    $cache = &store_cache();
    $cache = [];

    $gid = insert_row('games', [
        'title' => 'משחק לדוגמה', 'title_en' => 'Example Game', 'slug' => 'example-game',
        'tagline' => 'משהו מחכה בחושך.', 'tagline_en' => 'Something is waiting in the dark.',
        'genre' => 'אימה פסיכולוגית', 'genre_en' => 'Psychological Horror',
        'status' => 'in_development', 'release_date' => 'בקרוב', 'release_date_en' => 'TBA', 'platforms' => 'PC, PlayStation 5',
        'description' => '<p>זה משחק לדוגמה. אפשר לערוך או למחוק אותו בפאנל הניהול.</p><p>כתבו כאן את הפתיח של הסיפור: מי השחקן, איפה הוא נמצא, ולמה הוא לא יכול לעזוב.</p>',
        'description_en' => "<p>This is a sample game. Edit or delete it from the admin panel.</p><p>Write the story hook here: who the player is, where they are, and why they can't leave.</p>",
        'features' => '<ul><li>סביבות בעבודת יד</li><li>חקירה מונעת סיפור</li><li>עיצוב סאונד דינמי</li><li>כמה סופים</li></ul>',
        'features_en' => '<ul><li>Hand-crafted environments</li><li>Story-driven exploration</li><li>Dynamic sound design</li><li>Multiple endings</li></ul>',
        'featured' => 1,
    ]);
    insert_row('posts', [
        'title' => 'ברוכים הבאים לאתר החדש', 'title_en' => 'Welcome to our new website', 'slug' => 'welcome', 'category' => 'news',
        'excerpt' => 'הבית החדש שלנו ברשת באוויר. הנה מה שמחכה לכם.', 'excerpt_en' => 'Our new home on the web is live. Here is what you can expect.',
        'body' => '<p>האתר החדש שלנו באוויר!</p><p>כאן נפרסם <strong>חדשות</strong>, <strong>יומני פיתוח</strong> והכרזות על המשחקים שלנו.</p>',
        'body_en' => "<p>Our new website is live!</p><p>This is where we'll post <strong>news</strong>, <strong>devlogs</strong> and announcements about our games.</p>",
        'published_at' => date('Y-m-d'),
    ]);
    insert_row('posts', [
        'title' => 'יומן פיתוח #1: איך הכול התחיל', 'title_en' => 'Devlog #1: Where it all began', 'slug' => 'devlog-1', 'category' => 'devlog', 'game_id' => $gid,
        'excerpt' => 'מבט ראשון על הדרך שבה המשחק הראשון שלנו נולד.', 'excerpt_en' => 'The first look at how our debut game came to life.',
        'body' => '<p>זה פוסט לדוגמה. החליפו אותו בסיפור שלכם מפאנל הניהול.</p>',
        'body_en' => '<p>This is a sample devlog post. Replace it with your own story from the admin panel.</p>',
        'published_at' => date('Y-m-d'),
    ]);
    insert_row('team', ['name' => 'חבר צוות', 'name_en' => 'Team Member', 'role' => 'מייסד ובמאי המשחק', 'role_en' => 'Founder & Game Director',
        'bio' => 'את חברי הצוות עורכים בפאנל הניהול.', 'bio_en' => 'Edit team members from the admin panel.']);
    insert_row('jobs', [
        'title' => 'אמן/ית סביבות תלת-ממד', 'title_en' => '3D Environment Artist', 'slug' => '3d-environment-artist',
        'department' => 'ארט', 'department_en' => 'Art', 'location' => 'מרחוק', 'location_en' => 'Remote', 'type' => 'contract',
        'summary' => 'עזרו לנו לבנות עולמות אפלים ועשירים בפרטים.', 'summary_en' => 'Help us build dark, detailed worlds.',
        'description' => '<h2>על התפקיד</h2><p>זו משרה לדוגמה. אפשר לערוך אותה בפאנל הניהול.</p><h2>דרישות</h2><ul><li>תיק עבודות חזק של סביבות</li><li>ניסיון ב-Unreal Engine או Unity</li><li>אהבה למשחקים אטמוספריים</li></ul>',
        'description_en' => '<h2>About the role</h2><p>This is a sample job posting. Edit it in the admin panel.</p><h2>Requirements</h2><ul><li>Strong portfolio of environment work</li><li>Experience with Unreal Engine or Unity</li><li>Love for atmospheric games</li></ul>',
    ]);
}

/** Translatable fields: the plain field holds Hebrew, field_en holds English. */
function translatable_fields(): array
{
    return [
        'games' => ['title', 'tagline', 'genre', 'release_date', 'description', 'features'],
        'posts' => ['title', 'excerpt', 'body'],
        'team'  => ['name', 'role', 'bio'],
        'jobs'  => ['title', 'department', 'location', 'summary', 'description'],
        'pages' => ['title', 'meta_description', 'blocks', 'body'],
        'settings' => ['studio_name', 'tagline', 'meta_description', 'about', 'location', 'newsletter_text', 'press_description', 'footer_text'],
    ];
}

/**
 * One-time upgrade for sites from before v2.5: content used to be stored in English
 * with Hebrew in *_he fields. Now Hebrew is the main field and English is *_en.
 */
function migrate_content_to_hebrew(): void
{
    if (setting('content_base') === 'he') return;
    $swap = function (array $row, array $fields): array {
        foreach ($fields as $f) {
            $en = (string)($row[$f] ?? '');
            $he = (string)($row[$f . '_he'] ?? '');
            $empty = $f === 'blocks' ? (json_decode($he, true) ?: []) === [] : trim($he) === '';
            $row[$f] = $empty ? $en : $he;
            $row[$f . '_en'] = $en;
            unset($row[$f . '_he']);
        }
        return $row;
    };
    foreach (translatable_fields() as $c => $fields) {
        if ($c === 'settings') continue;
        store_mutate($c, function (&$rows) use ($swap, $fields) {
            foreach ($rows as &$r) $r = $swap($r, $fields);
            unset($r);
        });
    }
    store_mutate('settings', function (&$st) use ($swap) {
        $st = $swap($st, translatable_fields()['settings']);
        $st['content_base'] = 'he';
    });
}
