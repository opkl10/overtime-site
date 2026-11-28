<?php
// A page built with the page builder.
if (!empty($page) && !$page['published'] && empty($builder_preview)): ?>
    <div class="container"><p class="badge" style="margin-top:1rem"><?= e(t('Draft, only visible to admins')) ?></p></div>
<?php endif;
echo render_blocks($blocks, !empty($builder_preview));
