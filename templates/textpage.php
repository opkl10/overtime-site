<?php
// A written page (title + rich text), edited in Admin → עמודים.
if (!$page['published']): ?>
    <div class="container"><p class="badge" style="margin-top:1rem"><?= e(t('Draft, only visible to admins')) ?></p></div>
<?php endif; ?>
<?= page_header(tr($page, 'title')) ?>
<section class="section">
    <div class="container narrow prose"><?= rich(tr($page, 'body')) ?></div>
</section>
