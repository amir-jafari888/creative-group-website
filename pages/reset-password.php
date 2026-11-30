<?php
if ($authUser !== null) { header('Location: ' . $pageUrl('account'), true, 303); exit; }
$resetToken = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$hasResetToken = preg_match('/^[a-f0-9]{64}$/D', $resetToken) === 1;
?>
<section class="auth-page">
  <div class="container">
    <h1><?= $t('تنظیم رمز عبور جدید', 'Set a new password') ?></h1>
    <?php if (!empty($authFlash['message'])): ?><p role="alert"><?= htmlspecialchars($authFlash['message'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if (!$hasResetToken): ?>
      <p role="alert"><?= $t('لینک بازیابی معتبر نیست یا منقضی شده است.', 'This reset link is invalid or expired.') ?></p>
      <p><a href="<?= htmlspecialchars($pageUrl('forgot-password'), ENT_QUOTES, 'UTF-8') ?>"><?= $t('درخواست لینک جدید', 'Request a new link') ?></a></p>
    <?php else: ?>
    <form method="post" action="<?= htmlspecialchars($pageUrl('reset-password'), ENT_QUOTES, 'UTF-8') ?>" class="auth-form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <input type="hidden" name="token" value="<?= htmlspecialchars($resetToken, ENT_QUOTES, 'UTF-8') ?>">
      <label><?= $t('رمز جدید (حداقل ۱۲ کاراکتر)', 'New password (at least 12 characters)') ?><input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
      <label><?= $t('تکرار رمز جدید', 'Confirm new password') ?><input name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
      <button type="submit"><?= $t('ذخیره رمز جدید', 'Save new password') ?></button>
    </form>
    <?php endif; ?>
  </div>
</section>
