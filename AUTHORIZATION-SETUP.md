# راهنمای استفاده از RBAC

## اصل امنیتی
تمام کنترل‌ها باید در سمت سرور و در Controller/Service انجام شوند. مخفی‌کردن لینک یا دکمه در رابط کاربری کنترل دسترسی نیست.

## کنترل یک مجوز
پس از دریافت کاربر معتبر:

```php
$authUser = AuthenticationMiddleware::user($config);

AuthorizationMiddleware::requirePermission(
    $authUser,
    'projects.manage',
    $pageUrl('login')
);
```

## کنترل چند مجوز
- `requireAnyPermission($user, ['projects.view', 'projects.manage'])`: داشتن حداقل یکی کافی است.
- `requireAllPermissions($user, ['projects.view', 'projects.manage'])`: داشتن همه لازم است.

فهرست خالی به‌صورت پیش‌فرض رد می‌شود.

## سرویس مدیریت نقش و مجوز
این سرویس تمام عملیات مدیریتی را با مجوز `roles.manage` محافظت می‌کند:

```php
$rbac = new RoleManagementService(DatabaseManager::connection());

$roles = $rbac->listRoles((int) $authUser['id']);
$permissions = $rbac->listPermissions((int) $authUser['id']);

$rbac->assignRoleToUser(
    (int) $authUser['id'],
    $targetUserId,
    $roleId
);
```

متدهای در دسترس:
- `listRoles(actorUserId)`
- `listPermissions(actorUserId)`
- `permissionsForRole(actorUserId, roleId)`
- `rolesForUser(actorUserId, targetUserId)`
- `createRole(actorUserId, name, displayName, description)`
- `createPermission(actorUserId, name, displayName, description)`
- `assignRoleToUser(actorUserId, targetUserId, roleId)`
- `revokeRoleFromUser(actorUserId, targetUserId, roleId)`
- `syncRolePermissions(actorUserId, roleId, permissionIds)`

**مهم:** `actorUserId` باید از `$authUser['id']` که سمت سرور از Session به دست آمده گرفته شود، نه از ورودی کاربر.

## سیاست تجمیع
مجوزها از تمام نقش‌های متصل به کاربر جمع می‌شوند (Union). اگر حداقل یک نقش مجوز دقیق موردنیاز را داشته باشد، دسترسی مجاز است. هیچ wildcard و هیچ دسترسی ضمنی وجود ندارد. کاربر فاقد نقش، هیچ مجوزی ندارد.

## محدودیت‌های حفاظتی
- ثبت‌نام عمومی فقط نقش `customer` را از سمت سرور می‌گیرد.
- آخرین تخصیص `super_admin` به کاربر فعال قابل لغو نیست.
- نقش `super_admin` باید مجوز `roles.manage` را حفظ کند.
- عامل عملیات نمی‌تواند آخرین دسترسی مدیریتی خودش را با تغییر نقش/مجوز از بین ببرد.
- تغییرات مدیریتی در `activity_logs` ثبت می‌شوند.
- RBAC جایگزین بررسی مالکیت منبع نیست؛ مثلاً برای پروژه باید علاوه بر مجوز، تعلق پروژه به مشتری نیز بررسی شود.
