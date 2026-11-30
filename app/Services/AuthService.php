<?php
declare(strict_types=1);

final class AuthService
{
    private const LOGIN_LIMIT = 5;
    private const LOGIN_LOCK_MINUTES = 15;
    private const RESET_TOKEN_MINUTES = 60;
    private UserRepository $users;

    public function __construct(private readonly PDO $pdo, private readonly array $config)
    {
        $this->users = new UserRepository($pdo);
    }

    public function register(string $name, string $email, string $password): int
    {
        $name = trim($name);
        $email = self::normalizeEmail($email);
        PasswordPolicy::assertValid($password);

        if ($name === '' || preg_match_all('/./us', $name) > 150) {
            throw new InvalidArgumentException('نام واردشده معتبر نیست.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new InvalidArgumentException('ایمیل واردشده معتبر نیست.');
        }

        try {
            $id = DatabaseManager::transaction(function (PDO $pdo) use ($name, $email, $password): int {
                $userId = (new UserRepository($pdo))->create(
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT)
                );
                // Public registrations always receive the least-privileged customer role.
                // User creation and role assignment must succeed or roll back together.
                (new RoleRepository($pdo))->assignRoleByName($userId, 'customer');
                return $userId;
            });
            ActivityLogService::record($id, 'auth.register', 'Account registered');
            return $id;
        } catch (DatabaseException $exception) {
            $previous = $exception->getPrevious();
            if ($previous instanceof PDOException && $previous->getCode() === '23000') {
                throw new InvalidArgumentException('امکان ثبت‌نام با این اطلاعات وجود ندارد.');
            }
            throw $exception;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('امکان ثبت‌نام با این اطلاعات وجود ندارد.');
            }
            throw $exception;
        }
    }

    public function login(string $email, string $password): ?array
    {
        $email = self::normalizeEmail($email);
        $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? null, FILTER_VALIDATE_IP) ?: 'unknown';
        $emailKey = hash('sha256', $email);

        if (!RateLimiter::allow('auth-login-ip:' . $ip, 30, 900)
            || !RateLimiter::allow('auth-login-email:' . $emailKey, 10, 900)) {
            ActivityLogService::record(null, 'auth.login_rate_limited', 'Login rate limit reached');
            return null;
        }

        // Generate a dummy hash on every attempt so unknown and known accounts
        // pay the same PASSWORD_DEFAULT hashing cost before password_verify().
        $dummyHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $user = $this->users->findByEmail($email);
        $hash = is_array($user) ? (string) $user['password_hash'] : $dummyHash;
        $passwordValid = password_verify($password, $hash);

        if ($user === null || !$passwordValid || $user['status'] !== 'active') {
            if ($user !== null) {
                $this->users->recordFailedLogin((int) $user['id'], self::LOGIN_LIMIT, self::LOGIN_LOCK_MINUTES);
            }
            ActivityLogService::record($user === null ? null : (int) $user['id'], 'auth.login_failed', 'Invalid credentials or unavailable account');
            return null;
        }

        if ($user['locked_until'] !== null && strtotime((string) $user['locked_until'] . ' UTC') > time()) {
            ActivityLogService::record((int) $user['id'], 'auth.login_locked', 'Login attempted while account locked');
            return null;
        }

        $this->users->clearFailedLogins((int) $user['id']);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
            $user['session_version'] = (int) $user['session_version'] + 1;
        }

        ActivityLogService::record((int) $user['id'], 'auth.login_success', 'User logged in');
        return [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'email' => (string) $user['email'],
            'session_version' => (int) $user['session_version'],
        ];
    }

    public function requestPasswordReset(string $email): void
    {
        $email = self::normalizeEmail($email);
        $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? null, FILTER_VALIDATE_IP) ?: 'unknown';
        if (!RateLimiter::allow('auth-reset-ip:' . $ip, 5, 3600)
            || !RateLimiter::allow('auth-reset-email:' . hash('sha256', $email), 3, 3600)) {
            ActivityLogService::record(null, 'auth.reset_rate_limited', 'Password reset rate limit reached');
            return;
        }

        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->users->findByEmail($email) : null;
        if ($user === null || $user['status'] !== 'active') {
            ActivityLogService::record(null, 'auth.reset_requested', 'Password reset request processed');
            return;
        }

        $publicUrl = rtrim((string) ($this->config['auth']['public_url'] ?? ''), '/');
        $sender = (string) ($this->config['contact']['sender'] ?? '');
        $urlParts = parse_url($publicUrl);
        $secureUrl = is_array($urlParts) && isset($urlParts['host'])
            && in_array($urlParts['scheme'] ?? '', ['http', 'https'], true)
            && !isset($urlParts['user']) && !isset($urlParts['pass'])
            && (($this->config['environment'] ?? 'production') !== 'production' || ($urlParts['scheme'] ?? '') === 'https');
        if (!filter_var($publicUrl, FILTER_VALIDATE_URL) || !$secureUrl || !filter_var($sender, FILTER_VALIDATE_EMAIL)) {
            error_log('[CTG][auth] Password reset email is not configured; set APP_PUBLIC_URL and CONTACT_FROM_EMAIL.');
            return;
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        DatabaseManager::transaction(function () use ($user, $tokenHash): void {
            $this->users->invalidateResetTokens((int) $user['id']);
            $this->users->createResetToken((int) $user['id'], $tokenHash, self::RESET_TOKEN_MINUTES);
        });

        $query = http_build_query(['page' => 'reset-password', 'token' => $rawToken]);
        $resetUrl = $publicUrl . '/?' . $query;
        $subject = '=?UTF-8?B?' . base64_encode('بازیابی رمز عبور Creative Group') . '?=';
        $body = "برای تنظیم رمز عبور جدید، لینک زیر را حداکثر تا ۶۰ دقیقه باز کنید:\r\n\r\n"
            . $resetUrl . "\r\n\r\nاگر این درخواست از طرف شما نبوده، این پیام را نادیده بگیرید.";
        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: Creative Technology Group <' . $sender . '>',
            'X-Mailer: PHP/' . PHP_VERSION,
        ]);

        if (!mail($email, $subject, $body, $headers)) {
            error_log('[CTG][auth] Password reset mail transport rejected the message.');
            ActivityLogService::record((int) $user['id'], 'auth.reset_delivery_failed', 'Reset email delivery failed');
            return;
        }

        ActivityLogService::record((int) $user['id'], 'auth.reset_requested', 'Password reset email accepted by local mail transport');
    }

    public function resetPassword(string $rawToken, string $password): bool
    {
        PasswordPolicy::assertValid($password);
        if (!preg_match('/^[a-f0-9]{64}$/D', $rawToken)) return false;

        $token = $this->users->findValidResetToken(hash('sha256', $rawToken));
        if ($token === null) return false;

        $success = $this->users->consumeResetToken(
            (int) $token['id'],
            (int) $token['user_id'],
            password_hash($password, PASSWORD_DEFAULT)
        );

        if ($success) {
            ActivityLogService::record((int) $token['user_id'], 'auth.password_reset', 'Password reset completed');
        }
        return $success;
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        PasswordPolicy::assertValid($newPassword);
        $statement = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1');
        $statement->execute(['id' => $userId]);
        $hash = $statement->fetchColumn();
        if (!is_string($hash) || !password_verify($currentPassword, $hash)) return false;

        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        ActivityLogService::record($userId, 'auth.password_changed', 'Password changed');
        return true;
    }

    public function currentUser(int $userId, int $sessionVersion): ?array
    {
        $user = $this->users->findById($userId);
        if ($user === null || $user['status'] !== 'active'
            || (int) $user['session_version'] !== $sessionVersion) {
            return null;
        }
        return [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'email' => (string) $user['email'],
        ];
    }

    private static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

}
