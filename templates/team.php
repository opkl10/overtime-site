<?= page_header(t('The Team'), t('The people behind the games.')) ?>
<section class="section">
    <div class="container">
        <div class="grid grid-4">
            <?php foreach ($team as $m): $name = tr($m, 'name'); ?>
            <div class="member">
                <?= img_or_placeholder($m['photo'], mb_substr($name, 0, 1), 'member-photo', $name) ?>
                <h3><?= e($name) ?></h3>
                <p class="role"><?= e(tr($m, 'role')) ?></p>
                <?php if (tr($m, 'bio')): ?><p class="muted small"><?= e(tr($m, 'bio')) ?></p><?php endif; ?>
                <?php if ($m['link_url']): ?><a class="small" href="<?= e($m['link_url']) ?>" target="_blank" rel="noopener"><?= arrow('Portfolio') ?></a><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="section section-alt">
    <div class="container cta">
        <h2><?= e(t('Want to join us?')) ?></h2>
        <a class="btn btn-primary" href="<?= e(url('careers')) ?>"><?= e(t('See open positions')) ?></a>
    </div>
</section>
