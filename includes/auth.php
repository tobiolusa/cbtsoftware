<?php
/**
 * Bootstrap: session, auth guards, CSRF, output helpers.
 * Include this at the top of every page.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/icons.php';

date_default_timezone_set('Africa/Lagos');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('CBTSESSID');
    session_start();
}

/* ---------- Base URL (works in htdocs/cbt-system or at a web root) ---------- */
if (!defined('BASE_URL')) {
    $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $base = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
    define('BASE_URL', rtrim($base, '/'));
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/* ---------- Output helpers ---------- */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function input(string $key, string $method = 'POST'): string
{
    $src = $method === 'GET' ? $_GET : $_POST;
    return isset($src[$key]) && is_string($src[$key]) ? trim($src[$key]) : '';
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function takeFlashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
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

function verifyCsrf(?string $token = null): bool
{
    $token ??= $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrf(): void
{
    if (!verifyCsrf()) {
        http_response_code(419);
        exit('Your session has expired or the form is invalid. Please go back and try again.');
    }
}

/* ---------- Auth ---------- */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['id']);
}

function getCurrentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function dashboardPath(string $role): string
{
    return match ($role) {
        'admin'    => 'dashboard/admin.php',
        'examiner' => 'dashboard/examiner.php',
        default    => 'dashboard/candidate.php',
    };
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect('index.php');
    }
    // Re-check that the account is still active (admin may have deactivated it).
    $stmt = db()->prepare('SELECT status, role, full_name FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user']['id']]);
    $row = $stmt->fetch();
    if (!$row || $row['status'] !== 'active') {
        $_SESSION = [];
        session_destroy();
        redirect('index.php?inactive=1');
    }
    $_SESSION['user']['role'] = $row['role'];
    $_SESSION['user']['full_name'] = $row['full_name'];
}

/**
 * @param string|string[] $roles
 */
function requireRole(string|array $roles): void
{
    requireLogin();
    $roles = (array) $roles;
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        flash('error', 'You do not have access to that page.');
        redirect(dashboardPath($_SESSION['user']['role']));
    }
}

function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'full_name' => $user['full_name'],
        'username'  => $user['username'],
        'role'      => $user['role'],
    ];
}

/* ---------- Domain helpers ---------- */
function grade(float $pct): string
{
    return match (true) {
        $pct >= 70 => 'A',
        $pct >= 60 => 'B',
        $pct >= 50 => 'C',
        $pct >= 40 => 'D',
        default    => 'F',
    };
}

function gradeClass(string $grade): string
{
    return match ($grade) {
        'A', 'B' => 'pill-success',
        'C'      => 'pill-info',
        'D'      => 'pill-warning',
        default  => 'pill-danger',
    };
}

function fmtDate(?string $dt, string $format = 'j M Y, g:i A'): string
{
    return $dt ? date($format, strtotime($dt)) : '—';
}

function fmtDuration(int $seconds): string
{
    $seconds = max(0, $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    if ($h) return sprintf('%dh %02dm', $h, $m);
    return sprintf('%dm %02ds', $m, $s);
}
