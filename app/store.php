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
            'title_he' => '', 'tagline_he' => '', 'genre_he' => '', 'release_date_he' => '', 'description_he' => '', 'features_he' => '',
        ],
        'posts' => [
            'title' => '', 'slug' => '', 'category' => 'news', 'game_id' => null, 'excerpt' => '', 'body' => '', 'cover' => '',
            'published' => 1, 'published_at' => '', 'created_at' => '',
            'title_he' => '', 'excerpt_he' => '', 'body_he' => '',
        ],
        'team' => ['name' => '', 'role' => '', 'bio' => '', 'photo' => '', 'link_url' => '', 'published' => 1, 'sort_order' => 0, 'created_at' => '',
            'name_he' => '', 'role_he' => '', 'bio_he' => ''],
        'jobs' => [
            'title' => '', 'slug' => '', 'department' => '', 'location' => '', 'type' => 'full_time', 'summary' => '', 'description' => '',
            'apply_url' => '', 'published' => 1, 'sort_order' => 0, 'created_at' => '',
            'title_he' => '', 'department_he' => '', 'location_he' => '', 'summary_he' => '', 'description_he' => '',
        ],
        'pages' => [
            'title' => '', 'slug' => '', 'blocks' => '[]', 'meta_description' => '', 'is_home' => 0, 'in_nav' => 1, 'published' => 1,
            'sort_order' => 0, 'created_at' => '', 'updated_at' => '',
            'title_he' => '', 'meta_description_he' => '', 'blocks_he' => '',
        ],
        'messages' => ['name' => '', 'email' => '', 'type' => 'general', 'subject' => '', 'body' => '', 'ip' => '', 'is_read' => 0, 'created_at' => ''],
        'subscribers' => ['email' => '', 'source' => '', 'created_at' => ''],
        'users' => ['username' => '', 'password_hash' => '', 'created_at' => ''],
        'login_attempts' => ['ip' => '', 'at' => 0],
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
}

function store_seed(): void
{
    store_write('settings', [
        'studio_name'      => 'Studio Name',
        'tagline'          => 'We make games that stay with you.',
        'meta_description' => 'Independent game development studio.',
        'accent_color'     => '#e63946',
        'about'            => "We are a small independent studio crafting atmospheric, story-driven games.\n\nEvery project starts with a feeling we want players to carry with them long after the credits roll.",
        'founded'          => date('Y'),
        'location'         => '',
        'team_size'        => '',
        'contact_email'    => '',
        'press_email'      => '',
        'notify_on_message'=> '0',
        'newsletter_text'  => 'Get devlogs, release news and early playtest invites. No spam.',
        'press_description'=> 'Use any of the assets on this page in your coverage. For keys, interviews or anything else, contact us using the press email below.',
        'footer_text'      => '',
        'lang_he'          => '1',
        'default_lang'     => 'he',
        'tagline_he'       => 'אנחנו יוצרים משחקים שנשארים איתך.',
        'about_he'         => "אנחנו סטודיו עצמאי קטן שיוצר משחקים אטמוספריים מונעי סיפור.\n\nכל פרויקט מתחיל מתחושה שאנחנו רוצים שהשחקנים ייקחו איתם הרבה אחרי שהקרדיטים נגמרים.",
        'newsletter_text_he' => 'יומני פיתוח, חדשות על השקות והזמנות לבדיקות מוקדמות. בלי ספאם.',
    ]);
    $cache = &store_cache();
    $cache = [];

    $gid = insert_row('games', [
        'title' => 'Example Game', 'slug' => 'example-game', 'tagline' => 'Something is waiting in the dark.',
        'genre' => 'Psychological Horror', 'status' => 'in_development', 'release_date' => 'TBA', 'platforms' => 'PC, PlayStation 5',
        'description' => "This is a sample game. Edit or delete it from the admin panel.\n\nWrite the story hook here: who the player is, where they are, and why they can't leave.",
        'features' => "- Hand-crafted environments\n- Story-driven exploration\n- Dynamic sound design\n- Multiple endings",
        'featured' => 1,
        'title_he' => 'משחק לדוגמה', 'tagline_he' => 'משהו מחכה בחושך.', 'genre_he' => 'אימה פסיכולוגית', 'release_date_he' => 'בקרוב',
        'description_he' => "זה משחק לדוגמה. אפשר לערוך או למחוק אותו בפאנל הניהול.\n\nכתבו כאן את הפתיח של הסיפור: מי השחקן, איפה הוא נמצא, ולמה הוא לא יכול לעזוב.",
        'features_he' => "- סביבות בעבודת יד\n- חקירה מונעת סיפור\n- עיצוב סאונד דינמי\n- כמה סופים",
    ]);
    insert_row('posts', [
        'title' => 'Welcome to our new website', 'slug' => 'welcome', 'category' => 'news',
        'excerpt' => 'Our new home on the web is live. Here is what you can expect.',
        'body' => "Our new website is live!\n\nThis is where we'll post **news**, **devlogs** and announcements about our games.\n\n## What's next\n\n- Regular devlogs\n- Behind-the-scenes art\n- Playtest invites for newsletter subscribers",
        'published_at' => date('Y-m-d'),
        'title_he' => 'ברוכים הבאים לאתר החדש', 'excerpt_he' => 'הבית החדש שלנו ברשת באוויר. הנה מה שמחכה לכם.',
        'body_he' => "האתר החדש שלנו באוויר!\n\nכאן נפרסם **חדשות**, **יומני פיתוח** והכרזות על המשחקים שלנו.",
    ]);
    insert_row('posts', [
        'title' => 'Devlog #1: Where it all began', 'slug' => 'devlog-1', 'category' => 'devlog', 'game_id' => $gid,
        'excerpt' => 'The first look at how our debut game came to life.',
        'body' => 'This is a sample devlog post. Replace it with your own story from the admin panel.',
        'published_at' => date('Y-m-d'),
        'title_he' => 'יומן פיתוח #1: איך הכול התחיל', 'excerpt_he' => 'מבט ראשון על הדרך שבה המשחק הראשון שלנו נולד.',
        'body_he' => 'זה פוסט לדוגמה. החליפו אותו בסיפור שלכם מפאנל הניהול.',
    ]);
    insert_row('team', ['name' => 'Team Member', 'role' => 'Founder & Game Director', 'bio' => 'Edit team members from the admin panel.',
        'name_he' => 'חבר צוות', 'role_he' => 'מייסד ובמאי המשחק', 'bio_he' => 'את חברי הצוות עורכים בפאנל הניהול.']);
    insert_row('jobs', [
        'title' => '3D Environment Artist', 'slug' => '3d-environment-artist', 'department' => 'Art', 'location' => 'Remote', 'type' => 'contract',
        'summary' => 'Help us build dark, detailed worlds.',
        'description' => "## About the role\n\nThis is a sample job posting. Edit it in the admin panel.\n\n## Requirements\n\n- Strong portfolio of environment work\n- Experience with Unreal Engine or Unity\n- Love for atmospheric games",
        'title_he' => 'אמן/ית סביבות תלת-ממד', 'department_he' => 'ארט', 'location_he' => 'מרחוק', 'summary_he' => 'עזרו לנו לבנות עולמות אפלים ועשירים בפרטים.',
        'description_he' => "## על התפקיד\n\nזו משרה לדוגמה. אפשר לערוך אותה בפאנל הניהול.\n\n## דרישות\n\n- תיק עבודות חזק של סביבות\n- ניסיון ב-Unreal Engine או Unity\n- אהבה למשחקים אטמוספריים",
    ]);
}
