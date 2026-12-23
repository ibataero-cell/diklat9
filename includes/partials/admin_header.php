<?php
require_once __DIR__ . '/icons.php';

$activeAdmin = $activeAdmin ?? 'dashboard';
$adminPageTitle = $adminPageTitle ?? 'Dashboard';
$adminPageKicker = $adminPageKicker ?? 'Panel Admin';
$adminName = (string) ($_SESSION['admin_name'] ?? 'Admin');
$adminInitial = strtoupper(substr($adminName !== '' ? $adminName : 'A', 0, 1));
$pendingCount = isset($pendingCount) && $pendingCount !== null ? (int) $pendingCount : null;
$pendingBadgeClass = 'badge badge-gold' . ($pendingCount === null || $pendingCount < 1 ? ' hidden' : '');

$menuLink = static function (string $key) use ($activeAdmin): string {
    return 'admin-sidebar-link' . ($activeAdmin === $key ? ' admin-sidebar-link-active' : '');
};

$mobileMenuLink = static function (string $key) use ($activeAdmin): string {
    return 'admin-menu-link' . ($activeAdmin === $key ? ' admin-menu-link-active' : '');
};
?>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>

<aside class="admin-sidebar" aria-label="Navigasi admin">
    <a href="admin.php" class="admin-sidebar-brand" aria-label="Admin Diklat 9 PASSMEKSA - Dashboard">
        <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>" width="38" height="38" alt="">
        <span>
            <span>DIKLAT IX</span>
            <strong>PASSMEKSA</strong>
        </span>
    </a>

    <p class="admin-sidebar-label">Panel Panitia</p>
    <nav class="admin-sidebar-menu" aria-label="Navigasi admin">
        <a href="admin.php" class="<?php echo e($menuLink('dashboard')); ?>"<?php echo $activeAdmin === 'dashboard' ? ' aria-current="page"' : ''; ?>>
            <?php echo ui_icon('chart', 'h-4 w-4'); ?>
            Dashboard
        </a>
        <a href="admin_pemilihan.php" class="<?php echo e($menuLink('election')); ?>"<?php echo $activeAdmin === 'election' ? ' aria-current="page"' : ''; ?>>
            <?php echo ui_icon('lock', 'h-4 w-4'); ?>
            Pemilihan
        </a>
        <a href="admin_approval.php" class="<?php echo e($menuLink('approval')); ?>"<?php echo $activeAdmin === 'approval' ? ' aria-current="page"' : ''; ?>>
            <?php echo ui_icon('clipboard', 'h-4 w-4'); ?>
            <span class="flex-1">Approval</span>
            <span class="<?php echo e($pendingBadgeClass); ?>" data-pending-badge><?php echo (int) ($pendingCount ?? 0); ?></span>
        </a>
        <a href="admin_laporan.php" class="<?php echo e($menuLink('laporan')); ?>"<?php echo $activeAdmin === 'laporan' ? ' aria-current="page"' : ''; ?>>
            <?php echo ui_icon('document', 'h-4 w-4'); ?>
            Laporan
        </a>
        <a href="admin_log_suara.php" class="<?php echo e($menuLink('log_suara')); ?>"<?php echo $activeAdmin === 'log_suara' ? ' aria-current="page"' : ''; ?>>
            <?php echo ui_icon('list', 'h-4 w-4'); ?>
            Log Suara
        </a>
        <a href="admin_audit.php" class="<?php echo e($menuLink('audit')); ?>"<?php echo $activeAdmin === 'audit' ? ' aria-current="page"' : ''; ?>>
            <?php echo ui_icon('history', 'h-4 w-4'); ?>
            Audit Log
        </a>
    </nav>

    <p class="admin-sidebar-label">Lainnya</p>
    <div class="admin-sidebar-menu">
        <a href="index.php" target="_blank" rel="noopener" class="admin-sidebar-link">
            <?php echo ui_icon('globe', 'h-4 w-4'); ?>
            Lihat Web
        </a>
        <a href="logout.php" class="admin-sidebar-link">
            <?php echo ui_icon('logout', 'h-4 w-4'); ?>
            Logout
        </a>
    </div>

    <div class="admin-sidebar-footer">
        <div class="flex items-center gap-2 px-2 py-1">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300" aria-hidden="true"></span>
            <span class="text-[9px] font-semibold tracking-wide text-white/45">Sesi admin aktif</span>
        </div>
    </div>
</aside>

<header class="admin-topbar">
    <div class="admin-topbar-inner">
        <div class="flex min-w-0 items-center gap-3">
            <details class="admin-menu lg:hidden">
                <summary class="icon-button" aria-label="Buka menu admin">
                    <?php echo ui_icon('menu', 'h-5 w-5'); ?>
                </summary>
                <div class="admin-menu-panel">
                    <div class="admin-menu-brand">
                        <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>" width="30" height="30" alt="">
                        <div>
                            <span>DIKLAT IX</span>
                            <strong>PASSMEKSA</strong>
                        </div>
                    </div>
                    <a href="admin.php" class="<?php echo e($mobileMenuLink('dashboard')); ?>"<?php echo $activeAdmin === 'dashboard' ? ' aria-current="page"' : ''; ?>>
                        <?php echo ui_icon('chart', 'h-5 w-5'); ?>
                        Dashboard
                    </a>
                    <a href="admin_pemilihan.php" class="<?php echo e($mobileMenuLink('election')); ?>"<?php echo $activeAdmin === 'election' ? ' aria-current="page"' : ''; ?>>
                        <?php echo ui_icon('lock', 'h-5 w-5'); ?>
                        Status Pemilihan
                    </a>
                    <a href="admin_approval.php" class="<?php echo e($mobileMenuLink('approval')); ?>"<?php echo $activeAdmin === 'approval' ? ' aria-current="page"' : ''; ?>>
                        <?php echo ui_icon('clipboard', 'h-5 w-5'); ?>
                        <span class="flex-1">Approval Pendaftar</span>
                        <span class="<?php echo e($pendingBadgeClass); ?>" data-pending-badge data-pending-suffix=" pending"><?php echo (int) ($pendingCount ?? 0); ?></span>
                    </a>
                    <a href="admin_laporan.php" class="<?php echo e($mobileMenuLink('laporan')); ?>"<?php echo $activeAdmin === 'laporan' ? ' aria-current="page"' : ''; ?>>
                        <?php echo ui_icon('document', 'h-5 w-5'); ?>
                        Laporan
                    </a>
                    <a href="admin_log_suara.php" class="<?php echo e($mobileMenuLink('log_suara')); ?>"<?php echo $activeAdmin === 'log_suara' ? ' aria-current="page"' : ''; ?>>
                        <?php echo ui_icon('list', 'h-5 w-5'); ?>
                        Log Suara
                    </a>
                    <a href="admin_audit.php" class="<?php echo e($mobileMenuLink('audit')); ?>"<?php echo $activeAdmin === 'audit' ? ' aria-current="page"' : ''; ?>>
                        <?php echo ui_icon('history', 'h-5 w-5'); ?>
                        Audit Log
                    </a>
                    <a href="index.php" target="_blank" rel="noopener" class="admin-menu-link">
                        <?php echo ui_icon('globe', 'h-5 w-5'); ?>
                        Lihat Web
                    </a>
                    <a href="logout.php" class="admin-menu-link">
                        <?php echo ui_icon('logout', 'h-5 w-5'); ?>
                        Logout
                    </a>
                </div>
            </details>

            <div class="min-w-0">
                <p class="admin-breadcrumb hidden sm:block"><?php echo e($adminPageKicker); ?></p>
                <h1 class="admin-page-title truncate"><?php echo e($adminPageTitle); ?></h1>
            </div>
        </div>

        <div class="admin-user">
            <span class="live-indicator admin-topbar-live">
                <span class="live-dot" aria-hidden="true"></span>
                Live 4 detik
            </span>
            <span class="status-dot" aria-hidden="true"></span>
            <span class="admin-user-name hidden sm:inline"><?php echo e($adminName); ?></span>
            <span class="avatar" aria-hidden="true"><?php echo e($adminInitial); ?></span>
            <a href="logout.php" class="btn btn-secondary btn-sm admin-topbar-logout">
                <?php echo ui_icon('logout', 'h-4 w-4'); ?>
                <span>Logout</span>
            </a>
        </div>
    </div>
</header>
