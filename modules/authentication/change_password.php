<?php
/**
 * Change Password Page – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$pageTitle  = 'Change Password';
$activePage = 'dashboard';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid CSRF validation token. Re-submit form.';
    } else {
        $oldPassword = $_POST['old_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confPassword = $_POST['confirm_password'] ?? '';

        if (empty($oldPassword) || empty($newPassword) || empty($confPassword)) {
            $error = 'All password fields are required.';
        } elseif ($newPassword !== $confPassword) {
            $error = 'New password and confirm password do not match.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } else {
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user']['id']]);
                $userHash = $stmt->fetchColumn();

                if (!password_verify($oldPassword, $userHash)) {
                    $error = 'Current password entered is incorrect.';
                } else {
                    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $updateStmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $updateStmt->execute([$newHash, $_SESSION['user']['id']]);

                    // Audit Log
                    logAudit('CHANGE_PASSWORD', 'Authentication', $_SESSION['user']['id'], 'Successfully changed account password');

                    $success = 'Password successfully changed.';
                }
            } catch (Exception $e) {
                $error = 'A database error occurred. Try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> – VFJ DPMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div id="app-wrapper">
    <?php require_once BASE_PATH . '/includes/sidebar.php'; ?>

    <div id="main-content">
        <?php require_once BASE_PATH . '/includes/header.php'; ?>

        <div class="content-area">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title-block">
                    <h1><i class="bi bi-key me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Update your defence portal security password</div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 col-lg-5">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-shield-lock"></i>Security Update</span>
                        </div>
                        <div class="dashboard-card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger" style="font-size:0.8rem;">
                                    <i class="bi bi-exclamation-octagon me-1"></i> <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success" style="font-size:0.8rem;">
                                    <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($success) ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                                <div class="mb-3">
                                    <label class="form-label" style="font-size:0.78rem;font-weight:600;">Current Security Password</label>
                                    <input type="password" name="old_password" class="form-control form-control-sm" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" style="font-size:0.78rem;font-weight:600;">New Security Password</label>
                                    <input type="password" name="new_password" class="form-control form-control-sm" required>
                                    <div class="form-text" style="font-size:0.65rem;">Min. length 6 characters. Use combination of text, numbers, and symbols.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" style="font-size:0.78rem;font-weight:600;">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control form-control-sm" required>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn-govt btn-sm">
                                        <i class="bi bi-shield-check"></i> Change Password
                                    </button>
                                    <a href="<?= BASE_URL ?>/modules/dashboard/index.php" class="btn btn-secondary btn-sm">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php require_once BASE_PATH . '/includes/footer.php'; ?>
    </div>
</div>

</body>
</html>
