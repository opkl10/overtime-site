<?php $cats = post_categories(); ?>
<article class="article">
    <header class="container narrow article-head">
        <?php if (!$post['published']): ?><span class="badge"><?= e(t('Draft, only visible to admins')) ?></span><?php endif; ?>
        <div class="meta"><span class="tag"><?= e($cats[$post['category']] ?? $post['category']) ?></span>
            <time><?= e(format_date($post['published_at'] ?: $post['created_at'])) ?></time>
            <?php if ($post['game_title']): ?> · <a href="<?= e(url('games/' . $post['game_slug'])) ?>"><?= e($post['game_title']) ?></a><?php endif; ?>
        </div>
        <h1><?= e(tr($post, 'title')) ?></h1>
        <?php if (tr($post, 'excerpt')): ?><p class="lead muted"><?= e(tr($post, 'excerpt')) ?></p><?php endif; ?>
    </header>
    <?php if ($post['cover']): ?><div class="container article-cover"><img src="<?= e(asset($post['cover'])) ?>" alt=""></div><?php endif; ?>
    <div class="container narrow prose"><?= rich(tr($post, 'body')) ?></div>
</article>
<?php if ($more): ?>
<section class="section section-alt">
    <div class="container">
        <h2><?= e(t('More from the studio')) ?></h2>
        <div class="grid grid-3"><?php foreach ($more as $p) echo post_card($p); ?></div>
    </div>
</section>
<?php endif; ?>
<?= newsletter_block('post') ?>
