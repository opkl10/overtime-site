<?php
// /key/<token>: the page you send someone with their CD key (app/cdkeys.php).
$seats = (int)$k['seats'];
$left = max(0, $seats - $used);
$he = lang_dir() === 'rtl';
?>
<?= page_header('Northgate', $he ? 'מפתח ההפעלה שלך' : 'Your activation key') ?>
<section class="section">
    <div class="container narrow">
        <?php if ($k['label'] !== ''): ?><p class="muted"><?= e($he ? 'בשביל: ' : 'For: ') ?><?= e($k['label']) ?></p><?php endif; ?>
        <div class="card" style="text-align:center;padding:2rem 1rem">
            <div id="cdkey" dir="ltr" style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:clamp(1.15rem,4.2vw,2rem);letter-spacing:.08em;font-weight:700;word-break:break-all"><?= e($k['key']) ?></div>
            <button class="btn btn-primary" style="margin-top:1.25rem" type="button"
                onclick="navigator.clipboard.writeText(document.getElementById('cdkey').textContent.trim()).then(()=>{this.textContent='<?= $he ? 'הועתק ✓' : 'Copied ✓' ?>'})">
                <?= e($he ? 'העתקת המפתח' : 'Copy key') ?></button>
            <p class="muted" style="margin-top:1rem">
                <?= e($he
                    ? "המפתח עובד על $seats מחשבים: שלך, ועוד אחד של חבר שתזמין. נשארו $left."
                    : "This key works on $seats computers: yours, and one friend you invite. $left left.") ?>
            </p>
        </div>
        <?php if ($downloads): ?>
        <div class="card" style="text-align:center;padding:1.5rem 1rem;margin-top:1.25rem">
            <h2 style="margin-top:0"><?= e($he ? 'הורדת המשחק' : 'Download the game') ?></h2>
            <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap">
            <?php foreach ($downloads as $p => $d): ?>
                <a class="btn btn-primary" href="<?= e(url('key/' . $k['token']) . '?download=' . $p) ?>" rel="nofollow">⬇ <?= e(($he ? 'הורדה ל-' : 'Download for ') . $d['label']) ?></a>
            <?php endforeach; ?>
            </div>
            <?php foreach ($downloads as $d): if (trim((string)$d['note']) === '') continue; ?><p class="muted small" style="margin:.75rem 0 0"><?= e($d['label']) ?>: <bdi><?= e($d['note']) ?></bdi></p><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="prose" style="margin-top:2rem">
            <h2><?= e($he ? 'איך מפעילים' : 'How to activate') ?></h2>
            <ol>
                <?php if ($downloads): ?><li><?= e($he ? 'מורידים את המשחק בכפתור למעלה ומתקינים.' : 'Download the game with the button above and install it.') ?></li>
                <?php elseif ($game): ?><li><?= $he ? 'מורידים את המשחק מ' : 'Download the game from ' ?><a href="<?= e(url('games/' . $game['slug'])) ?>"><?= e($he ? 'עמוד המשחק' : 'the game page') ?></a>.</li><?php endif; ?>
                <li><?= e($he ? 'פותחים את Northgate. בפעם הראשונה הוא מבקש מפתח.' : 'Open Northgate. The first time, it asks for a key.') ?></li>
                <li><?= e($he ? 'מדביקים את המפתח ולוחצים "הפעלה". צריך חיבור לאינטרנט רק בפעם הזו.' : 'Paste the key and press "Activate". You only need to be online this once.') ?></li>
                <li><?= e($he ? 'רוצים להזמין חבר? שלחו לו את הקישור לעמוד הזה.' : 'Inviting a friend? Send them the link to this page.') ?></li>
            </ol>
        </div>
    </div>
</section>
