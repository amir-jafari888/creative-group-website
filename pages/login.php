<?php
if ($authUser !== null) { header('Location: ' . $pageUrl('account'), true, 303); exit; }
?>
<section class="auth-page">
  <div class="container">
    <h1><?= $t('ورود به حساب', 'Sign in') ?></h1>
    <?php if (!empty($authFlash['message'])): ?><p role="alert"><?= htmlspecialchars($authFlash['message'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form method="post" action="<?= htmlspecialchars($pageUrl('login'), ENT_QUOTES, 'UTF-8') ?>" class="auth-form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <label><?= $t('ایمیل', 'Email') ?><input name="email" type="email" maxlength="190" autocomplete="username" required></label>
      <label><?= $t('رمز عبور', 'Password') ?><input name="password" type="password" maxlength="4096" autocomplete="current-password" required></label>
      <button type="submit"><?= $t('ورود', 'Sign in') ?></button>
    </form>
    <p><a href="<?= htmlspecialchars($pageUrl('forgot-password'), ENT_QUOTES, 'UTF-8') ?>"><?= $t('رمز عبور را فراموش کرده‌اید؟', 'Forgot your password?') ?></a></p>
    <p><a href="<?= htmlspecialchars($pageUrl('register'), ENT_QUOTES, 'UTF-8') ?>"><?= $t('ایجاد حساب جدید', 'Create an account') ?></a></p>
  </div>
</section>
