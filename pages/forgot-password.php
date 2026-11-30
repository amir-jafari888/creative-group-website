<?php
if ($authUser !== null) { header('Location: ' . $pageUrl('account'), true, 303); exit; }
?>
<section class="auth-page">
  <div class="container">
    <h1><?= $t('بازیابی رمز عبور', 'Password recovery') ?></h1>
    <?php if (!empty($authFlash['message'])): ?><p role="status"><?= htmlspecialchars($authFlash['message'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <p><?= $t('ایمیل حساب را وارد کنید. اگر حساب فعالی وجود داشته باشد، دستورالعمل ارسال می‌شود.', 'Enter your account email. If an active account exists, instructions will be sent.') ?></p>
    <form method="post" action="<?= htmlspecialchars($pageUrl('forgot-password'), ENT_QUOTES, 'UTF-8') ?>" class="auth-form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <label><?= $t('ایمیل', 'Email') ?><input name="email" type="email" maxlength="190" autocomplete="email" required></label>
      <button type="submit"><?= $t('ارسال دستورالعمل', 'Send instructions') ?></button>
    </form>
    <p><a href="<?= htmlspecialchars($pageUrl('login'), ENT_QUOTES, 'UTF-8') ?>"><?= $t('بازگشت به ورود', 'Back to sign in') ?></a></p>
  </div>
</section>
