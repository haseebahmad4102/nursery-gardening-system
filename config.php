<?php
/**
 * Online Nursery and Gardening Management System
 * Global configuration, database connection and helper functions.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'nursery_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SITE_NAME', 'GreenNest Nursery');

/**
 * Returns a shared PDO connection. If the database does not exist yet,
 * the visitor is redirected to the installer.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            $base = base_path();
            header('Location: ' . $base . 'install.php');
            exit;
        }
    }
    return $pdo;
}

/** Relative path prefix back to the project root ('' or '../'). */
function base_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (strpos($script, '/admin/') !== false || strpos($script, '/expert/') !== false) {
        return '../';
    }
    return '';
}

/** HTML-escape a value for safe output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Format a price. */
function money($amount): string
{
    return 'Rs. ' . number_format((float)$amount, 0);
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/** Currently logged in user row, or null. */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if ($user === null) {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('Please login to continue.', 'warning');
        header('Location: ' . base_path() . 'login.php');
        exit;
    }
}

function require_role(string $role): void
{
    require_login();
    $user = current_user();
    if (!$user || $user['role'] !== $role) {
        flash('You are not authorized to access that page.', 'danger');
        header('Location: ' . base_path() . 'index.php');
        exit;
    }
}

/** Store a one-time flash message. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

/** Retrieve and clear flash messages. */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/** Number of items currently in the shopping cart. */
function cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    return array_sum($cart);
}

/** Badge colour for an order status. */
function status_badge(string $status): string
{
    $map = [
        'Pending'    => 'warning',
        'Processing' => 'info',
        'Shipped'    => 'primary',
        'Delivered'  => 'success',
        'Cancelled'  => 'danger',
    ];
    return $map[$status] ?? 'secondary';
}
