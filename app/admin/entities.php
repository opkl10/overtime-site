<?php
// Definitions of everything the admin panel can manage.
// Field: name, type, label, + optional: required, help, options, group, accept

function F(string $name, string $type, string $label, array $extra = []): array
{
    return ['name' => $name, 'type' => $type, 'label' => $label] + $extra;
}

function admin_game_statuses(): array
{
    return ['announced' => 'הוכרז', 'in_development' => 'בפיתוח', 'early_access' => 'Early Access', 'released' => 'יצא לשוק'];
}

function admin_entities(): array
{
    $gameOptions = ['' => '— ללא —'];
    foreach (rows('games', [], 'title') as $g) $gameOptions[$g['id']] = $g['title'];

    return [
        'pages' => [
            'label' => 'עמודים', 'singular' => 'עמוד', 'order' => 'is_home DESC, sort_order, id',
            'public' => '', 'title_field' => 'title', 'builder' => true,
            'list' => ['title' => 'שם', 'mode' => 'סוג', 'slug' => 'כתובת', 'in_nav' => 'בתפריט', 'published' => 'מפורסם'],
            'fields' => [
                F('title', 'text', 'כותרת העמוד', ['required' => true, 'big' => true]),
                F('body', 'richtext', 'תוכן העמוד', ['text_only' => true, 'tall' => true]),
                F('slug', 'slug', 'כתובת העמוד באתר', ['help' => 'לדוגמה: about → yoursite.com/about. נוצרת אוטומטית אם משאירים ריק', 'group' => 'הגדרות העמוד']),
                F('meta_description', 'textarea', 'תיאור לגוגל', ['rows' => 2, 'group' => 'הגדרות העמוד', 'help' => 'ריק = תחילת התוכן']),
                F('in_nav', 'bool', 'להציג בתפריט העליון', ['default' => 1, 'group' => 'הגדרות העמוד']),
                F('published', 'bool', 'מפורסם באתר', ['default' => 1, 'group' => 'הגדרות העמוד']),
                F('sort_order', 'number', 'מיקום בתפריט', ['group' => 'הגדרות העמוד', 'help' => 'מספר נמוך מוצג קודם']),
                F('title_en', 'text', 'כותרת באנגלית', ['group' => 'English']),
                F('body_en', 'richtext', 'תוכן באנגלית', ['group' => 'English', 'text_only' => true]),
                F('meta_description_en', 'textarea', 'תיאור לגוגל באנגלית', ['rows' => 2, 'group' => 'English']),
            ],
        ],
        'games' => [
            'label' => 'משחקים', 'singular' => 'משחק', 'order' => 'sort_order, id DESC',
            'public' => 'games/', 'title_field' => 'title',
            'list' => ['cover' => 'image', 'title' => 'שם', 'status' => 'סטטוס', 'featured' => 'בעמוד הבית', 'published' => 'מפורסם'],
            'fields' => [
                F('title', 'text', 'שם המשחק', ['required' => true, 'group' => 'פרטים בסיסיים']),
                F('slug', 'slug', 'כתובת בעמוד (slug)', ['help' => 'נוצר אוטומטית מהשם. עדיף באנגלית, לדוגמה: my-game', 'group' => 'פרטים בסיסיים']),
                F('tagline', 'text', 'משפט מפתח', ['help' => 'משפט קצר ומסקרן שמופיע מתחת לשם', 'group' => 'פרטים בסיסיים']),
                F('genre', 'text', "ז'אנר", ['group' => 'פרטים בסיסיים']),
                F('status', 'select', 'סטטוס', ['options' => admin_game_statuses(), 'group' => 'פרטים בסיסיים']),
                F('release_date', 'text', 'תאריך יציאה', ['help' => 'טקסט חופשי: "2026", "Q3 2026", "TBA", "Out now"', 'group' => 'פרטים בסיסיים']),
                F('platforms', 'text', 'פלטפורמות', ['help' => 'לדוגמה: PC, PlayStation 5, Xbox Series X|S', 'group' => 'פרטים בסיסיים']),

                F('description', 'richtext', 'תיאור המשחק', ['group' => 'תוכן']),
                F('features', 'richtext', "פיצ'רים", ['help' => "רשימה (כפתור •≡) עם פריט לכל פיצ'ר", 'group' => 'תוכן']),
                F('trailer_url', 'url', 'קישור לטריילר', ['help' => 'קישור YouTube או Vimeo, והטריילר יוטמע בעמוד', 'group' => 'תוכן']),

                F('cover', 'image', 'תמונת כרטיס', ['help' => 'מוצגת ברשימת המשחקים. יחס 16:9, לפחות 1280×720', 'group' => 'מדיה']),
                F('hero', 'image', 'תמונת רקע ראשית', ['help' => 'תמונה רחבה לראש העמוד, 1920×1080 ומעלה', 'group' => 'מדיה']),
                F('logo', 'image', 'לוגו המשחק', ['help' => 'PNG עם רקע שקוף. אם אין, יוצג שם המשחק', 'group' => 'מדיה']),
                F('gallery', 'gallery', 'צילומי מסך', ['help' => 'אפשר לבחור כמה קבצים יחד', 'group' => 'מדיה']),
                F('presskit_file', 'file', 'קובץ Press Kit (ZIP או PDF)', ['group' => 'מדיה']),

                F('steam_url', 'url', 'Steam', ['group' => 'חנויות']),
                F('epic_url', 'url', 'Epic Games Store', ['group' => 'חנויות']),
                F('itch_url', 'url', 'itch.io', ['group' => 'חנויות']),
                F('playstation_url', 'url', 'PlayStation Store', ['group' => 'חנויות']),
                F('xbox_url', 'url', 'Xbox Store', ['group' => 'חנויות']),
                F('switch_url', 'url', 'Nintendo eShop', ['group' => 'חנויות']),
                F('appstore_url', 'url', 'App Store', ['group' => 'חנויות']),
                F('googleplay_url', 'url', 'Google Play', ['group' => 'חנויות']),

                F('title_en', 'text', 'שם המשחק באנגלית', ['group' => 'English', 'help' => 'כל שדה שנשאר ריק יוצג באנגלית באנגלית']),
                F('tagline_en', 'text', 'משפט מפתח באנגלית', ['group' => 'English']),
                F('genre_en', 'text', "ז'אנר באנגלית", ['group' => 'English']),
                F('release_date_en', 'text', 'תאריך יציאה באנגלית', ['group' => 'English']),
                F('description_en', 'richtext', 'תיאור המשחק באנגלית', ['group' => 'English']),
                F('features_en', 'richtext', "פיצ'רים באנגלית", ['group' => 'English', 'rows' => 6]),

                F('published', 'bool', 'מפורסם באתר', ['group' => 'פרסום', 'default' => 1]),
                F('featured', 'bool', 'המשחק הראשי בעמוד הבית', ['group' => 'פרסום']),
                F('sort_order', 'number', 'סדר תצוגה', ['help' => 'מספר נמוך מוצג ראשון', 'group' => 'פרסום']),
            ],
        ],
        'posts' => [
            'label' => 'בלוג ועדכונים', 'singular' => 'פוסט', 'order' => 'published_at DESC, id DESC',
            'public' => 'news/', 'title_field' => 'title',
            'list' => ['title' => 'כותרת', 'category' => 'קטגוריה', 'published_at' => 'תאריך', 'published' => 'מפורסם'],
            'fields' => [
                F('title', 'text', 'כותרת', ['required' => true]),
                F('slug', 'slug', 'כתובת בעמוד (slug)', ['help' => 'נוצר אוטומטית מהכותרת']),
                F('category', 'select', 'קטגוריה', ['options' => ['news' => 'חדשות', 'devlog' => 'Devlog', 'announcement' => 'הכרזה']]),
                F('game_id', 'select', 'משחק קשור', ['options' => $gameOptions, 'help' => 'הפוסט יופיע גם בעמוד המשחק']),
                F('excerpt', 'textarea', 'תקציר', ['help' => 'משפט או שניים לכרטיס ולשיתוף ברשתות', 'rows' => 2]),
                F('body', 'richtext', 'תוכן הפוסט', ['dir' => 'rtl']),
                F('cover', 'image', 'תמונה ראשית'),
                F('title_en', 'text', 'כותרת באנגלית', ['group' => 'English', 'help' => 'שדה שנשאר ריק יוצג באנגלית באנגלית']),
                F('excerpt_en', 'textarea', 'תקציר באנגלית', ['rows' => 2, 'group' => 'English']),
                F('body_en', 'richtext', 'תוכן הפוסט באנגלית', ['group' => 'English', 'dir' => 'ltr']),
                F('published_at', 'date', 'תאריך פרסום', ['default' => date('Y-m-d')]),
                F('published', 'bool', 'מפורסם באתר', ['default' => 1]),
            ],
        ],
        'team' => [
            'label' => 'צוות', 'singular' => 'חבר צוות', 'order' => 'sort_order, id',
            'public' => null, 'title_field' => 'name',
            'list' => ['photo' => 'image', 'name' => 'שם', 'role' => 'תפקיד', 'published' => 'מוצג'],
            'fields' => [
                F('name', 'text', 'שם', ['required' => true]),
                F('role', 'text', 'תפקיד'),
                F('bio', 'textarea', 'כמה מילים', ['rows' => 3]),
                F('photo', 'image', 'תמונה', ['help' => 'ריבועית, לפחות 400×400']),
                F('link_url', 'url', 'קישור (פורטפוליו, LinkedIn, ArtStation)'),
                F('name_en', 'text', 'שם באנגלית', ['group' => 'English']),
                F('role_en', 'text', 'תפקיד באנגלית', ['group' => 'English']),
                F('bio_en', 'textarea', 'כמה מילים באנגלית', ['rows' => 3, 'group' => 'English']),
                F('sort_order', 'number', 'סדר תצוגה'),
                F('published', 'bool', 'מוצג באתר', ['default' => 1]),
            ],
        ],
        'jobs' => [
            'label' => 'משרות', 'singular' => 'משרה', 'order' => 'sort_order, id DESC',
            'public' => 'careers/', 'title_field' => 'title',
            'list' => ['title' => 'משרה', 'department' => 'מחלקה', 'type' => 'היקף', 'published' => 'פתוחה'],
            'fields' => [
                F('title', 'text', 'שם המשרה', ['required' => true]),
                F('slug', 'slug', 'כתובת בעמוד (slug)'),
                F('department', 'text', 'מחלקה', ['help' => 'Art, Programming, Design, Audio...']),
                F('location', 'text', 'מיקום', ['help' => 'Remote, Tel Aviv, Hybrid...']),
                F('type', 'select', 'היקף', ['options' => ['full_time' => 'משרה מלאה', 'part_time' => 'משרה חלקית', 'contract' => 'פרילנס / חוזה', 'internship' => 'התמחות']]),
                F('summary', 'textarea', 'תקציר', ['rows' => 2]),
                F('description', 'richtext', 'תיאור המשרה', ['rows' => 14]),
                F('apply_url', 'url', 'קישור להגשת מועמדות', ['help' => 'השאירו ריק כדי שמועמדים יפנו דרך טופס יצירת הקשר באתר']),
                F('title_en', 'text', 'שם המשרה באנגלית', ['group' => 'English']),
                F('department_en', 'text', 'מחלקה באנגלית', ['group' => 'English']),
                F('location_en', 'text', 'מיקום באנגלית', ['group' => 'English']),
                F('summary_en', 'textarea', 'תקציר באנגלית', ['rows' => 2, 'group' => 'English']),
                F('description_en', 'richtext', 'תיאור המשרה באנגלית', ['rows' => 14, 'group' => 'English']),
                F('sort_order', 'number', 'סדר תצוגה'),
                F('published', 'bool', 'משרה פתוחה (מוצגת באתר)', ['default' => 1]),
            ],
        ],
    ];
}

function admin_settings_fields(): array
{
    $games = ['' => '— אוטומטי —'];
    return [
        F('studio_name', 'text', 'שם הסטודיו', ['required' => true, 'group' => 'פרטי האתר']),
        F('tagline', 'text', 'סלוגן', ['group' => 'פרטי האתר']),
        F('meta_description', 'textarea', 'תיאור לגוגל', ['rows' => 2, 'group' => 'פרטי האתר']),

        F('about', 'richtext', 'אודות הסטודיו', ['rows' => 6, 'group' => 'אודות']),
        F('founded', 'text', 'שנת הקמה', ['group' => 'אודות']),
        F('location', 'text', 'מיקום', ['group' => 'אודות']),
        F('team_size', 'text', 'גודל הצוות', ['group' => 'אודות']),

        F('contact_email', 'email', 'אימייל ליצירת קשר', ['group' => 'יצירת קשר']),
        F('press_email', 'email', 'אימייל לעיתונאים', ['group' => 'יצירת קשר']),
        F('notify_on_message', 'bool', 'לשלוח לי אימייל על כל הודעה חדשה מהאתר', ['help' => 'נשלח לאימייל ליצירת קשר. תלוי בכך שהאחסון תומך בשליחת מיילים', 'group' => 'יצירת קשר']),

        F('social_discord', 'url', 'Discord', ['group' => 'רשתות חברתיות']),
        F('social_x', 'url', 'X / Twitter', ['group' => 'רשתות חברתיות']),
        F('social_youtube', 'url', 'YouTube', ['group' => 'רשתות חברתיות']),
        F('social_tiktok', 'url', 'TikTok', ['group' => 'רשתות חברתיות']),
        F('social_instagram', 'url', 'Instagram', ['group' => 'רשתות חברתיות']),
        F('social_bluesky', 'url', 'Bluesky', ['group' => 'רשתות חברתיות']),
        F('social_linkedin', 'url', 'LinkedIn', ['group' => 'רשתות חברתיות']),
        F('social_steam', 'url', 'דף המפתח ב-Steam', ['group' => 'רשתות חברתיות']),

        F('newsletter_text', 'text', 'טקסט הרשמה לניוזלטר', ['group' => 'טקסטים']),
        F('press_description', 'richtext', 'טקסט לעמוד Press Kit', ['rows' => 4, 'group' => 'טקסטים']),
        F('presskit_file', 'file', 'קובץ Press Kit כללי של הסטודיו (ZIP/PDF)', ['group' => 'טקסטים']),
        F('footer_text', 'text', 'טקסט בתחתית האתר', ['group' => 'טקסטים']),

        F('default_lang', 'select', 'השפה הראשית של האתר', ['group' => 'שפות', 'options' => ['he' => 'עברית (אנגלית בכתובות /en)', 'en' => 'אנגלית (עברית בכתובות /he)'], 'default' => 'he']),
        F('lang_en', 'bool', 'אתר דו-לשוני: להציג גם את השפה השנייה עם כפתור החלפה', ['group' => 'English', 'default' => 1]),
        F('studio_name_en', 'text', 'שם הסטודיו באנגלית', ['group' => 'English', 'help' => 'כל שדה שנשאר ריק יוצג באנגלית באנגלית']),
        F('tagline_en', 'text', 'סלוגן באנגלית', ['group' => 'English']),
        F('meta_description_en', 'textarea', 'תיאור לגוגל באנגלית', ['rows' => 2, 'group' => 'English']),
        F('about_en', 'richtext', 'אודות הסטודיו באנגלית', ['rows' => 6, 'group' => 'English']),
        F('location_en', 'text', 'מיקום באנגלית', ['group' => 'English']),
        F('newsletter_text_en', 'text', 'טקסט הרשמה לניוזלטר באנגלית', ['group' => 'English']),
        F('press_description_en', 'richtext', 'טקסט Press Kit באנגלית', ['rows' => 4, 'group' => 'English']),
        F('footer_text_en', 'text', 'טקסט בתחתית האתר באנגלית', ['group' => 'English']),
    ];
}


/** Images on the design page (stored in the same settings as before). */
function admin_design_image_fields(): array
{
    return [
        F('logo', 'image', 'לוגו', ['help' => 'PNG שקוף. מוצג בכותרת העליונה. בלי לוגו יוצג שם הסטודיו']),
        F('favicon', 'image', 'אייקון בלשונית הדפדפן', ['help' => 'PNG ריבועי, 512×512']),
        F('og_image', 'image', 'תמונת שיתוף ברשתות', ['help' => '1200×630, מוצגת כשמשתפים קישור לאתר']),
    ];
}
