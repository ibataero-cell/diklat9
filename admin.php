<?php
require_once __DIR__ . '/includes/init.php';
require_admin();

require_once __DIR__ . '/includes/handlers/admin_candidates.php';
handle_admin_candidate_actions($config);

$totalRow = db_one('SELECT COUNT(*) AS total FROM votes');
$total_suara = (int) ($totalRow['total'] ?? 0);

$pendingRow = db_one("SELECT COUNT(*) AS total FROM pendaftar WHERE status = 'pending'");
$pendingCount = (int) ($pendingRow['total'] ?? 0);

$electionStatus = election_status(true);
$electionSettings = election_settings(true);
$candidateLockReason = election_candidate_lock_reason(true);
$candidateVotes = [];

$candidates = db_all('SELECT * FROM candidates ORDER BY id ASC');
$labels_paslon = [];
$data_paslon = [];

foreach ($candidates as $candidate) {
    $countRow = db_one('SELECT COUNT(*) AS total FROM votes WHERE candidate_id = ?', [$candidate['id']]);
    $candidateVotes[(int) $candidate['id']] = (int) ($countRow['total'] ?? 0);
    $labels_paslon[] = $candidate['nama'];
    $data_paslon[] = $candidateVotes[(int) $candidate['id']];
}

$genRows = db_all('SELECT generasi, COUNT(*) AS total FROM votes GROUP BY generasi ORDER BY total DESC');
$labels_gen = [];
$data_gen = [];

foreach ($genRows as $gen) {
    $labels_gen[] = 'Gen ' . $gen['generasi'];
    $data_gen[] = (int) $gen['total'];
}

$logRows = vote_log_latest(5);

$pageTitle = 'Dashboard Admin - Diklat 9 PASSMEKSA';
$pageDescription = 'Dashboard admin Diklat 9 PASSMEKSA untuk memantau suara dan mengelola kandidat.';
$activeAdmin = 'dashboard';
$adminPageTitle = 'Dashboard';
$adminPageKicker = 'Ringkasan Pemilihan';
$modalIconRed = '!';
$modalConfirmLabel = 'Ya';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body admin-body" data-realtime="full">
    <?php include __DIR__ . '/includes/partials/admin_header.php'; ?>

    <main id="main-content" class="admin-main">
        <div class="admin-content">
            <?php echo render_flash(); ?>

            <div class="admin-page-head">
                <div>
                    <span class="kicker">Ruang Kendali</span>
                    <h2 class="page-title">Denyut pemilihan hari ini.</h2>
                    <p class="page-subtitle">Pantau suara masuk, kelola pasangan calon, dan jaga integritas bilik suara.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="<?php echo e(election_badge_class($electionStatus)); ?>"><?php echo e(election_label($electionStatus)); ?></span>
                    <span class="badge badge-neutral">Diklat IX &middot; <?php echo date('Y'); ?></span>
                </div>
            </div>

            <div class="election-strip">
                <div class="min-w-0">
                    <p class="election-strip-title">Status bilik suara</p>
                    <p class="election-strip-text"><?php echo e(election_summary_text(true)); ?></p>
                </div>
                <a href="admin_pemilihan.php" class="btn btn-secondary btn-sm shrink-0">
                    <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                    Kelola
                </a>
            </div>

            <div class="stat-grid">
                <div class="stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <p class="stat-label">Total Suara</p>
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-navy-100 text-navy">
                            <?php echo ui_icon('chart', 'h-4 w-4'); ?>
                        </span>
                    </div>
                    <p class="stat-value" data-stat="total_votes"><?php echo $total_suara; ?></p>
                    <p class="stat-hint">Suara yang sudah tercatat</p>
                </div>

                <div class="stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <p class="stat-label">Jumlah Kandidat</p>
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-gold-soft text-gold-ink">
                            <?php echo ui_icon('users', 'h-4 w-4'); ?>
                        </span>
                    </div>
                    <p class="stat-value" data-stat="candidates"><?php echo count($candidates); ?></p>
                    <p class="stat-hint">Pasangan calon aktif</p>
                </div>

                <div class="stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="stat-label text-rose-600"><?php echo election_can_reset() ? 'Arsipkan Suara' : 'Reset Terkunci'; ?></p>
                            <p class="mt-1 text-[10px] leading-relaxed text-muted">
                                <?php if (election_can_reset()): ?>
                                    <?php echo $total_suara > 0 ? $total_suara . ' suara disalin ke arsip sebelum tabel dikosongkan.' : 'Belum ada suara yang diarsipkan.'; ?>
                                <?php else: ?>
                                    Reset hanya boleh saat status draft.
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                            <?php echo ui_icon('warning', 'h-4 w-4'); ?>
                        </span>
                    </div>

                    <?php if (election_can_reset()): ?>
                        <form method="POST" action="admin.php" class="mt-3 space-y-2">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="reset_data" value="1">
                            <label for="konfirmasi_reset" class="sr-only">Ketik HAPUS untuk konfirmasi</label>
                            <input id="konfirmasi_reset" type="text" name="konfirmasi" class="input"
                                   placeholder="Ketik HAPUS" autocomplete="off" required
                                   <?php echo $total_suara > 0 ? '' : 'disabled'; ?>>
                            <button type="submit" class="btn btn-danger btn-sm w-full"
                                    <?php echo $total_suara > 0 ? '' : 'disabled'; ?>>
                                <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                                Reset &amp; Arsipkan
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="admin_pemilihan.php" class="btn btn-secondary btn-sm mt-3 w-full">
                            <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                            Lihat Status
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="chart-grid">
                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Perolehan Suara</h2>
                            <p>Jumlah suara per pasangan calon</p>
                        </div>
                        <span class="badge badge-navy">Realtime</span>
                    </div>
                    <div class="panel-body">
                        <div class="relative h-64 w-full sm:h-72">
                            <canvas id="voteChart"></canvas>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Partisipasi Gen</h2>
                            <p>Sebaran suara berdasarkan generasi</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="relative flex h-56 w-full justify-center sm:h-64">
                            <canvas id="genChart" class="max-w-full"></canvas>
                            <p id="genEmpty" class="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-muted <?php echo empty($data_gen) ? '' : 'hidden'; ?>">Belum ada suara.</p>
                        </div>
                    </div>
                </section>
            </div>

            <div class="admin-lower-grid">
                <section class="panel overflow-hidden">
                    <div class="panel-head">
                        <div>
                            <h2>Log 5 Suara Terakhir</h2>
                            <p>Pembaruan otomatis 4 detik &middot; log siklus ini</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="admin_log_suara.php" class="btn btn-secondary btn-sm">
                                <?php echo ui_icon('list', 'h-4 w-4'); ?>
                                Semua Log
                            </a>
                            <span class="live-indicator hidden sm:inline-flex"><span class="live-dot" aria-hidden="true"></span>Live</span>
                        </div>
                    </div>

                    <div class="space-y-2 px-4 pb-4 sm:hidden" data-vote-log="cards">
                        <?php foreach ($logRows as $log): ?>
                            <?php $logCandidate = (string) ($log['candidate_nama'] ?? ''); ?>
                            <div class="data-card">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="data-value truncate"><?php echo e($log['nama']); ?></p>
                                        <p class="data-label mt-1">Gen <?php echo e($log['generasi']); ?></p>
                                    </div>
                                    <span class="badge badge-neutral shrink-0"><?php echo e(vote_log_short_time($log['voted_at'])); ?></span>
                                </div>
                                <div class="mt-3 border-t border-line pt-3">
                                    <p class="data-label">Memilih</p>
                                    <p class="log-choice mt-0.5 text-sm"><?php echo e($logCandidate !== '' ? $logCandidate : '-'); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($logRows)): ?>
                            <p class="empty-state">Belum ada suara.</p>
                        <?php endif; ?>
                    </div>

                    <div class="table-shell hidden sm:block">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Pemilih</th>
                                    <th>Memilih</th>
                                </tr>
                            </thead>
                            <tbody data-vote-log="table">
                                <?php foreach ($logRows as $log): ?>
                                    <?php $logCandidate = (string) ($log['candidate_nama'] ?? ''); ?>
                                    <tr>
                                        <td class="whitespace-nowrap text-xs text-muted"><?php echo e(vote_log_short_time($log['voted_at'])); ?></td>
                                        <td class="font-semibold">
                                            <?php echo e($log['nama']); ?>
                                            <span class="log-gen">Gen <?php echo e($log['generasi']); ?></span>
                                        </td>
                                        <td class="log-choice"><?php echo e($logCandidate !== '' ? $logCandidate : '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($logRows)): ?>
                                    <tr><td colspan="3" class="empty-state">Belum ada suara.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Tambah Paslon</h2>
                            <p>Lengkapi data ketua dan wakil</p>
                        </div>
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-gold-soft text-gold-ink">
                            <?php echo ui_icon('plus', 'h-4 w-4'); ?>
                        </span>
                    </div>

                    <?php if ($candidateLockReason === null): ?>
                    <form method="POST" enctype="multipart/form-data" class="panel-body space-y-3">
                        <?php echo csrf_field(); ?>
                        <div>
                            <label for="nama_paslon" class="label">Nama Ketua</label>
                            <input id="nama_paslon" type="text" name="nama" placeholder="Nama ketua" required class="input">
                        </div>
                        <div>
                            <label for="wakil_paslon" class="label">Nama Wakil</label>
                            <input id="wakil_paslon" type="text" name="wakil" placeholder="Nama wakil" required class="input">
                        </div>
                        <div>
                            <label for="foto_paslon" class="label">Foto Paslon</label>
                            <input id="foto_paslon" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required class="block w-full text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-navy-600">
                            <p class="form-hint">Gunakan foto <strong>portrait 3:4</strong> (disarankan <strong>900&times;1200 px</strong>). Format JPG, PNG, atau WebP, maksimal 2 MB.</p>
                        </div>
                        <div>
                            <label for="visi_paslon" class="label">Visi</label>
                            <textarea id="visi_paslon" name="visi" rows="2" placeholder="Visi paslon..." class="textarea"></textarea>
                        </div>
                        <div>
                            <label for="misi_paslon" class="label">Misi</label>
                            <textarea id="misi_paslon"
                                      name="misi"
                                      rows="3"
                                      placeholder="Tulis misi pertama..."
                                      class="textarea"
                                      data-numbered-list
                                      aria-describedby="misi_paslon_hint"
                                      autocomplete="off">1. </textarea>
                            <p id="misi_paslon_hint" class="form-hint">Nomor urut dibuat otomatis. Tekan <strong>Enter</strong> untuk menambah poin misi baru.</p>
                        </div>
                        <button type="submit" name="tambah_paslon" class="btn btn-primary btn-block">
                            <?php echo ui_icon('plus', 'h-4 w-4'); ?>
                            Simpan Paslon
                        </button>
                    </form>
                    <?php else: ?>
                        <div class="panel-body">
                            <div class="alert alert-info" role="status">
                                <?php echo ui_icon('lock', 'h-4 w-4 shrink-0'); ?>
                                <span><?php echo e($candidateLockReason); ?></span>
                            </div>
                            <a href="admin_pemilihan.php" class="btn btn-secondary btn-block mt-3">
                                <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                                Buka Pengaturan Pemilihan
                            </a>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <section class="panel mt-3">
                <div class="panel-head">
                    <div>
                        <h2>List Kandidat</h2>
                        <p>Edit atau hapus data pasangan calon</p>
                    </div>
                    <span class="badge badge-neutral"><?php echo count($candidates); ?> paslon</span>
                </div>

                <div class="panel-body">
                    <div class="admin-candidates">
                        <?php foreach ($candidates as $row): ?>
                            <div class="admin-candidate-card">
                                <img src="<?php echo e('assets/uploads/' . $row['foto']); ?>"
                                     alt="Foto <?php echo e($row['nama']); ?>"
                                     loading="lazy">
                                <div class="min-w-0 flex-1">
                                    <h3><?php echo e($row['nama']); ?></h3>
                                    <p><?php echo e($row['nama_wakil']); ?></p>
                                    <span class="badge badge-neutral mt-2"><?php echo (int) ($candidateVotes[(int) $row['id']] ?? 0); ?> suara</span>
                                </div>
                                <div class="admin-candidate-actions">
                                    <?php $rowVotes = (int) ($candidateVotes[(int) $row['id']] ?? 0); ?>
                                    <?php if ($candidateLockReason === null): ?>
                                        <button type="button"
                                                onclick='openEditModal(<?php echo e(json_encode($row, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>)'
                                                class="icon-button text-navy"
                                                aria-label="Edit <?php echo e($row['nama']); ?>">
                                            <?php echo ui_icon('pencil', 'h-4 w-4'); ?>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="icon-button text-muted" disabled
                                                title="<?php echo e($candidateLockReason); ?>"
                                                aria-label="Edit terkunci <?php echo e($row['nama']); ?>">
                                            <?php echo ui_icon('pencil', 'h-4 w-4'); ?>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($candidateLockReason === null && $rowVotes === 0): ?>
                                        <form method="POST" action="admin.php" id="form-hapus-<?php echo (int) $row['id']; ?>">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="hapus_kandidat" value="<?php echo (int) $row['id']; ?>">
                                            <button type="button"
                                                    onclick="showModal('form-hapus-<?php echo (int) $row['id']; ?>', 'Hapus Paslon?', 'Yakin hapus paslon ini? Tindakan ini permanen dan tidak bisa dibatalkan.', 'red')"
                                                    class="icon-button text-rose-600"
                                                    aria-label="Hapus <?php echo e($row['nama']); ?>">
                                                <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="icon-button text-muted" disabled
                                                title="<?php echo e($candidateLockReason ?? 'Tidak bisa dihapus karena sudah memiliki suara.'); ?>"
                                                aria-label="Hapus terkunci <?php echo e($row['nama']); ?>">
                                            <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($candidates)): ?>
                            <p class="empty-state col-span-full">Belum ada kandidat.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/includes/partials/modal.php'; ?>

    <div id="editModal"
         class="modal-backdrop hidden opacity-0"
         role="dialog"
         aria-modal="true"
         aria-labelledby="editModalTitle">
        <div id="editModalBox" class="modal-panel max-w-md scale-90 text-left">
            <h3 id="editModalTitle" class="text-xl font-extrabold tracking-tight text-navy">Edit Paslon</h3>
            <p class="mt-1 text-xs text-muted">Perbarui data pasangan calon.</p>

            <form method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id_edit" id="edit_id">

                <div>
                    <label for="edit_nama" class="label">Nama Ketua</label>
                    <input type="text" name="nama" id="edit_nama" required class="input">
                </div>
                <div>
                    <label for="edit_wakil" class="label">Nama Wakil</label>
                    <input type="text" name="wakil" id="edit_wakil" required class="input">
                </div>
                <div>
                    <label for="edit_visi" class="label">Visi</label>
                    <textarea name="visi" id="edit_visi" rows="3" class="textarea"></textarea>
                </div>
                <div>
                    <label for="edit_misi" class="label">Misi</label>
                    <textarea name="misi"
                              id="edit_misi"
                              rows="4"
                              placeholder="Tulis misi pertama..."
                              class="textarea"
                              data-numbered-list
                              aria-describedby="edit_misi_hint"
                              autocomplete="off">1. </textarea>
                    <p id="edit_misi_hint" class="form-hint">Nomor urut dibuat otomatis. Tekan <strong>Enter</strong> untuk menambah poin misi baru.</p>
                </div>
                <div>
                    <label for="edit_foto" class="label">Ganti Foto (Opsional)</label>
                    <input id="edit_foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-navy-600">
                    <p class="form-hint">Gunakan foto <strong>portrait 3:4</strong> (disarankan <strong>900&times;1200 px</strong>). Format JPG, PNG, atau WebP, maksimal 2 MB.</p>
                </div>

                <div class="modal-actions">
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary flex-1">Batal</button>
                    <button type="submit" name="update_paslon" class="btn btn-primary flex-1">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script type="application/json" id="adminChartData">
        <?php
        echo json_encode([
            'labels' => $labels_paslon,
            'votes' => $data_paslon,
            'genLabels' => $labels_gen,
            'genVotes' => $data_gen,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
    </script>
    <?php
    $pageScripts = [
        'assets/js/vendor/chart.umd.min.js',
        'assets/js/script.js',
        'assets/js/admin.js',
        'assets/js/admin_realtime.js',
    ];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
