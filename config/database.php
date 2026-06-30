<?php
/**
 * Database Configuration – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence
 */

// Environment: Change to 'production' on live government server
define('APP_ENV', 'development');

// Application Settings
define('APP_NAME', 'Defence Production Management & Monitoring System');
define('APP_SHORT', 'VFJ-DPMS');
define('APP_VERSION', '1.0.0');
define('APP_ORG', 'Vehicle Factory Jabalpur');
define('APP_PARENT', 'Armoured Vehicles Nigam Limited (AVNL)');
define('APP_MINISTRY', 'Ministry of Defence, Government of India');

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'vfj_dpms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Session Settings
define('SESSION_TIMEOUT', 1800);    // 30 minutes inactivity timeout (seconds)
define('SESSION_NAME', 'VFJDPMS_SESSION');

// Security Settings
define('CSRF_TOKEN_LENGTH', 32);

// Path Settings
define('BASE_PATH', dirname(__DIR__));

// Detect dynamic BASE_URL based on the request URI
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$dir = dirname($scriptName);
$dir = ($dir === '\\' || $dir === '/') ? '' : rtrim($dir, '/\\');
// If inside a module subdirectory, go up to parent
if (preg_match('/\/modules\/[a-z_]+$/i', $dir)) {
    $dir = dirname(dirname($dir));
} elseif (preg_match('/\/(modules|includes|config|controllers|models|assets|admin)$/i', $dir)) {
    $dir = dirname($dir);
}
// Clean up any trailing /
$dir = rtrim($dir, '/');
// If the folder is named vehicle_factory, set it directly or let it be detected.
define('BASE_URL', $dir);

// PDO Database Connection
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone='+05:30'",
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (APP_ENV === 'development') {
                die('<div style="font-family:monospace;padding:20px;background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;">
                    <strong>Database Connection Failed:</strong><br>' . htmlspecialchars($e->getMessage()) . '
                </div>');
            } else {
                die('<p>A system error occurred. Please contact the IT Department. [ERR-DB-001]</p>');
            }
        }
    }

    return $pdo;
}
