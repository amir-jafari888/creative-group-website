# راه‌اندازی فاز ۷ — گفتگوها و پیام‌رسانی

## دامنه

فاز ۷ یک API احراز هویت‌شده برای گفتگوهای متصل به پروژه یا درخواست، شرکت‌کنندگان، پیام‌های متنی، یادداشت داخلی تیم، وضعیت خوانده‌شدن و پیوست امن ارائه می‌کند. رابط کاربری گفتگوها در فاز ۸ ساخته می‌شود.

جداول موجود Schema استفاده می‌شوند:
- `conversations`
- `conversation_participants`
- `messages`
- `message_attachments`

مجوزهای موجود `messages.view` و `messages.manage` استفاده می‌شوند؛ Migration جدید فاز ۷ لازم نیست.

## پیش‌نیاز محیط

- PHP 8.1+ با PDO، `pdo_mysql` و `fileinfo`
- MariaDB 10.4+
- اجرای Migration فاز ۵: `PHASE-5-MIGRATION.sql` برای اتصال امن حساب مشتری به `clients.user_id`
- یک مسیر دائمی و خارج از `DOCUMENT_ROOT` برای پیوست‌ها

در Environment سرور مقدار `MESSAGE_STORAGE_PATH` را به مسیر مطلق خارج از public web root تنظیم کن. مثال ویندوز:

```dotenv
MESSAGE_STORAGE_PATH=C:\ctg-private\message-attachments
```

در محیط Production، خالی بودن این متغیر باعث رد عملیات پیوست می‌شود؛ برنامه دیگر فایل‌های دائمی را بی‌صدا در پوشه موقت سیستم ذخیره نمی‌کند. در Development می‌توان از مسیر موقت پیش‌فرض استفاده کرد. پوشه با مجوز محدود ساخته می‌شود و فایل‌ها با نام تصادفی ذخیره می‌شوند. مسیر ذخیره‌سازی نباید داخل `htdocs` یا هر document root دیگری باشد؛ سرویس در صورت تشخیص مسیر عمومی عملیات را رد می‌کند.

## API

تمام endpointها از مسیر `index.php?page=messaging-api` در دسترس‌اند. API فقط برای حساب واردشده فعال است. پاسخ‌ها JSON هستند، به‌جز دانلود فایل.

### GET

| Action | پارامترها | نتیجه |
|---|---|---|
| `conversations` | `page`, `per_page` | فهرست گفتگوهای مجاز همراه تعداد پیام و unread count |
| `conversation` | `conversation_id` | جزئیات گفتگو و شرکت‌کنندگان |
| `messages` | `conversation_id`, `page`, `per_page` | پیام‌های گفتگو به ترتیب زمانی صعودی؛ همراه metadata پیوست |
| `download-attachment` | `attachment_id` | دانلود کنترل‌شده پیوست |

مثال:

```text
GET /my-project/index.php?page=messaging-api&action=conversations
GET /my-project/index.php?page=messaging-api&action=messages&conversation_id=12&page=1&per_page=30
```

### POST

برای همه عملیات POST توکن CSRF الزامی است. توکن را از Session فرم واردشده دریافت کن و در Header با نام `X-CSRF-Token` بفرست؛ فرم‌های multipart می‌توانند فیلد `_csrf` نیز ارسال کنند. بدنه JSON یا form-data پذیرفته می‌شود.

| Action | فیلدها | توضیح |
|---|---|---|
| `create-conversation` | `project_id` یا `request_id`، اختیاری `title` | ایجاد یا بازیابی گفتگوی باز همان پروژه/درخواست |
| `send-message` | `conversation_id`, `body`, اختیاری `is_internal` | ارسال پیام متنی |
| `edit-message` | `message_id`, `body` | ویرایش پیام خود تا ۱۵ دقیقه |
| `delete-message` | `message_id` | حذف نرم پیام خود یا پیام توسط مدیر مجاز |
| `mark-read` | `conversation_id` | ثبت زمان مطالعه شرکت‌کننده |
| `add-participant` | `conversation_id` و دقیقاً یکی از `user_id` یا `client_id` | فقط مدیر دارای `messages.manage` |
| `remove-participant` | `conversation_id` و دقیقاً یکی از `user_id` یا `client_id` | مشتری اصلی قابل حذف نیست |
| `close-conversation` | `conversation_id` | بستن گفتگو برای مدیر مجاز |
| `reopen-conversation` | `conversation_id` | بازکردن مجدد توسط مدیر مجاز |
| `upload-attachment` | `message_id`, `file` | پیوست فایل به پیام خود |

نمونه ارسال JSON:

```http
POST /my-project/index.php?page=messaging-api
Content-Type: application/json
X-CSRF-Token: <session-csrf-token>

{"action":"send-message","conversation_id":12,"body":"سلام، وضعیت پروژه چطور است؟"}
```

نمونه upload باید با `multipart/form-data` و فیلدهای `action=upload-attachment`، `message_id`، `file` و `_csrf` ارسال شود.

## قواعد امنیتی و تجاری

- هر گفتگو دقیقاً به یک پروژه یا یک درخواست متصل است.
- برای هر پروژه/درخواست در هر لحظه یک گفتگوی باز reuse می‌شود؛ ایجاد گفتگو در transaction و با قفل ردیف پروژه/درخواست انجام می‌شود.
- هنگام ایجاد گفتگوی پروژه، مشتری و اعضای فعال پروژه به‌عنوان شرکت‌کننده اضافه می‌شوند. گفتگوی درخواست، مشتری و کاربران دارای مجوز مشاهده درخواست را اضافه می‌کند.
- مشتری فقط از طریق پروفایل متصل‌شده به حساب خود به گفتگو دسترسی دارد؛ تطبیق ایمیل به‌تنهایی مجاز نیست.
- دسترسی شرکت‌کننده و مجوز مدیریتی در سمت سرور بررسی می‌شوند؛ شناسه گفتگو یا پیام به‌تنهایی مجوز دسترسی نیست.
- پیام داخلی فقط توسط دارنده `messages.manage` ارسال می‌شود و برای هویت مشتری نمایش داده یا دانلود نمی‌شود.
- ویرایش پیام فقط برای نویسنده و تا ۱۵ دقیقه پس از ارسال مجاز است. حذف، soft delete است.
- فقط مدیر دارای `messages.manage` می‌تواند شرکت‌کننده اضافه/حذف کند یا گفتگو را ببندد/باز کند.
- گفتگو برای ارسال پیام باید باز باشد.
- پیوست‌ها حداکثر ۱۰ MiB هستند و فقط PDF، JPEG، PNG، WebP، TXT و CSV پذیرفته می‌شوند؛ MIME از محتوای فایل با Fileinfo تشخیص داده می‌شود.
- نام ذخیره‌سازی تصادفی است؛ نام اصلی فقط metadata است. مسیر واقعی فایل هرگز در API پیام‌ها افشا نمی‌شود.
- دانلود از endpoint کنترل‌شده و پس از بررسی عضویت انجام می‌شود؛ پیوست پیام داخلی برای مشتری قابل دانلود نیست.
- Rate limit: حداکثر ۶۰ عملیات نوشتن در دقیقه برای هر حساب/IP و ۱۰ upload در ساعت.
- API فعلی polling-friendly است؛ WebSocket یا push notification در این فاز پیاده‌سازی نشده است.

## پاسخ‌های خطا

- `401`: ورود لازم است.
- `403`: دسترسی کافی نیست یا کاربر شرکت‌کننده نیست.
- `409`: تعارض گردش‌کار، گفتگو بسته یا محدودیت تجاری.
- `419`: CSRF نامعتبر.
- `422`: ورودی نامعتبر.
- `429`: Rate limit.
- `503`: سرویس دیتابیس در دسترس نیست.

## تست و محدودیت راستی‌آزمایی

تست‌های PHPUnit/SQLite رفتار گفتگو، مالکیت، اعضای تیم، پیام داخلی، ویرایش/حذف، بستن گفتگو، unread count و کنترل metadata پیوست را پوشش می‌دهند. CI جایگزین تست MariaDB 10.4/XAMPP، upload واقعی HTTP، permissionهای فایل سیستم، و دانلود مرورگری نیست. این موارد باید در محیط مقصد بررسی شوند.
