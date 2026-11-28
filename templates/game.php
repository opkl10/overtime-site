<?php
$hero = $game['hero'] ?: $game['cover'];
$stores = store_links($game);
$embed = youtube_embed($game['trailer_url']);
$gallery = json_list($game['gallery']);
$title = tr($game, 'title');
?>
<section class="hero hero-game"<?php if ($hero): ?> style="--hero:url('<?= e(asset($hero)) ?>')"<?php endif; ?>>
    <div class="hero-bg<?= $hero ? '' : ' hero-bg-empty' ?>"></div>
    <div class="container hero-inner">
        <?php if (!$game['published']): ?><span class="badge"><?= e(t('Draft, only visible to admins')) ?></span><?php endif; ?>
        <?= status_badge($game['status']) ?>
        <?php if ($game['logo']): ?>
            <h1><img class="hero-logo" src="<?= e(asset($game['logo'])) ?>" alt="<?= e($title) ?>"></h1>
        <?php else: ?>
            <h1 class="hero-title"><?= e($title) ?></h1>
        <?php endif; ?>
        <?php if (tr($game, 'tagline')): ?><p class="hero-tagline"><?= e(tr($game, 'tagline')) ?></p><?php endif; ?>
        <?php if ($stores): ?>
        <div class="btn-row">
            <?php foreach ($stores as $i => $s): ?>
                <a class="btn <?= $i === 0 ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e($s['url']) ?>" target="_blank" rel="noopener">
                    <?= e(($s['key'] === 'steam_url' && $game['status'] !== 'released' ? t('Wishlist on ') : '') . $s['label']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container game-layout">
        <div>
            <?php if ($embed): ?>
                <div class="video" id="trailer"><iframe src="<?= e($embed) ?>" title="<?= e($title . ' ' . t('trailer')) ?>" loading="lazy" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe></div>
            <?php endif; ?>
            <div class="prose"><?= rich(tr($game, 'description')) ?></div>
            <?php if (trim(tr($game, 'features'))): ?>
                <h2><?= e(t('Features')) ?></h2>
                <div class="prose features"><?= rich(tr($game, 'features')) ?></div>
            <?php endif; ?>
        </div>
        <aside class="facts">
            <dl>
                <dt><?= e(t('Status')) ?></dt><dd><?= status_badge($game['status']) ?></dd>
                <?php if (tr($game, 'genre')): ?><dt><?= e(t('Genre')) ?></dt><dd><?= e(tr($game, 'genre')) ?></dd><?php endif; ?>
                <?php if (tr($game, 'release_date')): ?><dt><?= e(t('Release')) ?></dt><dd><?= e(tr($game, 'release_date')) ?></dd><?php endif; ?>
                <?php if ($game['platforms']): ?><dt><?= e(t('Platforms')) ?></dt><dd dir="ltr"><?= e($game['platforms']) ?></dd><?php endif; ?>
                <dt><?= e(t('Developer')) ?></dt><dd><?= e(setting_t('studio_name')) ?></dd>
            </dl>
            <a class="btn btn-ghost btn-block" href="<?= e(url('press')) ?>#game-<?= (int)$game['id'] ?>"><?= e(t('Press kit')) ?></a>
        </aside>
    </div>
</section>

<?php if ($gallery): ?>
<section class="section section-alt">
    <div class="container">
        <h2><?= e(t('Screenshots')) ?></h2>
        <div class="gallery">
            <?php foreach ($gallery as $i => $img): ?>
                <a href="<?= e(asset($img)) ?>" class="gallery-item" data-lightbox><img src="<?= e(asset($img)) ?>" alt="<?= e($title . ' ' . t('screenshot') . ' ' . ($i + 1)) ?>" loading="lazy"></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($posts): ?>
<section class="section">
    <div class="container">
        <div class="section-head"><h2><?= e(t('Devlog & News')) ?></h2><a class="link-arrow" href="<?= e(url('news')) ?>"><?= arrow('All news') ?></a></div>
        <div class="grid grid-3"><?php foreach ($posts as $p) echo post_card($p); ?></div>
    </div>
</section>
<?php endif; ?>

<?= newsletter_block('game:' . $game['slug']) ?>
