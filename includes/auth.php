<?php
declare(strict_types=1);

if (!defined('BASE_URL'))       define('BASE_URL', '');
if (!defined('TIMEOUT_MEMBER')) define('TIMEOUT_MEMBER', 30 * 60);
if (!defined('TIMEOUT_ADMIN'))  define('TIMEOUT_ADMIN', 15 * 60);

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (isset($_SESSION['user_id']) && !in_array($_SESSION['role'] ?? '', ['member', 'admin'], true)) {
    $_SESSION = [];
    session_regenerate_id(true);
}

if (isset($_SESSION['user_id'])) {
    $now   = time();
    $limit = (($_SESSION['role'] ?? '') === 'admin') ? TIMEOUT_ADMIN : TIMEOUT_MEMBER;
    if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) >= $limit) {
        $_SESSION = [];
        $_SESSION['timed_out'] = true;
        session_regenerate_id(true);
    } else {
        $_SESSION['last_activity'] = $now;
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0
        && in_array($_SESSION['role'] ?? '', ['member', 'admin'], true);
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'   => (int) $_SESSION['user_id'],
        'name' => (string) ($_SESSION['name'] ?? ''),
        'role' => (string) ($_SESSION['role'] ?? ''),
    ];
}

function loginUser(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['user_id']       = (int) $user['user_id'];
    $_SESSION['name']          = (string) $user['name'];
    $_SESSION['role']          = (string) $user['role'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['timed_out']);
}

function redirectByRole(): void
{
    redirect(($_SESSION['role'] ?? '') === 'admin' ? 'admin/dashboard.php' : 'member/dashboard.php');
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireRole($roles): void
{
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', (array) $roles, true)) {
        http_response_code(403);
        exit('403 Forbidden: you do not have permission to open this page.');
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
