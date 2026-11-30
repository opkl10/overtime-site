<?php
declare(strict_types=1);

/*
 * Site design system: the overall look and structure of the whole site
 * (colors, fonts, header/footer layout, widths, corners). Edited in
 * Admin → עיצוב האתר. Pages only hold content; this decides how it looks.
 */

function design_schemes(): array
{
    return [
        'dark'  => ['label' => 'כהה', 'tone' => 'dark', 'vars' => ['--bg' => '#0a0a0f', '--bg-2' => '#111119', '--surface' => '#16161f', '--surface-2' => '#1d1d29', '--border' => '#2a2a3a', '--text' => '#ececf3', '--muted' => '#9797ab', '--header-bg' => 'rgba(10,10,15,.85)', '--footer-bg' => '#07070b']],
        'black' => ['label' => 'שחור', 'tone' => 'dark', 'vars' => ['--bg' => '#000000', '--bg-2' => '#0b0b0b', '--surface' => '#121212', '--surface-2' => '#1a1a1a', '--border' => '#262626', '--text' => '#f2f2f2', '--muted' => '#9a9a9a', '--header-bg' => 'rgba(0,0,0,.85)', '--footer-bg' => '#000000']],
        'navy'  => ['label' => 'כחול לילה', 'tone' => 'dark', 'vars' => ['--bg' => '#0b1020', '--bg-2' => '#10172b', '--surface' => '#151d35', '--surface-2' => '#1c2542', '--border' => '#27325a', '--text' => '#e8ecf8', '--muted' => '#96a0c0', '--header-bg' => 'rgba(11,16,32,.85)', '--footer-bg' => '#070b17']],
        'light' => ['label' => 'בהיר', 'tone' => 'light', 'vars' => ['--bg' => '#ffffff', '--bg-2' => '#f4f5f8', '--surface' => '#ffffff', '--surface-2' => '#eef0f5', '--border' => '#e1e4ec', '--text' => '#15161d', '--muted' => '#5f6377', '--header-bg' => 'rgba(255,255,255,.88)', '--footer-bg' => '#f4f5f8']],
        'paper' => ['label' => 'נייר חם', 'tone' => 'light', 'vars' => ['--bg' => '#faf6ef', '--bg-2' => '#f2ebdf', '--surface' => '#fffdf8', '--surface-2' => '#efe7d8', '--border' => '#e2d7c3', '--text' => '#2a241c', '--muted' => '#75695a', '--header-bg' => 'rgba(250,246,239,.9)', '--footer-bg' => '#f2ebdf']],
    ];
}

/** Fonts with Hebrew support (Google Fonts), plus the device's own font. */
function design_fonts(): array
{
    return [
        'system'           => ['label' => 'גופן המכשיר (מהיר)', 'css' => 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif', 'g' => ''],
        'Rubik'            => ['label' => 'Rubik', 'css' => '"Rubik", system-ui, sans-serif', 'g' => 'Rubik:wght@400;500;700;800'],
        'Heebo'            => ['label' => 'Heebo', 'css' => '"Heebo", system-ui, sans-serif', 'g' => 'Heebo:wght@400;500;700;800'],
        'Assistant'        => ['label' => 'Assistant', 'css' => '"Assistant", system-ui, sans-serif', 'g' => 'Assistant:wght@400;600;800'],
        'Noto Sans Hebrew' => ['label' => 'Noto Sans Hebrew', 'css' => '"Noto Sans Hebrew", system-ui, sans-serif', 'g' => 'Noto+Sans+Hebrew:wght@400;600;800'],
        'Varela Round'     => ['label' => 'Varela Round (מעוגל)', 'css' => '"Varela Round", system-ui, sans-serif', 'g' => 'Varela+Round'],
        'Secular One'      => ['label' => 'Secular One (כותרות)', 'css' => '"Secular One", system-ui, sans-serif', 'g' => 'Secular+One'],
        'Suez One'         => ['label' => 'Suez One (כותרות, סריף)', 'css' => '"Suez One", Georgia, serif', 'g' => 'Suez+One'],
        'Karantina'        => ['label' => 'Karantina (כותרות, צר)', 'css' => '"Karantina", system-ui, sans-serif', 'g' => 'Karantina:wght@400;700'],
        'Frank Ruhl Libre' => ['label' => 'Frank Ruhl Libre (סריף)', 'css' => '"Frank Ruhl Libre", Georgia, serif', 'g' => 'Frank+Ruhl+Libre:wght@400;700;900'],
        'Alef'             => ['label' => 'Alef', 'css' => '"Alef", system-ui, sans-serif', 'g' => 'Alef:wght@400;700'],
    ] + custom_font_entries();
}

/**
 * Every design option. 'class' = body class prefix, 'var' = CSS variable per value.
 */
function design_options(): array
{
    $fonts = array_map(fn($f) => $f['label'], design_fonts());
    return [
        'scheme'        => ['group' => 'צבעים', 'label' => 'ערכת צבעים', 'type' => 'choice', 'default' => 'dark',
                            'options' => array_map(fn($s) => $s['label'], design_schemes())],
        'accent'        => ['group' => 'צבעים', 'label' => 'צבע המותג (כפתורים והדגשות)', 'type' => 'color', 'default' => '#e63946'],

        'font_heading'  => ['group' => 'טיפוגרפיה', 'label' => 'גופן כותרות', 'type' => 'font', 'default' => 'system', 'options' => $fonts],
        'font_body'     => ['group' => 'טיפוגרפיה', 'label' => 'גופן טקסט', 'type' => 'font', 'default' => 'system', 'options' => $fonts],
        'font_size'     => ['group' => 'טיפוגרפיה', 'label' => 'גודל טקסט', 'type' => 'range', 'default' => '16', 'min' => 14, 'max' => 21, 'step' => 0.5, 'unit' => 'px',
                            'cssvar' => '--fs', 'legacy' => ['s' => '15', 'm' => '16', 'l' => '17.5']],
        'heading_scale' => ['group' => 'טיפוגרפיה', 'label' => 'גודל כותרות', 'type' => 'range', 'default' => '100', 'min' => 70, 'max' => 150, 'step' => 5, 'unit' => '%',
                            'cssvar' => '--hscale'],
        'heading_case'  => ['group' => 'טיפוגרפיה', 'label' => 'כותרות באנגלית', 'type' => 'choice', 'default' => 'normal',
                            'options' => ['normal' => 'רגיל', 'upper' => 'אותיות גדולות'], 'class' => 'hd-'],

        'logo_height'   => ['group' => 'לוגו', 'label' => 'גודל הלוגו', 'type' => 'range', 'default' => '40', 'min' => 20, 'max' => 160, 'step' => 2, 'unit' => 'px', 'cssvar' => '--logo-h'],
        'logo_name'     => ['group' => 'לוגו', 'label' => 'להציג את שם הסטודיו ליד הלוגו', 'type' => 'bool', 'default' => '0', 'class_on' => 'logo-with-name'],

        'header_height' => ['group' => 'כותרת עליונה ותפריט', 'label' => 'גובה הכותרת העליונה', 'type' => 'range', 'default' => '68', 'min' => 52, 'max' => 180, 'step' => 2, 'unit' => 'px', 'cssvar' => '--header-h'],
        'nav_size'      => ['group' => 'כותרת עליונה ותפריט', 'label' => 'גודל הטקסט בתפריט', 'type' => 'range', 'default' => '15', 'min' => 12, 'max' => 28, 'step' => 0.5, 'unit' => 'px', 'cssvar' => '--nav-fs'],
        'nav_spacing'   => ['group' => 'כותרת עליונה ותפריט', 'label' => 'רווח בין פריטי התפריט', 'type' => 'range', 'default' => '14', 'min' => 2, 'max' => 40, 'step' => 1, 'unit' => 'px', 'cssvar' => '--nav-px'],
        'nav_weight'    => ['group' => 'כותרת עליונה ותפריט', 'label' => 'עובי הטקסט בתפריט', 'type' => 'choice', 'default' => '600',
                            'options' => ['400' => 'דק', '600' => 'רגיל', '800' => 'מודגש'], 'var' => ['--nav-fw' => ['400' => '400', '600' => '600', '800' => '800']]],
        'header_layout' => ['group' => 'כותרת עליונה ותפריט', 'label' => 'מבנה הכותרת', 'type' => 'choice', 'default' => 'start',
                            'options' => ['start' => 'לוגו בצד, תפריט בצד השני', 'split' => 'לוגו בצד, תפריט במרכז', 'center' => 'לוגו במרכז, תפריט מתחת', 'minimal' => 'לוגו + כפתור תפריט'], 'class' => 'hdr-'],
        'header_style'  => ['group' => 'כותרת עליונה ותפריט', 'label' => 'רקע הכותרת', 'type' => 'choice', 'default' => 'blur',
                            'options' => ['blur' => 'שקוף מעט', 'solid' => 'אטום'], 'class' => 'hdrs-'],
        'header_sticky' => ['group' => 'כותרת עליונה ותפריט', 'label' => 'הכותרת נשארת למעלה בגלילה', 'type' => 'bool', 'default' => '1', 'class_off' => 'hdr-static'],

        'width'         => ['group' => 'מבנה ופריסה', 'label' => 'רוחב התוכן', 'type' => 'range', 'default' => '1200', 'min' => 900, 'max' => 1700, 'step' => 20, 'unit' => 'px',
                            'cssvar' => '--container', 'legacy' => ['narrow' => '1080', 'normal' => '1200', 'wide' => '1400']],
        'radius'        => ['group' => 'מבנה ופריסה', 'label' => 'עיגול פינות (כרטיסים ותמונות)', 'type' => 'range', 'default' => '14', 'min' => 0, 'max' => 36, 'step' => 1, 'unit' => 'px',
                            'cssvar' => '--radius', 'legacy' => ['sharp' => '0', 'soft' => '14', 'round' => '24']],
        'buttons'       => ['group' => 'מבנה ופריסה', 'label' => 'צורת כפתורים', 'type' => 'choice', 'default' => 'rounded',
                            'options' => ['square' => 'מרובעים', 'rounded' => 'מעוגלים', 'pill' => 'גלולה'], 'var' => ['--btn-radius' => ['square' => '3px', 'rounded' => '10px', 'pill' => '999px']]],
        'card_style'    => ['group' => 'מבנה ופריסה', 'label' => 'סגנון כרטיסים', 'type' => 'choice', 'default' => 'border',
                            'options' => ['border' => 'עם מסגרת', 'flat' => 'שטוחים', 'shadow' => 'עם צל'], 'class' => 'cards-'],

        'footer_layout' => ['group' => 'כותרת תחתונה', 'label' => 'מבנה הכותרת התחתונה', 'type' => 'choice', 'default' => 'columns',
                            'options' => ['columns' => 'עמודות', 'simple' => 'פשוטה וממורכזת', 'minimal' => 'שורה אחת'], 'class' => 'ftr-'],
    ];
}

/** Current value of a design option. */
function design_value(string $key): string
{
    $o = design_options()[$key] ?? null;
    if (!$o) return '';
    if ($key === 'accent') return accent_color();
    $v = setting('design_' . $key, (string)$o['default']);
    if (in_array($o['type'], ['choice', 'font'], true) && !array_key_exists($v, $o['options'])) return (string)$o['default'];
    if ($o['type'] === 'bool') return $v === '1' ? '1' : '0';
    if ($o['type'] === 'range') {
        if (isset($o['legacy'][$v])) $v = $o['legacy'][$v];            // older saved choices (s/m/l, narrow/normal/wide...)
        if (!is_numeric($v)) return (string)$o['default'];
        return (string)max($o['min'], min($o['max'], (float)$v));
    }
    return $v;
}

function design_current(): array
{
    $d = [];
    foreach (array_keys(design_options()) as $k) $d[$k] = design_value($k);
    return $d;
}

/** Body classes, CSS variables and font link for a set of design values. */
function design_render(?array $d = null): array
{
    $d ??= design_current();
    $classes = [];
    $vars = [];
    foreach (design_options() as $k => $o) {
        $v = $d[$k] ?? $o['default'];
        if (isset($o['class'])) $classes[] = $o['class'] . $v;
        if (isset($o['class_off']) && $v !== '1') $classes[] = $o['class_off'];
        if (isset($o['class_on']) && $v === '1') $classes[] = $o['class_on'];
        foreach ($o['var'] ?? [] as $var => $map) if (isset($map[$v])) $vars[$var] = $map[$v];
        if ($o['type'] === 'range' && is_numeric($v)) $vars[$o['cssvar']] = $o['unit'] === '%' ? ((float)$v / 100) : ((float)$v . $o['unit']);
    }
    $schemes = design_schemes();
    $scheme = $schemes[$d['scheme']] ?? $schemes['dark'];
    $classes[] = 'scheme-' . ($d['scheme'] ?? 'dark');
    $classes[] = 'tone-' . $scheme['tone'];
    $vars = $scheme['vars'] + $vars;
    $vars['--accent'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$d['accent']) ? $d['accent'] : '#e63946';

    $fonts = design_fonts();
    $fb = $fonts[$d['font_body']] ?? $fonts['system'];
    $fh = $fonts[$d['font_heading']] ?? $fonts['system'];
    $vars['--font'] = $fb['css'];
    $vars['--font-heading'] = $fh['css'];
    $faces = implode('', array_unique(array_filter([$fb['face'] ?? '', $fh['face'] ?? ''])));
    $families = array_unique(array_filter([$fb['g'], $fh['g']]));
    $link = $families
        ? '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=' . implode('&family=', $families) . '&display=swap">'
        : '';

    $css = $faces . ':root{';
    foreach ($vars as $k => $v) $css .= $k . ':' . $v . ';';
    $css .= '}';
    return ['classes' => implode(' ', $classes), 'css' => $css, 'font_link' => $link];
}

/** Save posted design values (validated against the option lists). */
function design_save(array $in): void
{
    foreach (design_options() as $k => $o) {
        $v = $in[$k] ?? null;
        if ($k === 'accent') {
            if (is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v)) save_setting('accent_color', $v);
            continue;
        }
        if ($o['type'] === 'bool') { save_setting('design_' . $k, $v ? '1' : '0'); continue; }
        if ($o['type'] === 'range') {
            if (is_numeric($v)) save_setting('design_' . $k, (string)max($o['min'], min($o['max'], (float)$v)));
            continue;
        }
        if (is_string($v) && array_key_exists($v, $o['options'])) save_setting('design_' . $k, $v);
    }
}
