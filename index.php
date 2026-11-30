<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/Core/AssetLoader.php';

$assets = new AssetLoader($config);
$lang = ($_GET['lang'] ?? 'fa') === 'en' ? 'en' : 'fa';
$isEn = $lang === 'en';
$dir = $isEn ? 'ltr' : 'rtl';
$t = static fn (string $fa, string $en): string => $isEn ? $en : $fa;

// Public CMS reads are lazy and never block pages when the database is not configured.
$catalogServices = $catalogPackages = $catalogPortfolio = $catalogTestimonials = [];
$dbConfig = $config['database'] ?? [];
if (in_array($_GET['page'] ?? 'home', ['home', 'services', 'portfolio'], true)
    && !empty($dbConfig['host']) && !empty($dbConfig['name']) && !empty($dbConfig['user'])) {
    try {
        $publicContent = new PublicContentService(DatabaseManager::connection());
        $catalogServices = $publicContent->services();
        $catalogPackages = $publicContent->packages();
        $catalogPortfolio = $publicContent->portfolio();
        $catalogTestimonials = $publicContent->testimonials();
    } catch (Throwable $exception) {
        error_log('[CTG][cms] Public content read failed: ' . $exception::class);
    }
}

$allowedPages = ['home', 'services', 'about', 'portfolio', 'contact', 'register', 'login', 'logout', 'forgot-password', 'reset-password', 'account', 'change-password'];
$requestedPage = $_GET['page'] ?? 'home';
$pageIsValid = is_string($requestedPage) && in_array($requestedPage, $allowedPages, true);
$page = $pageIsValid ? $requestedPage : 'home';
if (!$pageIsValid) http_response_code(404);

$pageUrl = static fn (string $target): string => '?' . http_build_query(['page' => $target, 'lang' => $lang]);
$languageUrl = static fn (string $target): string => '?' . http_build_query(['page' => $page, 'lang' => $target]);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

if ($page === 'change-password' && $method === 'GET') { header('Location: ?page=account&lang=' . $lang, true, 303); exit; }
AuthController::handle($page, $method, $config);

$authUser = AuthenticationMiddleware::user($config);
if ($page === 'reset-password' && !headers_sent()) header('Referrer-Policy: no-referrer');

if ($method === 'POST') {
    if ($page !== 'contact') {
        http_response_code(405);
        header('Allow: GET');
        exit;
    }

    $flash = 'invalid';
    if (!Csrf::verify($_POST['_csrf'] ?? null)) {
        $flash = 'csrf';
    } elseif (!RateLimiter::allow('contact:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 900)) {
        $flash = 'rate';
    } elseif (Validator::string($_POST['website'] ?? '', 200) !== null) {
        $flash = 'sent';
    } else {
        $payload = [
            'name' => Validator::string($_POST['name'] ?? null, 100),
            'email' => Validator::email($_POST['email'] ?? null),
            'subject' => Validator::string($_POST['subject'] ?? null, 150),
            'message' => Validator::string($_POST['message'] ?? null, 5000),
        ];

        if (in_array(null, $payload, true)) {
            $flash = 'invalid';
        } else {
            try {
                $flash = ContactService::send($payload, $config) ? 'sent' : 'mail_config';
            } catch (Throwable $exception) {
                error_log('[CTG] Contact delivery failed: ' . $exception->getMessage());
                $flash = 'send_error';
            }
        }
    }

    $_SESSION['contact_flash'] = $flash;
    header('Location: ' . $pageUrl('contact') . '#contact-form', true, 303);
    exit;
}

$authFlash = $_SESSION['auth_flash'] ?? null;
unset($_SESSION['auth_flash']);
$contactFlash = $_SESSION['contact_flash'] ?? null;
unset($_SESSION['contact_flash']);
$csrfToken = Csrf::token();

$pageMeta = [
    'home' => [$t('Creative Technology Group | ایده را به تجربه تبدیل می‌کنیم', 'Creative Technology Group | Ideas into meaningful experiences'), $t('همراه خلاق شما در طراحی، فناوری، هویت بصری و تولید محتوای دیجیتال.', 'A creative partner for digital experiences, technology, brand identity and content production.')],
    'services' => [$t('خدمات | Creative Technology Group', 'Services | Creative Technology Group'), $t('چهار حوزه تخصصی برای تبدیل ایده به تجربه و محصول.', 'Four connected disciplines for turning ideas into meaningful experiences.')],
    'about' => [$t('درباره ما | Creative Technology Group', 'About | Creative Technology Group'), $t('رویکرد و شیوه همکاری Creative Technology Group.', 'The thinking and collaborative approach behind Creative Technology Group.')],
    'portfolio' => [$t('نمونه‌کارها | Creative Technology Group', 'Work | Creative Technology Group'), $t('فضایی برای پروژه‌های واقعی و مطالعات موردی مجموعه.', 'A home for verified projects and case studies.')],
    'contact' => [$t('تماس | Creative Technology Group', 'Contact | Creative Technology Group'), $t('برای شروع یک همکاری خلاقانه با ما در ارتباط باشید.', 'Start a conversation about your next project.')],
    'register' => [$t('ثبت‌نام | Creative Technology Group', 'Create account | Creative Technology Group'), $t('ایجاد حساب کاربری.', 'Create your account.')],
    'login' => [$t('ورود | Creative Technology Group', 'Sign in | Creative Technology Group'), $t('ورود به حساب کاربری.', 'Sign in to your account.')],
    'logout' => [$t('خروج | Creative Technology Group', 'Sign out | Creative Technology Group'), $t('خروج از حساب کاربری.', 'Sign out of your account.')],
    'forgot-password' => [$t('بازیابی رمز عبور | Creative Technology Group', 'Password recovery | Creative Technology Group'), $t('درخواست لینک بازیابی رمز عبور.', 'Request a password reset link.')],
    'reset-password' => [$t('تنظیم رمز جدید | Creative Technology Group', 'Set a new password | Creative Technology Group'), $t('تنظیم رمز عبور جدید.', 'Set a new password.')],
    'account' => [$t('حساب کاربری | Creative Technology Group', 'My account | Creative Technology Group'), $t('مدیریت حساب کاربری.', 'Manage your account.')],
];
[$pageTitle, $pageDescription] = $pageMeta[$page];
?><!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<meta name="theme-color" content="#0e0e10">
<meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<meta property="og:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
<?= $assets->renderStylesheet('assets/css/main.css') ?>
</head>
<body class="<?= $isEn ? 'lang-en' : 'lang-fa' ?> page-<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>">
<div class="site-shell">
<?php require __DIR__ . '/partials/header.php'; ?>
<main id="main-content">
<?php
if ($page === 'home') {
    require __DIR__ . '/pages/home.php';
} else {
    require __DIR__ . '/pages/' . $page . '.php';
}
?>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
</div>
<?= $assets->renderScripts('assets/js/main.js') ?>
</body>
</html>
