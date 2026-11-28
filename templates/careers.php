<?= page_header(t('Careers'), t('Help us make the games we dream about.')) ?>
<section class="section">
    <div class="container narrow">
        <?php if (!$jobs): ?>
            <p class="muted"><?= e(t('No open positions right now, but we always like meeting talented people.')) ?>
            <a href="<?= e(url('contact', ['type' => 'jobs'])) ?>"><?= e(t('Send us your portfolio')) ?></a>.</p>
        <?php endif; ?>
        <div class="job-list">
            <?php foreach ($jobs as $j): ?>
            <a class="job" href="<?= e(url('careers/' . $j['slug'])) ?>">
                <div>
                    <h3><?= e(tr($j, 'title')) ?></h3>
                    <?php if (tr($j, 'summary')): ?><p class="muted"><?= e(tr($j, 'summary')) ?></p><?php endif; ?>
                </div>
                <div class="job-tags">
                    <?php foreach (array_filter([tr($j, 'department'), tr($j, 'location'), job_types()[$j['type']] ?? '']) as $tg): ?><span class="tag"><?= e($tg) ?></span><?php endforeach; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
