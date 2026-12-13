<?php
require_once __DIR__ . '/icons.php';

$variant = $variant ?? 'guest';
$active = $active ?? '';
$voterName = $voterName ?? '';
?>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>
<header class="site-header">
    <div class="site-header-inner">
        <a href="<?php echo $variant === 'voter' ? 'vote.php' : 'index.php'; ?>" class="site-brand" aria-label="Diklat 9 PASSMEKSA - Beranda">
            <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>" class="site-brand-logo" width="42" height="42" alt="">
            <span>
                <span class="brand-kicker">Diklat IX</span>
                <span class="brand-name">PASSMEKSA</span>
            </span>
        </a>

        <?php if ($variant === 'voter'): ?>
            <div class="header-actions">
                <?php if ($voterName !== ''): ?>
                    <span class="header-user hidden sm:inline">
                        Halo, <?php echo e($voterName); ?>
                    </span>
                <?php endif; ?>
                <a href="logout_voter.php" class="btn btn-secondary btn-sm">
                    <?php echo ui_icon('logout', 'h-4 w-4'); ?>
                    <span>Keluar</span>
                </a>
            </div>
        <?php elseif ($variant === 'minimal'): ?>
            <a href="index.php" class="btn btn-secondary btn-sm">
                <?php echo ui_icon('arrow-left', 'h-4 w-4'); ?>
                <span>Beranda</span>
            </a>
        <?php else: ?>
            <nav class="site-nav hidden md:flex" aria-label="Navigasi utama">
                <a href="index.php" class="<?php echo e(nav_link_class('index.php')); ?>">Beranda</a>
                <a href="index.php#alur" class="nav-link">Alur</a>
                <a href="daftar.php" class="<?php echo e(nav_link_class('daftar.php')); ?>">Daftar</a>
            </nav>

            <div class="hidden items-center gap-2 md:flex">
                <a href="daftar.php" class="btn btn-gold btn-sm">Daftar Pemilih</a>
            </div>

            <details class="site-menu md:hidden">
                <summary class="icon-button" aria-label="Buka menu navigasi">
                    <?php echo ui_icon('menu', 'h-5 w-5'); ?>
                </summary>
                <div class="site-menu-panel">
                    <a href="index.php" class="site-menu-link<?php echo page_is('index.php') ? ' site-menu-link-active' : ''; ?>">
                        <?php echo ui_icon('home', 'h-4 w-4'); ?>
                        Beranda
                    </a>
                    <a href="index.php#alur" class="site-menu-link">
                        <?php echo ui_icon('document', 'h-4 w-4'); ?>
                        Alur Pemilihan
                    </a>
                    <a href="daftar.php" class="site-menu-link<?php echo page_is('daftar.php') ? ' site-menu-link-active' : ''; ?>">
                        <?php echo ui_icon('user', 'h-4 w-4'); ?>
                        Daftar Pemilih
                    </a>
                </div>
            </details>
        <?php endif; ?>
    </div>
</header>
