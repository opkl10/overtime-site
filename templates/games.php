<?= page_header(t('Games'), t('Worlds we have built, and the ones we are building now.')) ?>
<section class="section">
    <div class="container">
        <?php if (!$games): ?><p class="muted"><?= e(t('No games announced yet. Stay tuned.')) ?></p><?php endif; ?>
        <div class="grid grid-3"><?php foreach ($games as $g) echo game_card($g); ?></div>
    </div>
</section>
<?= newsletter_block('games') ?>
