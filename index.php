<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/handlers/voter_login.php';

if (!empty($_SESSION['voter_login'])) {
    redirect('vote.php');
}

$error = handle_voter_login() ?? '';
$electionOpen = election_is_open();
$electionReason = election_block_reason();
$electionCountdown = election_public_countdown();

$pageTitle = 'Diklat 9 PASSMEKSA - Pemilihan Ketua & Wakil';
$pageDescription = 'Masuk ke bilik suara Diklat 9 PASSMEKSA dengan kode token WhatsApp Anda.';
$variant = 'guest';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body">
    <?php include __DIR__ . '/includes/partials/public_header.php'; ?>

    <main id="main-content" class="flex-1">
        <section class="hero-lentera" id="beranda">
            <div class="hero-glow" aria-hidden="true"></div>

            <div class="hero-lentera-inner">
                <div class="hero-copy">
                    <div class="hero-masthead">
                        <span class="hero-issue">Lembar Suara &middot; Pemilihan Ketua &amp; Wakil</span>
                        <span class="hero-serial">No. 009 / PMKSA / <?php echo date('Y'); ?></span>
                    </div>

                    <div class="hero-wordmark">
                        <img class="hero-wordmark-img"
                             src="<?php echo e(asset_url('assets/img/diklat9-wordmark-gold.webp')); ?>"
                             alt="Diklat 9 PASSMEKSA"
                             width="834"
                             height="367"
                             fetchpriority="high"
                             decoding="sync">
                    </div>

                    <p class="hero-lede">
                        Satu suara untuk menentukan arah kepemimpinan PASSMEKSA.
                        Masukkan token WhatsApp, masuk ke bilik suara, dan tentukan pilihan
                        ketua dan wakil dengan tenang.
                    </p>
                </div>

                <div class="hero-portrait" aria-hidden="true">
                    <div class="portrait-frame">
                        <div class="portrait-beam"></div>
                        <div class="portrait-glow"></div>
                        <img class="portrait-mascot"
                             src="<?php echo e(asset_url('assets/img/diklat9-mascot.webp')); ?>"
                             alt=""
                             width="405"
                             height="912"
                             fetchpriority="high"
                             decoding="sync">
                        <span class="portrait-caption">Maskot Diklat IX &middot; PASSMEKSA</span>
                    </div>
                    <span class="stamp-rahasia">Rahasia</span>
                </div>

                <div class="token-slip" id="token-slip">
                    <div class="token-stub" aria-hidden="true">
                        <span class="token-stub-label">Seri</span>
                        <span class="token-stub-num">09</span>
                        <span class="token-stub-year"><?php echo date('Y'); ?></span>
                    </div>

                    <div class="token-main">
                        <div class="slip-head">
                            <span class="slip-icon" aria-hidden="true">
                                <?php echo ui_icon('lock', 'h-5 w-5'); ?>
                            </span>
                            <div>
                                <h2 class="slip-title">Masuk Bilik Suara</h2>
                                <p class="slip-desc">Gunakan kode 10 karakter dari WhatsApp panitia.</p>
                            </div>
                        </div>

                        <?php if ($electionCountdown !== null): ?>
                            <div class="election-countdown"
                                 data-election-countdown
                                 data-target="<?php echo e((string) ($electionCountdown['target'] * 1000)); ?>"
                                 data-server-now="<?php echo e((string) ($electionCountdown['server_now'] * 1000)); ?>"
                                 data-mode="<?php echo e($electionCountdown['mode']); ?>"
                                 role="timer"
                                 aria-label="<?php echo e($electionCountdown['label']); ?>">
                                <div class="election-countdown-head">
                                    <span class="election-countdown-label">
                                        <?php echo ui_icon('calendar', 'h-4 w-4'); ?>
                                        <?php echo e($electionCountdown['label']); ?>
                                    </span>
                                    <span class="election-countdown-date"><?php echo e($electionCountdown['date_label']); ?></span>
                                </div>
                                <div class="election-countdown-clock" data-election-countdown-clock>--:--:--</div>
                                <p class="election-countdown-note"><?php echo e($electionCountdown['note']); ?></p>
                            </div>
                        <?php endif; ?>

                        <?php echo render_flash(); ?>

                        <?php if (!$electionOpen): ?>
                            <div class="alert alert-info" role="status">
                                <?php echo ui_icon('lock', 'h-4 w-4 shrink-0'); ?>
                                <span><?php echo e($electionReason ?? 'Bilik suara sedang ditutup.'); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-error" role="alert">
                                <?php echo ui_icon('warning', 'h-4 w-4 shrink-0'); ?>
                                <span><?php echo e($error); ?></span>
                            </div>
                        <?php endif; ?>

                        <form class="slip-form" method="POST">
                            <?php echo csrf_field(); ?>
                            <div class="slip-label-row">
                                <label class="field-label" for="token">Kode Token</label>
                                <button type="button" class="btn btn-secondary btn-sm slip-paste" data-token-paste
                                        <?php echo $electionOpen ? '' : 'disabled'; ?>>
                                    <?php echo ui_icon('clipboard', 'h-4 w-4'); ?>
                                    <span>Tempel</span>
                                </button>
                            </div>
                            <div class="slip-field">
                                <input id="token"
                                       class="token-input"
                                       type="text"
                                       name="token"
                                       placeholder="A1B2C3D4E5"
                                       required
                                       minlength="10"
                                       maxlength="10"
                                       pattern="[A-Fa-f0-9]{10}"
                                       title="Masukkan 10 karakter huruf A-F dan angka 0-9"
                                       autocomplete="off"
                                       autocapitalize="characters"
                                       spellcheck="false"
                                       inputmode="text"
                                       aria-describedby="token-help token-paste-note"
                                       <?php echo $electionOpen ? '' : 'disabled'; ?>>
                                <button type="submit" name="login" class="btn btn-primary slip-submit"
                                        <?php echo $electionOpen ? '' : 'disabled'; ?>>
                                    Masuk
                                    <?php echo ui_icon('arrow-right', 'h-4 w-4'); ?>
                                </button>
                            </div>
                            <p class="slip-paste-note" id="token-paste-note" data-token-paste-note role="status" aria-live="polite" hidden></p>
                        </form>

                        <p class="slip-hint" id="token-help">Belum punya token? <a href="daftar.php">Daftar sekarang</a></p>

                        <div class="slip-secure">
                            <?php echo ui_icon('shield', 'h-4 w-4'); ?>
                            <span>Token hanya bisa digunakan satu kali. Pilihan Anda rahasia dan tidak dibagikan.</span>
                        </div>

                        <span class="token-seal" aria-hidden="true">Sah</span>
                    </div>
                </div>

                <div class="hero-meta-line" aria-label="Ketentuan pemilihan">
                    <span class="hero-meta-item"><b>01</b> Token</span>
                    <span class="hero-meta-item"><b>01</b> Suara</span>
                    <span class="hero-meta-item"><b>100%</b> Rahasia</span>
                </div>
            </div>
        </section>

        <section class="section" id="alur">
            <div class="section-inner">
                <div class="section-head">
                    <div>
                        <span class="kicker">Tata Cara</span>
                        <h2 class="section-heading">Tiga langkah menuju bilik suara.</h2>
                    </div>
                    <p class="section-sub">
                        Alurnya sengaja dibuat pendek: terima token, pelajari pasangan calon,
                        lalu kirim satu suara. Tidak ada langkah tambahan yang membingungkan.
                    </p>
                </div>

                <ol class="flow-steps">
                    <li class="flow-step">
                        <div class="flow-top">
                            <span class="flow-num">01</span>
                            <span class="flow-icon" aria-hidden="true"><?php echo ui_icon('lock', 'h-4 w-4'); ?></span>
                        </div>
                        <h3>Terima token</h3>
                        <p>Setelah pendaftaran disetujui, panitia mengirim kode 10 karakter melalui WhatsApp. Simpan kode itu sampai hari pemungutan.</p>
                    </li>
                    <li class="flow-step">
                        <div class="flow-top">
                            <span class="flow-num">02</span>
                            <span class="flow-icon" aria-hidden="true"><?php echo ui_icon('users', 'h-4 w-4'); ?></span>
                        </div>
                        <h3>Pelajari kandidat</h3>
                        <p>Baca visi dan misi setiap pasangan calon. Semua profil dibuka setelah Anda masuk dengan token yang sah.</p>
                    </li>
                    <li class="flow-step">
                        <div class="flow-top">
                            <span class="flow-num">03</span>
                            <span class="flow-icon" aria-hidden="true"><?php echo ui_icon('check', 'h-4 w-4'); ?></span>
                        </div>
                        <h3>Kirim suara</h3>
                        <p>Pilih ketua dan wakil, lalu konfirmasi. Setelah terkirim, suara tercatat permanen dan tidak dapat diubah.</p>
                    </li>
                </ol>

                <p class="section-note">
                    <?php echo ui_icon('shield', 'h-4 w-4'); ?>
                    <span>Token hanya berlaku untuk satu pemilih. Jika token hilang, hubungi panitia sebelum bilik ditutup.</span>
                </p>
            </div>
        </section>

        <section class="section-band" id="tentang">
            <div class="section-inner">
                <div class="memo">
                    <div class="memo-head">
                        <span class="kicker">Keterangan Resmi</span>
                        <h2>Satu pemilih, satu suara, tanpa kompromi.</h2>
                        <p>
                            Pemilihan ini memakai token sekali pakai dan pencatatan audit.
                            Panitia dapat menelusuri kejadian teknis, tetapi tidak membuka
                            pilihan Anda kepada pemilih lain.
                        </p>
                    </div>

                    <dl class="memo-list">
                        <div class="memo-row">
                            <dt>01 &middot; Kode token</dt>
                            <dd><strong>10 karakter, satu kali pakai.</strong> Token dikirim lewat WhatsApp setelah akun disetujui admin dan tidak dapat dipakai ulang.</dd>
                        </div>
                        <div class="memo-row">
                            <dt>02 &middot; Kerahasiaan</dt>
                            <dd>Pilihan tidak ditampilkan ke publik. Rekap hanya menampilkan jumlah suara, bukan identitas pemilih.</dd>
                        </div>
                        <div class="memo-row">
                            <dt>03 &middot; Audit</dt>
                            <dd>Identitas, pilihan, dan data perangkat dicatat untuk keperluan audit internal. Akses dibatasi pada admin berwenang.</dd>
                        </div>
                        <div class="memo-row">
                            <dt>04 &middot; Bantuan</dt>
                            <dd>Token tidak sampai atau lupa kata sandi? Hubungi panitia melalui kanal WhatsApp resmi Diklat 9 PASSMEKSA.</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        <section class="closing-band">
            <div class="closing-inner">
                <span class="kicker">Pintu Bilik Suara</span>
                <h2>Suara Anda menentukan arah Diklat 9.</h2>
                <p>Sudah menerima token? Masuk sekarang, baca visi dan misi pasangan calon, lalu kirim pilihan Anda sebelum bilik ditutup.</p>
                <div class="closing-actions">
                    <a href="#token-slip" class="btn btn-primary btn-lg">Masuk dengan Token</a>
                    <a href="daftar.php" class="btn btn-secondary btn-lg">Daftar Pemilih</a>
                </div>
                <p class="closing-note">Pemilihan Ketua &amp; Wakil &middot; Diklat IX PASSMEKSA</p>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/partials/public_footer.php'; ?>
    <?php
    $pageScripts = ['assets/js/lentera.js', 'assets/js/token-tools.js', 'assets/js/election_countdown.js'];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
