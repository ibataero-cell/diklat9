<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/handlers/admin_login.php';

if (!empty($_SESSION['admin'])) {
    redirect('admin.php');
}

$error = handle_admin_login() ?? '';

$pageTitle = 'Login Admin - Diklat 9 PASSMEKSA';
$pageDescription = 'Masuk ke panel admin untuk mengelola pemilihan Diklat 9 PASSMEKSA.';
$variant = 'minimal';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body">
    <?php include __DIR__ . '/includes/partials/public_header.php'; ?>

    <main id="main-content" class="flex-1">
        <section class="page-band">
            <div class="page-band-inner">
                <div>
                    <span class="kicker">Akses Terbatas &middot; Panitia</span>
                    <h1 class="page-band-title">Pintu Panitia.</h1>
                    <p class="page-band-lede">
                        Panel ini dipakai panitia untuk menyetujui pemilih, mengelola kandidat,
                        dan memantau jalannya pemilihan. Setiap aktivitas tercatat.
                    </p>
                </div>

                <div class="page-band-meta" aria-label="Keterangan akses">
                    <span><b>Admin</b>Area terbatas</span>
                    <span><b>Audit</b>Aktivitas tercatat</span>
                </div>
            </div>
        </section>

        <div class="app-main">
            <div class="auth-layout">
                <aside class="auth-aside">
                    <div class="auth-brand">
                        <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>" width="42" height="42" alt="">
                        <span>
                            <span>DIKLAT IX</span>
                            <strong>PASSMEKSA</strong>
                        </span>
                    </div>

                    <h2>Hanya untuk panitia.</h2>
                    <p>
                        Akses panel diberikan terbatas kepada admin yang berwenang.
                        Jangan bagikan password atau tautan halaman ini.
                    </p>

                    <div class="auth-points">
                        <div class="auth-point">
                            <?php echo ui_icon('shield', 'h-4 w-4'); ?>
                            <span>Akses hanya untuk admin yang berwenang.</span>
                        </div>
                        <div class="auth-point">
                            <?php echo ui_icon('history', 'h-4 w-4'); ?>
                            <span>Setiap aktivitas admin tercatat di audit log.</span>
                        </div>
                        <div class="auth-point">
                            <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                            <span>Jangan bagikan password atau tautan panel ini.</span>
                        </div>
                    </div>
                </aside>

                <div class="auth-card">
                    <div class="auth-card-header">
                        <span class="auth-shield">
                            <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>"
                                 width="108"
                                 height="128"
                                 alt="Logo Diklat 9 PASSMEKSA">
                        </span>
                        <h1>Verifikasi Identitas</h1>
                        <p>Masukkan kredensial admin untuk membuka panel pemilihan.</p>
                    </div>

                    <?php echo render_flash(); ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-error" role="alert">
                            <?php echo ui_icon('warning', 'h-4 w-4 shrink-0'); ?>
                            <span><?php echo e($error); ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="form-sheet">
                        <?php echo csrf_field(); ?>

                        <div class="form-row">
                            <span class="form-num" aria-hidden="true">01</span>
                            <div class="form-field">
                                <label for="username" class="label">Username</label>
                                <input id="username"
                                       type="text"
                                       name="username"
                                       placeholder="Masukkan username"
                                       required
                                       autocomplete="username"
                                       autocapitalize="none"
                                       spellcheck="false"
                                       class="input">
                            </div>
                        </div>

                        <div class="form-row">
                            <span class="form-num" aria-hidden="true">02</span>
                            <div class="form-field">
                                <label for="password" class="label">Password</label>
                                <input id="password"
                                       type="password"
                                       name="password"
                                       placeholder="Masukkan password"
                                       required
                                       autocomplete="current-password"
                                       class="input">
                            </div>
                        </div>

                        <button type="submit" name="login" class="btn btn-primary btn-lg btn-block">
                            Masuk Panel
                            <?php echo ui_icon('arrow-right', 'h-4 w-4'); ?>
                        </button>
                    </form>

                    <div class="auth-footer">
                        <a href="index.php" class="inline-flex items-center gap-1">
                            <?php echo ui_icon('arrow-left', 'h-4 w-4'); ?>
                            Kembali ke halaman depan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/includes/partials/public_footer.php'; ?>
    <?php
    $pageScripts = [];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
