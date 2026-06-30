<?php
/**
 * Sidebar Navigation Include – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence
 * 
 * Usage: require_once BASE_PATH . '/includes/sidebar.php';
 * $activePage variable should be set by each page (e.g., 'dashboard', 'vehicles')
 */

$user       = $_SESSION['user'] ?? [];
$roleCode   = $user['role_code'] ?? 'VIEWER';
$isAdmin    = ($roleCode === 'ADMIN');

// Navigation items with role visibility
$navItems = [
    ['section' => 'MAIN'],
    ['href' => BASE_URL . '/modules/dashboard/index.php',  'icon' => 'bi-speedometer2',      'label' => 'Dashboard',           'key' => 'dashboard',     'roles' => 'ALL'],

    ['section' => 'MANUFACTURING'],
    ['href' => BASE_URL . '/modules/vehicles/index.php',    'icon' => 'bi-truck-flatbed',      'label' => 'Vehicles Fleet',      'key' => 'vehicles',      'roles' => 'ALL'],
    ['href' => BASE_URL . '/modules/production/index.php',  'icon' => 'bi-gear-wide-connected','label' => 'Production Orders',  'key' => 'production',    'roles' => 'ALL'],

    ['section' => 'STORES & QUALITY'],
    ['href' => BASE_URL . '/modules/inventory/index.php',   'icon' => 'bi-boxes',              'label' => 'Inventory Stock',     'key' => 'inventory',     'roles' => 'ALL'],
    ['href' => BASE_URL . '/modules/quality/index.php',     'icon' => 'bi-patch-check-fill',   'label' => 'Quality Control',     'key' => 'quality',       'roles' => 'ALL'],

    ['section' => 'HUMAN & ASSETS'],
    ['href' => BASE_URL . '/modules/employees/index.php',   'icon' => 'bi-people-fill',        'label' => 'Employee Register',   'key' => 'employees',     'roles' => 'ALL'],

    ['section' => 'REPORTS & ANALYTICS'],
    ['href' => BASE_URL . '/modules/reports/index.php',     'icon' => 'bi-file-earmark-bar-graph-fill','label' => 'MIS Reports', 'key' => 'reports',       'roles' => 'ALL'],
    ['href' => BASE_URL . '/modules/analytics/index.php',   'icon' => 'bi-bar-chart-steps',    'label' => 'Analytics Panel',     'key' => 'analytics',     'roles' => 'ALL'],

    ['section' => 'ADMINISTRATION'],
    ['href' => BASE_URL . '/admin/users.php',      'icon' => 'bi-people',             'label' => 'User Accounts',       'key' => 'users',         'roles' => ['ADMIN']],
    ['href' => BASE_URL . '/admin/audit-logs.php', 'icon' => 'bi-journal-text',       'label' => 'Audit Logs',          'key' => 'audit',         'roles' => ['ADMIN']],
    ['href' => BASE_URL . '/admin/settings.php',   'icon' => 'bi-gear-fill',          'label' => 'System Settings',     'key' => 'settings',      'roles' => ['ADMIN']],

    ['divider' => true],
    ['href' => BASE_URL . '/modules/authentication/logout.php', 'icon' => 'bi-box-arrow-right', 'label' => 'Logout Portal',     'key' => 'logout',        'roles' => 'ALL', 'class' => 'text-danger-item'],
];

/**
 * Check if a nav item is visible for the current role
 */
function navItemVisible(array $item, string $roleCode): bool {
    $roles = $item['roles'] ?? 'ALL';
    if ($roles === 'ALL') return true;
    if (is_array($roles) && in_array($roleCode, $roles)) return true;
    if ($roleCode === 'ADMIN') return true;
    return false;
}
?>

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<nav id="sidebar">

    <!-- Sidebar Brand Header -->
    <div class="sidebar-header">
        <div class="sidebar-logo-placeholder">
            <i class="bi bi-shield-fill-check"></i>
        </div>
        <div class="sidebar-brand-text">
            <span class="brand-main">VFJ – MIS</span>
            <span class="brand-sub">AVNL | Ministry of Defence</span>
        </div>
    </div>

    <!-- Scrollable Navigation -->
    <div class="sidebar-nav">
        <?php
        $activePage = $activePage ?? '';
        foreach ($navItems as $item):

            // Render section label
            if (isset($item['section'])):
        ?>
        <div class="nav-section-label"><?= htmlspecialchars($item['section']) ?></div>

        <?php
            continue;
            endif;

            // Render horizontal divider
            if (isset($item['divider'])):
        ?>
        <div style="height:1px;background:rgba(255,255,255,0.06);margin:8px 16px;"></div>
        <?php
            continue;
            endif;

            // Visibility check
            if (!navItemVisible($item, $roleCode)) continue;

            $isActive    = ($activePage === $item['key']);
            $extraClass  = $item['class'] ?? '';
            $badge       = (int)($item['badge'] ?? 0);
            $tooltip     = htmlspecialchars($item['label']);
        ?>

        <a href="<?= htmlspecialchars($item['href']) ?>" 
           class="nav-item-link <?= $isActive ? 'active' : '' ?> <?= $extraClass ?>"
           data-tooltip="<?= $tooltip ?>">
            <i class="bi <?= $item['icon'] ?> nav-icon"></i>
            <span class="nav-label"><?= htmlspecialchars($item['label']) ?></span>
            <?php if ($badge > 0): ?>
                <span class="nav-badge"><?= min($badge, 99) ?></span>
            <?php endif; ?>
        </a>

        <?php endforeach; ?>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="sidebar-footer-text">
            <span style="color:var(--gold-light);font-weight:600;">VFJ</span> – DPMS<br>
            v<?= APP_VERSION ?> &nbsp;|&nbsp; <?= date('Y') ?>
        </div>
    </div>

</nav>
<!-- END SIDEBAR -->
