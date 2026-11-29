<?php
$studio = setting_t('studio_name', 'Studio');
$fullTitle = isset($page_title) ? $page_title . ' — ' . $studio : $studio . ' — ' . setting_t('tagline');
$desc = $page_description ?? setting_t('meta_description', setting_t('tagline'));
$ogImage = !empty($page_image) ? absolute_url(asset($page_image)) : (setting('og_image') ? absolute_url(asset(setting('og_image'))) : '');
$nav = $nav ?? '';
$links = ['games' => t('Games'), 'news' => t('News'), 'team' => t('Team'), 'careers' => t('Careers'), 'press' => t('Press'), 'contact' => t('Contact')];
foreach (rows('pages', fn($r) => $r['published'] && $r['in_nav'] && !$r['is_home'], 'sort_order, id') as $np) {
    $links[$np['slug']] = tr($np, 'title');
}
$otherLang = lang() === 'en' ? 'he' : 'en';
$showSwitch = bilingual_enabled();
$flashes = empty($builder_preview) ? take_flashes() : [];
$design = design_render();
?><!doctype html>
<html lang="<?= e(lang()) ?>" dir="<?= e(lang_dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta property="og:site_name" content="<?= e($studio) ?>">
<meta property="og:title" content="<?= e($page_title ?? $studio) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="<?= e($page_type ?? 'website') ?>">
<meta property="og:url" content="<?= e(absolute_url($_SERVER['REQUEST_URI'] ?? '/')) ?>">
<?php if ($ogImage): ?><meta property="og:image" content="<?= e($ogImage) ?>"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<?php if (setting('favicon')): ?><link rel="icon" href="<?= e(asset(setting('favicon'))) ?>"><?php endif; ?>
<?php if ($showSwitch): ?>
<link rel="alternate" hreflang="en" href="<?= e(absolute_url(switch_lang_url('en'))) ?>">
<link rel="alternate" hreflang="he" href="<?= e(absolute_url(switch_lang_url('he'))) ?>">
<?php endif; ?>
<link rel="alternate" type="application/rss+xml" title="<?= e($studio) ?> News" href="<?= e(url('feed.xml')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<?= $design['font_link'] ?>
<style><?= $design['css'] ?></style>
</head>
<body class="<?= e($design['classes']) ?>">
<a class="skip" href="#main"><?= e(t('Skip to content')) ?></a>
<header class="site-header">
    <div class="container nav-inner">
        <a class="brand" href="<?= e(url()) ?>">
            <?php if (setting('logo')): ?>
                <img src="<?= e(asset(setting('logo'))) ?>" alt="<?= e($studio) ?>"><span class="brand-name"><?= e($studio) ?></span>
            <?php else: ?>
                <span class="brand-mark" aria-hidden="true"></span><span><?= e($studio) ?></span>
            <?php endif; ?>
        </a>
        <button class="nav-toggle" aria-expanded="false" aria-controls="site-nav" aria-label="<?= e(t('Menu')) ?>"><span></span><span></span><span></span></button>
        <nav id="site-nav" class="site-nav">
            <?php foreach ($links as $k => $label): ?>
                <a href="<?= e(url($k)) ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if ($showSwitch): ?>
                <a class="lang-switch" href="<?= e(switch_lang_url($otherLang)) ?>" hreflang="<?= e($otherLang) ?>" lang="<?= e($otherLang) ?>"><?= e(LANGS[$otherLang]['name']) ?></a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flashes): ?>
<div class="flashes container">
    <?php foreach ($flashes as [$type, $msg]): ?>
        <div class="flash flash-<?= e($type) ?>" role="status"><?= e($msg) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main"><?= $content ?></main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark" aria-hidden="true"></span><span><?= e($studio) ?></span></a>
            <p class="muted"><?= e(setting_t('tagline')) ?></p>
        </div>
        <div>
            <h4><?= e(t('Studio')) ?></h4>
            <?php foreach ($links as $k => $label): ?><a href="<?= e(url($k)) ?>"><?= e($label) ?></a><?php endforeach; ?>
        </div>
        <div>
            <h4><?= e(t('Follow')) ?></h4>
            <?php foreach (social_links() as $s): ?>
                <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener"><?= e($s['label']) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('feed.xml')) ?>">RSS</a>
        </div>
    </div>
    <div class="container footer-bottom muted">
        <span>© <?= date('Y') ?> <?= e($studio) ?>. <?= e(setting_t('footer_text')) ?></span>
    </div>
</footer>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
