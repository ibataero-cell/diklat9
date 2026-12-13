<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/handlers/registration.php';

$error = handle_registration_submission() ?? '';
$success = false;
$updated = false;

if (!empty($_SESSION['registration_complete'])) {
    $success = true;
    unset($_SESSION['registration_complete']);
}

if (!empty($_SESSION['registration_updated'])) {
    $updated = true;
    unset($_SESSION['registration_updated']);
}

$registrationOpen = in_array(election_status(true), ['draft', 'open'], true);

$pageTitle = 'Pendaftaran Pemilih - Diklat 9 PASSMEKSA';
$pageDescription = 'Daftarkan diri Anda untuk mendapatkan token akses bilik suara Diklat 9 PASSMEKSA.';
$variant = 'guest';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body">
    <?php include __DIR__ . '/includes/partials/public_header.php'; ?>

    <main id="main-content" class="flex-1">
        <section class="page-band">
            <div class="page-band-inner">
                <div>
                    <span class="kicker">Formulir 01 &middot; Pendaftaran Pemilih</span>
                    <h1 class="page-band-title">Daftar sebagai pemilih.</h1>
                    <p class="page-band-lede">
                        Isi data diri dengan benar. Setelah admin menyetujui pendaftaran,
                        token 10 karakter dikirim ke WhatsApp Anda untuk masuk ke bilik suara.
                    </p>
                </div>

                <div class="page-band-meta" aria-label="Keterangan formulir">
                    <span><b>Diklat IX</b>PASSMEKSA</span>
                    <span><b>01</b>Token per pemilih</span>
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

                    <h2>Satu lembar, satu pemilih.</h2>
                    <p>
                        Pendaftaran dibuka untuk seluruh anggota Diklat 9 PASSMEKSA.
                        Data Anda hanya dipakai untuk verifikasi pemilih dan pengiriman token.
                    </p>

                    <div class="auth-points">
                        <div class="auth-point">
                            <?php echo ui_icon('user', 'h-4 w-4'); ?>
                            <span>Data diri digunakan untuk verifikasi pemilih dan pengiriman token.</span>
                        </div>
                        <div class="auth-point">
                            <?php echo ui_icon('clipboard', 'h-4 w-4'); ?>
                            <span>Admin akan menyetujui pendaftaran sebelum token dikirim.</span>
                        </div>
                        <div class="auth-point">
                            <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                            <span>Token bersifat pribadi. Jangan bagikan kepada orang lain.</span>
                        </div>
                    </div>
                </aside>

                <div class="auth-card">
                    <div class="auth-card-header">
                        <a href="index.php" class="auth-shield" aria-label="Kembali ke beranda Diklat 9 PASSMEKSA">
                            <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>"
                                 width="108"
                                 height="128"
                                 alt="Logo Diklat 9 PASSMEKSA">
                        </a>
                        <h1>Lembar Data Pemilih</h1>
                        <p>Empat kolom, satu menit. Pastikan nomor WhatsApp aktif.</p>
                    </div>

                    <?php echo render_flash(); ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-error" role="alert">
                            <?php echo ui_icon('warning', 'h-4 w-4 shrink-0'); ?>
                            <span><?php echo e($error); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="auth-success">
                            <span class="auth-success-mark"><?php echo ui_icon('check', 'h-7 w-7'); ?></span>
                            <h3><?php echo $updated ? 'Pendaftaran Diperbarui' : 'Pendaftaran Berhasil'; ?></h3>
                            <p>
                                <?php if ($updated): ?>
                                    Data pendaftaran Anda sudah diperbarui dan token lama dinonaktifkan.
                                    Tunggu persetujuan admin; token baru akan dikirim ke <b>WhatsApp</b> Anda.
                                <?php else: ?>
                                    Data Anda sedang diverifikasi admin. Token akses akan dikirim
                                    ke <b>WhatsApp</b> Anda setelah disetujui.
                                <?php endif; ?>
                            </p>
                            <a href="index.php" class="btn btn-primary btn-block mt-5">Kembali ke Beranda</a>
                        </div>
                    <?php elseif (!$registrationOpen): ?>
                        <div class="alert alert-info" role="status">
                            <?php echo ui_icon('lock', 'h-4 w-4 shrink-0'); ?>
                            <span>Pendaftaran sedang ditutup karena pemilihan berstatus <?php echo e(election_label(election_status(true))); ?>. Hubungi admin jika Anda perlu didaftarkan untuk siklus berikutnya.</span>
                        </div>
                        <a href="index.php" class="btn btn-primary btn-block mt-5">Kembali ke Beranda</a>
                    <?php else: ?>
                        <form method="POST" class="form-sheet">
                            <?php echo csrf_field(); ?>

                            <div class="form-row">
                                <span class="form-num" aria-hidden="true">01</span>
                                <div class="form-field">
                                    <label for="nama" class="label">Nama Lengkap</label>
                                    <input id="nama" type="text" name="nama" placeholder="Nama sesuai identitas" required autocomplete="name" class="input">
                                </div>
                            </div>

                            <div class="form-row">
                                <span class="form-num" aria-hidden="true">02</span>
                                <div class="form-field">
                                    <label for="email" class="label">Email</label>
                                    <input id="email" type="email" name="email" placeholder="email@contoh.com" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" class="input">
                                </div>
                            </div>

                            <div class="form-row">
                                <span class="form-num" aria-hidden="true">03</span>
                                <div class="form-field">
                                    <label for="no_hp" class="label">Nomor WhatsApp Aktif</label>
                                    <input id="no_hp" type="tel" name="no_hp" placeholder="0812 3456 7890" required autocomplete="tel" inputmode="numeric" pattern="[0-9]*" maxlength="20" class="input">
                                    <p class="form-hint">Token akses dikirim ke nomor ini setelah disetujui admin.</p>
                                </div>
                            </div>

                            <div class="form-row">
                                <span class="form-num" aria-hidden="true">04</span>
                                <div class="form-field">
                                    <label for="generasi" class="label">Generasi</label>
                                    <select id="generasi" name="generasi" required class="select">
                                        <option value="" disabled selected>-- Pilih Generasi --</option>
                                        <?php for ($i = 1; $i <= 13; $i++): ?>
                                            <option value="<?php echo $i; ?>">Generasi <?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" name="daftar" class="btn btn-primary btn-lg btn-block">
                                Kirim Pendaftaran
                                <?php echo ui_icon('arrow-right', 'h-4 w-4'); ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="auth-footer">
                        Sudah punya token?
                        <a href="index.php" class="inline-flex items-center gap-1">
                            <?php echo ui_icon('arrow-left', 'h-4 w-4'); ?>
                            Kembali ke halaman login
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
