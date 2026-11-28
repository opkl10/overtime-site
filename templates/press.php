<?= page_header(t('Press Kit'), t('Everything you need to cover our games.')) ?>
<section class="section">
    <div class="container game-layout">
        <div class="prose">
            <h2><?= e(t('About ') . setting_t('studio_name')) ?></h2>
            <?= rich(setting_t('about')) ?>
            <?= rich(setting_t('press_description')) ?>
        </div>
        <aside class="facts">
            <dl>
                <dt><?= e(t('Studio')) ?></dt><dd><?= e(setting_t('studio_name')) ?></dd>
                <?php if (setting('founded')): ?><dt><?= e(t('Founded')) ?></dt><dd><?= e(setting('founded')) ?></dd><?php endif; ?>
                <?php if (setting_t('location')): ?><dt><?= e(t('Based in')) ?></dt><dd><?= e(setting_t('location')) ?></dd><?php endif; ?>
                <?php if (setting('team_size')): ?><dt><?= e(t('Team size')) ?></dt><dd><?= e(setting('team_size')) ?></dd><?php endif; ?>
                <?php $pe = setting('press_email', setting('contact_email')); if ($pe): ?><dt><?= e(t('Press contact')) ?></dt><dd><a href="mailto:<?= e($pe) ?>" dir="ltr"><?= e($pe) ?></a></dd><?php endif; ?>
            </dl>
            <?php if (setting('logo')): ?><a class="btn btn-ghost btn-block" href="<?= e(asset(setting('logo'))) ?>" download><?= e(t('Download studio logo')) ?></a><?php endif; ?>
            <?php if (setting('presskit_file')): ?><a class="btn btn-primary btn-block" href="<?= e(asset(setting('presskit_file'))) ?>" download><?= e(t('Download full press kit')) ?></a><?php endif; ?>
            <a class="btn btn-ghost btn-block" href="<?= e(url('contact', ['type' => 'press'])) ?>"><?= e(t('Request a key / interview')) ?></a>
        </aside>
    </div>
</section>

<?php foreach ($games as $g):
    $assets = array_values(array_filter(array_merge([$g['logo'], $g['hero'], $g['cover']], json_list($g['gallery'])))); ?>
<section class="section section-alt" id="game-<?= (int)$g['id'] ?>">
    <div class="container">
        <div class="section-head"><h2><?= e(tr($g, 'title')) ?></h2><a class="link-arrow" href="<?= e(url('games/' . $g['slug'])) ?>"><?= arrow('Game page') ?></a></div>
        <div class="game-layout">
            <div class="prose">
                <?php if (tr($g, 'tagline')): ?><p class="lead"><?= e(tr($g, 'tagline')) ?></p><?php endif; ?>
                <?= rich(tr($g, 'description')) ?>
                <?php if (trim(tr($g, 'features'))): ?><h3><?= e(t('Features')) ?></h3><?= rich(tr($g, 'features')) ?><?php endif; ?>
            </div>
            <aside class="facts">
                <dl>
                    <dt><?= e(t('Status')) ?></dt><dd><?= status_badge($g['status']) ?></dd>
                    <?php if (tr($g, 'genre')): ?><dt><?= e(t('Genre')) ?></dt><dd><?= e(tr($g, 'genre')) ?></dd><?php endif; ?>
                    <?php if (tr($g, 'release_date')): ?><dt><?= e(t('Release')) ?></dt><dd><?= e(tr($g, 'release_date')) ?></dd><?php endif; ?>
                    <?php if ($g['platforms']): ?><dt><?= e(t('Platforms')) ?></dt><dd dir="ltr"><?= e($g['platforms']) ?></dd><?php endif; ?>
                    <?php if ($g['trailer_url']): ?><dt><?= e(t('Trailer')) ?></dt><dd><a href="<?= e($g['trailer_url']) ?>" target="_blank" rel="noopener"><?= e(t('Watch')) ?></a></dd><?php endif; ?>
                </dl>
                <?php if ($g['presskit_file']): ?><a class="btn btn-primary btn-block" href="<?= e(asset($g['presskit_file'])) ?>" download><?= e(t('Download press kit')) ?></a><?php endif; ?>
            </aside>
        </div>
        <?php if ($assets): ?>
            <h3><?= e(t('Media (click to download)')) ?></h3>
            <div class="gallery">
                <?php foreach ($assets as $a): ?>
                    <a class="gallery-item" href="<?= e(asset($a)) ?>" download><img src="<?= e(asset($a)) ?>" alt="" loading="lazy"></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endforeach; ?>
