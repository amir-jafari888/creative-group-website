<?php
$requestMessages = [
    'sent' => $t('درخواست شما ثبت شد. پس از بررسی با شما تماس می‌گیریم.', 'Your request has been received. We will contact you after review.'),
    'invalid' => $t('اطلاعات درخواست معتبر نیست. لطفاً فیلدها را بررسی کنید.', 'Some details are invalid. Please review the form and try again.'),
    'csrf' => $t('درخواست منقضی یا نامعتبر است. صفحه را تازه‌سازی کنید.', 'Your request expired or is invalid. Refresh the page and try again.'),
    'rate' => $t('تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.', 'Too many submissions. Please try again later.'),
    'error' => $t('ثبت درخواست در حال حاضر ممکن نیست. لطفاً کمی بعد دوباره تلاش کنید.', 'We could not save your request. Please try again later.'),
];
?>
<section class="inner-hero section"><div class="container">
<h1><?= $t('پروژه بعدی شما،<br><span>از این فرم شروع می‌شود.</span>', 'Your next project<br><span>starts with this brief.</span>') ?></h1>
<p><?= $t('کمی درباره نیازتان بگویید تا درخواست شما را دقیق‌تر بررسی کنیم.', 'Tell us a little about your needs so we can review your request properly.') ?></p>
</div></section>
<section class="section contact-page-content"><div class="container contact-page-grid">
<div>
<h2><?= $t('درخواست همکاری', 'Project inquiry') ?></h2>
<p><?= $t('ثبت درخواست رایگان است و به معنی پذیرش یا شروع خودکار پروژه نیست. تیم ما ابتدا اطلاعات را بررسی می‌کند.', 'Submitting a request is free and does not automatically accept or start a project. Our team reviews every inquiry first.') ?></p>
<p><?= $t('در صورت انتخاب خدمت یا پکیج، اطلاعات انتخاب‌شده هنگام ثبت درخواست ذخیره می‌شود تا تغییرات بعدی کاتالوگ، سابقه درخواست را تغییر ندهد.', 'Selected service and package details are recorded with your request so future catalog changes do not rewrite its history.') ?></p>
<a class="contact-email" href="<?= htmlspecialchars($pageUrl('contact'), ENT_QUOTES, 'UTF-8') ?>"><?= $t('سؤال عمومی دارید؟ با ما تماس بگیرید.', 'Have a general question? Contact us.') ?> ↗</a>
</div>
<div class="contact-note-panel">
<?php $requestFlash = $_SESSION['request_flash'] ?? null; unset($_SESSION['request_flash']); ?>
<?php if (is_string($requestFlash) && isset($requestMessages[$requestFlash])): ?>
<p class="form-feedback form-feedback-<?= htmlspecialchars($requestFlash, ENT_QUOTES, 'UTF-8') ?>" role="status" aria-live="polite"><?= $requestMessages[$requestFlash] ?></p>
<?php endif; ?>
<form class="contact-form" id="request-form" method="post" action="<?= htmlspecialchars($pageUrl('request-project'), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
<div class="form-trap" aria-hidden="true"><label for="request-website">Website</label><input id="request-website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
<label for="request-name"><?= $t('نام و نام خانوادگی', 'Your name') ?></label>
<input id="request-name" name="name" type="text" maxlength="150" autocomplete="name" required>
<label for="request-email"><?= $t('ایمیل', 'Email address') ?></label>
<input id="request-email" name="email" type="email" maxlength="190" autocomplete="email" required>
<label for="request-phone"><?= $t('شماره تماس (اختیاری)', 'Phone (optional)') ?></label>
<input id="request-phone" name="phone" type="tel" maxlength="40" autocomplete="tel">
<label for="request-title"><?= $t('عنوان پروژه', 'Project title') ?></label>
<input id="request-title" name="title" type="text" maxlength="200" required>
<label for="request-description"><?= $t('شرح نیاز و انتظارات', 'Project brief') ?></label>
<textarea id="request-description" name="description" rows="5" maxlength="5000"></textarea>
<label for="request-service"><?= $t('خدمت موردنظر (اختیاری)', 'Service (optional)') ?></label>
<select id="request-service" name="service_id">
<option value=""><?= $t('هنوز مطمئن نیستم', 'Not sure yet') ?></option>
<?php foreach ($catalogServices as $service): ?>
<option value="<?= (int)$service['id'] ?>"><?= htmlspecialchars((string)($isEn && !empty($service['title_en']) ? $service['title_en'] : $service['title_fa']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
<?php endforeach; ?>
</select>
<label for="request-package"><?= $t('پکیج پیشنهادی (اختیاری)', 'Package (optional)') ?></label>
<select id="request-package" name="package_id">
<option value=""><?= $t('بدون انتخاب پکیج', 'No package selected') ?></option>
<?php foreach ($catalogPackages as $package): ?>
<option value="<?= (int)$package['id'] ?>" data-service-id="<?= (int)$package['service_id'] ?>"><?= htmlspecialchars((string)($isEn && !empty($package['name_en']) ? $package['name_en'] : $package['name_fa']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= htmlspecialchars((string)($isEn && !empty($package['service_title_en']) ? $package['service_title_en'] : $package['service_title_fa']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
<?php endforeach; ?>
</select>
<label for="request-currency"><?= $t('واحد بودجه', 'Budget currency') ?></label>
<select id="request-currency" name="currency" required>
<?php foreach ($activeCurrencies as $currency): ?>
<option value="<?= htmlspecialchars((string)$currency['code'], ENT_QUOTES, 'UTF-8') ?>" <?= $currency['code']==='IRR'?'selected':'' ?>><?= htmlspecialchars((string)$currency['code'].' — '.(string)$currency['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
<?php endforeach; ?>
</select>
<div class="form-row">
<div><label for="request-budget-min"><?= $t('حداقل بودجه (اختیاری)', 'Minimum budget (optional)') ?></label><input id="request-budget-min" name="budget_min" type="number" min="0" step="0.01" inputmode="decimal"></div>
<div><label for="request-budget-max"><?= $t('حداکثر بودجه (اختیاری)', 'Maximum budget (optional)') ?></label><input id="request-budget-max" name="budget_max" type="number" min="0" step="0.01" inputmode="decimal"></div>
</div>
<label for="request-date"><?= $t('زمان احتمالی شروع (اختیاری)', 'Expected start date (optional)') ?></label>
<input id="request-date" name="expected_start_date" type="date" min="<?= gmdate('Y-m-d') ?>">
<button class="button button-light contact-submit" type="submit"><?= $t('ثبت درخواست پروژه', 'Submit project request') ?> <span aria-hidden="true">↗</span></button>
</form>
</div>
</div></section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const service = document.getElementById('request-service');
    const packageSelect = document.getElementById('request-package');
    if (!service || !packageSelect) return;
    const filterPackages = () => {
        const selectedService = service.value;
        for (const option of packageSelect.options) {
            if (!option.value) continue;
            option.hidden = selectedService !== '' && option.dataset.serviceId !== selectedService;
            if (option.hidden && option.selected) packageSelect.value = '';
        }
    };
    service.addEventListener('change', filterPackages);
    filterPackages();
});
</script>
