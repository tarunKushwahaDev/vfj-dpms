<?php
/**
 * Logout Page – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Enforce session config name
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

if (!empty($_SESSION['user']['id'])) {
    try {
        $db = getDB();
        // Log logout audit
        $db->prepare("INSERT INTO audit_logs (user_id, action, module, description, ip_address) VALUES (?,?,?,?,?)")
           ->execute([
               $_SESSION['user']['id'], 
               'LOGOUT', 
               'Authentication', 
               "User logout: {$_SESSION['user']['full_name']}",
               $_SERVER['REMOTE_ADDR'] ?? ''
           ]);
    } catch (Exception $e) {
        // Silently continue
    }
}

// Clear all session details
session_unset();
session_destroy();

// Redirect back to login screen
header('Location: ' . BASE_URL . '/modules/authentication/login.php');
exit;
