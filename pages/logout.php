<?php
if ($authUser === null) { header('Location: ' . $pageUrl('login'), true, 303); exit; }
?>
<section class="auth-page">
  <div class="container">
    <h1><?= $t('خروج از حساب', 'Sign out') ?></h1>
    <form method="post" action="<?= htmlspecialchars($pageUrl('logout'), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <button type="submit"><?= $t('تأیید خروج', 'Confirm sign out') ?></button>
    </form>
  </div>
</section>
