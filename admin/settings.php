<?php
/**
 * System Settings & DB Utility – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../includes/auth.php';
requirePermission('manage_users');

$db = getDB();

// Handle AJAX Backup Trigger
if (isset($_GET['action']) && $_GET['action'] === 'backup') {
    logAudit('DB_BACKUP', 'Admin Panel', null, "Exported system database schema backup");
    
    // Read and return database.sql file contents as download
    $dbSqlPath = BASE_PATH . '/database.sql';
    if (file_exists($dbSqlPath)) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename=VFJ_DPMS_Backup_' . date('Ymd_His') . '.sql');
        echo file_get_contents($dbSqlPath);
        exit;
    } else {
        die('System Error: Central backup file not found.');
    }
}

$pageTitle  = 'System Configuration';
$activePage = 'settings';

$error = '';
$success = '';

// Handle POST Settings updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Security token invalid. Re-submit form.';
    } else {
        try {
            $db->beginTransaction();
            
            // Loop and update setting keys
            $keys = ['site_title', 'system_mode', 'auto_refresh_rate', 'backup_frequency'];
            foreach ($keys as $key) {
                if (isset($_POST[$key])) {
                    $val = sanitize($_POST[$key]);
                    $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
                    $stmt->execute([$val, $key]);
                }
            }

            $db->commit();
            logAudit('UPDATE_SETTINGS', 'Admin Panel', null, "Updated system configuration settings");
            $success = 'System parameters successfully updated.';
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'A database error occurred: ' . $e->getMessage();
        }
    }
}

// Fetch current setting parameters
$settings = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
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
                    <h1><i class="bi bi-gear-fill me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Configure application settings, parameters, and execute database backup utilities.</div>
                </div>
            </div>

            <div class="row">
                <!-- Settings Form -->
                <div class="col-md-7 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-sliders"></i>Application Parameters</span>
                        </div>
                        <div class="dashboard-card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger fs-sm"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= $error ?></div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success fs-sm"><i class="bi bi-check-circle-fill me-1"></i><?= $success ?></div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                                <div class="mb-3">
                                    <label class="form-label" style="font-size:0.75rem;font-weight:600;">System Portal Title</label>
                                    <input type="text" name="site_title" class="form-control form-control-sm" required value="<?= htmlspecialchars($settings['site_title'] ?? '') ?>">
                                </div>

                                <div class="row mb-3 g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">System Run Mode</label>
                                        <select name="system_mode" class="form-select form-select-sm">
                                            <option value="Operational" <?= ($settings['system_mode'] === 'Operational') ? 'selected' : '' ?>>Operational</option>
                                            <option value="Maintenance" <?= ($settings['system_mode'] === 'Maintenance') ? 'selected' : '' ?>>Maintenance Lock</option>
                                            <option value="Debugging" <?= ($settings['system_mode'] === 'Debugging') ? 'selected' : '' ?>>Debugging Log</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Auto-Refresh Rate (seconds)</label>
                                        <input type="number" name="auto_refresh_rate" class="form-control form-control-sm" required value="<?= htmlspecialchars($settings['auto_refresh_rate'] ?? '30') ?>">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label" style="font-size:0.75rem;font-weight:600;">Database Backup Frequency</label>
                                    <select name="backup_frequency" class="form-select form-select-sm">
                                        <option value="Daily" <?= ($settings['backup_frequency'] === 'Daily') ? 'selected' : '' ?>>Daily Automated Backup</option>
                                        <option value="Weekly" <?= ($settings['backup_frequency'] === 'Weekly') ? 'selected' : '' ?>>Weekly Automated Backup</option>
                                        <option value="Manual" <?= ($settings['backup_frequency'] === 'Manual') ? 'selected' : '' ?>>Manual Triggers Only</option>
                                    </select>
                                </div>

                                <button type="submit" class="btn-govt btn-sm"><i class="bi bi-save me-1"></i>Save Parameters</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Database Tools -->
                <div class="col-md-5 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-database-fill-gear"></i>Database Maintenance</span>
                        </div>
                        <div class="dashboard-card-body text-center py-4">
                            <i class="bi bi-database-down text-olive" style="font-size: 3.5rem; display:block; margin-bottom:12px;"></i>
                            <h5 style="font-weight:700;">SQL Backup Utilities</h5>
                            <p class="text-muted fs-xs">Download an archived copy of the VFJ Defence database schema containing full table structure indices, views, and current transactions data.</p>
                            
                            <div class="d-grid gap-2">
                                <a href="?action=backup" class="btn-govt py-2"><i class="bi bi-download me-1"></i>Backup Database (SQL)</a>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="alert('Restore utility requires admin DB shell execution. Upload file in console.')"><i class="bi bi-upload me-1"></i>Upload & Restore</button>
                            </div>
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
