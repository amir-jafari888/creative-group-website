# گزارش فاز چهار — مدیریت محتوا و کاتالوگ خدمات

**شاخه:** `feature/phase-4-cms-catalog`  
**مبنای توسعه:** `feature/phase-3-rbac`  
**وضعیت:** پیاده‌سازی اولیه بک‌اند و لایه محتوای عمومی؛ نیازمند اجرای CI و تأیید محلی MariaDB/صفحات.

## دامنه پیاده‌سازی
- Repository امن با allowlist ثابت جدول‌ها و ستون‌ها و Prepared Statement.
- CRUD و آرشیو برای دسته‌بندی، خدمات، پکیج، ویژگی پکیج، قیمت پکیج، نمونه‌کار و نظر مشتری.
- اتصال خدمات به دسته‌بندی و نمونه‌کار با جایگزینی اتمیک رابطه‌ها.
- تنظیمات عمومی/خصوصی با نوع داده string/integer/boolean/json.
- مجوزهای موجود دیتابیس: services.manage، portfolio.manage، testimonials.manage و settings.manage.
- خروجی عمومی فقط محتوای منتشرشده/فعال را برمی‌گرداند؛ تنظیمات فقط با is_public=1 قابل مشاهده‌اند.
- کنترل مسیر رسانه به assets/uploads، اعتبارسنجی URL پروژه و slug، و ثبت Activity Log.
- سرویس‌های مستقل برای عملیات مدیریتی و خواندن عمومی؛ UI مدیریت در فاز ۸ باقی می‌ماند.

## تصمیم دیتابیس
هیچ تغییر Schema لازم تشخیص داده نشد؛ جداول service_categories، services، service_category_services، service_packages، package_features، package_prices، currencies، portfolio_items، portfolio_item_services، testimonials و settings از قبل در dump تأییدشده موجودند. هیچ Migration یا SQL تغییردهنده‌ای ایجاد نشده است.

## تست و محدودیت
تست‌های SQLite برای مجوز، ایجاد و انتشار خدمات، رد ورودی نامعتبر و فیلتر محتوای عمومی اضافه شده‌اند. GitHub Actions در آخرین اجرای PR #16 با موفقیت Composer install، PHP lint و PHPUnit را اجرا کرد: **21 tests, 36 assertions**. اجرای موفق روی PHP 8.2 در GitHub Actions است؛ تست MariaDB/XAMPP محلی محسوب نمی‌شود. SQLite فقط تست واحد/رفتاری است و جای تست MariaDB 10.4 را نمی‌گیرد.

### موارد نیازمند محیط/مالک پروژه
- [ ] اجرای `composer install`, `composer lint`, `composer test` روی محیط PHP/XAMPP
- [ ] تست خواندن و نوشتن CRUD روی MariaDB 10.4.32
- [ ] تأیید داده‌های واقعی خدمات، پکیج‌ها، قیمت‌ها، نمونه‌کارها و متن‌های فارسی/انگلیسی
- [ ] تأیید مجوز انتشار عمومی و حقوق نمایش تصاویر/نمونه‌کارها/نظرات
- [ ] تعیین تصاویر و فایل‌های رسانه‌ای واقعی؛ هیچ فایل یا محتوای ساختگی seed نشده است
- [ ] ساخت UI مدیریت در فاز ۸

## نکته انتشار
این PR به‌صورت stacked روی فاز ۳ است. PRهای #13، #14 و #15 باید به‌ترتیب بررسی و ادغام شوند؛ سپس base این PR به شاخه مناسب منتقل و در نهایت ادغام شود. این تغییرات مستقیماً به main وارد نشده‌اند.
