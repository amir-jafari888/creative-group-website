<?php
$navItems=[
['home',$t('خانه','Home'),'#top'],
['services',$t('خدمات','Services'),'#services'],
['portfolio',$t('نمونه‌کارها','Work'),'#work'],
['about',$t('درباره ما','About'),'#about'],
['process',$t('فرایند','Process'),'#process'],
['contact',$t('تماس','Contact'),'#contact'],
];
$navHref=static function(string $target,string $anchor)use($page,$pageUrl):string{
    if($target==='process') return $page==='home'?$anchor:$pageUrl('home').$anchor;
    if($target==='home') return $pageUrl('home').'#top';
    return $pageUrl($target);
};
$navActive=static function(string $target)use($page):bool{return $target!=='process'&&$page===$target;};
$mobileNavHref=static fn(string $target,string $anchor):string=>$navHref($target,$anchor);
?>
<a class="skip-link" href="#main-content"><?= $t('رفتن به محتوای اصلی','Skip to content') ?></a>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= $pageUrl('home') ?>#top" aria-label="Creative Technology Group">
      <span class="brand-mark" aria-hidden="true">C<span>+</span></span>
      <span class="brand-name">CREATIVE <strong>TECHNOLOGY</strong><small>GROUP</small></span>
    </a>

    <nav class="main-nav" aria-label="<?= $t('ناوبری اصلی','Main navigation') ?>">
      <?php foreach($navItems as [$target,$label,$anchor]): ?>
        <a href="<?= htmlspecialchars($navHref($target,$anchor),ENT_QUOTES,'UTF-8') ?>" <?= $navActive($target)?'aria-current="page"':'' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="header-actions">
      <a class="language-switch" href="<?= htmlspecialchars($languageUrl($isEn?'fa':'en'),ENT_QUOTES,'UTF-8') ?>" lang="<?= $isEn?'fa':'en' ?>" aria-label="<?= $t('تغییر زبان','Switch language') ?>"><svg class="language-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path></svg><span class="language-code"><?= $isEn?'FA':'EN' ?></span></a>
      <a class="header-cta" href="<?= $pageUrl('contact') ?>"><?= $t('شروع گفتگو','Start a project') ?> <span class="icon-arrow" aria-hidden="true">↗</span></a>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-nav" aria-label="<?= $t('باز کردن منو','Open menu') ?>" data-open-label="<?= $t('باز کردن منو','Open menu') ?>" data-close-label="<?= $t('بستن منو','Close menu') ?>">
        <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
      </button>
    </div>
  </div>

  <nav class="mobile-nav" id="mobile-nav" aria-label="<?= $t('ناوبری اصلی','Main navigation') ?>" hidden inert>
    <div class="mobile-nav-inner">
      <div class="mobile-nav-heading">
        <span><?= $t('ناوبری','NAVIGATION') ?></span>
        <span>01 — 06</span>
      </div>

      <div class="mobile-nav-links">
        <?php foreach($navItems as $index => [$target,$label,$anchor]): ?>
          <a class="mobile-nav-link" href="<?= htmlspecialchars($mobileNavHref($target,$anchor),ENT_QUOTES,'UTF-8') ?>" <?= $navActive($target)?'aria-current="page"':'' ?>>
            <span class="mobile-nav-number"><?= sprintf('%02d',$index+1) ?></span>
            <span class="mobile-nav-label"><?= $label ?></span>
            <span class="mobile-nav-arrow" aria-hidden="true">↗</span>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="mobile-nav-footer">
        <a class="mobile-nav-cta" href="<?= $pageUrl('contact') ?>">
          <span><?= $t('برای شروع همکاری گفتگو کنیم','Let’s start a conversation') ?></span>
          <span class="icon-arrow" aria-hidden="true">↗</span>
        </a>
        <a class="mobile-language" href="<?= htmlspecialchars($languageUrl($isEn?'fa':'en'),ENT_QUOTES,'UTF-8') ?>" lang="<?= $isEn?'fa':'en' ?>">
          <span class="language-symbol">
            <svg class="language-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path></svg>
            <span class="language-code"><?= $isEn?'FA':'EN' ?></span>
          </span>
          <span><?= $isEn?'مشاهده فارسی':'View in English' ?></span>
        </a>
      </div>
    </div>
  </nav>
</header>