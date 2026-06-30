<?php
/**
 * Login Page – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence | Government of India
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
    session_start();
}

// Redirect if already logged in
if (!empty($_SESSION['user']['id'])) {
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

// CAPTCHA Generation
if (empty($_SESSION['captcha_val'])) {
    $a = rand(2, 12);
    $b = rand(1, 9);
    $_SESSION['captcha_val'] = $a + $b;
    $_SESSION['captcha_expr'] = "$a + $b";
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha  = trim($_POST['captcha'] ?? '');

    // CAPTCHA validation
    if ((int)$captcha !== (int)($_SESSION['captcha_val'] ?? -1)) {
        $error = 'Incorrect CAPTCHA answer. Please try again.';
        // Regenerate CAPTCHA
        $a = rand(2, 12); $b = rand(1, 9);
        $_SESSION['captcha_val']  = $a + $b;
        $_SESSION['captcha_expr'] = "$a + $b";
    } elseif (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } else {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT u.*, r.role_name, r.role_code
                 FROM users u
                 JOIN roles r ON u.role_id = r.id
                 WHERE u.username = ? AND u.is_active = 1
                 LIMIT 1"
            );
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            $passwordValid = false;
            if ($user && password_verify($password, $user['password_hash'])) {
                $passwordValid = true;
            }

            if (!$user || !$passwordValid) {
                $error = 'Invalid username or password. Please try again.';

                // Log failed attempt
                try {
                    $db->prepare("INSERT INTO audit_logs (action, module, description, ip_address) VALUES (?,?,?,?)")
                       ->execute(['LOGIN_FAILED', 'Authentication', "Failed login for: $username", $_SERVER['REMOTE_ADDR'] ?? '']);
                } catch (Exception $e) {}

                // Regenerate CAPTCHA on failure
                $a = rand(2, 12); $b = rand(1, 9);
                $_SESSION['captcha_val']  = $a + $b;
                $_SESSION['captcha_expr'] = "$a + $b";
            } else {
                // Successful login
                session_regenerate_id(true);

                // Fetch user permission codes
                $permStmt = $db->prepare(
                    "SELECT p.permission_code FROM role_permissions rp
                     JOIN permissions p ON rp.permission_id = p.id
                     WHERE rp.role_id = ?"
                );
                $permStmt->execute([$user['role_id']]);
                $user['permissions'] = $permStmt->fetchAll(PDO::FETCH_COLUMN);

                $_SESSION['user']          = $user;
                $_SESSION['last_activity'] = time();
                $_SESSION['csrf_token']    = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));

                // Update last login
                $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                   ->execute([$user['id']]);

                // Audit log
                try {
                    $db->prepare("INSERT INTO audit_logs (user_id, action, module, description, ip_address) VALUES (?,?,?,?,?)")
                       ->execute([$user['id'], 'LOGIN', 'Authentication',
                                  "Successful login: {$user['full_name']} ({$user['role_name']})",
                                  $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
                } catch (Exception $e) {} // Non-critical, don't block login

                // Redirect to dashboard
                header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
                exit;
            }
        } catch (Exception $e) {
            $error = 'A database connection error occurred. Check MySQL server status. ' . $e->getMessage();
        }
    }
}

$captchaExpr = $_SESSION['captcha_expr'] ?? '? + ?';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Military Portal Login – Vehicle Factory Jabalpur</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css">
</head>
<body>

    <!-- Gov Stripe -->
    <div class="gov-stripe"></div>

    <!-- Gov Header Bar -->
    <header class="gov-header-bar">
        <div class="gov-header-left">
            <div class="gov-emblem-placeholder">
                <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="50" cy="30" r="12"/>
                    <rect x="35" y="44" width="30" height="4" rx="2"/>
                    <path d="M20 48 Q50 90 80 48" stroke="#D4AF37" stroke-width="3" fill="none"/>
                    <circle cx="30" cy="60" r="4"/>
                    <circle cx="50" cy="68" r="4"/>
                    <circle cx="70" cy="60" r="4"/>
                </svg>
            </div>
            <div class="gov-header-titles">
                <span class="ministry">MINISTRY OF DEFENCE · GOVERNMENT OF INDIA</span>
                <span class="org">VEHICLE FACTORY JABALPUR (VFJ)</span>
                <span class="sub-org">Armoured Vehicles Nigam Limited (AVNL)</span>
            </div>
        </div>
        <div class="gov-header-right">
            <span class="portal-label">SECURE OFFICIAL MIS</span>
            <div class="portal-name">Production Monitoring System</div>
            <div class="live-clock live-time">--:--:--</div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="login-main">
        <div class="login-wrapper">
            <!-- Left Branding Panel -->
            <div class="login-branding">
                <div class="brand-emblem-area">
                    <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <path d="M50 15 L80 35 L80 70 L50 90 L20 70 L20 35 Z" fill="none" stroke="#D4AF37" stroke-width="4"/>
                        <path d="M50 25 L70 40 L70 65 L50 80 L30 65 L30 40 Z" fill="#D4AF37" opacity="0.3"/>
                        <circle cx="50" cy="50" r="10" fill="#D4AF37"/>
                    </svg>
                </div>
                <div class="brand-org-name">VFJ JABALPUR</div>
                <div class="brand-parent-org">AVNL Defence Unit</div>
                <div class="brand-ministry">Ministry of Defence, India</div>
                <div class="brand-divider"></div>
                <div class="brand-portal-name">DPMS Portal</div>
                <div class="brand-tagline">"Defence Production Excellence"</div>
                <div class="brand-badges">
                    <div class="brand-badge-item">
                        <i class="bi bi-shield-lock-fill"></i>
                        <span>Classified Systems Access</span>
                    </div>
                    <div class="brand-badge-item">
                        <i class="bi bi-person-check-fill"></i>
                        <span>Role-Based Audit Logging</span>
                    </div>
                </div>
            </div>

            <!-- Right Login Form Panel -->
            <div class="login-form-panel">
                <h2 class="login-form-title">Officer Login</h2>
                <p class="login-form-subtitle">Access is restricted to authorized personnel. Session activity is monitored.</p>

                <?php if ($error): ?>
                    <div class="login-error">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['timeout'])): ?>
                    <div class="alert alert-warning p-2" style="font-size: 0.75rem;">
                        <i class="bi bi-clock-history me-1"></i> Session expired due to inactivity. Please log in again.
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['err']) && $_GET['err'] === 'account_disabled'): ?>
                    <div class="login-error">
                        <i class="bi bi-slash-circle-fill"></i>
                        <span>Account deactivated. Contact IT helpdesk.</span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">User Identity (Username)</label>
                        <div class="input-wrapper">
                            <i class="bi bi-person field-icon"></i>
                            <input type="text" id="username" name="username" required 
                                   placeholder="Enter official username" autocomplete="username">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Security Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock field-icon"></i>
                            <input type="password" id="password" name="password" required 
                                   placeholder="Enter account password" autocomplete="current-password">
                            <button type="button" class="toggle-password" id="toggle-password-btn" aria-label="Toggle Password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="captcha">Secure Verification Challenge</label>
                        <div class="captcha-row">
                            <div class="captcha-box" id="captcha-expr-box"><?= $captchaExpr ?></div>
                            <input type="text" id="captcha" name="captcha" required placeholder="Result" autocomplete="off">
                        </div>
                    </div>

                    <div class="forgot-link">
                        <a href="#" onclick="alert('Password recovery requires contacting the VFJ Admin Office. [Office Room 102, Block A]')">
                            Forgot Credentials?
                        </a>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="bi bi-shield-fill-check"></i> Sign In to Portal
                    </button>
                </form>

                <div class="security-notice">
                    <i class="bi bi-shield-fill-exclamation"></i>
                    <p>WARNING: Unauthorized entry attempts will be logged and reported automatically to the security officer. System timestamp, browser data, and IP location are currently being audited.</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer Bar -->
    <footer class="gov-footer-bar">
        <div class="gov-footer-left">
            Vehicle Factory Jabalpur, Jabalpur (M.P.) - 482009
        </div>
        <div class="gov-footer-center">
            Developed by System Cell, VFJ. National Informatics Guidelines Compliant.
        </div>
        <div class="gov-footer-right">
            System Date: <span class="live-date">Loading...</span>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    <script>
        $(function() {
            // Password visibility toggle
            $('#toggle-password-btn').click(function() {
                const input = $('#password');
                const icon = $(this).find('i');
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('bi-eye').addClass('bi-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('bi-eye-slash').addClass('bi-eye');
                }
            });
        });
    </script>
</body>
</html>
