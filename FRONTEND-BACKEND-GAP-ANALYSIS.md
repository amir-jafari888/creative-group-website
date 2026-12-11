# گزارش تطبیق Frontend و Backend
## بررسی شکاف قابلیت‌ها و آمادگی بازطراحی UI/UX

- مخزن: amir-jafari888/creative-group-website
- تاریخ بررسی: 2026-12-11
- شاخه مرجع Frontend/Backend فعال: main
- شاخه تجمیعی فازهای ۱ تا ۸: feature/phase-8-admin-portal
- فایل: FRONTEND-BACKEND-GAP-ANALYSIS.md

---

## 1. خلاصه اجرایی

این بررسی دو وضعیت مستقل را از هم جدا می‌کند:

1. **وضعیت قابل اجرا از شاخه main:** سایت عمومی PHP با صفحات خانه، خدمات، درباره ما، نمونه‌کارها و تماس؛ زیرساخت امنیت پایه؛ فرم تماس مبتنی بر PHP mail(). در main اتصال عملی دیتابیس، احراز هویت، RBAC، CMS مدیریتی، گردش‌کار درخواست پروژه، مدیریت پروژه، پیام‌رسانی و پنل‌های مدیریتی وجود ندارد.
2. **وضعیت توسعه‌یافته در زنجیره PRهای ۱۳ تا ۲۰:** لایه دیتابیس، احراز هویت، RBAC، CMS، درخواست و مشتری، پروژه و وظایف، پیام‌رسانی و پنل مدیریت/مشتری پیاده‌سازی شده‌اند. این تغییرات هنوز در main ادغام نشده‌اند.

بنابراین هر جا در این گزارش از «قابلیت موجود در فاز ۸» صحبت می‌شود، منظور کد شاخه feature/phase-8-admin-portal است، نه main.

### نتیجه اصلی

- فرم درخواست پروژه در شاخه فاز ۸ وجود دارد و به ClientRequestController و ClientRequestService متصل است؛ ثبت درخواست در دیتابیس انجام می‌شود. این قابلیت «فاقد UI» نیست.
- پنل مدیریت و فضای مشتری نیز وجود دارند، اما رابط کاربری آن‌ها برای بسیاری از عملیات هنوز در حد ابزار عملیاتی اولیه است و برای استفاده روزمره/بازطراحی حرفه‌ای آماده نیست.
- مهم‌ترین شکاف‌های واقعی: نبود رابط اتصال امن Client به User، نبود UI برای برخی عملیات موجود در Serviceها، نبود مدیریت کامل کاربران و مجوزهای نقش‌ها، تجربه خام JSON برای CMS، و نبود رابط بازخورد مشتری.
- PRها زنجیره‌ای هستند و ترتیب ادغام آن‌ها باید حفظ شود. هیچ PR در زمان بررسی Merge نشده است.

## 2. دامنه، روش و مبنای شواهد

### 2.1 شاخه‌ها و commitهای بررسی‌شده

| مورد | مقدار |
|---|---|
| main | c63c4dc0f8acaae6ccb63b49c0a446fa8b939dcf |
| feature/phase-8-admin-portal | a00f7383eeec736b165b846bb5df04631f1abb44 |
| تعداد فایل‌های درخت main | 247 |
| تعداد فایل‌های درخت فاز ۸ | 327 |
| PRهای فاز ۱ تا ۸ | #13 تا #20 |
| وضعیت PRهای #13 تا #20 | همگی Open و Unmerged |
| آخرین CI بررسی‌شده | Run 46695607689، نتیجه Success |

روش بررسی:
- درخت کامل فایل‌های main و درخت کامل شاخه فاز ۸ خوانده شد.
- metadata و فایل‌های تغییرکرده PRهای #13 تا #20 بررسی شد.
- مسیرهای Router، Controller، Middleware، Service، Repository، صفحات PHP، JS، CSS، Migrationها و گزارش‌های فازها بررسی شدند.
- مسیر فرم‌ها تا Controller و Service و لایه Repository تطبیق داده شد.
- وضعیت Workflow و Jobهای CI از GitHub Actions بررسی شد.

این بررسی، Code Review و تطبیق ساختاری است؛ جایگزین اجرای دستی روی XAMPP ویندوز، بررسی بصری توسط مالک، تست دسترس‌پذیری کامل یا تست نفوذ مستقل نیست.

### 2.2 وضعیت PRها

| PR | فاز | شاخه مبدأ | شاخه مقصد | وضعیت |
|---|---|---|---|---|
| #13 | ۱ - Database layer | feature/phase-1-database-layer | main | Open / Unmerged |
| #14 | ۲ - Authentication | feature/phase-2-authentication | feature/phase-1-database-layer | Open / Unmerged |
| #15 | ۳ - RBAC | feature/phase-3-rbac | feature/phase-2-authentication | Open / Unmerged |
| #16 | ۴ - CMS | feature/phase-4-cms-catalog | feature/phase-3-rbac | Open / Unmerged |
| #17 | ۵ - Clients & Requests | feature/phase-5-clients-requests | feature/phase-4-cms-catalog | Open / Unmerged |
| #18 | ۶ - Projects & Tasks | feature/phase-6-projects-tasks | feature/phase-5-clients-requests | Open / Unmerged |
| #19 | ۷ - Messaging | feature/phase-7-messaging | feature/phase-6-projects-tasks | Open / Unmerged |
| #20 | ۸ - Admin & Client Portal | feature/phase-8-admin-portal | feature/phase-7-messaging | Open / Unmerged |

PR #13 تا #20 یک زنجیره وابستگی‌اند؛ ادغام مستقل PR #20 به main بدون ادغام مراحل پایه، روش صحیحی نیست. PR #12 مربوط به Phase 0 نیز جداگانه Open و Unmerged است، اما PR #13 مستقیماً از main منشعب شده و مقصد آن main است.

---

## 3. وضعیت واقعی main

### 3.1 صفحات و قابلیت‌های Frontend در main

Router فعلی در index.php فقط این صفحات را مجاز می‌داند:
- home
- services
- about
- portfolio
- contact

صفحات واقعی:
- pages/home.php
- pages/services.php
- pages/about.php
- pages/portfolio.php
- pages/contact.php

اجزای مشترک:
- partials/header.php
- partials/footer.php
- partials/hero.php
- partials/services.php
- partials/portfolio.php
- partials/testimonials.php
- partials/process.php
- partials/advantages.php
- partials/contact.php

دارایی‌های Frontend:
- assets/css/main.css و تنظیمات رنگ/توکن‌ها در assets/css/setting.css
- CSS تفکیک‌شده برای desktop، tablet و mobile
- assets/js/main.js و ماژول‌های motion/navigation
- Vite برای build assetها

### 3.2 Backend موجود در main

- app/bootstrap.php
- app/Config/app.php
- app/Core/DatabaseConnection.php
- app/Core/Session.php
- app/Core/Csrf.php
- app/Core/RateLimiter.php
- app/Core/Validator.php
- app/Core/SecurityHeaders.php
- app/Core/AssetLoader.php
- app/Services/ContactService.php

در main، DatabaseConnection یک کارخانه اتصال PDO است؛ وجود این فایل به معنی استفاده واقعی از دیتابیس نیست.

شواهد مستقیم:
- README-BACKEND.md در main تصریح می‌کند که Query/Repository/Model/Migration و قابلیت دیتابیس‌محور هنوز در برنامه پیاده نشده‌اند.
- ROADMAP-BACKEND.md در main نیز نبود احراز هویت، RBAC، CRUD، درخواست پروژه، پروژه و پیام‌رسانی را ثبت کرده است.
- index.php در main هیچ‌یک از مسیرهای register، login، account، request-project، admin، client-portal یا messaging-api را در allowlist ندارد.
- POST در main فقط برای contact پذیرفته می‌شود و مسیر آن ContactService::send() است.
- ContactService در این نسخه از mail() استفاده می‌کند؛ ذخیره پیام تماس در دیتابیس از main قابل اثبات نیست.

### 3.3 نکته کیفیتی در main

در main دو فایل تست دیده می‌شود:
- tests/Unit/AdminPortalServiceTest.php
- tests/Unit/MessagingServiceTest.php

اما در main فایل‌های Service متناظر، composer.json، phpunit.xml و tests/bootstrap.php وجود ندارند. بنابراین این دو فایل به‌تنهایی یک مجموعه تست قابل اجرا در main تشکیل نمی‌دهند و باید پس از تثبیت زنجیره PRها درباره نگهداری/انتقال/حذف آن‌ها تصمیم‌گیری شود. این مورد به‌عنوان آلودگی یا ناهماهنگی ساختار تست ثبت می‌شود، نه مدرک وجود قابلیت Backend در main.

---

## 4. قابلیت‌های Backend در زنجیره feature فازهای ۱ تا ۸

### فاز ۱ — اتصال دیتابیس و Repository

فایل‌های اصلی:
- app/Core/DatabaseManager.php
- app/Core/DatabaseException.php
- app/Repositories/BaseRepository.php
- app/bootstrap.php
- DATABASE-USER-SETUP.md
- PHASE-1-REPORT.md

قابلیت‌ها:
- PDO lazy connection؛ bootstrap به‌تنهایی اتصال را باز نمی‌کند.
- مدیریت خطای دیتابیس با DatabaseException.
- عملیات پایه findById، exists و paginate در BaseRepository.
- Prepared Statement برای مقادیر ورودی.
- اعتبارسنجی identifierها و محدودیت sort/filter به allowlist.
- Transaction و Savepoint برای عملیات تو‌در‌تو.
- دستورالعمل حساب دیتابیس با حداقل سطح دسترسی.

وضعیت: کد زیرساختی در feature موجود است؛ اتصال به دیتابیس واقعی XAMPP مالک هنوز باید در محیط خودش تأیید شود.

### فاز ۲ — احراز هویت

فایل‌های اصلی:
- app/Controllers/AuthController.php
- app/Services/AuthService.php
- app/Services/PasswordPolicy.php
- app/Repositories/UserRepository.php
- app/Middleware/AuthenticationMiddleware.php
- pages/register.php
- pages/login.php
- pages/logout.php
- pages/forgot-password.php
- pages/reset-password.php
- pages/account.php
- PHASE-2-AUTH-MIGRATION.sql
- AUTHENTICATION-SETUP.md

قابلیت‌ها:
- ثبت‌نام، ورود، خروج، بازیابی رمز و تغییر رمز.
- هش رمز با password_hash و بررسی با password_verify.
- بازتولید Session ID بعد از ورود/ثبت‌نام.
- محدودیت تلاش ورود، قفل موقت و Rate Limit.
- Session idle و absolute timeout.
- توکن بازیابی یک‌بارمصرف و زمان‌دار با ذخیره hash.
- افزایش session_version برای بی‌اعتبارسازی نشست‌های قبلی.
- ثبت رویدادهای امنیتی.

محدودیت راستی‌آزمایی:
- CI تست‌های واحد و HTTP را دارد، اما تحویل واقعی ایمیل بازیابی رمز در محیط مالک تأیید نشده است.
- Migration فاز ۲ باید روی دیتابیس مقصد اجرا شده باشد تا ستون users.session_version وجود داشته باشد.

### فاز ۳ — RBAC

فایل‌های اصلی:
- app/Services/AuthorizationService.php
- app/Services/PermissionPolicy.php
- app/Services/RoleManagementService.php
- app/Services/AuthorizationException.php
- app/Middleware/AuthorizationMiddleware.php
- app/Repositories/RoleRepository.php
- AUTHORIZATION-SETUP.md

قابلیت‌ها:
- پشتیبانی از چند نقش هم‌زمان از user_roles.
- تجمیع مجوزهای نقش‌ها با سیاست Union.
- کنترل سمت سرور در Service/Middleware.
- ایجاد نقش، تخصیص/لغو نقش و همگام‌سازی مجوزهای نقش.
- محدودیت‌های حفاظتی برای super_admin و roles.manage.

نکته: مخفی‌کردن دکمه در UI جایگزین کنترل مجوز سمت سرور نیست؛ منطق Service باید مرجع امنیت باشد.

### فاز ۴ — CMS و کاتالوگ

فایل‌های اصلی:
- app/Repositories/ContentRepository.php
- app/Services/ContentManagementService.php
- app/Services/PublicContentService.php
- CMS-SETUP.md

موجودیت‌های قابل مدیریت در Service:
- category
- service
- package
- package_feature
- package_price
- portfolio
- testimonial
- settings

قابلیت‌ها:
- خواندن خدمات، پکیج‌ها، نمونه‌کارها، نظرات و ارزهای فعال برای صفحات عمومی.
- ایجاد، ویرایش و آرشیو محتوای مجاز.
- مدیریت تنظیمات.
- اعتبارسنجی فیلدها و مسیر رسانه.
- جلوگیری از URLهای ناامن و پسوندهای اجرایی در فیلدهای رسانه.

### فاز ۵ — مشتریان، تماس و درخواست پروژه

فایل‌های اصلی:
- app/Controllers/ClientRequestController.php
- app/Repositories/ClientRequestRepository.php
- app/Services/ClientRequestService.php
- pages/request-project.php
- pages/contact.php
- assets/js/modules/project-request.js
- PHASE-5-MIGRATION.sql
- CLIENTS-REQUESTS-SETUP.md

قابلیت‌ها:
- ثبت پیام تماس در contact_messages.
- ثبت درخواست پروژه در project_requests.
- اعتبارسنجی ورودی، CSRF، Rate Limit، honeypot و nonce ضد ارسال تکراری.
- اتصال درخواست به حساب کاربر واردشده، در صورت امکان.
- انتخاب service/package، ارز، بودجه حداقل/حداکثر و زمان شروع.
- گردش‌کار درخواست: new، reviewing، quoted، accepted، rejected، cancelled.
- مدیریت Client، پیام تماس، درخواست و بازخورد در Service.
- امکان اتصال Client به User از طریق linkClientToUser؛ اتصال خودکار صرفاً با تطبیق ایمیل انجام نمی‌شود.

### فاز ۶ — پروژه و وظایف

فایل‌های اصلی:
- app/Repositories/ProjectTaskRepository.php
- app/Services/ProjectTaskService.php
- PROJECTS-TASKS-SETUP.md
- PHASE-6-REPORT.md

قابلیت‌ها:
- تبدیل idempotent درخواست پذیرفته‌شده به پروژه.
- مدیریت پروژه، اعضا و وظایف.
- وضعیت، اولویت، مسئول، تاریخ شروع و موعد.
- کنترل دسترسی بر اساس مالکیت Client یا عضویت تیم.
- محدودیت وضعیت‌های terminal و Transaction/row locking در مسیرهای حساس.
- متدهای Service برای ویرایش پروژه/وظیفه و افزودن/حذف عضو.

### فاز ۷ — پیام‌رسانی

فایل‌های اصلی:
- app/Controllers/MessagingController.php
- app/Repositories/MessagingRepository.php
- app/Services/MessagingService.php
- assets/js/modules/client-messaging.js
- MESSAGING-SETUP.md

قابلیت‌ها:
- گفتگو مرتبط با پروژه یا درخواست.
- فهرست گفتگو، دریافت گفتگو و پیام‌ها.
- ارسال، ویرایش و حذف پیام.
- mark-read و unread count.
- افزودن/حذف شرکت‌کننده و بستن/بازکردن گفتگو.
- یادداشت داخلی تیم با عدم نمایش به مشتری.
- آپلود و دانلود کنترل‌شده پیوست.
- کنترل MIME با Fileinfo، محدودیت ۱۰ MiB و ذخیره‌سازی خارج از document root.
- Rate Limit برای ارسال و Upload.

محدودیت محصول: API درخواست/پاسخ و polling-friendly است؛ WebSocket یا Push در این فاز وجود ندارد.

### فاز ۸ — پنل مدیریت و فضای مشتری

فایل‌های اصلی:
- app/Controllers/AdminController.php
- app/Services/AdminPortalService.php
- pages/admin.php
- pages/client-portal.php
- assets/css/admin.css
- assets/js/modules/client-messaging.js
- PHASE-8-REPORT.md
- SECURITY-QA-AUDIT.md

قابلیت‌ها:
- داشبورد با شاخص‌های وابسته به مجوز.
- بخش‌های مشتریان، درخواست‌ها، پیام‌های تماس، پروژه‌ها، خدمات، پکیج‌ها، نمونه‌کارها، بازخوردها، تنظیمات، نقش‌ها، وظایف و گفتگوها.
- عملیات وضعیت درخواست، تبدیل درخواست به پروژه، وضعیت تماس، وضعیت پروژه، ایجاد/تغییر وضعیت وظیفه، مدیریت مشتری، افزودن عضو پروژه، ایجاد/تخصیص/لغو نقش و CRUD محدود CMS.
- فضای مشتری برای مشاهده پروژه‌ها، وظایف و گفتگو.
- پیام‌رسانی سمت مشتری و تیم.

---

## 5. صفحات و مسیرهای UI در شاخه فاز ۸

| مسیر | فایل | نقش/کارکرد |
|---|---|---|
| ?page=home | pages/home.php | صفحه اصلی با داده‌های عمومی CMS |
| ?page=services | pages/services.php | خدمات و کاتالوگ |
| ?page=about | pages/about.php | درباره مجموعه |
| ?page=portfolio | pages/portfolio.php | نمونه‌کارهای منتشرشده |
| ?page=contact | pages/contact.php | فرم تماس |
| ?page=request-project | pages/request-project.php | فرم درخواست پروژه |
| ?page=register | pages/register.php | ثبت‌نام |
| ?page=login | pages/login.php | ورود |
| ?page=forgot-password | pages/forgot-password.php | درخواست بازیابی رمز |
| ?page=reset-password&token=... | pages/reset-password.php | تنظیم رمز جدید |
| ?page=account | pages/account.php | حساب، تغییر رمز، خروج و لینک پنل‌ها |
| ?page=admin | pages/admin.php | داشبورد مدیریت |
| ?page=admin&section=... | pages/admin.php | بخش‌های مدیریت |
| ?page=client-portal | pages/client-portal.php | فضای مشتری |
| ?page=messaging-api | app/Controllers/MessagingController.php | endpoint JSON پیام‌رسانی |

هدر در partials/header.php لینک‌های عمومی، تغییر زبان، ورود/حساب کاربری و CTA درخواست پروژه را دارد. منوی موبایل نیز در همین Partial تعریف شده است.

---

## 6. تطبیق قابلیت به قابلیت: Backend در برابر UI

وضعیت‌ها:
- **کامل در feature:** مسیر UI و Backend در شاخه فاز ۸ موجود است؛ تست محیط مالک همچنان جداست.
- **ناقص:** بخشی از مسیر قابل استفاده است، اما عملیات یا تجربه کاربری کامل نیست.
- **فاقد UI:** منطق Backend وجود دارد ولی مسیر رابط کاربری/Controller برای استفاده عادی مشاهده نشد.
- **غایب در main:** قابلیت در زنجیره feature وجود دارد اما در main نیست.
- **نیازمند بررسی محیط:** کد وجود دارد ولی پیکربندی یا اجرای واقعی محیط مقصد اثبات نشده است.

| قابلیت | Backend | UI در فاز ۸ | وضعیت |
|---|---|---|---|
| صفحات عمومی | index.php و pages/* | صفحات عمومی | کامل در feature؛ بخشی از UI از قبل در main |
| خواندن CMS عمومی | PublicContentService | home/services/portfolio/testimonials | کامل در feature؛ غایب در main |
| ثبت‌نام/ورود/خروج | AuthController/AuthService | register/login/account/logout | کامل در feature؛ غایب در main |
| بازیابی/تغییر رمز | AuthService | forgot/reset/account | ناقص از نظر تحویل واقعی ایمیل؛ غایب در main |
| کنترل مجوز | AuthorizationService/Middleware | لینک‌های مشروط در پنل | کامل در سمت سرور؛ UI مدیریت مجوزها ناقص |
| مدیریت نقش‌ها | RoleManagementService | ایجاد/تخصیص/لغو نقش | ناقص؛ تنظیم مجوز هر نقش UI ندارد |
| مدیریت کاربران | UserRepository/AuthService | فقط شمارنده کاربران در داشبورد | فاقد UI مدیریت کاربران |
| CMS خدمات | ContentManagementService | فهرست و CRUD با JSON | ناقص؛ تجربه فنی و خام |
| CMS دسته‌بندی‌ها | ContentManagementService | بخش/فرم قابل دسترسی ندارد | فاقد UI |
| ویژگی و قیمت پکیج | ContentManagementService | بخش/فرم اختصاصی ندارد | فاقد UI |
| نمونه‌کار و Testimonials | ContentManagementService | CRUD با JSON | ناقص |
| تنظیمات عمومی | ContentManagementService | فرم key/value/type | ناقص؛ تجربه ویرایش محدود |
| فرم تماس | ClientRequestController/Service | pages/contact.php | کامل در feature؛ غایب از نظر ذخیره‌سازی DB در main |
| درخواست پروژه | ClientRequestController/Service | pages/request-project.php | کامل در ثبت اولیه؛ ناقص در پیگیری سمت مشتری |
| تخصیص درخواست به کارمند | ClientRequestService::assignRequest | اکشن Controller/Form مشاهده نشد | فاقد UI |
| مشاهده جزئیات درخواست | ClientRequestService::getRequest | صفحه جزئیات مستقل مشاهده نشد | ناقص |
| اتصال Client به User | ClientRequestService::linkClientToUser | فرم/اکشن پنل مشاهده نشد | فاقد UI؛ مانع مهم فضای مشتری |
| ثبت بازخورد مشتری | ClientRequestService::submitFeedback | فرم مشتری/API مشاهده نشد | فاقد UI |
| مدیریت/Moderation بازخورد پروژه | ClientRequestService::moderateFeedback | مسیر مستقل مشاهده نشد | فاقد UI؛ از CMS testimonial جداست |
| تبدیل درخواست به پروژه | ProjectTaskService | دکمه در درخواست پذیرفته‌شده | کامل در feature |
| مشاهده پروژه‌ها | ProjectTaskService | جدول پروژه‌ها در Admin و Client Portal | کامل پایه |
| ویرایش اطلاعات پروژه | ProjectTaskService::updateProject | اکشن و فرم ویرایش مشاهده نشد | فاقد UI |
| تغییر وضعیت پروژه | ProjectTaskService | فرم تغییر وضعیت | ناقص؛ گزینه‌ها مستقل از وضعیت فعلی نمایش داده می‌شوند |
| افزودن عضو پروژه | ProjectTaskService::addProjectMember | فرم ورود team_member_id عددی | ناقص و پرخطا برای اپراتور |
| حذف عضو پروژه | ProjectTaskService::removeProjectMember | اکشن UI/Controller مشاهده نشد | فاقد UI |
| ایجاد وظیفه | ProjectTaskService::createTask | فرم ایجاد وظیفه | کامل پایه؛ انتخاب مسئول با ID عددی |
| تغییر وضعیت وظیفه | ProjectTaskService::transitionTask | فرم وضعیت | ناقص؛ گزینه‌ها بر اساس وضعیت فعلی محدود نشده‌اند |
| ویرایش وظیفه | ProjectTaskService::updateTask | فرم/اکشن ویرایش مشاهده نشد | فاقد UI |
| پیام‌رسانی | MessagingService/API | UI مشتری و تیم | کامل پایه در feature |
| ویرایش/حذف پیام | MessagingService و API | دکمه/تعامل UI مشاهده نشد | فاقد UI |
| افزودن/حذف شرکت‌کننده | MessagingService و API | کنترل UI مشاهده نشد | فاقد UI |
| بستن/بازکردن گفتگو | MessagingService و API | کنترل UI مشاهده نشد | فاقد UI |
| پیام و پیوست | MessagingService | فرم پیام، فایل، دانلود | کامل پایه؛ نیازمند تست محیط مالک |
| تاریخچه/صفحه‌بندی پیام | API صفحه‌بندی دارد | UI صفحه‌بندی/بارگذاری بیشتر ندارد | ناقص |
| مشاهده گفتگوهای مشتری | MessagingService | لیست عنوان/Unread و انتخاب پروژه | ناقص؛ آیتم‌های لیست گفتگو مستقیماً قابل بازکردن نیستند |
| داشبورد مدیریت | AdminPortalService | شاخص‌ها و Activity | کامل پایه؛ عمق گزارش‌دهی محدود |
| مدیریت پیام‌های تماس | ClientRequestService | تغییر وضعیت در جدول | ناقص؛ نمایش جزئیات/متن کامل پیام در UI مشاهده نشد |

---

## 7. شکاف‌های قطعی و جزئیات UX

### 7.1 اولویت بحرانی — Client/User Linking

شواهد:
- فاز ۵ Migration ستون nullable clients.user_id و Unique/FK را اضافه می‌کند.
- ClientRequestService متد linkClientToUser دارد و مستندات تصریح می‌کنند اتصال نباید صرفاً با ایمیل انجام شود.
- فضای مشتری پروژه‌ها را با listPortalProjects بر اساس Client متصل‌شده دریافت می‌کند.
- AdminController هیچ action برای linkClientToUser ندارد و pages/admin.php نیز فرم اتصال Client به User ندارد.

اثر:
- حتی با وجود حساب مشتری، اگر Client profile به User متصل نباشد، فضای مشتری پروژه‌های آن پروفایل را نشان نمی‌دهد.
- این یک شکاف واقعی بین Backend و UI و یکی از مهم‌ترین موانع پذیرش مشتری است.

پیشنهاد:
- صفحه جزئیات Client با انتخاب User فعال، نمایش وضعیت اتصال و تأیید صریح مدیر.
- جلوگیری از اتصال یک User به چند Client و نمایش خطای قابل فهم.
- ثبت Activity Log برای اتصال/قطع اتصال.
- عدم auto-link بر اساس ایمیل.

### 7.2 CMS بیش از حد فنی است

شواهد:
- pages/admin.php برای create/update محتوا از textarea با JSON payload استفاده می‌کند.
- ContentManagementService فیلدهای متنوع فارسی/انگلیسی، URL، تصویر، قیمت و روابط را می‌شناسد.
- پنل برای category، package_feature و package_price بخش مدیریتی قابل دسترسی ندارد.
- صفحه مدیریت خدمات/پکیج/نمونه‌کار/بازخورد به‌جای فرم‌های نوع‌دار، JSON خام دریافت می‌کند.

اثر:
- کاربر مدیریتی باید ساختار JSON و نام فیلدها را بداند.
- احتمال خطای تایپی، خراب‌شدن داده یا به‌روزرسانی ناقص بالا می‌رود.
- مدیریت رسانه، قیمت چندارزی، ویژگی پکیج و ارتباطات بین موجودیت‌ها UX مناسبی ندارد.

پیشنهاد:
- فرم مجزا برای هر Entity.
- ورودی‌های نوع‌دار و اعتبارسنجی در لحظه.
- انتخاب‌گر رابطه‌ای برای service_id، package_id، client_id و currency_code.
- مدیریت تصویر با پیش‌نمایش و اعتبارسنجی نوع/مسیر.
- مدیریت دسته‌بندی، ویژگی و قیمت پکیج به‌عنوان زیرصفحه/بخش مستقل.

### 7.3 مدیریت کاربران و مجوزهای نقش ناقص است

شواهد:
- داشبورد فقط تعداد کاربران را نشان می‌دهد.
- RoleManagementService متدهای rolesForUser و permissionsForRole و syncRolePermissions دارد.
- AdminController اکشن role-sync را می‌پذیرد، اما در pages/admin.php فرم انتخاب permission_ids برای یک role وجود ندارد.
- رابط تخصیص/لغو نقش فقط ID عددی User و Role می‌گیرد.
- بخش کاربران یا صفحه جزئیات User در AdminPortalService و Admin UI وجود ندارد.

پیشنهاد:
- فهرست کاربران با جستجو/فیلتر وضعیت و نقش.
- صفحه جزئیات User و نقش‌های متصل.
- انتخاب‌گر نقش و مجوز با checkbox و نمایش اثر مجوز.
- محافظت ویژه super_admin و نقش‌های حساس در UI؛ کنترل اصلی همچنان سمت سرور باقی بماند.

### 7.4 چرخه درخواست پروژه در سمت مشتری کامل نیست

شواهد:
- فرم request-project اطلاعات تماس، شرح، خدمت، پکیج، ارز، بودجه و تاریخ احتمالی را می‌گیرد.
- درخواست در Backend ثبت و از Admin قابل بررسی است.
- Admin می‌تواند وضعیت را تغییر دهد و درخواست پذیرفته‌شده را به پروژه تبدیل کند.
- Client Portal فقط پروژه‌ها/وظایف/گفتگوها را نمایش می‌دهد؛ فهرست درخواست‌های ثبت‌شده و وضعیت درخواست‌های هنوز تبدیل‌نشده دیده نمی‌شود.
- ClientRequestService::assignRequest و getRequest وجود دارند اما UI متناظر مشاهده نشد.

پیشنهاد:
- بخش «درخواست‌های من» در فضای مشتری.
- نمایش تاریخ ثبت، وضعیت، خدمت/پکیج انتخابی و آخرین اقدام.
- نمایش timeline وضعیت و پیام/گفتگو مرتبط.
- پنل مدیر با جزئیات درخواست، تخصیص مسئول و تاریخچه تغییر وضعیت.
- گزینه‌های وضعیت در UI باید بر اساس وضعیت جاری و transitionهای مجاز تولید شوند؛ در حال حاضر گزینه‌های ثابت ممکن است درخواست نامعتبر به Backend ارسال کنند.

### 7.5 مدیریت پروژه و وظایف فقط عملیات پایه را پوشش می‌دهد

شواهد:
- Service و Repository ویرایش پروژه و وظیفه و حذف عضو را پشتیبانی می‌کنند.
- AdminController فقط ایجاد وظیفه، تغییر وضعیت وظیفه، تغییر وضعیت پروژه و افزودن عضو را dispatch می‌کند.
- فرم افزودن عضو و مسئول وظیفه از شناسه عددی استفاده می‌کند.
- فرم وظیفه start_date را نمایش نمی‌دهد، در حالی که Controller آن را می‌خواند.
- فضای مشتری وظایف را در details ساده نشان می‌دهد و جزئیات، فیلتر و تاریخچه ارائه نمی‌کند.

پیشنهاد:
- صفحه جزئیات پروژه با تب‌های Overview، Tasks، Team، Activity و Conversation.
- انتخاب کاربر/عضو تیم از فهرست مجاز به‌جای ID عددی.
- فرم ویرایش پروژه و وظیفه و حذف/غیرفعال‌سازی عضو.
- وضعیت‌های قابل انتخاب بر اساس state machine جاری.
- نمایش موعد، اولویت، مسئول و تاریخچه تغییرات.
- نمایش پیشرفت با توضیح روش محاسبه و وضعیت وظایف.

### 7.6 پیام‌رسانی پایه وجود دارد، اما ابزار کامل گفتگو نیست

شواهد:
- API قابلیت ویرایش/حذف پیام، مدیریت شرکت‌کننده و بستن/بازکردن گفتگو دارد.
- UI فعلی فقط انتخاب گفتگو/پروژه، دریافت پیام، ارسال پیام و فایل را فراهم می‌کند.
- پیام‌ها به‌صورت on-demand بارگیری می‌شوند؛ WebSocket/Push وجود ندارد.
- UI مشتری فهرست گفتگوها را نشان می‌دهد، اما برای بازکردن هر گفتگو از همان فهرست کنترل مستقیمی ندارد و گفتگو را با انتخاب پروژه باز/ایجاد می‌کند.
- UI صفحه‌بندی پیام‌ها را ارائه نمی‌کند.

پیشنهاد:
- لیست واقعی گفتگوها با امکان بازکردن مستقیم.
- نمایش وضعیت گفتگو، آخرین پیام، زمان و unread count.
- بارگذاری تاریخچه قدیمی‌تر و کنترل صفحه‌بندی.
- کنترل بستن/بازکردن گفتگو و مدیریت شرکت‌کنندگان برای کاربران مجاز.
- نمایش خطا، وضعیت ارسال، retry و محدودیت فایل با بازخورد روشن.
- اگر تجربه real-time لازم است، نیاز محصول و هزینه WebSocket جداگانه تعریف شود؛ نباید polling فعلی را real-time معرفی کرد.

### 7.7 تجربه چندزبانه در پنل‌ها ناقص است

شواهد:
- Router و صفحات عمومی lang=fa/en را می‌شناسند.
- login/register و بعضی صفحات از تابع ترجمه استفاده می‌کنند.
- متن‌های pages/admin.php و pages/client-portal.php عمدتاً hard-coded فارسی هستند.
- عنوان‌ها و برچسب‌های بخش مدیریت نیز فارسی ثابت‌اند.

پیشنهاد:
- همه برچسب‌ها، وضعیت‌ها، پیام‌های خطا، تاریخ/عدد و جدول‌ها از لایه ترجمه استفاده کنند.
- RTL/LTR و ترتیب ستون‌ها در تمام صفحات پنل تست شوند.

### 7.8 جزئیات فرم تماس در پنل کافی نیست

شواهد:
- Admin بخش contacts فهرست و تغییر وضعیت دارد.
- ClientRequestService متد getContactMessage دارد.
- رابط جدول اطلاعات خلاصه را نشان می‌دهد؛ نمایش کامل متن پیام و جزئیات ارتباطی/تاریخچه در صفحه مستقل مشاهده نشد.

پیشنهاد:
- صفحه/Drawer جزئیات پیام با متن کامل، اطلاعات فرستنده، زمان، وضعیت و Activity.
- امکان پاسخ یا پیگیری؛ اگر پاسخ ایمیلی اضافه شد، وضعیت تحویل از پذیرش mail transport تفکیک شود.

---

## 8. فهرست اولویت‌بندی بازطراحی و تکمیل

### P0 — پیش‌نیاز یکپارچه‌سازی و صحت

1. ادغام زنجیره PRها فقط با ترتیب #13 → #14 → #15 → #16 → #17 → #18 → #19 → #20 و پس از review/CI هر مرحله.
2. تأیید Migration فاز ۲ و ۵ روی دیتابیس مقصد؛ اجرای آن‌ها در CI یا GitHub به معنی اجرای آن روی دیتابیس محلی مالک نیست.
3. تنظیم Environment Variables واقعی و حساب دیتابیس محدودشده.
4. تأیید pdo_mysql و fileinfo در PHP/XAMPP.
5. تنظیم MESSAGE_STORAGE_PATH خارج از document root و بررسی مجوز فایل‌سیستم.
6. تست واقعی ایمیل تماس و بازیابی رمز.
7. بررسی دستی جریان Client/User Linking پیش از پذیرش فضای مشتری.

### P1 — شکاف‌های عملکردی مهم

1. ساخت UI اتصال Client به User با تأیید مدیر.
2. ساخت مدیریت کاربران و مشاهده نقش‌های هر کاربر.
3. ساخت UI مدیریت Permissionهای هر Role و اتصال واقعی action role-sync.
4. ساخت UI ثبت Feedback مشتری و Moderation آن.
5. ساخت رابط تخصیص درخواست به مسئول و صفحه جزئیات درخواست.
6. ساخت UI برای category، package_feature و package_price.
7. جایگزینی JSON خام CMS با فرم‌های اختصاصی و قابل استفاده.
8. تکمیل جزئیات پروژه و مدیریت اعضا/وظایف.

### P2 — بهبود تجربه و عملیات

1. افزودن درخواست‌های من و تاریخچه وضعیت به Client Portal.
2. افزودن بازکردن مستقیم گفتگو از فهرست گفتگوها.
3. افزودن صفحه‌بندی/بارگذاری تاریخچه پیام.
4. افزودن مدیریت شرکت‌کنندگان و وضعیت گفتگو در UI.
5. افزودن جزئیات پیام تماس و تاریخچه پیگیری.
6. تولید گزینه‌های وضعیت بر اساس transitionهای مجاز.
7. جایگزینی فیلدهای ID عددی با Select/Autocomplete.
8. تکمیل ترجمه فارسی/انگلیسی پنل‌ها.
9. بهبود حالت‌های Loading، Empty، Error، Success، Disabled و Retry.
10. بازبینی دسترس‌پذیری، focus، keyboard navigation و فرم‌ها.

### P3 — کیفیت بصری و یکپارچگی Design System

1. یکسان‌سازی ساختار Layout پنل Admin و Client Portal با Design System سایت.
2. تعریف الگوی استاندارد Table، Filter، Pagination، Form، Modal/Drawer، Status Badge و Toast.
3. طراحی responsive واقعی برای صفحات مدیریتی، نه صرفاً overflow جدول.
4. بررسی خوانایی RTL/LTR، تراکم اطلاعات، سلسله‌مراتب بصری و فضای خالی.
5. هماهنگ‌سازی تایپوگرافی، رنگ‌ها، radius، border و focus state با tokens موجود در assets/css/setting.css.
6. اجرای تست بصری واقعی در موبایل، تبلت و دسکتاپ؛ اسکرین‌شات CI به‌تنهایی تأیید طراحی نهایی نیست.

---

## 9. وضعیت تست و QA

### شواهد CI

آخرین Run بررسی‌شده:
- Run: 46695607689
- Branch: feature/phase-8-admin-portal
- Commit: a00f7383eeec736b165b846bb5df04631f1abb44
- نتیجه کلی: Success
- Job lint-and-test: Success
- Job mariadb-integration: Success

Workflow در .github/workflows/php-lint.yml شامل:
- npm ci، npm audit و npm run build
- Composer install، composer audit، PHP lint و PHPUnit
- Import Schema روی MariaDB 10.4.32
- اجرای Migrationهای Phase 2 و Phase 5 در دیتابیس disposable CI
- HTTP/API smoke روی PHP built-in server
- تست‌های Playwright/Chromium در عرض‌های 390، 768 و 1440 پیکسل

گزارش فاز ۸ 77 تست PHPUnit و 141 assertion موفق را ثبت کرده است.

### مواردی که CI اثبات نمی‌کند

- اجرای صحیح روی Windows XAMPP/Apache و NTFS.
- تحویل واقعی ایمیل SMTP/mail transport.
- کارکرد واقعی MESSAGE_STORAGE_PATH و Backup فایل‌ها روی سیستم مالک.
- HTTPS و reverse proxy و HSTS محیط Production.
- تست کامل Firefox و WebKit.
- تست دسترس‌پذیری کامل.
- تست concurrency سنگین و واقعی.
- تست restore کامل دیتابیس و فایل‌های پیوست.
- بررسی بصری نهایی و پذیرش مالک.

جزئیات بیشتر در SECURITY-QA-AUDIT.md و PHASE-8-OWNER-TEST-PLAN.md شاخه فاز ۸ موجود است.

---

## 10. تصمیم پیشنهادی برای شروع بازطراحی

بازطراحی را از کل سایت به‌صورت یک‌باره شروع نکنیم. ترتیب منطقی:

1. **تثبیت زنجیره Backend:** بررسی نهایی و ادغام مرحله‌ای PRها طبق وابستگی؛ تا وقتی کد فاز ۸ در main نیست، توسعه UI بر مبنای شاخه feature انجام شود یا پس از ادغام آغاز شود.
2. **تعریف IA و Navigation:** تفکیک تجربه عمومی، حساب کاربری، فضای مشتری و پنل مدیریت.
3. **طراحی و پیاده‌سازی سیستم صفحات پنل:** Layout، Sidebar/Navigation، Dashboard، Table، Filter، Form، Feedback و Responsive.
4. **تکمیل P1های عملکردی:** اتصال Client/User، کاربران و مجوزها، Feedback، جزئیات/تخصیص درخواست و فرم‌های واقعی CMS.
5. **تکمیل پروژه و پیام‌رسانی:** صفحه جزئیات پروژه، وظایف، اعضا و گفتگو.
6. **بازطراحی صفحات عمومی:** حفظ هویت Corporate و Design Tokens موجود، اما اتصال صحیح داده‌های CMS و CTAهای مسیر درخواست.
7. **QA بصری و تعاملی:** فارسی/انگلیسی، RTL/LTR، سه breakpoint، دسترس‌پذیری و مسیرهای خطا.

## 11. محدودیت‌ها و موارد خارج از ادعای این گزارش

- هیچ Migration روی دیتابیس محلی مالک اجرا نشده است.
- هیچ PR ادغام نشده است.
- هیچ کد اجرایی یا Schema تغییر داده نشده است.
- این گزارش تأیید امنیت Production یا تأیید بصری نهایی نیست.
- «کامل در feature» به معنی وجود کد و مسیرهای بررسی‌شده در شاخه فاز ۸ است؛ نه تضمین کارکرد در محیط واقعی مالک.
- هر موردی که فقط از مستندات برداشت شده و در کد تأیید نشده باشد، به‌عنوان قابلیت قطعی اعلام نشده است.

---

## 12. نتیجه نهایی

Backend توسعه‌یافته فازهای ۱ تا ۸ از نظر دامنه قابلیت‌ها گسترده است و برای بسیاری از آن‌ها UI پایه وجود دارد. مسئله اصلی این نیست که کل Frontend وجود ندارد؛ مسئله این است که **رابط‌های موجود، به‌ویژه پنل مدیریت و فضای مشتری، هنوز همه عملیات Backend را پوشش نمی‌دهند و بعضی بخش‌ها از نظر UX در حد ابزار توسعه/مدیریت اولیه‌اند.**

مهم‌ترین اولویت پیش از بازطراحی عمیق:
1. روشن‌کردن وضعیت ادغام زنجیره PRها؛
2. رفع شکاف Client/User Linking؛
3. تکمیل مدیریت کاربران و مجوزهای نقش؛
4. تبدیل CMS مبتنی بر JSON به فرم‌های واقعی؛
5. تکمیل گردش‌کار درخواست و صفحه جزئیات پروژه؛
6. تکمیل تجربه مشتری و پیام‌رسانی.

این گزارش مبنای رودمپ بازطراحی UI/UX و تکمیل قابلیت‌های ناقص خواهد بود.
