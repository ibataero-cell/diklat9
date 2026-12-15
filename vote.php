<?php
require_once __DIR__ . '/includes/init.php';
require_voter();
require_once __DIR__ . '/includes/handlers/vote.php';

$token = $_SESSION['voter_token'];
$user = db_one("SELECT * FROM pendaftar WHERE token = ? AND status = 'approved' LIMIT 1", [$token]);

if (!$user) {
    unset($_SESSION['voter_login'], $_SESSION['voter_data'], $_SESSION['voter_token']);
    flash('error', 'Akun pemilih tidak ditemukan atau belum disetujui admin.');
    redirect('index.php');
}

$_SESSION['voter_data'] = $user;

$myvote = db_one('SELECT * FROM votes WHERE token_used = ? LIMIT 1', [$token]);
$done = (bool) $myvote;
$error = handle_vote_submission($user, $token) ?? '';
$electionOpen = election_is_open();
$electionReason = election_block_reason();

$candidates = db_all('SELECT * FROM candidates ORDER BY id ASC');

$pageTitle = 'Bilik Suara - Diklat 9 PASSMEKSA';
$pageDescription = 'Bilik suara Diklat 9 PASSMEKSA: tentukan pilihan ketua dan wakil Anda.';
$variant = 'voter';
$voterName = (string) ($user['nama'] ?? '');
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body">
    <?php include __DIR__ . '/includes/partials/public_header.php'; ?>

    <main id="main-content" class="flex-1">
        <section class="page-band">
            <div class="page-band-inner">
                <div>
                    <span class="kicker">Bilik Suara &middot; Surat Suara 01</span>
                    <h1 class="page-band-title">Halo, <?php echo e($user['nama']); ?>.</h1>
                    <p class="page-band-lede">
                        Pelajari visi dan misi setiap pasangan calon, lalu tentukan satu pilihan.
                        Suara Anda tidak dapat diubah setelah dikirim.
                    </p>
                </div>

                <div class="ballot-status" aria-label="Status pemilih">
                    <span class="ballot-chip">Generasi <b><?php echo e($user['generasi']); ?></b></span>
                    <span class="ballot-chip">Token <b><?php echo e(mask_token($token)); ?></b></span>
                    <span class="<?php echo $done ? 'badge badge-success' : 'badge badge-gold'; ?>">
                        <?php echo $done ? 'Sudah memilih' : 'Belum memilih'; ?>
                    </span>
                </div>
            </div>
        </section>

        <div class="app-main">
            <?php echo render_flash(); ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert">
                    <?php echo ui_icon('warning', 'h-4 w-4 shrink-0'); ?>
                    <span><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$electionOpen && !$done): ?>
                <section class="panel vote-closed-panel">
                    <div class="panel-body text-center">
                        <span class="vote-closed-icon" aria-hidden="true"><?php echo ui_icon('lock', 'h-7 w-7'); ?></span>
                        <span class="kicker">Bilik Suara Tertutup</span>
                        <h2 class="section-heading mt-2">Pilihan belum bisa dikirim.</h2>
                        <p class="page-subtitle mx-auto mt-2" style="max-width: 46ch;">
                            <?php echo e($electionReason ?? 'Bilik suara sedang ditutup.'); ?>
                            Hubungi panitia jika Anda merasa ini keliru.
                        </p>
                        <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
                            <a href="index.php" class="btn btn-primary">Kembali ke Beranda</a>
                            <a href="logout_voter.php" class="btn btn-secondary">Keluar</a>
                        </div>
                    </div>
                </section>
            <?php else: ?>

            <div class="section-head">
                <div>
                    <span class="kicker">Pilih Pasangan Calon</span>
                    <h2 class="section-heading">Tentukan pilihan Anda.</h2>
                </div>
                <p class="section-sub">
                    <?php echo count($candidates); ?> pasangan calon &middot; satu suara.
                    Periksa kembali sebelum mengunci pilihan.
                </p>
            </div>

            <form id="voteForm" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="pilih" value="yes">
                <input type="hidden" name="device_id" id="devid">

                <div class="vote-grid <?php echo $done ? 'is-done' : ''; ?>">
                    <?php $index = 1; ?>
                    <?php foreach ($candidates as $row): ?>
                        <?php
                        $sel = ($done && (int) $myvote['candidate_id'] === (int) $row['id']);
                        $visi_id = 'visi-content-' . (int) $row['id'];
                        $nomor = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
                        ?>
                        <label class="vote-card <?php echo $sel ? 'is-selected' : ''; ?>">
                            <input type="radio"
                                   name="kandidat_id"
                                   value="<?php echo (int) $row['id']; ?>"
                                   data-paslon="<?php echo e($nomor); ?>"
                                   data-nama="<?php echo e($row['nama']); ?>"
                                   data-wakil="<?php echo e($row['nama_wakil']); ?>"
                                   required
                                   <?php echo $done ? 'disabled' : ''; ?>
                                   <?php echo $sel ? 'checked' : ''; ?>>

                            <div class="vote-card-body">
                                <div class="vote-card-media">
                                    <img src="<?php echo e('assets/uploads/' . $row['foto']); ?>"
                                         alt="Foto <?php echo e($row['nama']); ?>"
                                         loading="lazy"
                                         decoding="async">
                                    <span class="vote-card-number"><?php echo e($nomor); ?></span>
                                    <span class="vote-card-check">
                                        <?php echo ui_icon('check', 'h-3.5 w-3.5'); ?>
                                        Dipilih
                                    </span>
                                </div>

                                <div class="vote-card-status">
                                    <span class="vote-card-status-idle">
                                        <span class="vote-card-radio" aria-hidden="true"></span>
                                        Pilih Paslon <?php echo e($nomor); ?>
                                    </span>
                                    <span class="vote-card-status-active">
                                        <?php echo ui_icon('check', 'h-3.5 w-3.5'); ?>
                                        Paslon <?php echo e($nomor); ?> Dipilih
                                    </span>
                                    <span class="vote-card-status-done">
                                        Tidak Dipilih
                                    </span>
                                </div>

                                <div class="vote-card-content">
                                    <h3 class="vote-card-name"><?php echo e($row['nama']); ?></h3>
                                    <p class="vote-card-role">Calon Ketua &amp; Wakil</p>
                                    <p class="vote-card-wakil">Wakil: <?php echo e($row['nama_wakil']); ?></p>

                                    <button type="button"
                                            onclick="toggleVisi('<?php echo e($visi_id); ?>')"
                                            class="vote-card-toggle">
                                        <span class="flex items-center gap-2">
                                            <?php echo ui_icon('document', 'h-4 w-4'); ?>
                                            Lihat Visi &amp; Misi
                                        </span>
                                        <span id="icon-<?php echo e($visi_id); ?>" class="text-muted transition-transform duration-300">
                                            <?php echo ui_icon('arrow-right', 'h-4 w-4 rotate-90'); ?>
                                        </span>
                                    </button>

                                    <div id="<?php echo e($visi_id); ?>" class="vote-card-details hidden">
                                        <div class="mb-3">
                                            <strong>Visi</strong>
                                            <p>&ldquo;<?php echo nl2br(e($row['visi'])); ?>&rdquo;</p>
                                        </div>
                                        <div>
                                            <strong>Misi</strong>
                                            <?php if (trim((string) $row['misi']) !== ''): ?>
                                                <ol>
                                                    <?php
                                                    $list_misi = preg_split('/\r\n|\r|\n/', (string) $row['misi']);
                                                    foreach ($list_misi as $misi_point) {
                                                        $misi_point = trim($misi_point);
                                                        if ($misi_point !== '') {
                                                            echo '<li>' . e($misi_point) . '</li>';
                                                        }
                                                    }
                                                    ?>
                                                </ol>
                                            <?php else: ?>
                                                <p class="!mb-0">Belum ada misi yang dicantumkan.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </label>
                        <?php $index++; ?>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($candidates)): ?>
                    <div class="empty-state">Belum ada kandidat yang tersedia.</div>
                <?php endif; ?>

                <div class="vote-submit">
                    <?php if (!$done): ?>
                        <button type="submit" class="btn btn-primary btn-lg w-full px-10 sm:w-auto">
                            <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                            Kunci Pilihan Saya
                        </button>
                    <?php else: ?>
                        <button type="button" disabled class="btn btn-secondary btn-lg w-full cursor-not-allowed px-10 sm:w-auto">
                            <?php echo ui_icon('check', 'h-4 w-4'); ?>
                            Anda Sudah Memilih
                        </button>
                    <?php endif; ?>
                </div>
            </form>

            <?php include __DIR__ . '/includes/partials/privacy_notice.php'; ?>
            <?php endif; ?>
        </div>
    </main>

    <div id="voteModal"
         class="modal-backdrop hidden opacity-0"
         role="dialog"
         aria-modal="true"
         aria-labelledby="voteModalTitle"
         aria-describedby="voteModalDesc voteModalChoice">
        <div id="voteModalContent" class="modal-panel scale-90">
            <div class="modal-icon" aria-hidden="true"><?php echo ui_icon('check', 'h-7 w-7'); ?></div>
            <span class="kicker">Konfirmasi Terakhir</span>
            <h3 id="voteModalTitle">Kunci pilihan Anda?</h3>
            <p id="voteModalDesc" class="mt-2 text-sm leading-relaxed text-muted">
                Pastikan pasangan calon yang dipilih sudah benar.
                Suara tidak dapat diubah setelah dikirim.
            </p>
            <div id="voteModalChoice" class="vote-modal-choice" aria-live="polite">
                <span class="vote-modal-choice-number" id="voteModalNumber">&mdash;</span>
                <div class="vote-modal-choice-body">
                    <span class="vote-modal-choice-label">Paslon yang dipilih</span>
                    <strong class="vote-modal-choice-name" id="voteModalName">&mdash;</strong>
                    <span class="vote-modal-choice-wakil" id="voteModalWakil"></span>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" onclick="closeVoteModal()" class="btn btn-secondary flex-1">Batal</button>
                <button type="button" onclick="document.getElementById('voteForm').submit()" class="btn btn-success flex-1">Ya, Kirim</button>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/partials/public_footer.php'; ?>
    <?php
    $pageScripts = [
        'assets/js/vendor/fingerprintjs.min.js',
        'assets/js/vote.js',
    ];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
