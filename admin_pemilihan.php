<?php
require_once __DIR__ . '/includes/init.php';
require_admin();

require_once __DIR__ . '/includes/handlers/admin_election.php';
handle_admin_election_actions();

$settings = election_settings(true);
$status = election_valid_status((string) $settings['status']);
$statusLabel = election_label($status);
$scheduleState = election_schedule_state(true);
$voteCount = election_vote_count(true);
$candidateCount = election_candidate_count();
$nextTransition = election_next_transition_at(true);

$voterRow = db_one('SELECT COUNT(*) AS total FROM pendaftar');
$voterCount = (int) ($voterRow['total'] ?? 0);
$canStartCycle = election_can_start_new_cycle(true) && ($voteCount > 0 || $voterCount > 0);

$pendingRow = db_one("SELECT COUNT(*) AS total FROM pendaftar WHERE status = 'pending'");
$pendingCount = (int) ($pendingRow['total'] ?? 0);

$scheduleNotes = [
    'before' => 'Jadwal buka belum tiba. Voting otomatis ditolak sampai waktunya.',
    'within' => 'Jadwal berada dalam rentang yang diizinkan.',
    'after' => 'Jadwal tutup sudah lewat. Voting otomatis ditolak.',
];
$scheduleNote = $scheduleNotes[$scheduleState] ?? '';
$scheduleNoteWarn = $scheduleState !== 'within';
$opensTimestamp = election_timestamp($settings['opens_at'] ?? null);

if (
    $status === 'draft'
    && $opensTimestamp !== null
    && $opensTimestamp <= time()
    && $candidateCount < 1
) {
    $scheduleNote = 'Jadwal buka sudah lewat, tetapi status tetap Draft karena belum ada pasangan calon. Tambahkan minimal satu pasangan calon agar jadwal diterapkan otomatis.';
    $scheduleNoteWarn = true;
}

$pageTitle = 'Status Pemilihan - Diklat 9 PASSMEKSA';
$pageDescription = 'Kelola status, jadwal, dan penguncian hasil pemilihan Diklat 9 PASSMEKSA.';
$activeAdmin = 'election';
$adminPageTitle = 'Status Pemilihan';
$adminPageKicker = 'Siklus & Integritas';
$modalIconRed = '!';
$modalConfirmColor = 'emerald';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body admin-body" data-realtime="badge">
    <?php include __DIR__ . '/includes/partials/admin_header.php'; ?>

    <main id="main-content" class="admin-main">
        <div class="admin-content">
            <?php echo render_flash(); ?>

            <?php if ($nextTransition !== null): ?>
                <div data-election-auto-refresh
                     data-target="<?php echo e((string) ($nextTransition * 1000)); ?>"
                     data-server-now="<?php echo e((string) (time() * 1000)); ?>"
                     hidden></div>
            <?php endif; ?>

            <div class="admin-page-head">
                <div>
                    <span class="kicker">Ruang Kendali Pemilihan</span>
                    <h2 class="page-title">Buka, tutup, dan kunci dengan sadar.</h2>
                    <p class="page-subtitle">Status dan jadwal diterapkan langsung oleh server pada setiap permintaan.</p>
                </div>
                <span class="<?php echo e(election_badge_class($status)); ?>"><?php echo e($statusLabel); ?></span>
            </div>

            <section class="panel mb-4">
                <div class="panel-body election-hero">
                    <div class="election-hero-main">
                        <span class="kicker">Status saat ini</span>
                        <h3 class="election-status-title"><?php echo e($statusLabel); ?></h3>
                        <p class="page-subtitle"><?php echo e(election_summary_text(true)); ?></p>
                        <p class="election-schedule-note <?php echo $scheduleNoteWarn ? 'is-warn' : ''; ?>">
                            <?php echo ui_icon('calendar', 'h-4 w-4'); ?>
                            <span><?php echo e($scheduleNote); ?></span>
                        </p>
                    </div>

                    <div class="election-facts">
                        <div class="election-fact">
                            <span>Suara tercatat</span>
                            <strong><?php echo $voteCount; ?></strong>
                        </div>
                        <div class="election-fact">
                            <span>Pasangan calon</span>
                            <strong><?php echo $candidateCount; ?></strong>
                        </div>
                        <div class="election-fact">
                            <span>Pendaftar pending</span>
                            <strong><?php echo $pendingCount; ?></strong>
                        </div>
                    </div>
                </div>
            </section>

            <ol class="election-steps" aria-label="Alur status pemilihan">
                <?php
                $steps = [
                    'draft' => ['01', 'Draft', 'Kandidat bebas diubah, bilik tertutup'],
                    'open' => ['02', 'Dibuka', 'Voting berjalan, kandidat terkunci'],
                    'closed' => ['03', 'Ditutup', 'Voting berhenti, hasil belum final'],
                    'locked' => ['04', 'Final', 'Hasil dikunci, seluruh data read-only'],
                ];
                $order = array_keys($steps);
                $currentIndex = array_search($status, $order, true);
                foreach ($steps as $key => $step):
                    $index = array_search($key, $order, true);
                    $className = 'election-step';
                    if ($index === $currentIndex) {
                        $className .= ' is-current';
                    } elseif ($index < $currentIndex) {
                        $className .= ' is-done';
                    }
                    ?>
                    <li class="<?php echo e($className); ?>">
                        <span class="election-step-num"><?php echo e($step[0]); ?></span>
                        <strong><?php echo e($step[1]); ?></strong>
                        <small><?php echo e($step[2]); ?></small>
                    </li>
                <?php endforeach; ?>
            </ol>

            <div class="admin-lower-grid mt-4">
                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Jadwal Pemilihan</h2>
                            <p>Diterapkan otomatis oleh server. Kosongkan jika tidak ingin membatasi waktu.</p>
                        </div>
                        <?php echo ui_icon('calendar', 'h-5 w-5 text-gold-ink'); ?>
                    </div>

                    <form method="POST" action="admin_pemilihan.php" class="panel-body space-y-3">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="aksi" value="simpan_jadwal">

                        <div>
                            <label for="opens_at" class="label">Dibuka pada</label>
                            <input id="opens_at" type="datetime-local" name="opens_at"
                                   value="<?php echo e(election_datetime_input($settings['opens_at'])); ?>"
                                   class="input" <?php echo election_can_edit_schedule() ? '' : 'disabled'; ?>>
                            <p class="election-help">Saat status Draft dan waktu ini tiba (dengan minimal satu pasangan calon), pemilihan dibuka otomatis.</p>
                        </div>
                        <div>
                            <label for="closes_at" class="label">Ditutup pada</label>
                            <input id="closes_at" type="datetime-local" name="closes_at"
                                   value="<?php echo e(election_datetime_input($settings['closes_at'])); ?>"
                                   class="input" <?php echo election_can_edit_schedule() ? '' : 'disabled'; ?>>
                            <p class="election-help">Saat status Dibuka dan waktu ini tiba, bilik suara ditutup otomatis.</p>
                        </div>

                        <?php if (election_can_edit_schedule()): ?>
                            <button type="submit" class="btn btn-secondary btn-block">
                                <?php echo ui_icon('check', 'h-4 w-4'); ?>
                                Simpan Jadwal
                            </button>
                        <?php else: ?>
                            <p class="empty-state">Hasil final: jadwal terkunci. Buka kunci ke Ditutup untuk mengubah jadwal.</p>
                        <?php endif; ?>
                    </form>
                </section>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Aksi Status</h2>
                            <p>Setiap perubahan dicatat di audit log.</p>
                        </div>
                        <?php echo ui_icon('lock', 'h-5 w-5 text-navy'); ?>
                    </div>

                    <div class="panel-body space-y-4">
                        <?php if ($status === 'draft'): ?>
                            <?php if ($candidateCount < 1): ?>
                                <div class="alert alert-error" role="alert">
                                    <?php echo ui_icon('warning', 'h-4 w-4 shrink-0'); ?>
                                    <span>Tambahkan minimal satu pasangan calon sebelum membuka pemilihan.</span>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="admin_pemilihan.php" id="form-open">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="aksi" value="ubah_status">
                                <input type="hidden" name="status" value="open">
                                <button type="button"
                                        onclick="showModal('form-open', 'Buka Pemilihan?', 'Setelah dibuka, kandidat terkunci dan pemilih dapat mulai mengirim suara.', 'green')"
                                        class="btn btn-success btn-lg btn-block"
                                        <?php echo $candidateCount < 1 ? 'disabled' : ''; ?>>
                                    <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                                    Buka Pemilihan Sekarang
                                </button>
                            </form>
                            <p class="election-help">Waktu buka aktual akan dicatat otomatis saat tombol ini ditekan.</p>

                        <?php elseif ($status === 'open'): ?>
                            <div class="alert alert-info" role="status">
                                <?php echo ui_icon('info', 'h-4 w-4 shrink-0'); ?>
                                <span>Selama dibuka, kandidat tidak dapat ditambah, diubah, atau dihapus.</span>
                            </div>

                            <form method="POST" action="admin_pemilihan.php" id="form-close">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="aksi" value="ubah_status">
                                <input type="hidden" name="status" value="closed">
                                <button type="button"
                                        onclick="showModal('form-close', 'Tutup Bilik Suara?', 'Pemilih tidak bisa lagi mengirim suara setelah bilik ditutup.', 'red')"
                                        class="btn btn-danger btn-lg btn-block">
                                    <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                                    Tutup Bilik Suara
                                </button>
                            </form>

                            <?php if ($voteCount === 0): ?>
                                <form method="POST" action="admin_pemilihan.php" class="election-inline-confirm">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="aksi" value="ubah_status">
                                    <input type="hidden" name="status" value="draft">
                                    <label for="konfirmasi_draft" class="label">Kembalikan ke draft (ketik DRAFT)</label>
                                    <div class="election-confirm-row">
                                        <input id="konfirmasi_draft" type="text" name="konfirmasi" class="input"
                                               placeholder="DRAFT" autocomplete="off" required>
                                        <button type="submit" class="btn btn-secondary">Kembalikan</button>
                                    </div>
                                    <p class="election-help">Hanya bisa karena belum ada suara yang masuk.</p>
                                </form>
                            <?php else: ?>
                                <p class="election-help">Pemilihan tidak dapat dikembalikan ke draft karena sudah ada <?php echo $voteCount; ?> suara.</p>
                            <?php endif; ?>

                        <?php elseif ($status === 'closed'): ?>
                            <div class="alert alert-info" role="status">
                                <?php echo ui_icon('info', 'h-4 w-4 shrink-0'); ?>
                                <span>Bilik sudah ditutup. Periksa rekapitulasi sebelum mengunci hasil final.</span>
                            </div>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <form method="POST" action="admin_pemilihan.php" id="form-reopen" class="flex-1">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="aksi" value="ubah_status">
                                    <input type="hidden" name="status" value="open">
                                    <button type="button"
                                            onclick="showModal('form-reopen', 'Buka Kembali?', 'Bilik akan dibuka lagi dan jadwal tutup lama dikosongkan. Atur jadwal baru setelahnya.', 'green')"
                                            class="btn btn-secondary btn-block">
                                        <?php echo ui_icon('refresh', 'h-4 w-4'); ?>
                                        Buka Kembali
                                    </button>
                                </form>
                                <a href="admin_laporan.php" class="btn btn-secondary flex-1">
                                    <?php echo ui_icon('document', 'h-4 w-4'); ?>
                                    Lihat Laporan
                                </a>
                            </div>

                            <?php if ($voteCount === 0): ?>
                                <form method="POST" action="admin_pemilihan.php" class="election-inline-confirm">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="aksi" value="ubah_status">
                                    <input type="hidden" name="status" value="draft">
                                    <label for="konfirmasi_draft_closed" class="label">Kembalikan ke Draft (ketik DRAFT)</label>
                                    <div class="election-confirm-row">
                                        <input id="konfirmasi_draft_closed" type="text" name="konfirmasi" class="input"
                                               placeholder="DRAFT" autocomplete="off" required>
                                        <button type="submit" class="btn btn-secondary">Kembalikan</button>
                                    </div>
                                    <p class="election-help">Belum ada suara, jadi data pemilih tetap aman.</p>
                                </form>
                            <?php else: ?>
                                <a href="#siklus-baru" class="btn btn-secondary btn-block">
                                    <?php echo ui_icon('refresh', 'h-4 w-4'); ?>
                                    Kembalikan ke Draft
                                </a>
                                <p class="election-help">Draft baru bisa dicapai setelah <?php echo $voteCount; ?> suara dan <?php echo $voterCount; ?> data pemilih diarsipkan lewat Siklus Baru di bawah.</p>
                            <?php endif; ?>

                            <form method="POST" action="admin_pemilihan.php" class="election-inline-confirm">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="aksi" value="ubah_status">
                                <input type="hidden" name="status" value="locked">
                                <label for="konfirmasi_kunci" class="label">Kunci hasil final (ketik KUNCI)</label>
                                <div class="election-confirm-row">
                                    <input id="konfirmasi_kunci" type="text" name="konfirmasi" class="input"
                                           placeholder="KUNCI" autocomplete="off" required>
                                    <button type="submit" class="btn btn-danger">Kunci Hasil</button>
                                </div>
                                <p class="election-help">Setelah dikunci, hasil masih bisa dibuka kembali ke Ditutup untuk koreksi, atau diarsipkan lewat Siklus Baru.</p>
                            </form>

                        <?php else: ?>
                            <div class="alert alert-success" role="status">
                                <?php echo ui_icon('shield', 'h-4 w-4 shrink-0'); ?>
                                <span>Hasil sudah final. Suara dan laporan tetap tersimpan.</span>
                            </div>

                            <form method="POST" action="admin_pemilihan.php" class="election-inline-confirm">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="aksi" value="ubah_status">
                                <input type="hidden" name="status" value="closed">
                                <label for="konfirmasi_buka" class="label">Buka kunci untuk koreksi (ketik BUKA)</label>
                                <div class="election-confirm-row">
                                    <input id="konfirmasi_buka" type="text" name="konfirmasi" class="input"
                                           placeholder="BUKA" autocomplete="off" required>
                                    <button type="submit" class="btn btn-secondary">Buka Kunci</button>
                                </div>
                                <p class="election-help">Status kembali ke Ditutup dan suara tetap utuh. Gunakan hanya jika ada kekeliruan; untuk pemilihan berikutnya gunakan Siklus Baru di bawah.</p>
                            </form>

                            <a href="admin_laporan.php" class="btn btn-secondary btn-block">
                                <?php echo ui_icon('document', 'h-4 w-4'); ?>
                                Lihat Laporan
                            </a>

                            <?php if ($voteCount === 0): ?>
                                <form method="POST" action="admin_pemilihan.php" class="election-inline-confirm">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="aksi" value="ubah_status">
                                    <input type="hidden" name="status" value="draft">
                                    <label for="konfirmasi_draft_final" class="label">Kembalikan ke Draft (ketik DRAFT)</label>
                                    <div class="election-confirm-row">
                                        <input id="konfirmasi_draft_final" type="text" name="konfirmasi" class="input"
                                               placeholder="DRAFT" autocomplete="off" required>
                                        <button type="submit" class="btn btn-secondary">Kembalikan</button>
                                    </div>
                                    <p class="election-help">Belum ada suara, jadi data pemilih tetap aman.</p>
                                </form>
                            <?php else: ?>
                                <a href="#siklus-baru" class="btn btn-secondary btn-block">
                                    <?php echo ui_icon('refresh', 'h-4 w-4'); ?>
                                    Kembalikan ke Draft
                                </a>
                                <p class="election-help">Untuk kembali ke Draft, arsipkan <?php echo $voteCount; ?> suara dan <?php echo $voterCount; ?> data pemilih lewat Siklus Baru di bawah.</p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <?php if ($status !== 'open'): ?>
                <section class="panel mt-4" id="siklus-baru" style="scroll-margin-top: 92px;">
                    <div class="panel-head">
                        <div>
                            <h2>Kembalikan ke Draft / Mulai Siklus Baru</h2>
                            <p>Jalur resmi mengosongkan data aktif tanpa menghapus riwayat.</p>
                        </div>
                        <?php echo ui_icon('refresh', 'h-5 w-5 text-gold-ink'); ?>
                    </div>

                    <div class="panel-body space-y-3">
                        <div class="alert alert-info" role="status">
                            <?php echo ui_icon('info', 'h-4 w-4 shrink-0'); ?>
                            <span>
                                Draft tidak bisa dipilih langsung selama masih ada suara.
                                Siklus baru akan mengarsipkan <b><?php echo $voteCount; ?> suara</b> dan
                                <b><?php echo $voterCount; ?> data pemilih</b>, lalu mengosongkan keduanya.
                                Kandidat tetap disimpan dan bisa diubah setelah status kembali ke Draft.
                            </span>
                        </div>

                        <form method="POST" action="admin_pemilihan.php" class="election-inline-confirm">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="aksi" value="siklus_baru">
                            <label for="konfirmasi_siklus" class="label">Ketik SIKLUS BARU untuk melanjutkan</label>
                            <div class="election-confirm-row">
                                <input id="konfirmasi_siklus" type="text" name="konfirmasi" class="input"
                                       placeholder="SIKLUS BARU" autocomplete="off" required
                                       <?php echo $canStartCycle ? '' : 'disabled'; ?>>
                                <button type="submit" class="btn btn-danger"
                                        <?php echo $canStartCycle ? '' : 'disabled'; ?>>
                                    <?php echo ui_icon('refresh', 'h-4 w-4'); ?>
                                    <?php echo $status === 'draft' ? 'Arsipkan &amp; Mulai Baru' : 'Arsipkan &amp; Kembalikan ke Draft'; ?>
                                </button>
                            </div>
                            <p class="election-help">
                                <?php if ($canStartCycle): ?>
                                    Data lama tetap tersimpan di arsip. Setelah ini pemilih dapat mendaftar ulang dengan nomor yang sama.
                                <?php else: ?>
                                    Belum ada suara atau data pemilih yang perlu diarsipkan.
                                <?php endif; ?>
                            </p>
                        </form>
                    </div>
                </section>
            <?php endif; ?>

            <section class="panel mt-4">
                <div class="panel-head">
                    <div>
                        <h2>Aturan Pengamanan</h2>
                        <p>Dicek di server, bukan hanya di tampilan.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <ul class="election-rules">
                        <li><strong>Draft</strong> — kandidat bebas diubah, voting tertutup, reset suara diarsipkan.</li>
                        <li><strong>Dibuka</strong> — terbuka otomatis saat jadwal buka tiba, voting mengikuti jadwal, kandidat terkunci, reset ditolak.</li>
                        <li><strong>Ditutup</strong> — tertutup otomatis saat jadwal tutup tiba, voting ditolak, approval baru dihentikan, hasil belum final.</li>
                        <li><strong>Final</strong> — hasil read-only; dapat dibuka kembali ke Ditutup untuk koreksi atau dikembalikan ke Draft lewat Siklus Baru.</li>
                        <li><strong>Siklus Baru</strong> — suara dan data pemilih diarsipkan, status kembali ke Draft, kandidat tetap ada.</li>
                    </ul>
                </div>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/includes/partials/modal.php'; ?>
    <?php
    $pageScripts = ['assets/js/script.js', 'assets/js/admin_realtime.js', 'assets/js/election_countdown.js'];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
