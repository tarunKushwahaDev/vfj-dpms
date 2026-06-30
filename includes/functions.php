<?php
/**
 * Utility Functions – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence
 */

require_once __DIR__ . '/../config/database.php';

// -----------------------------------------------------------------------
// Input Sanitization
// -----------------------------------------------------------------------

/**
 * Sanitize string input – strip tags and encode HTML entities
 */
function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize integer input
 */
function sanitizeInt($val): int {
    return (int) filter_var($val, FILTER_SANITIZE_NUMBER_INT);
}

// -----------------------------------------------------------------------
// Date / Time Formatting
// -----------------------------------------------------------------------

/**
 * Format date to Indian format (DD Mon YYYY)
 */
function formatDate(?string $date, string $format = 'd M Y'): string {
    if (empty($date) || $date === '0000-00-00') return '—';
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function formatDateTime(?string $dt): string {
    if (empty($dt)) return '—';
    return date('d M Y, H:i', strtotime($dt));
}

// -----------------------------------------------------------------------
// Status / Badge Helpers
// -----------------------------------------------------------------------

/**
 * Return a Bootstrap badge class for vehicle stage
 */
function stageBadge(string $stage): string {
    $map = [
        'Planning'            => 'badge-secondary',
        'Material Allocation' => 'badge-onhold',
        'Assembly'            => 'badge-active',
        'Welding'             => 'badge-active',
        'Painting'            => 'badge-active',
        'Testing'             => 'badge-info',
        'Inspection'          => 'badge-info',
        'Approval'            => 'badge-completed',
        'Dispatch'            => 'badge-completed',
    ];
    $cls = $map[$stage] ?? 'badge-secondary';
    return '<span class="status-badge ' . $cls . '">' . sanitize($stage) . '</span>';
}

/**
 * Return a Bootstrap badge class for vehicle status
 */
function statusBadge(string $status): string {
    $map = [
        'In Production' => 'badge-active',
        'Ready'         => 'badge-completed',
        'Delivered'     => 'badge-completed',
        'Rejected'      => 'badge-cancelled',
    ];
    $cls = $map[$status] ?? 'badge-secondary';
    return '<span class="status-badge ' . $cls . '">' . sanitize($status) . '</span>';
}

/**
 * Return a badge for priority
 */
function priorityBadge(string $priority): string {
    $map = [
        'Critical' => 'priority-critical',
        'High'     => 'priority-high',
        'Medium'   => 'priority-medium',
        'Low'      => 'priority-low',
    ];
    $cls = $map[$priority] ?? 'priority-medium';
    return '<span class="priority-badge ' . $cls . '">' . sanitize($priority) . '</span>';
}

/**
 * Return progress bar
 */
function progressBar(int $pct, string $size = ''): string {
    $color = 'var(--olive-green)';
    if ($pct < 30) $color = 'var(--danger-color)';
    elseif ($pct < 60) $color = 'var(--warning-color)';
    elseif ($pct < 85) $color = 'var(--info-color)';

    $sizeClass = $size === 'sm' ? 'progress-sm' : '';
    return sprintf(
        '<div class="progress %s" title="%d%%" style="height:10px; background:var(--light-gray); border-radius:5px; overflow:hidden;">
            <div class="progress-bar" role="progressbar" 
                 style="width: %d%%; background:%s; height: 100%%; transition: width 0.3s;" 
                 aria-valuenow="%d" aria-valuemin="0" aria-valuemax="100">
            </div>
        </div>',
        $sizeClass, $pct, $pct, $color, $pct
    );
}

// -----------------------------------------------------------------------
// Role & Permission Helpers
// -----------------------------------------------------------------------

/**
 * Check if current user has permission for a specific permission code
 */
function hasPermission(string $permissionCode): bool {
    if (!isset($_SESSION['user'])) return false;
    
    // Admin bypasses all checks
    if (($_SESSION['user']['role_code'] ?? '') === 'ADMIN') {
        return true;
    }

    $permissions = $_SESSION['user']['permissions'] ?? [];
    return in_array($permissionCode, $permissions) || in_array('all_privileges', $permissions);
}

/**
 * Redirect if no permission
 */
function requirePermission(string $permissionCode): void {
    if (!hasPermission($permissionCode)) {
        header('Location: ' . BASE_URL . '/modules/dashboard/index.php?err=access');
        exit;
    }
}

// -----------------------------------------------------------------------
// Audit Logging
// -----------------------------------------------------------------------

/**
 * Write an entry to the audit_logs table
 */
function logAudit(string $action, string $module, ?int $recordId = null, string $description = ''): void {
    try {
        $db = getDB();
        $stmt = $db->prepare(
            "INSERT INTO audit_logs (user_id, action, module, record_id, description, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $_SESSION['user']['id'] ?? null,
            $action,
            $module,
            $recordId,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);
    } catch (Exception $e) {
        // Silently fail
    }
}

// -----------------------------------------------------------------------
// Dashboard Data Helpers
// -----------------------------------------------------------------------

/**
 * Get dashboard KPI counts
 */
function getDashboardStats(): array {
    $db = getDB();
    $stats = [];

    // Production statistics
    $row = $db->query("SELECT
        COUNT(*) as total_vehicles,
        SUM(status = 'In Production') as vehicles_assembly,
        SUM(status = 'Ready') as completed_orders,
        SUM(status = 'Rejected') as rejected_vehicles
        FROM vehicles")->fetch();
    $stats = array_merge($stats, $row);

    // Orders counts
    $row = $db->query("SELECT
        COUNT(*) as total_orders,
        SUM(status = 'In Progress') as active_orders,
        SUM(status = 'Pending') as pending_orders
        FROM production_orders")->fetch();
    $stats = array_merge($stats, $row);

    // Low stock items
    $row = $db->query("SELECT COUNT(*) as low_stock FROM inventory WHERE status = 'Low Stock' OR status = 'Out of Stock'")->fetch();
    $stats['low_stock'] = $row['low_stock'] ?? 0;

    // Active employees
    $row = $db->query("SELECT COUNT(*) as active_employees FROM employees WHERE status = 'Active'")->fetch();
    $stats['employees_present'] = $row['active_employees'] ?? 0;

    // Production efficiency (simulated based on machine efficiencies)
    $row = $db->query("SELECT AVG(efficiency) as efficiency FROM machines WHERE running_status = 'Online'")->fetch();
    $stats['production_efficiency'] = round($row['efficiency'] ?? 90, 1);

    // Machine utilization
    $row = $db->query("SELECT COUNT(*) as total_machines, SUM(running_status = 'Online') as online_machines FROM machines")->fetch();
    $stats['machine_utilization'] = $row['total_machines'] > 0 
        ? round(($row['online_machines'] / $row['total_machines']) * 100, 1) : 100;

    return $stats;
}

/**
 * Get unread notification count for the current user
 */
function getUnreadNotificationCount(): int {
    if (!isset($_SESSION['user'])) return 0;
    try {
        $db = getDB();
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM notifications 
             WHERE is_read = 0 
             AND (recipient_role = 'ALL' OR recipient_role = ? OR recipient_user_id = ?)"
        );
        $stmt->execute([
            $_SESSION['user']['role_code'] ?? '',
            $_SESSION['user']['id'] ?? 0
        ]);
        return (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Generate CSRF token
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
