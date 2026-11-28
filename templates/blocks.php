<?php
// Renders page-builder blocks to HTML. Every value is escaped here.

function render_blocks(array $blocks, bool $preview = false, bool $top = true): string
{
    $GLOBALS['__blk_preview'] = $preview;
    $html = '';
    $types = block_types();
    foreach ($blocks as $i => $b) {
        $type = $b['type'] ?? '';
        if (!isset($types[$type])) continue;
        $d = array_merge(block_defaults($type), is_array($b['data'] ?? null) ? $b['data'] : []);
        $d['__id'] = (string)($b['id'] ?? '');
        $fn = 'blk_' . $type;
        $inner = function_exists($fn) ? $fn($d) : '';
        if ($inner === '' && !$preview) continue;
        if ($inner === '') {
            $inner = '<div class="blk-empty">' . e($types[$type]['label']) . ': אין עדיין תוכן להצגה</div>';
        }
        $html .= blk_wrap($type, $d, $inner, $preview ? $d['__id'] : null, $types[$type]['label'], $top);
    }
    if (!$top) return $html;
    if ($preview && !$blocks) {
        $html = '<div class="blk-page-empty" data-empty="1"><div><strong>העמוד ריק</strong><br>גררו רכיבים מהחלונית לכאן</div></div>';
    }
    return $html;
}

function blk_wrap(string $type, array $d, string $inner, ?string $bid, string $label, bool $top = true): string
{
    $cls = ['blk', 'blk-' . $type, 'pt-' . $d['pad_top'], 'pb-' . $d['pad_bottom'], 'w-' . $d['width'], 'bg-' . $d['bg'], 'tc-' . $d['text_color']];
    if ($d['hide_mobile']) $cls[] = 'hide-m';
    if ($d['hide_desktop']) $cls[] = 'hide-d';
    $style = [];
    if ($d['bg'] === 'custom') $style[] = 'background-color:' . $d['bg_color'];
    if ($d['bg_image'] !== '') {
        $cls[] = 'has-bg-img';
        $style[] = "--blk-bg:url('" . asset($d['bg_image']) . "')";
        $style[] = '--blk-ov:' . ((int)$d['overlay'] / 100);
    }
    $attrs = ' class="' . e(implode(' ', $cls)) . '"';
    if ($style) $attrs .= ' style="' . e(implode(';', $style)) . '"';
    $anchor = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$d['anchor']);
    if ($anchor !== '') $attrs .= ' id="' . e($anchor) . '"';
    if ($bid !== null) $attrs .= ' data-bid="' . e($bid) . '" data-bl="' . e($label) . '"' . ($top ? ' data-top="1"' : '');
    $isBleed = in_array($type, ['hero', 'game_hero'], true);
    return '<section' . $attrs . '>' . ($isBleed ? $inner : '<div class="blk-in">' . $inner . '</div>') . '</section>' . "\n";
}

function blk_btns(array $btns, string $size = 'm'): string
{
    $h = '';
    foreach ($btns as [$text, $url, $style, $newtab]) {
        if ($text === '') continue;
        $h .= '<a class="btn btn-' . e($style) . ($size === 'l' ? ' btn-l' : '') . '" href="' . e($url ?: '#') . '"'
            . ($newtab || preg_match('#^https?://#', $url) ? ' target="_blank" rel="noopener"' : '') . '>' . e($text) . '</a>';
    }
    return $h ? '<div class="btn-row">' . $h . '</div>' : '';
}

/* ---------- Basic blocks ---------- */

function blk_columns(array $d): string
{
    $preview = !empty($GLOBALS['__blk_preview']);
    $cols = is_array($d['cols'] ?? null) ? $d['cols'] : [];
    $n = max(2, min(4, (int)$d['count']));
    $cls = 'blk-cols n-' . $n . ' r-' . e($d['ratio']) . ' g-' . e($d['gap']) . ' va-' . e($d['valign']) . ($d['stack'] ? ' stack' : '');
    $h = '<div class="' . $cls . '">';
    $any = false;
    for ($c = 0; $c < $n; $c++) {
        $kids = is_array($cols[$c] ?? null) ? $cols[$c] : [];
        $inner = render_blocks($kids, $preview, false);
        $GLOBALS['__blk_preview'] = $preview;
        if ($inner !== '') $any = true;
        $h .= '<div class="blk-col"' . ($preview ? ' data-col="' . e($d['__id']) . ':' . $c . '"' : '') . '>' . $inner
            . ($preview && !$kids ? '<div class="blk-col-empty">גררו רכיבים לעמודה ' . ($c + 1) . '</div>' : '') . '</div>';
    }
    $h .= '</div>';
    return ($any || $preview) ? $h : '';
}

function blk_heading(array $d): string
{
    if ($d['text'] === '' && $d['eyebrow'] === '') return '';
    $tag = in_array($d['size'], ['l', 'xl'], true) ? 'h2' : 'h3';
    return '<div class="blk-heading size-' . e($d['size']) . ' ta-' . e($d['align']) . '">'
        . ($d['eyebrow'] !== '' ? '<p class="eyebrow">' . e($d['eyebrow']) . '</p>' : '')
        . '<' . $tag . '>' . e($d['text']) . '</' . $tag . '>'
        . ($d['sub'] !== '' ? '<p class="lead muted">' . nl2br(e($d['sub'])) . '</p>' : '')
        . '</div>';
}

function blk_text(array $d): string
{
    $md = rich($d['body']);
    return $md === '' ? '' : '<div class="prose ta-' . e($d['align']) . '">' . $md . '</div>';
}

function blk_image(array $d): string
{
    if ($d['image'] === '') return '';
    $img = '<img src="' . e(asset($d['image'])) . '" alt="' . e($d['alt']) . '" loading="lazy"' . ($d['rounded'] ? ' class="rounded"' : '') . '>';
    if ($d['link'] !== '') $img = '<a href="' . e($d['link']) . '">' . $img . '</a>';
    return '<figure class="blk-figure size-' . e($d['size']) . '">' . $img . ($d['caption'] !== '' ? '<figcaption>' . e($d['caption']) . '</figcaption>' : '') . '</figure>';
}

function blk_button(array $d): string
{
    $html = blk_btns([[$d['text'], $d['url'], $d['style'], $d['newtab']], [$d['text2'], $d['url2'], 'ghost', $d['newtab']]], $d['size']);
    return $html ? '<div class="ta-' . e($d['align']) . '">' . $html . '</div>' : '';
}

function blk_image_text(array $d): string
{
    $img = $d['image'] !== '' ? '<img class="rounded" src="' . e(asset($d['image'])) . '" alt="" loading="lazy">' : '<div class="placeholder rounded ratio"><span>' . e(t('Image')) . '</span></div>';
    return '<div class="blk-split side-' . e($d['side']) . '"><div class="blk-split-media">' . $img . '</div><div>'
        . ($d['title'] !== '' ? '<h2>' . e($d['title']) . '</h2>' : '')
        . '<div class="prose">' . rich($d['body']) . '</div>'
        . blk_btns([[$d['btn_text'], $d['btn_url'], 'primary', false]])
        . '</div></div>';
}

function blk_hero(array $d): string
{
    $h = '<div class="hero hero-' . e($d['height']) . ' ta-' . e($d['align']) . '"' . ($d['image'] !== '' ? ' style="--hero:url(\'' . e(asset($d['image'])) . '\')"' : '') . '>';
    $h .= '<div class="hero-bg' . ($d['image'] !== '' ? '' : ' hero-bg-empty') . '"></div><div class="hero-inner">';
    if ($d['eyebrow'] !== '') $h .= '<p class="eyebrow">' . e($d['eyebrow']) . '</p>';
    if ($d['title'] !== '') $h .= '<h1 class="hero-title">' . e($d['title']) . '</h1>';
    if ($d['text'] !== '') $h .= '<p class="hero-tagline">' . nl2br(e($d['text'])) . '</p>';
    $h .= blk_btns([[$d['btn1_text'], $d['btn1_url'], 'primary', false], [$d['btn2_text'], $d['btn2_url'], 'ghost', false]]);
    return $h . '</div></div>';
}

function blk_features(array $d): string
{
    $items = array_filter(array_map('trim', explode("\n", $d['items'])));
    if (!$items) return '';
    $h = $d['title'] !== '' ? '<h2 class="blk-title">' . e($d['title']) . '</h2>' : '';
    $h .= '<div class="grid cols-' . e($d['columns']) . '">';
    foreach ($items as $line) {
        [$t, $txt] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
        $h .= '<div class="feature-card"><h3>' . e($t) . '</h3>' . ($txt !== '' ? '<p class="muted">' . e($txt) . '</p>' : '') . '</div>';
    }
    return $h . '</div>';
}

function blk_video(array $d): string
{
    $embed = youtube_embed($d['url']);
    if (!$embed) return '';
    return ($d['title'] !== '' ? '<h2 class="blk-title">' . e($d['title']) . '</h2>' : '')
        . '<div class="video"><iframe src="' . e($embed) . '" title="' . e($d['title'] ?: t('Video')) . '" loading="lazy" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe></div>';
}

function blk_gallery(array $d): string
{
    if (!$d['images']) return '';
    $h = $d['title'] !== '' ? '<h2 class="blk-title">' . e($d['title']) . '</h2>' : '';
    $h .= '<div class="gallery cols-' . e($d['columns']) . '">';
    foreach ($d['images'] as $i => $img) {
        $h .= '<a class="gallery-item" href="' . e(asset($img)) . '" data-lightbox><img src="' . e(asset($img)) . '" alt="' . e(t('Image')) . ' ' . ($i + 1) . '" loading="lazy"></a>';
    }
    return $h . '</div>';
}

function blk_cta(array $d): string
{
    if ($d['title'] === '' && $d['btn_text'] === '') return '';
    return '<div class="cta">' . ($d['title'] !== '' ? '<h2>' . e($d['title']) . '</h2>' : '')
        . ($d['text'] !== '' ? '<p class="lead muted">' . nl2br(e($d['text'])) . '</p>' : '')
        . blk_btns([[$d['btn_text'], $d['btn_url'], 'primary', false]], 'l') . '</div>';
}

function blk_spacer(array $d): string
{
    return '<div class="spacer sp-' . e($d['size']) . '">' . ($d['line'] ? '<hr>' : '') . '</div>';
}

/* ---------- Studio blocks ---------- */

function blk_pick_game(string $id): ?array
{
    if ($id !== '') {
        $g = row_by_id('games', $id);
        if ($g && ($g['published'] || is_admin())) return $g;
    }
    return row('games', ['published' => 1, 'featured' => 1], 'sort_order, id DESC')
        ?? row('games', ['published' => 1], 'sort_order, id DESC');
}

function blk_game_hero(array $d): string
{
    $g = blk_pick_game($d['game']);
    if (!$g) return '';
    $hero = $g['hero'] ?: $g['cover'];
    $h = '<div class="hero hero-' . e($d['height']) . '"' . ($hero ? ' style="--hero:url(\'' . e(asset($hero)) . '\')"' : '') . '>';
    $h .= '<div class="hero-bg' . ($hero ? '' : ' hero-bg-empty') . '"></div><div class="hero-inner">' . status_badge($g['status']);
    $h .= $g['logo'] ? '<img class="hero-logo" src="' . e(asset($g['logo'])) . '" alt="' . e(tr($g, 'title')) . '">' : '<h1 class="hero-title">' . e(tr($g, 'title')) . '</h1>';
    if (tr($g, 'tagline')) $h .= '<p class="hero-tagline">' . e(tr($g, 'tagline')) . '</p>';
    $meta = array_filter([tr($g, 'genre'), $g['platforms'], tr($g, 'release_date')]);
    if ($meta) $h .= '<p class="hero-meta muted">' . e(implode(' · ', $meta)) . '</p>';
    if ($d['buttons']) {
        $btns = '';
        if ($g['steam_url']) $btns .= '<a class="btn btn-primary" href="' . e($g['steam_url']) . '" target="_blank" rel="noopener">' . e($g['status'] === 'released' ? t('Buy on Steam') : t('Wishlist on Steam')) . '</a>';
        if (youtube_embed($g['trailer_url'])) $btns .= '<a class="btn btn-ghost" href="' . e(url('games/' . $g['slug'])) . '#trailer">' . e(t('▶ Watch trailer')) . '</a>';
        $btns .= '<a class="btn btn-ghost" href="' . e(url('games/' . $g['slug'])) . '">' . e(t('Learn more')) . '</a>';
        $h .= '<div class="btn-row">' . $btns . '</div>';
    }
    return $h . '</div></div>';
}

function blk_section_head(string $title, string $link = '', string $label = ''): string
{
    if ($title === '' && $link === '') return '';
    return '<div class="section-head">' . ($title !== '' ? '<h2>' . e($title) . '</h2>' : '<span></span>')
        . ($link !== '' ? '<a class="link-arrow" href="' . e($link) . '">' . arrow($label) . '</a>' : '') . '</div>';
}

function blk_games(array $d): string
{
    $where = $d['status'] !== '' ? ['published' => 1, 'status' => $d['status']] : ['published' => 1];
    $games = rows('games', $where, 'sort_order, id DESC', (int)$d['limit']);
    if (!$games) return '';
    $h = blk_section_head(t($d['title']), $d['link'] ? url('games') : '', 'All games');
    $h .= '<div class="grid cols-' . e($d['columns']) . '">';
    foreach ($games as $g) $h .= game_card($g);
    return $h . '</div>';
}

function blk_posts(array $d): string
{
    $where = $d['category'] !== '' ? ['published' => 1, 'category' => $d['category']] : ['published' => 1];
    $posts = rows('posts', $where, 'published_at DESC, id DESC', (int)$d['limit']);
    if (!$posts) return '';
    $h = blk_section_head(t($d['title']), $d['link'] ? url('news', $d['category'] !== '' ? ['category' => $d['category']] : []) : '', 'All news');
    $h .= '<div class="grid cols-' . e($d['columns']) . '">';
    foreach ($posts as $p) $h .= post_card($p);
    return $h . '</div>';
}

function blk_game_media(array $d): string
{
    $g = blk_pick_game($d['game']);
    if (!$g) return '';
    $h = '';
    if ($d['trailer'] && ($embed = youtube_embed($g['trailer_url']))) {
        $h .= '<div class="video" id="trailer"><iframe src="' . e($embed) . '" title="' . e(tr($g, 'title') . ' ' . t('trailer')) . '" loading="lazy" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe></div>';
    }
    $gallery = json_list($g['gallery']);
    if ($d['gallery'] && $gallery) {
        $h .= '<div class="gallery cols-3">';
        foreach ($gallery as $i => $img) $h .= '<a class="gallery-item" href="' . e(asset($img)) . '" data-lightbox><img src="' . e(asset($img)) . '" alt="' . e(tr($g, 'title') . ' ' . t('screenshot') . ' ' . ($i + 1)) . '" loading="lazy"></a>';
        $h .= '</div>';
    }
    return $h;
}

function blk_team(array $d): string
{
    $team = rows('team', ['published' => 1], 'sort_order, id');
    if (!$team) return '';
    $h = blk_section_head(t($d['title'])) . '<div class="grid cols-' . e($d['columns']) . '">';
    foreach ($team as $m) {
        $name = tr($m, 'name');
        $h .= '<div class="member">' . img_or_placeholder($m['photo'], mb_substr($name, 0, 1), 'member-photo', $name)
            . '<h3>' . e($name) . '</h3><p class="role">' . e(tr($m, 'role')) . '</p>'
            . (tr($m, 'bio') ? '<p class="muted small">' . e(tr($m, 'bio')) . '</p>' : '')
            . ($m['link_url'] ? '<a class="small" href="' . e($m['link_url']) . '" target="_blank" rel="noopener">' . arrow('Portfolio') . '</a>' : '') . '</div>';
    }
    return $h . '</div>';
}

function blk_jobs(array $d): string
{
    $jobs = rows('jobs', ['published' => 1], 'sort_order, id DESC');
    $h = blk_section_head(t($d['title']));
    if (!$jobs) return $h . '<p class="muted">' . e(t('No open positions right now, but we always like meeting talented people.')) . ' <a href="' . e(url('contact', ['type' => 'jobs'])) . '">' . e(t('Send us your portfolio')) . '</a>.</p>';
    $h .= '<div class="job-list">';
    foreach ($jobs as $j) {
        $h .= '<a class="job" href="' . e(url('careers/' . $j['slug'])) . '"><div><h3>' . e(tr($j, 'title')) . '</h3>'
            . (tr($j, 'summary') ? '<p class="muted">' . e(tr($j, 'summary')) . '</p>' : '') . '</div><div class="job-tags">';
        foreach (array_filter([tr($j, 'department'), tr($j, 'location'), job_types()[$j['type']] ?? '']) as $tg) $h .= '<span class="tag">' . e($tg) . '</span>';
        $h .= '</div></a>';
    }
    return $h . '</div>';
}

function blk_about(array $d): string
{
    $about = rich(setting_t('about'));
    if ($about === '') return '';
    return '<h2 class="blk-title">' . e($d['title'] !== '' ? $d['title'] : setting_t('studio_name')) . '</h2><div class="prose">' . $about . '</div>';
}

function blk_newsletter(array $d): string
{
    $text = $d['text'] !== '' ? $d['text'] : setting_t('newsletter_text', t('Get news and updates from the studio.'));
    return '<div class="newsletter-inner" id="newsletter"><div>'
        . ($d['title'] !== '' ? '<h2>' . e(t($d['title'])) . '</h2>' : '')
        . '<p class="muted">' . e($text) . '</p></div>'
        . '<form method="post" action="' . e(url('subscribe')) . '" class="newsletter-form">' . csrf_field()
        . '<input type="hidden" name="source" value="page">'
        . '<input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">'
        . '<input type="email" name="email" placeholder="you@example.com" required aria-label="' . e(t('Email')) . '" dir="ltr">'
        . '<button class="btn btn-primary" type="submit">' . e(t('Subscribe')) . '</button></form></div>';
}

function blk_contact(array $d): string
{
    $types = contact_types();
    $h = $d['title'] !== '' ? '<h2 class="blk-title">' . e($d['title']) . '</h2>' : '';
    $h .= '<form method="post" action="' . e(url('contact')) . '" class="form">' . csrf_field()
        . '<input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">'
        . '<div class="form-row"><label>' . e(t('Name')) . '<input name="name" required maxlength="100" autocomplete="name"></label>'
        . '<label>' . e(t('Email')) . '<input type="email" name="email" required autocomplete="email" dir="ltr"></label></div>'
        . '<div class="form-row"><label>' . e(t('Topic')) . '<select name="type">';
    foreach ($types as $k => $label) $h .= '<option value="' . e($k) . '">' . e($label) . '</option>';
    $h .= '</select></label><label>' . e(t('Subject')) . '<input name="subject" maxlength="200"></label></div>'
        . '<label>' . e(t('Message')) . '<textarea name="body" rows="7" required></textarea></label>'
        . '<div><button class="btn btn-primary" type="submit">' . e(t('Send message')) . '</button></div></form>';
    return $h;
}

function blk_socials(array $d): string
{
    $links = social_links();
    if (!$links) return '';
    $h = $d['title'] !== '' ? '<h2 class="blk-title">' . e(t($d['title'])) . '</h2>' : '';
    $h .= '<div class="socials">';
    foreach ($links as $s) $h .= '<a class="social" href="' . e($s['url']) . '" target="_blank" rel="noopener">' . e($s['label']) . '</a>';
    return $h . '</div>';
}
