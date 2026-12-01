# راه‌اندازی حساب دیتابیس برنامه

برنامه نباید با حساب مدیریتی `root` یا حساب مورد استفاده phpMyAdmin به MariaDB وصل شود.

## ساخت حساب اختصاصی

دستور زیر نمونه است. رمز قوی و منحصربه‌فرد انتخاب کن و مقدار نمونه را جایگزین کن. این فایل عمداً رمز واقعی ندارد.

```sql
CREATE USER 'creative_group_app'@'127.0.0.1'
IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_PASSWORD';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `creative_technology_group`.*
TO 'creative_group_app'@'127.0.0.1';

FLUSH PRIVILEGES;
```

این سطح دسترسی برای اجرای برنامه در فازهای فعلی کافی است. دسترسی‌های DDL مانند `CREATE`, `ALTER`, `DROP` و `INDEX` به حساب Runtime داده نمی‌شود. Migrationهای آینده باید با حساب مدیریتی جداگانه و به‌صورت دستی/کنترل‌شده اجرا شوند.

اگر PHP از طریق TCP به `127.0.0.1` وصل نمی‌شود، host حساب را با host واقعی اتصال هماهنگ کن؛ در MariaDB مقدار `localhost` و `127.0.0.1` الزاماً یک حساب یکسان نیستند.

## تنظیم Environment

متغیرهای زیر را در محیط Apache/PHP تنظیم کن؛ رمز را در Git یا فایل عمومی پروژه قرار نده:

- `DB_HOST=127.0.0.1`
- `DB_PORT=3306`
- `DB_NAME=creative_technology_group`
- `DB_USER=creative_group_app`
- `DB_PASSWORD=<your-secret>`

## بررسی افزونه

در همان PHP runtime که Apache/XAMPP استفاده می‌کند، افزونه `pdo_mysql` باید فعال باشد. صرف نصب PHP یا وجود phpMyAdmin این موضوع را ثابت نمی‌کند.
