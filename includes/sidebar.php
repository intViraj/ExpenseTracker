<?php
/**
 * includes/sidebar.php
 * ------------------------------------------------------------------
 * Left sidebar navigation. Highlights the active menu item.
 * ------------------------------------------------------------------
 */

// Detect current script to highlight active link
$currentScript = basename($_SERVER['SCRIPT_NAME']);
$currentDir    = basename(dirname($_SERVER['SCRIPT_NAME']));

$root = getBasePath();

function navLink(string $href, string $icon, string $label, bool $active): string {
    $cls = $active ? 'nav-link active' : 'nav-link';
    return '<a href="' . htmlspecialchars($href) . '" class="' . $cls . '">'
         . '<i class="bi ' . $icon . ' me-2"></i>' . htmlspecialchars($label)
         . '</a>';
}
?>
<!-- ===== Sidebar ===== -->
<nav id="sidebar" class="sidebar shadow-sm">
    <div class="sidebar-header d-flex align-items-center px-3 py-3">
        <i class="bi bi-wallet2 fs-4 text-primary me-2"></i>
        <span class="fw-bold text-dark">Menu</span>
    </div>

    <ul class="nav flex-column px-2 pb-3">
        <li class="nav-item">
            <!-- $root .  -->
            <?= navLink('../dashboard.php', 'bi-speedometer2', 'Dashboard',
                $currentScript === '../dashboard.php') ?>
        </li>
        <li class="nav-item">
            <?= navLink('../transactions/add.php', 'bi-plus-circle', 'Add Transaction',
                $currentScript === 'add.php' && $currentDir === 'transactions') ?>
        </li>
        <li class="nav-item">
            <?= navLink('../transactions/view.php', 'bi-list-ul', 'Transactions',
                $currentScript === 'view.php' && $currentDir === 'transactions') ?>
        </li>
        <li class="nav-item">
            <?= navLink('../reports.php', 'bi-bar-chart-line', 'Reports',
                $currentScript === 'reports.php') ?>
        </li>
        <li class="nav-item">
            <?= navLink('../profile.php', 'bi-person-gear', 'Profile',
                $currentScript === 'profile.php') ?>
        </li>

        <li class="nav-item mt-3">
            <hr class="text-muted">
        </li>
        <li class="nav-item">
            <a href="../auth/logout.php" class="nav-link text-danger"
               onclick="return confirm('Are you sure you want to logout?')">
                <i class="bi bi-box-arrow-right me-2"></i>Logout
            </a>
        </li>
    </ul>
</nav>
<!-- End Sidebar -->
