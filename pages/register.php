<?php
if ($authUser !== null) { header('Location: ' . $pageUrl('account'), true, 303); exit; }
?>
<section class="auth-page">
  <div class="container">
    <h1><?= $t('ایجاد حساب کاربری', 'Create account') ?></h1>
    <?php if (!empty($authFlash['message'])): ?><p role="alert"><?= htmlspecialchars($authFlash['message'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form method="post" action="<?= htmlspecialchars($pageUrl('register'), ENT_QUOTES, 'UTF-8') ?>" class="auth-form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <label><?= $t('نام و نام خانوادگی', 'Full name') ?><input name="full_name" type="text" maxlength="150" autocomplete="name" required></label>
      <label><?= $t('ایمیل', 'Email') ?><input name="email" type="email" maxlength="190" autocomplete="email" required></label>
      <label><?= $t('رمز عبور (حداقل ۱۲ کاراکتر)', 'Password (at least 12 characters)') ?><input name="password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required></label>
      <label><?= $t('تکرار رمز عبور', 'Confirm password') ?><input name="password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required></label>
      <button type="submit"><?= $t('ثبت‌نام', 'Create account') ?></button>
    </form>
    <p><a href="<?= htmlspecialchars($pageUrl('login'), ENT_QUOTES, 'UTF-8') ?>"><?= $t('قبلاً حساب ساخته‌اید؟ ورود', 'Already have an account? Sign in') ?></a></p>
  </div>
</section>
