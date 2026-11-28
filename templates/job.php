<article class="article">
    <header class="container narrow article-head">
        <?php if (!$job['published']): ?><span class="badge"><?= e(t('Draft, only visible to admins')) ?></span><?php endif; ?>
        <a class="small" href="<?= e(url('careers')) ?>"><?= e(t('← All positions')) ?></a>
        <h1><?= e(tr($job, 'title')) ?></h1>
        <div class="job-tags">
            <?php foreach (array_filter([tr($job, 'department'), tr($job, 'location'), job_types()[$job['type']] ?? '']) as $tg): ?><span class="tag"><?= e($tg) ?></span><?php endforeach; ?>
        </div>
    </header>
    <div class="container narrow prose"><?= rich(tr($job, 'description')) ?></div>
    <div class="container narrow btn-row">
        <?php if ($job['apply_url']): ?>
            <a class="btn btn-primary" href="<?= e($job['apply_url']) ?>" target="_blank" rel="noopener"><?= e(t('Apply now')) ?></a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= e(url('contact', ['type' => 'jobs', 'subject' => t('Application: ') . tr($job, 'title')])) ?>"><?= e(t('Apply now')) ?></a>
        <?php endif; ?>
    </div>
</article>
