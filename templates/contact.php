<?= page_header(t('Contact'), t('Business, press, jobs or just saying hi. We read everything.')) ?>
<section class="section">
    <div class="container narrow">
        <?php if (!empty($errors['form'])): ?><div class="flash flash-error"><?= e($errors['form']) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('contact')) ?>" class="form" novalidate>
            <?= csrf_field() ?>
            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div class="form-row">
                <label><?= e(t('Name')) ?>
                    <input name="name" value="<?= e($old['name']) ?>" required maxlength="100" autocomplete="name">
                    <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?>
                </label>
                <label><?= e(t('Email')) ?>
                    <input type="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email" dir="ltr">
                    <?php if (isset($errors['email'])): ?><span class="err"><?= e($errors['email']) ?></span><?php endif; ?>
                </label>
            </div>
            <div class="form-row">
                <label><?= e(t('Topic')) ?>
                    <select name="type">
                        <?php foreach ($types as $k => $label): ?><option value="<?= e($k) ?>"<?= $old['type'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label><?= e(t('Subject')) ?>
                    <input name="subject" value="<?= e($old['subject']) ?>" maxlength="200">
                    <?php if (isset($errors['subject'])): ?><span class="err"><?= e($errors['subject']) ?></span><?php endif; ?>
                </label>
            </div>
            <label><?= e(t('Message')) ?>
                <textarea name="body" rows="8" required><?= e($old['body']) ?></textarea>
                <?php if (isset($errors['body'])): ?><span class="err"><?= e($errors['body']) ?></span><?php endif; ?>
            </label>
            <p class="muted small"><?= e(t('Applying for a job? Include a link to your portfolio / CV in the message.')) ?></p>
            <button class="btn btn-primary" type="submit"><?= e(t('Send message')) ?></button>
        </form>
        <?php if (setting('contact_email')): ?><p class="muted"><?= e(t('Or email us directly:')) ?> <a href="mailto:<?= e(setting('contact_email')) ?>" dir="ltr"><?= e(setting('contact_email')) ?></a></p><?php endif; ?>
    </div>
</section>
