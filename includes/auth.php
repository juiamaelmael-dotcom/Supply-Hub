<?php
/**
 * SupplyHub - Authentication helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user']);
}

function isAdmin(): bool {
    return isLoggedIn() && $_SESSION['user']['role'] === 'admin';
}

function isStudent(): bool {
    return isLoggedIn() && $_SESSION['user']['role'] === 'student';
}

/** Redirect helper */
function redirectTo(string $path): void {
    header('Location: ' . $path);
    exit;
}

/** Require the user to be logged in as a student; redirect otherwise */
function requireStudent(): void {
    if (!isLoggedIn()) {
        redirectTo(basePath() . '/login.php');
    }
    if (!isStudent()) {
        redirectTo(basePath() . '/admin/dashboard.php');
    }
}

/** Require the user to be logged in as an admin; redirect otherwise */
function requireAdmin(): void {
    if (!isLoggedIn()) {
        redirectTo(basePath() . '/login.php');
    }
    if (!isAdmin()) {
        redirectTo(basePath() . '/student/dashboard.php');
    }
}

/** Base path so links work whether run from / or /supplyhub/ under XAMPP */
function basePath(): string {
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $appRoot = realpath(__DIR__ . '/..');
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($appRoot !== false && $documentRoot !== false) {
        $appRoot = str_replace('\\', '/', $appRoot);
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        $rootPrefix = strtolower($documentRoot) . '/';

        if (strtolower($appRoot) === strtolower($documentRoot)) {
            return $base = '';
        }
        if (str_starts_with(strtolower($appRoot), $rootPrefix)) {
            $base = '/' . trim(substr($appRoot, strlen($documentRoot)), '/');
            return $base;
        }
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    // Normalize: strip trailing /student/x.php, /admin/x.php, or /x.php
    $dir = str_replace('\\', '/', dirname($script));
    if (preg_match('#/(student|admin|actions)$#', $dir)) {
        $dir = dirname($dir);
    }
    $base = rtrim($dir, '/');
    return $base;
}

/** CSRF token helpers */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/** Flash messages */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlashes(): array {
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}
