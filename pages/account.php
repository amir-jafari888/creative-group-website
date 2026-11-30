<?php
if ($authUser === null) { $_SESSION['auth_flash'] = ['type' => 'error', 'message' => 'برای مشاهده این صفحه ابتدا وارد شوید.']; header('Location: ' . $pageUrl('login'), true, 303); exit; }
?>
<section class="auth-page">
  <div class="container">
    <h1><?= $t('حساب کاربری', 'My account') ?></h1>
    <?php if (!empty($authFlash['message'])): ?><p role="status"><?= htmlspecialchars($authFlash['message'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <p><?= $t('خوش آمدید، ', 'Welcome, ') ?><?= htmlspecialchars($authUser['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
    <p><?= htmlspecialchars($authUser['email'], ENT_QUOTES, 'UTF-8') ?></p>
    <h2><?= $t('تغییر رمز عبور', 'Change password') ?></h2>
    <form method="post" action="<?= htmlspecialchars($pageUrl('change-password'), ENT_QUOTES, 'UTF-8') ?>" class="auth-form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <label><?= $t('رمز فعلی', 'Current password') ?><input name="current_password" type="password" autocomplete="current-password" required></label>
      <label><?= $t('رمز جدید (حداقل ۱۲ کاراکتر)', 'New password (at least 12 characters)') ?><input name="new_password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required></label>
      <label><?= $t('تکرار رمز جدید', 'Confirm new password') ?><input name="new_password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required></label>
      <button type="submit"><?= $t('تغییر رمز', 'Change password') ?></button>
    </form>
    <form method="post" action="<?= htmlspecialchars($pageUrl('logout'), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <button type="submit"><?= $t('خروج از حساب', 'Sign out') ?></button>
    </form>
  </div>
</section>
