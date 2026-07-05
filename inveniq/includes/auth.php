<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_check(?string $token): bool {
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function is_logged_in(): bool { return !empty($_SESSION['user_id']); }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function has_role(string $role): bool {
    $u = current_user();
    return $u && $u['role'] === $role;
}
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . 'modules/auth/login.php');
        exit;
    }
}
function require_role(string $role): void {
    require_login();
    if (!has_role($role)) {
        http_response_code(403);
        exit('Forbidden — requires role: ' . e($role));
    }
}
function flash(string $key, ?string $msg = null) {
    if ($msg === null) {
        $m = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $m;
    }
    $_SESSION['flash'][$key] = $msg;
}
function redirect(string $path): void {
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}
function money($n): string { return '₹' . number_format((float)$n, 2); }
