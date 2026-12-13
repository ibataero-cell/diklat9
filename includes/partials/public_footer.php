<?php
require_once __DIR__ . '/icons.php';

$footerNote = $footerNote ?? 'Pemilihan Ketua & Wakil';
?>
<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="footer-brand">
            <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>" width="36" height="36" alt="">
            <div>
                <strong>DIKLAT IX PASSMEKSA</strong>
                <span><?php echo e($footerNote); ?></span>
            </div>
        </div>

        <div class="footer-meta">
            <span>&copy; <?php echo date('Y'); ?> Diklat IX PASSMEKSA</span>
            <span>Arsip Pemilihan</span>
        </div>

        <?php if (($variant ?? 'guest') === 'guest' && !page_is('akses_rahasia.php')): ?>
            <a href="akses_rahasia.php" class="footer-admin" aria-label="Area admin" title="Area admin">Admin</a>
        <?php endif; ?>
    </div>
</footer>
