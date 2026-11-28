<?php
// Reusable bits of HTML used across public pages.

function img_or_placeholder(?string $path, string $label, string $class = '', string $alt = ''): string
{
    if ($path) {
        return '<img class="' . e($class) . '" src="' . e(asset($path)) . '" alt="' . e($alt ?: $label) . '" loading="lazy">';
    }
    return '<div class="placeholder ' . e($class) . '" role="img" aria-label="' . e($label) . '"><span>' . e($label) . '</span></div>';
}

function status_badge(string $status): string
{
    $s = game_statuses();
    return '<span class="badge badge-' . e($status) . '">' . e($s[$status] ?? $status) . '</span>';
}

function game_card(array $g): string
{
    $title = tr($g, 'title');
    ob_start(); ?>
    <a class="game-card" href="<?= e(url('games/' . $g['slug'])) ?>">
        <div class="game-card-media"><?= img_or_placeholder($g['cover'] ?: $g['hero'], $title) ?></div>
        <div class="game-card-body">
            <?= status_badge($g['status']) ?>
            <h3><?= e($title) ?></h3>
            <?php if (tr($g, 'genre')): ?><p class="muted"><?= e(tr($g, 'genre')) ?></p><?php endif; ?>
        </div>
    </a>
    <?php return ob_get_clean();
}

function post_card(array $p): string
{
    $cats = post_categories();
    ob_start(); ?>
    <a class="post-card" href="<?= e(url('news/' . $p['slug'])) ?>">
        <div class="post-card-media"><?= img_or_placeholder($p['cover'], $cats[$p['category']] ?? t('News')) ?></div>
        <div class="post-card-body">
            <div class="meta"><span class="tag"><?= e($cats[$p['category']] ?? $p['category']) ?></span> <time><?= e(format_date($p['published_at'] ?: $p['created_at'])) ?></time></div>
            <h3><?= e(tr($p, 'title')) ?></h3>
            <p class="muted"><?= e(tr($p, 'excerpt') ?: excerpt(tr($p, 'body'), 120)) ?></p>
        </div>
    </a>
    <?php return ob_get_clean();
}

function newsletter_block(string $source = 'site'): string
{
    ob_start(); ?>
    <section class="newsletter" id="newsletter">
        <div class="container newsletter-inner">
            <div>
                <h2><?= e(t('Join the newsletter')) ?></h2>
                <p class="muted"><?= e(setting_t('newsletter_text', t('Get news and updates from the studio.'))) ?></p>
            </div>
            <form method="post" action="<?= e(url('subscribe')) ?>" class="newsletter-form">
                <?= csrf_field() ?>
                <input type="hidden" name="source" value="<?= e($source) ?>">
                <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                <input type="email" name="email" placeholder="you@example.com" required aria-label="<?= e(t('Email')) ?>" dir="ltr">
                <button class="btn btn-primary" type="submit"><?= e(t('Subscribe')) ?></button>
            </form>
        </div>
    </section>
    <?php return ob_get_clean();
}

function page_header(string $title, string $sub = ''): string
{
    return '<header class="page-header"><div class="container"><h1>' . e($title) . '</h1>'
        . ($sub ? '<p class="lead muted">' . e($sub) . '</p>' : '') . '</div></header>';
}

function arrow(string $label): string
{
    return e(t($label)) . ' ' . (lang_dir() === 'rtl' ? '←' : '→');
}
