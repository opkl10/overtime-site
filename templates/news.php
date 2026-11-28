<?= page_header(t('News & Devlogs'), t('Updates, behind-the-scenes and announcements.')) ?>
<section class="section">
    <div class="container">
        <nav class="tabs" aria-label="<?= e(t('Filter')) ?>">
            <a href="<?= e(url('news')) ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>><?= e(t('All')) ?></a>
            <?php foreach (post_categories() as $k => $label): ?>
                <a href="<?= e(url('news', ['category' => $k])) ?>"<?= $category === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if (!$posts): ?><p class="muted"><?= e(t('Nothing here yet.')) ?></p><?php endif; ?>
        <div class="grid grid-3"><?php foreach ($posts as $p) echo post_card($p); ?></div>
        <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="<?= e(t('Pages')) ?>">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a href="<?= e(url('news', array_filter(['category' => $category, 'page' => $i > 1 ? $i : null]))) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    </div>
</section>
<?= newsletter_block('news') ?>
