<?php
declare(strict_types=1);

function bf_auth_user(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $user = DB::one('SELECT * FROM admins WHERE id = ?', [(int) $_SESSION['admin_id']]);
        if (!$user) {
            bf_logout();
            return null;
        }
    }
    return $user;
}

function bf_require_admin(): array
{
    $user = bf_auth_user();
    if (!$user) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/admin/';
        bf_redirect('admin/');
    }
    $last = (int) ($_SESSION['last_seen'] ?? 0);
    if ($last > 0 && time() - $last > (int) bf_config('session_ttl', 28800)) {
        bf_logout();
        bf_flash('Your session expired. Please sign in again.', 'error');
        bf_redirect('admin/');
    }
    $_SESSION['last_seen'] = time();
    return $user;
}

function bf_login_locked(string $ip, string $username): bool
{
    $minutes = (int) bf_config('login_lock_minutes', 15);
    $since = gmdate('Y-m-d H:i:s', time() - $minutes * 60);
    $fails = (int) DB::value(
        "SELECT COUNT(*) FROM login_attempts WHERE ok = 0 AND created_at > ? AND (ip = ? OR username = ?)",
        [$since, $ip, $username]
    );
    return $fails >= (int) bf_config('login_max_tries', 6);
}

function bf_login_attempt(string $ip, string $username, bool $ok): void
{
    DB::insert('login_attempts', [
        'ip' => $ip,
        'username' => mb_substr($username, 0, 60),
        'ok' => $ok ? 1 : 0,
        'created_at' => bf_now(),
    ]);
    if (random_int(1, 10) === 1) {
        DB::q("DELETE FROM login_attempts WHERE created_at < ?", [gmdate('Y-m-d H:i:s', time() - 86400)]);
    }
}

function bf_login(string $username, string $password): array
{
    $ip = bf_ip();
    if (bf_login_locked($ip, $username)) {
        return ['ok' => false, 'error' => 'Too many attempts. Try again in ' . bf_config('login_lock_minutes', 15) . ' minutes.'];
    }
    $admin = DB::one('SELECT * FROM admins WHERE username = ?', [$username]);
    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        bf_login_attempt($ip, $username, false);
        return ['ok' => false, 'error' => 'Wrong username or password.'];
    }
    bf_login_attempt($ip, $username, true);
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['last_seen'] = time();
    unset($_SESSION['csrf']);
    DB::q('UPDATE admins SET last_login = ? WHERE id = ?', [bf_now(), $admin['id']]);
    bf_log((int) $admin['id'], 'login', 'Signed in from ' . $ip);
    return ['ok' => true, 'admin' => $admin];
}

function bf_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
    session_start();
}
