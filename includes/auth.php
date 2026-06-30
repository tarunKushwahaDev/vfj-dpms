<?php
/**
 * Authentication & Session Guard – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Start secure session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,            // Browser session only
        'path'     => '/',
        'httponly' => true,         // No JS access to cookie
        'samesite' => 'Strict',
    ]);
    session_start();
}

// Session Timeout Check
if (isset($_SESSION['last_activity'])) {
    $idle = time() - $_SESSION['last_activity'];
    if ($idle > SESSION_TIMEOUT) {
        // Session expired
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/modules/authentication/login.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

// Require Login Check
if (!isset($_SESSION['user']) || empty($_SESSION['user']['id'])) {
    header('Location: ' . BASE_URL . '/modules/authentication/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Load fresh user data and permissions from DB
try {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT u.id, u.username, u.full_name, u.designation, u.rank_title,
                u.employee_id, u.email, u.department_id, u.role_id, u.is_active,
                u.profile_photo,
                r.role_name, r.role_code,
                d.dept_name, d.dept_code
         FROM users u
         JOIN roles r ON u.role_id = r.id
         LEFT JOIN departments d ON u.department_id = d.id
         WHERE u.id = ? AND u.is_active = 1
         LIMIT 1"
    );
    $stmt->execute([$_SESSION['user']['id']]);
    $freshUser = $stmt->fetch();

    if (!$freshUser) {
        // Account deactivated or deleted
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/modules/authentication/login.php?err=account_disabled');
        exit;
    }

    // Load user permission codes
    $permStmt = $db->prepare(
        "SELECT p.permission_code FROM role_permissions rp
         JOIN permissions p ON rp.permission_id = p.id
         WHERE rp.role_id = ?"
    );
    $permStmt->execute([$freshUser['role_id']]);
    $freshUser['permissions'] = $permStmt->fetchAll(PDO::FETCH_COLUMN);

    // Refresh session data
    $_SESSION['user'] = $freshUser;

} catch (PDOException $e) {
    // If DB is down, allow session to continue with cached session data
}

// Initialize CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
}
