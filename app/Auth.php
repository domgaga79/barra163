<?php
declare(strict_types=1);

final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $base = parse_url(app_url(), PHP_URL_PATH) ?: '/';
        session_name('BARRA163');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => rtrim($base, '/') . '/',
            'secure' => strpos(app_url(), 'https://') === 0,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) (max(10, (int) (config()['session_minutes'] ?? 120)) * 60));
        $sessionDir = BARRA_ROOT . '/storage/sessions';
        if (!is_dir($sessionDir) && !mkdir($sessionDir, 0700, true)) {
            throw new RuntimeException('A pasta privada de sessões não pôde ser criada.');
        }
        session_save_path($sessionDir);
        if (!session_start()) {
            throw new RuntimeException('A sessão não pôde ser iniciada. Confira as permissões de storage/sessions.');
        }
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
    }

    public static function csrf(): string
    {
        self::start();
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
        if (!is_string($sent) || !hash_equals(self::csrf(), $sent)) {
            throw new HttpError('A sessão mudou. Atualize a página e tente novamente.', 419);
        }
    }

    public static function user(): ?array
    {
        self::start();
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $limit = max(10, (int) (config()['session_minutes'] ?? 120)) * 60;
        if (time() - ($_SESSION['last_seen'] ?? 0) > $limit) {
            self::logout();
            return null;
        }
        $u = Database::one('SELECT id,name,email,role,active,must_change_password,session_version FROM b163_users WHERE id=?', [$_SESSION['user_id']]);
        if (!$u || !(int) $u['active'] || (int) $u['session_version'] !== (int) ($_SESSION['session_version'] ?? 0)) {
            self::logout();
            return null;
        }
        $_SESSION['last_seen'] = time();
        unset($u['active'], $u['session_version']);
        return $u;
    }

    public static function requireUser(array $roles = ['admin', 'recepcao', 'limpeza'], bool $allowChange = false): array
    {
        $u = self::user();
        if (!$u) {
            throw new HttpError('Entre novamente para continuar.', 401);
        }
        if (!in_array($u['role'], $roles, true)) {
            throw new HttpError('Seu perfil não tem acesso a esta ação.', 403);
        }
        if ((int) $u['must_change_password'] && !$allowChange) {
            throw new HttpError('Defina uma nova senha antes de continuar.', 428);
        }
        return $u;
    }

    public static function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        $key = hash('sha256', $ip . '|' . $email);
        return Database::transaction(function () use ($email, $password, $key) {
            Database::execute('INSERT IGNORE INTO b163_login_attempts (key_hash,attempts,window_at,locked_until) VALUES (?,0,UTC_TIMESTAMP(),NULL)', [$key]);
            $a = Database::one('SELECT * FROM b163_login_attempts WHERE key_hash=? FOR UPDATE', [$key]);
            if ($a['locked_until'] && strtotime($a['locked_until'] . ' UTC') > time()) {
                // Return rather than throw: preserve the counter transaction.
                return ['error' => 'Muitas tentativas. Aguarde 15 minutos antes de tentar novamente.', 'status' => 429];
            }
            $u = Database::one('SELECT * FROM b163_users WHERE email=? AND active=1', [$email]);
            $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';
            $valid = password_verify($password, $u['password_hash'] ?? $dummy);
            if (!$u || !$valid) {
                $attempts = (time() - strtotime($a['window_at'] . ' UTC') > 900) ? 1 : ((int) $a['attempts'] + 1);
                Database::execute('UPDATE b163_login_attempts SET attempts=?,window_at=IF(?=1,UTC_TIMESTAMP(),window_at),locked_until=IF(? >= 5,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE),NULL) WHERE key_hash=?', [$attempts, $attempts, $attempts, $key]);
                return ['error' => 'E-mail ou senha incorretos.', 'status' => 401];
            }
            Database::execute('DELETE FROM b163_login_attempts WHERE key_hash=? OR window_at < DATE_SUB(UTC_TIMESTAMP(),INTERVAL 2 DAY)', [$key]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $u['id'];
            $_SESSION['session_version'] = (int) $u['session_version'];
            $_SESSION['last_seen'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            Domain::audit((int) $u['id'], 'login', 'user', (int) $u['id'], []);
            return ['ok' => true];
        });
    }

    public static function logout(): void
    {
        $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
