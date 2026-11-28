<?php
declare(strict_types=1);

/*
 * Two languages. The main language lives at / and the second one under /en (or /he).
 * Main language is Hebrew by default (setting "default_lang").
 * t('English text')      -> interface text in the current language
 * tr($row, 'title')      -> content field. Content is written in Hebrew (title); the English
 *                           version is title_en. Each language falls back to the other.
 * setting_t('about')     -> same for settings (about / about_en)
 */

const LANGS = ['en' => ['name' => 'English', 'dir' => 'ltr'], 'he' => ['name' => 'עברית', 'dir' => 'rtl']];

function lang(?string $set = null): string
{
    static $lang = 'en';
    if ($set !== null && isset(LANGS[$set])) $lang = $set;
    return $lang;
}

function lang_dir(): string
{
    return LANGS[lang()]['dir'];
}

function default_lang(): string
{
    $d = setting('default_lang', 'he');
    return isset(LANGS[$d]) ? $d : 'he';
}

function second_lang(): string
{
    return default_lang() === 'he' ? 'en' : 'he';
}

/** Is the second language shown (with the language switch)? */
function bilingual_enabled(): bool
{
    return setting('lang_he', '1') === '1';
}

function hebrew_enabled(): bool
{
    return default_lang() === 'he' || bilingual_enabled();
}

function t(string $text): string
{
    if (lang() === 'en') return $text;
    return i18n_he()[$text] ?? $text;
}

function tr(?array $row, string $field): string
{
    if (!$row) return '';
    $he = (string)($row[$field] ?? '');
    $en = (string)($row[$field . '_en'] ?? '');
    if (lang() === 'en') return trim($en) !== '' ? $en : $he;
    return trim($he) !== '' ? $he : $en;
}

function setting_t(string $key, string $default = ''): string
{
    $he = setting($key);
    $en = setting($key . '_en');
    $v = lang() === 'en' ? (trim($en) !== '' ? $en : $he) : (trim($he) !== '' ? $he : $en);
    return $v !== '' ? $v : $default;
}

/** Same route in another language (for the language switcher and hreflang). */
function current_route(?string $set = null, ?array $query = null): array
{
    static $r = ['', []];
    if ($set !== null) $r = [$set, $query ?? []];
    return $r;
}

function switch_lang_url(string $to): string
{
    [$route, $query] = current_route();
    return url_for_lang($to, $route, $query);
}

/** Hebrew interface text. Keys are the English strings used in templates. */
function i18n_he(): array
{
    static $d = null;
    return $d ??= [
        // Navigation
        'Games' => 'משחקים', 'News' => 'חדשות', 'Team' => 'צוות', 'Careers' => 'קריירה', 'Press' => 'עיתונות', 'Contact' => 'צור קשר',
        'Home' => 'דף הבית', 'Studio' => 'הסטודיו', 'Follow' => 'עקבו אחרינו', 'RSS' => 'RSS', 'Menu' => 'תפריט',
        'Skip to content' => 'דלג לתוכן',
        // Common
        'Learn more' => 'למידע נוסף', 'All games' => 'לכל המשחקים', 'All news' => 'לכל החדשות', '→' => '←', '←' => '→',
        '▶ Watch trailer' => '▶ צפו בטריילר', 'Wishlist on Steam' => 'הוסיפו לרשימת המשאלות ב-Steam', 'Buy on Steam' => 'קנו ב-Steam',
        'Wishlist on ' => 'רשימת משאלות ב-', 'Portfolio →' => 'תיק עבודות ←', 'Image' => 'תמונה', 'Video' => 'וידאו',
        'Draft, only visible to admins' => 'טיוטה, מוצגת רק למנהלים',
        // Statuses & categories
        'Announced' => 'הוכרז', 'In Development' => 'בפיתוח', 'Early Access' => 'גישה מוקדמת', 'Out Now' => 'זמין עכשיו',
        'Devlog' => 'יומן פיתוח', 'Announcement' => 'הכרזה',
        'Full-time' => 'משרה מלאה', 'Part-time' => 'משרה חלקית', 'Contract' => 'פרילנס', 'Internship' => 'התמחות',
        // Pages
        'Games ' => 'משחקים', 'Worlds we have built, and the ones we are building now.' => 'העולמות שבנינו, ואלה שאנחנו בונים עכשיו.',
        'No games announced yet. Stay tuned.' => 'עדיין לא הוכרזו משחקים. הישארו מעודכנים.',
        'Features' => 'מאפיינים', 'Screenshots' => 'צילומי מסך', 'Devlog & News' => 'יומן פיתוח וחדשות',
        'Status' => 'סטטוס', 'Genre' => "ז'אנר", 'Release' => 'יציאה', 'Platforms' => 'פלטפורמות', 'Developer' => 'מפתח',
        'Press kit' => 'ערכת עיתונות', 'trailer' => 'טריילר', 'screenshot' => 'צילום מסך',
        'News & Devlogs' => 'חדשות ויומני פיתוח', 'Updates, behind-the-scenes and announcements.' => 'עדכונים, מאחורי הקלעים והכרזות.',
        'All' => 'הכול', 'Nothing here yet.' => 'אין כאן עדיין כלום.', 'Pages' => 'עמודים', 'Filter' => 'סינון',
        'More from the studio' => 'עוד מהסטודיו',
        'The Team' => 'הצוות', 'The people behind the games.' => 'האנשים שמאחורי המשחקים.', 'Want to join us?' => 'רוצים להצטרף אלינו?',
        'See open positions' => 'למשרות הפתוחות',
        'Help us make the games we dream about.' => 'עזרו לנו ליצור את המשחקים שאנחנו חולמים עליהם.',
        'No open positions right now, but we always like meeting talented people.' => 'אין כרגע משרות פתוחות, אבל אנחנו תמיד שמחים להכיר אנשים מוכשרים.',
        'Send us your portfolio' => 'שלחו לנו את תיק העבודות שלכם', '← All positions' => '→ כל המשרות', 'Apply now' => 'להגשת מועמדות',
        'Application: ' => 'מועמדות: ', 'Open Positions' => 'משרות פתוחות',
        'Press Kit' => 'ערכת עיתונות', 'Everything you need to cover our games.' => 'כל מה שצריך כדי לסקר את המשחקים שלנו.',
        'About ' => 'אודות ', 'Founded' => 'שנת הקמה', 'Based in' => 'מיקום', 'Team size' => 'גודל הצוות', 'Press contact' => 'איש קשר לעיתונות',
        'Download studio logo' => 'הורדת לוגו הסטודיו', 'Download full press kit' => 'הורדת ערכת העיתונות המלאה',
        'Request a key / interview' => 'בקשת מפתח / ראיון', 'Game page →' => 'לעמוד המשחק ←', 'Trailer' => 'טריילר', 'Watch' => 'צפייה',
        'Download press kit' => 'הורדת ערכת עיתונות', 'Media (click to download)' => 'מדיה (לחצו להורדה)',
        // Contact
        'Business, press, jobs or just saying hi. We read everything.' => 'עסקים, עיתונות, עבודה או סתם להגיד שלום. אנחנו קוראים הכול.',
        'Name' => 'שם', 'Email' => 'אימייל', 'Topic' => 'נושא', 'Subject' => 'כותרת', 'Message' => 'הודעה', 'Send message' => 'שליחה',
        'Applying for a job? Include a link to your portfolio / CV in the message.' => 'מגישים מועמדות? צרפו להודעה קישור לתיק העבודות או לקורות החיים.',
        'Or email us directly:' => 'או כתבו לנו ישירות:',
        'General' => 'כללי', 'Business / Publishing' => 'עסקים / הוצאה לאור', 'Press & Media' => 'עיתונות ומדיה', 'Job application' => 'הגשת מועמדות',
        'Player support' => 'תמיכה בשחקנים',
        'Please enter your name.' => 'נא למלא שם.', 'Please enter a valid email.' => 'נא למלא אימייל תקין.', 'Subject is too long.' => 'הכותרת ארוכה מדי.',
        'Please write a message (5–10,000 characters).' => 'נא לכתוב הודעה (5 עד 10,000 תווים).',
        'Too many messages from your connection. Please try again later.' => 'נשלחו יותר מדי הודעות מהחיבור שלך. נסו שוב מאוחר יותר.',
        'Thanks! Your message has been sent. We will get back to you soon.' => 'תודה! ההודעה נשלחה. נחזור אליכם בהקדם.',
        'Thanks! Your message has been sent.' => 'תודה! ההודעה נשלחה.',
        // Newsletter
        'Join the newsletter' => 'הצטרפו לניוזלטר', 'Subscribe' => 'הרשמה', 'you@example.com' => 'you@example.com',
        'Get news and updates from the studio.' => 'עדכונים וחדשות מהסטודיו.',
        'Please enter a valid email address.' => 'נא למלא כתובת אימייל תקינה.', "You're on the list! Thanks for subscribing." => 'נרשמתם! תודה שהצטרפתם.',
        // 404
        'Page not found' => 'העמוד לא נמצא', 'Lost in the dark' => 'אבודים בחושך',
        "The page you are looking for doesn't exist (or it's hiding)." => 'העמוד שחיפשתם לא קיים (או שהוא מתחבא).', 'Back to safety' => 'חזרה למקום בטוח',
        'Invalid or expired form. Please go back, refresh the page and try again.' => 'הטופס פג תוקף. חזרו אחורה, רעננו את העמוד ונסו שוב.',
        // Default block texts
        'Portfolio' => 'תיק עבודות', 'Game page' => 'לעמוד המשחק',
        'Our Games' => 'המשחקים שלנו', 'Latest News' => 'חדשות אחרונות', 'Follow us' => 'עקבו אחרינו',
    ];
}
