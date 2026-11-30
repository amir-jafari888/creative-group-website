<?php
$flashMessages = [
    'sent' => $t('درخواست شما برای ارسال ثبت شد. از ارتباط شما سپاسگزاریم.', 'Your message has been submitted for delivery. Thank you for reaching out.'),
    'invalid' => $t('اطلاعات واردشده معتبر نیست. لطفاً فیلدها را بررسی کنید.', 'Some details are invalid. Please review the form and try again.'),
    'csrf' => $t('درخواست منقضی یا نامعتبر است. صفحه را تازه‌سازی و دوباره ارسال کنید.', 'Your request expired or is invalid. Refresh the page and try again.'),
    'rate' => $t('تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.', 'Too many submissions. Please try again later.'),
    'mail_config' => $t('سامانه ارسال ایمیل هنوز روی سرور پیکربندی نشده است. لطفاً از ایمیل مستقیم استفاده کنید.', 'Email delivery is not configured on the server yet. Please use the direct email link.'),
    'send_error' => $t('ارسال پیام انجام نشد. لطفاً از ایمیل مستقیم استفاده کنید.', 'The message could not be sent. Please use the direct email link.'),
];
?>
<section class="inner-hero contact-page-hero section" aria-labelledby="page-title"><div class="container inner-hero-grid"><div><p class="eyebrow"><span class="eyebrow-line"></span><?= $t('شروع یک همکاری','START A CONVERSATION') ?></p><h1 id="page-title"><?= $t('از یک گفتگو<br><span>شروع می‌شود.</span>', 'It starts<br><span>with a conversation.</span>') ?></h1></div><div class="inner-hero-aside"><span class="inner-hero-index">CONTACT / CTG</span><p><?= $t('درباره ایده، نیاز یا چالشی که می‌خواهید حل کنید برایمان بنویسید. لازم نیست همه‌چیز از ابتدا مشخص باشد.','Tell us about your idea, the need or the challenge you want to solve. You do not need to have every detail figured out yet.') ?></p></div></div></section>
<section class="section contact-page-content"><div class="container contact-page-grid">
  <aside class="contact-page-aside"><p class="eyebrow"><span class="eyebrow-line"></span><?= $t('راه‌های ارتباط','CONTACT DETAILS') ?></p><h2><?= $t('بیایید از مسئله شروع کنیم.','Let’s start with the challenge.') ?></h2><p><?= $t('برای شروع، شرح کوتاهی از پروژه و راه ارتباطی مناسب را ارسال کنید. پس از بررسی، برای ادامه گفتگو با شما ارتباط می‌گیریم.','To get started, send a short project brief and the best way to reach you. We will review it and follow up about the next step.') ?></p><a class="contact-email" href="mailto:hello@creativetechnology.group">hello@creativetechnology.group <span aria-hidden="true">↗</span></a><div class="contact-aside-note"><span>01 / BRIEF</span><span><?= $t('شرح مسئله و هدف','Your goal and brief') ?></span></div><div class="contact-aside-note"><span>02 / REVIEW</span><span><?= $t('بررسی و هماهنگی','Review and follow-up') ?></span></div></aside>
  <div class="contact-note-panel"><div class="contact-form-heading"><span class="contact-form-index">CTG — 01</span><h3><?= $t('درباره پروژه‌تان بگویید','Tell us about your project') ?></h3><p><?= $t('فیلدهای ستاره‌دار الزامی هستند.','Fields marked with * are required.') ?></p></div>
    <?php if (is_string($contactFlash) && isset($flashMessages[$contactFlash])): ?><p class="form-feedback form-feedback-<?= $contactFlash ?>" role="status" aria-live="polite"><?= $flashMessages[$contactFlash] ?></p><?php endif; ?>
    <form class="contact-form" id="contact-form" method="post" action="<?= htmlspecialchars($pageUrl('contact'), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <div class="form-trap" aria-hidden="true"><label for="contact-website">Website</label><input id="contact-website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="form-field"><label for="contact-name"><?= $t('نام و نام خانوادگی *', 'Your name *') ?></label><input id="contact-name" name="name" type="text" maxlength="100" autocomplete="name" required></div>
      <div class="form-field"><label for="contact-email"><?= $t('ایمیل *', 'Email address *') ?></label><input id="contact-email" name="email" type="email" maxlength="254" autocomplete="email" required></div>
      <div class="form-field form-field-full"><label for="contact-subject"><?= $t('موضوع *', 'Subject *') ?></label><input id="contact-subject" name="subject" type="text" maxlength="150" required></div>
      <div class="form-field form-field-full"><label for="contact-message"><?= $t('شرح کوتاه پروژه *', 'Project details *') ?></label><textarea id="contact-message" name="message" rows="5" maxlength="5000" required></textarea></div>
      <div class="contact-submit-row"><p><?= $t('اطلاعات شما فقط برای پیگیری همین درخواست استفاده می‌شود.','Your details are used only to follow up on this enquiry.') ?></p><button class="button button-primary contact-submit" type="submit"><?= $t('ارسال درخواست', 'Submit enquiry') ?><span aria-hidden="true">↗</span></button></div>
    </form>
    <p class="contact-delivery-note"><?= $t('ارسال فرم به پیکربندی سرویس ایمیل روی سرور نیاز دارد. در صورت اختلال می‌توانید مستقیماً ایمیل بزنید.','Form delivery requires a working mail service on the server. If it is unavailable, contact us directly by email.') ?></p>
  </div>
</div></section>