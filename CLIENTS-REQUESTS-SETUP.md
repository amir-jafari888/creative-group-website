# راهنمای فاز ۵ — مشتریان، تماس و درخواست پروژه

## ذخیره فرم‌ها
- فرم تماس در `contact_messages` ذخیره می‌شود؛ ایمیل فقط اعلان مکمل است و شکست mail باعث حذف/rollback پیام نمی‌شود.
- فرم درخواست پروژه، رکورد مشتری، پیام تماس و درخواست پروژه را در یک تراکنش ایجاد می‌کند.
- مهمان‌ها بر اساس ایمیل به پروفایل موجود متصل نمی‌شوند؛ هر درخواست مهمان پروفایل جداگانه و بدون user_id می‌سازد تا جعل هویت با دانستن ایمیل ممکن نباشد.
- اگر کاربر واردشده ایمیل حساب خود را در فرم وارد کند و Migration فاز ۵ اجرا شده باشد، پروفایل به همان user_id متصل/بازیابی می‌شود.
- فرم‌ها CSRF، honeypot، محدودیت نرخ IP و submission token یک‌بارمصرف برای جلوگیری از ارسال تکراری دارند.
- خدمت باید منتشرشده و پکیج باید فعال و متعلق به همان خدمت باشد. نام، قیمت و ارز انتخاب‌شده در snapshot درخواست ذخیره می‌شوند.
- درخواست جدید با وضعیت `new` ثبت می‌شود.

## Migration لازم
قبل از فعال‌سازی اتصال حساب مشتری و ثبت بازخورد، فایل `PHASE-5-MIGRATION.sql` را روی دیتابیس `creative_technology_group` اجرا کنید. این Migration ستون nullable `clients.user_id`، unique index و FK به `users.id` اضافه می‌کند. ردیف‌های قبلی دست‌نخورده و بدون اتصال باقی می‌مانند. اسکریپت برای اجرای مجدد ایمن طراحی شده است.
تا قبل از اجرای Migration، درخواست‌های عمومی همچنان ذخیره می‌شوند، اما پروفایل‌ها به حساب‌ها وصل نمی‌شوند و ثبت بازخورد از طریق حساب کاربری در دسترس نخواهد بود.

## API سرویس مدیریتی
سرویس `ClientRequestService` با PDO و تنظیمات ساخته می‌شود:
- `createClient(actorId, data)`, `getClient(actorId, id)`, `listClients(actorId, page, perPage, search)` با `clients.manage`/`clients.view`
- `updateClient(actorId, clientId, data)` و `archiveClient(actorId, clientId)` با `clients.manage`
- `linkClientToUser(actorId, clientId, userId)` با `clients.manage`؛ فقط بعد از بررسی هویت مشتری توسط تیم اجرا شود. ایمیل حساب و پروفایل باید برابر باشد.
- `getContactMessage(actorId, id)`, `listContactMessages(actorId, page, perPage, status)` با `messages.view`
- `updateContactMessage(actorId, id, status, assignedTo)` با `messages.manage`
- `getRequest(actorId, id)`, `listRequests(actorId, page, perPage, status)` با `requests.view`
- `transitionRequest(actorId, id, nextStatus)` و `assignRequest(actorId, id, assigneeId)` با `requests.manage`
- `submitFeedback(actorId, projectId, rating, comment)` فقط برای حسابی که با `clients.user_id` به پروفایل مالک پروژه تکمیل‌شده متصل است؛ هر پروژه فقط یک بازخورد از مشتری می‌پذیرد و امتیاز ۱ تا ۵ است.
- `getFeedback(actorId, id)`, `listFeedback(actorId, ...)` و `moderateFeedback(actorId, id, status)` با `testimonials.manage`

## گردش‌کار درخواست
`new -> reviewing -> quoted -> accepted` یا `rejected`. از `reviewing` نیز می‌توان مستقیماً پذیرفت/رد کرد. درخواست پذیرفته‌شده فقط می‌تواند لغو شود؛ وضعیت‌های نهایی رد/لغو دوباره باز نمی‌شوند. تغییر وضعیت با مقدار وضعیت قبلی در UPDATE محافظت می‌شود تا رقابت هم‌زمان دو اپراتور، وضعیت را بی‌صدا overwrite نکند. درخواست پذیرفته‌شده در فاز ۶ به پروژه تبدیل می‌شود.

## اعلان‌ها
اعلان تیم برای درخواست جدید و اعلان مشتری برای quote/accept/reject از `mail()` استفاده می‌کنند. ارسال best-effort است؛ جدول صف اعلان در Schema فعلی وجود ندارد و نتیجه mail تحویل قطعی ایمیل را تضمین نمی‌کند. تنظیمات لازم: `CONTACT_TO_EMAIL` و `CONTACT_FROM_EMAIL`.

## محدودیت‌ها و تست محیط
- UI پنل مدیریت در فاز ۸ است؛ این فاز Repository/Service مدیریتی و فرم عمومی را آماده می‌کند.
- جدول `clients` در Schema اولیه `user_id` نداشت؛ Migration مستقل بالا این ارتباط را اضافه می‌کند.
- اتصال MariaDB 10.4/XAMPP، اجرای Migration، تست HTTP، تست ایمیل واقعی و بررسی رکوردهای واقعی باید در محیط مالک پروژه انجام شوند.
- اجرای موفق SQLite در CI جایگزین تست MariaDB نیست.
