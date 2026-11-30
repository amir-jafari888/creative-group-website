# راهنمای استفاده از CMS و کاتالوگ خدمات

## ساخت سرویس‌ها
تمام عملیات مدیریتی از `ContentManagementService` و با شناسه کاربر گرفته‌شده از Session انجام می‌شود:

```php
$actorId = (int) $authUser['id'];
$cms = new ContentManagementService(DatabaseManager::connection());

$serviceId = $cms->create($actorId, 'service', [
    'title_fa' => 'طراحی وب‌سایت',
    'title_en' => 'Website design',
    'slug' => 'website-design',
    'description_fa' => 'طراحی و توسعه وب‌سایت',
    'status' => 'draft',
]);
$cms->update($actorId, 'service', $serviceId, ['status' => 'published']);
```

## Entityهای پشتیبانی‌شده
- `category`: دسته‌بندی خدمات؛ مجوز `services.manage`
- `service`: خدمت؛ مجوز `services.manage`
- `package`, `package_feature`, `package_price`: پکیج، ویژگی و قیمت؛ مجوز `services.manage`
- `portfolio`: نمونه‌کار؛ مجوز `portfolio.manage`
- `testimonial`: نظر مشتری؛ مجوز `testimonials.manage`
- تنظیمات: `setSetting()` با مجوز `settings.manage`

برای فهرست و جزئیات مدیریتی از `list(actorId, entity, page, perPage)` و `get(actorId, entity, id)` استفاده کنید؛ تنظیمات از `listSettings(actorId)` خوانده می‌شوند. برای آرشیو از `archive(actorId, entity, id)` استفاده کنید. حذف دائمی برای محتوای اصلی انجام نمی‌شود: خدمات و نمونه‌کارها soft-delete، دسته‌بندی inactive، پکیج غیرفعال و نظر hidden می‌شود. ویژگی و قیمت پکیج چون جدول مستقلی برای وضعیت/آرشیو ندارند، هنگام حذف واقعاً از جدول فرزند پاک می‌شوند.

## روابط
- `syncCategoryServices(actorId, categoryId, serviceIds)`
- `syncPortfolioServices(actorId, portfolioId, serviceIds)`

لیست شناسه‌ها از ورودی کاربر دریافت می‌شود اما هر شناسه قبل از نوشتن بررسی می‌شود. شناسه عامل عملیات فقط باید از Session سرور بیاید.

## خواندن عمومی
`PublicContentService` فقط موارد منتشرشده را می‌دهد:
- `services()`, `categories()`, `packages()`, `portfolio()`, `testimonials()`, `settings()`
- `packageDetails(packageId)` ویژگی‌ها و قیمت‌های پکیج را برمی‌گرداند.

محتوای draft/archived/hidden و تنظیمات خصوصی نباید به قالب عمومی داده شوند. خروجی متنی را در View با `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` escape کنید.

## رسانه
CMS فقط مسیر نسبی زیر `assets/uploads/` را قبول می‌کند. این فاز آپلود فایل را پیاده‌سازی نمی‌کند؛ آپلود امن، اعتبارسنجی MIME، محدودیت اندازه و ذخیره‌سازی امن باید در فاز ۷/۹ طبق سیاست پیوست‌ها تکمیل شود. URL تصویر خارجی پذیرفته نمی‌شود.
