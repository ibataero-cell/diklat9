<?php
require_once __DIR__ . '/includes/init.php';
require_voter();

$nama = (string) ($_SESSION['voter_data']['nama'] ?? 'Pemilih');
$generasi = (string) ($_SESSION['voter_data']['generasi'] ?? '');
$token = (string) ($_SESSION['voter_token'] ?? '');
$myvote = $token !== '' ? db_one('SELECT * FROM votes WHERE token_used = ? LIMIT 1', [$token]) : null;

$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$waktuLabel = '';
if (!empty($myvote['waktu'])) {
    $ts = strtotime((string) $myvote['waktu']);
    if ($ts !== false) {
        $waktuLabel = date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ', ' . date('H:i', $ts) . ' WIB';
    }
}

$pageTitle = 'Terima Kasih - Diklat 9 PASSMEKSA';
$pageDescription = 'Konfirmasi bahwa suara Anda telah berhasil direkam di Diklat 9 PASSMEKSA.';
$variant = 'voter';
$voterName = $nama;
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body receipt-page">
    <?php include __DIR__ . '/includes/partials/public_header.php'; ?>

    <main id="main-content" class="flex flex-1 items-center">
        <div class="app-main">
            <div class="receipt-wrap">
                <article class="receipt">
                    <header class="receipt-head">
                        <span class="receipt-check" aria-hidden="true">
                            <?php echo ui_icon('check', 'h-7 w-7'); ?>
                        </span>
                        <span class="receipt-kicker">Tanda Terima Suara &middot; Diklat IX</span>
                        <h1 class="receipt-title">Terima kasih, <?php echo e($nama); ?>.</h1>
                        <p class="receipt-sub">
                            Suara Anda telah berhasil direkam. Partisipasi Anda menentukan
                            arah kepemimpinan Diklat 9 PASSMEKSA.
                        </p>
                    </header>

                    <div class="receipt-body">
                        <dl class="receipt-rows">
                            <div class="receipt-row">
                                <dt>Nama Pemilih</dt>
                                <dd><?php echo e($nama); ?></dd>
                            </div>
                            <?php if ($generasi !== ''): ?>
                                <div class="receipt-row">
                                    <dt>Generasi</dt>
                                    <dd>Generasi <?php echo e($generasi); ?></dd>
                                </div>
                            <?php endif; ?>
                            <div class="receipt-row">
                                <dt>Status</dt>
                                <dd>Suara tercatat</dd>
                            </div>
                            <?php if ($waktuLabel !== ''): ?>
                                <div class="receipt-row">
                                    <dt>Waktu Pencatatan</dt>
                                    <dd><?php echo e($waktuLabel); ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if ($token !== ''): ?>
                                <div class="receipt-row">
                                    <dt>Token</dt>
                                    <dd><?php echo e(mask_token($token)); ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>

                        <span class="receipt-stamp" aria-hidden="true">Sah &middot; Tercatat</span>

                        <p class="receipt-note">
                            Simpan halaman ini sebagai bukti partisipasi. Setelah keluar,
                            token tidak dapat digunakan untuk memilih lagi.
                        </p>

                        <div class="receipt-actions">
                            <a href="index.php" class="btn btn-primary btn-lg">Kembali ke Beranda</a>
                            <a href="logout_voter.php" class="btn btn-secondary btn-lg">Selesai &amp; Keluar</a>
                        </div>
                    </div>
                </article>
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
