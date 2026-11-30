<?php
declare(strict_types=1);

final class AuthController
{
    public static function handle(string $page, string $method, array $config): void
    {
        if ($method !== 'POST') return;
        $routes = ['register', 'login', 'logout', 'forgot-password', 'reset-password', 'change-password'];
        if (!in_array($page, $routes, true)) return;

        $lang = ($_POST['lang'] ?? $_GET['lang'] ?? 'fa') === 'en' ? 'en' : 'fa';
        $url = static fn (string $target): string => '?' . http_build_query(['page' => $target, 'lang' => $lang]);
        $fail = static function (string $target, string $message) use ($url): never {
            $_SESSION['auth_flash'] = ['type' => 'error', 'message' => $message];
            header('Location: ' . $url($target), true, 303);
            exit;
        };

        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $fail($page === 'logout' ? 'login' : $page, 'درخواست معتبر نیست. صفحه را تازه‌سازی و دوباره تلاش کنید.');
        }

        try {
            if ($page === 'register') {
                if (!RateLimiter::allow('auth-register:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 3600)) {
                    $fail('register', 'تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.');
                }
                $service = new AuthService(DatabaseManager::connection(), $config);
                $name = Validator::string($_POST['full_name'] ?? null, 150);
                $email = Validator::email($_POST['email'] ?? null);
                $password = $_POST['password'] ?? null;
                $confirmation = $_POST['password_confirmation'] ?? null;
                if ($name === null || $email === null || !is_string($password) || $password !== $confirmation) {
                    $fail('register', 'اطلاعات واردشده معتبر نیست یا رمزها یکسان نیستند.');
                }
                $id = $service->register($name, $email, $password);
                session_regenerate_id(true);
                $_SESSION['auth_user_id'] = $id;
                $_SESSION['auth_session_version'] = 0;
                $_SESSION['auth_authenticated_at'] = time();
                $_SESSION['auth_last_activity'] = time();
                $_SESSION['auth_flash'] = ['type' => 'success', 'message' => 'حساب کاربری با موفقیت ایجاد شد.'];
                header('Location: ' . $url('account'), true, 303);
                exit;
            }

            if ($page === 'login') {
                $service = new AuthService(DatabaseManager::connection(), $config);
                $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                $user = $service->login($email, $password);
                if ($user === null) $fail('login', 'اطلاعات ورود معتبر نیست یا حساب موقتاً در دسترس نیست.');
                session_regenerate_id(true);
                $_SESSION['auth_user_id'] = $user['id'];
                $_SESSION['auth_session_version'] = $user['session_version'];
                $_SESSION['auth_authenticated_at'] = time();
                $_SESSION['auth_last_activity'] = time();
                $_SESSION['auth_flash'] = ['type' => 'success', 'message' => 'با موفقیت وارد شدید.'];
                header('Location: ' . $url('account'), true, 303);
                exit;
            }

            if ($page === 'logout') {
                $userId = is_int($_SESSION['auth_user_id'] ?? null) ? $_SESSION['auth_user_id'] : null;
                AuthenticationMiddleware::clear();
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', [
                        'expires' => time() - 42000,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => $params['samesite'] ?? 'Lax',
                    ]);
                }
                session_destroy();
                if ($userId !== null) ActivityLogService::record($userId, 'auth.logout', 'User logged out');
                header('Location: ' . $url('login'), true, 303);
                exit;
            }

            if ($page === 'forgot-password') {
                $service = new AuthService(DatabaseManager::connection(), $config);
                $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
                $service->requestPasswordReset($email);
                $_SESSION['auth_flash'] = ['type' => 'success', 'message' => 'اگر حساب فعالی با این ایمیل وجود داشته باشد، دستورالعمل بازیابی ارسال خواهد شد.'];
                header('Location: ' . $url('forgot-password'), true, 303);
                exit;
            }

            if ($page === 'reset-password') {
                if (!RateLimiter::allow('auth-reset-submit:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 20, 900)) {
                    $fail('forgot-password', 'تعداد تلاش‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.');
                }
                $service = new AuthService(DatabaseManager::connection(), $config);
                $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
                if ($password !== $confirmation) $fail('forgot-password', 'رمزهای عبور یکسان نیستند؛ لینک بازیابی را دوباره باز کنید.');
                if (!$service->resetPassword($token, $password)) $fail('forgot-password', 'لینک بازیابی نامعتبر یا منقضی شده است.');
                AuthenticationMiddleware::clear();
                session_regenerate_id(true);
                $_SESSION['auth_flash'] = ['type' => 'success', 'message' => 'رمز عبور تغییر کرد. اکنون وارد شوید.'];
                header('Location: ' . $url('login'), true, 303);
                exit;
            }

            if ($page === 'change-password') {
                $service = new AuthService(DatabaseManager::connection(), $config);
                $user = AuthenticationMiddleware::user($config);
                if ($user === null) $fail('login', 'برای ادامه ابتدا وارد حساب شوید.');
                $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
                $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
                $confirmation = is_string($_POST['new_password_confirmation'] ?? null) ? $_POST['new_password_confirmation'] : '';
                if ($new !== $confirmation) $fail('account', 'رمز جدید و تکرار آن یکسان نیستند.');
                if (!$service->changePassword($user['id'], $current, $new)) $fail('account', 'رمز فعلی صحیح نیست.');
                AuthenticationMiddleware::clear();
                session_regenerate_id(true);
                $_SESSION['auth_flash'] = ['type' => 'success', 'message' => 'رمز تغییر کرد؛ برای ادامه دوباره وارد شوید.'];
                header('Location: ' . $url('login'), true, 303);
                exit;
            }
        } catch (InvalidArgumentException $exception) {
            $fail($page === 'reset-password' ? 'forgot-password' : ($page === 'change-password' ? 'account' : $page), $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[CTG][auth] Request failed: ' . $exception::class);
            $fail($page === 'reset-password' ? 'forgot-password' : ($page === 'change-password' ? 'account' : $page), 'در حال حاضر انجام درخواست ممکن نیست. کمی بعد دوباره تلاش کنید.');
        }
    }
}
