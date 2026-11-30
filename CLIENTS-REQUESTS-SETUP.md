# راهنمای فاز ۵ — مشتریان، تماس و درخواست پروژه

## ذخیره فرم‌ها
- فرم تماس در `contact_messages` ذخیره می‌شود؛ ارسال ایمیل فقط اعلان مکمل است.
- فرم درخواست پروژه، مشتری را با ایمیل در `clients` پیدا می‌کند یا ایجاد می‌کند و سپس پیام تماس و درخواست را در یک تراکنش ثبت می‌کند.
- درخواست‌ها با وضعیت اولیه `new` ساخته می‌شوند.
- پکیج باید فعال و متعلق به خدمت منتشرشده انتخابی باشد؛ نام/قیمت/ارز انتخاب‌شده در snapshot درخواست ذخیره می‌شود.
- فرم‌ها از CSRF، honeypot و محدودیت نرخ IP استفاده می‌کنند.

## API سرویس مدیریتی
سرویس `ClientRequestService` از PDO و تنظیمات استفاده می‌کند:
- `listClients(actorId, page, perPage, search)` با `clients.view`
- `updateClient(actorId, clientId, data)` با `clients.manage`
- `listContactMessages(actorId, page, perPage, status)` با `messages.view`
- `updateContactMessage(actorId, id, status, assignedTo)` با `messages.manage`
- `listRequests(actorId, page, perPage, status)` با `requests.view`
- `transitionRequest(actorId, id, nextStatus)` و `assignRequest(actorId, id, assigneeId)` با `requests.manage`
- `submitFeedback(actorId, projectId, rating, comment)` فقط برای کاربر فعالی که ایمیل حسابش با ایمیل مشتری منطبق است و پروژه تکمیل‌شده متعلق به همان مشتری است.
- `listFeedback(actorId, ...)` و `moderateFeedback(actorId, id, status)` با `testimonials.manage`

## گردش‌کار درخواست
`new -> reviewing -> quoted -> accepted` یا `rejected`. درخواست پذیرفته‌شده در فاز ۶ به پروژه تبدیل می‌شود. درخواست پذیرفته‌شده فقط می‌تواند لغو شود؛ وضعیت‌های نهایی رد/لغو دوباره باز نمی‌شوند. اعلان ایمیل برای تیم و مشتری best-effort است و نتیجه ایمیل مانع ثبت داده نمی‌شود.

## Schema
از جدول‌های موجود `clients`, `contact_messages`, `project_requests`, `client_feedback`, `services`, `service_packages`, `package_prices`, `currencies`, `users`, `projects` استفاده می‌شود. Migration لازم نیست و هیچ Schemaای تغییر نکرده است.

## محدودیت‌ها و تست محیط
- UI پنل مدیریت در فاز ۸ است؛ این فاز Service/Repositoryهای مدیریتی را فراهم می‌کند.
- اتصال حساب به پروفایل مشتری فعلاً با تطبیق ایمیل موجود انجام می‌شود؛ ستون user_id در جدول clients وجود ندارد و Schema دستکاری نشده است.
- اعلان‌ها از `mail()` و تنظیمات `CONTACT_TO_EMAIL` و `CONTACT_FROM_EMAIL` استفاده می‌کنند؛ جدول/صف اعلان وجود ندارد.
- اجرای MariaDB/XAMPP، تست HTTP و تحویل واقعی ایمیل باید در محیط مالک پروژه تأیید شود.
