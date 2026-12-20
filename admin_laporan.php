<?php
require_once __DIR__ . '/includes/init.php';
require_admin();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow');

require_once __DIR__ . '/includes/report.php';

$filters = report_filters();
$candidates = db_all('SELECT id, TRIM(nama) AS nama, TRIM(COALESCE(nama_wakil, \'\')) AS nama_wakil FROM candidates ORDER BY id ASC');
$data = report_data($filters);

$topVotes = 0;
$topCandidates = [];
foreach ($data['candidates'] as $candidateRow) {
    $candidateVotes = (int) $candidateRow['suara'];
    if ($candidateVotes > $topVotes) {
        $topVotes = $candidateVotes;
        $topCandidates = [$candidateRow];
    } elseif ($candidateVotes > 0 && $candidateVotes === $topVotes) {
        $topCandidates[] = $candidateRow;
    }
}
$topIsTie = count($topCandidates) > 1;

if (is_post() && isset($_POST['export'])) {
    verify_csrf();
    $type = (string) $_POST['export'] === 'pemilih' ? 'pemilih' : 'rekap';
    report_send_csv($type, $data, $filters, $candidates);
}

$settings = election_settings(true);
$status = election_valid_status((string) $settings['status']);
$filterSummary = report_filter_summary($filters, $candidates);
$voteFilterActive = report_filter_vote_active($filters);

$pendingRow = db_one("SELECT COUNT(*) AS total FROM pendaftar WHERE status = 'pending'");
$pendingCount = (int) ($pendingRow['total'] ?? 0);

$pageTitle = 'Laporan Pemilihan - Diklat 9 PASSMEKSA';
$pageDescription = 'Laporan hasil pemilihan Ketua & Wakil Diklat 9 PASSMEKSA beserta rekap dan daftar pemilih.';
$activeAdmin = 'laporan';
$adminPageTitle = 'Laporan Pemilihan';
$adminPageKicker = 'Rekapitulasi & Berita Acara';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body admin-body" data-realtime="badge">
    <?php include __DIR__ . '/includes/partials/admin_header.php'; ?>

    <main id="main-content" class="admin-main">
        <div class="admin-content">
            <?php echo render_flash(); ?>

            <div class="admin-page-head report-page-head">
                <div>
                    <span class="kicker">Dokumen Rekapitulasi</span>
                    <h2 class="page-title">Laporan yang bisa dicetak dan diunduh.</h2>
                    <p class="page-subtitle">Data pemilih hanya untuk panitia. Token, IP, dan perangkat tidak pernah masuk laporan.</p>
                </div>
                <div class="report-actions no-print">
                    <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm">
                        <?php echo ui_icon('document', 'h-4 w-4'); ?>
                        Cetak / PDF
                    </button>
                    <form method="POST" action="admin_laporan.php">
                        <?php echo csrf_field(); ?>
                        <?php echo report_filter_hidden_fields($filters); ?>
                        <input type="hidden" name="export" value="rekap">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?php echo ui_icon('chart', 'h-4 w-4'); ?>
                            Unduh Rekap
                        </button>
                    </form>
                    <form method="POST" action="admin_laporan.php">
                        <?php echo csrf_field(); ?>
                        <?php echo report_filter_hidden_fields($filters); ?>
                        <input type="hidden" name="export" value="pemilih">
                        <button type="submit" class="btn btn-secondary btn-sm">
                            <?php echo ui_icon('users', 'h-4 w-4'); ?>
                            Unduh Pemilih
                        </button>
                    </form>
                </div>
            </div>

            <section class="panel mb-4 no-print">
                <div class="panel-head">
                    <div>
                        <h2>Filter Laporan</h2>
                        <p>Filter ikut terbawa ke grafik, tabel, dan file ekspor.</p>
                    </div>
                    <?php echo ui_icon('search', 'h-5 w-5 text-gold-ink'); ?>
                </div>

                <form method="GET" action="admin_laporan.php" class="panel-body">
                    <div class="report-filter-grid">
                        <div>
                            <label for="filter_generasi" class="label">Generasi</label>
                            <select id="filter_generasi" name="generasi" class="input">
                                <option value="">Semua generasi</option>
                                <?php for ($i = 1; $i <= 13; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $filters['generasi'] === (string) $i ? 'selected' : ''; ?>>
                                        Generasi <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label for="filter_kandidat" class="label">Kandidat</label>
                            <select id="filter_kandidat" name="kandidat" class="input">
                                <option value="">Semua kandidat</option>
                                <?php foreach ($candidates as $candidate): ?>
                                    <option value="<?php echo (int) $candidate['id']; ?>" <?php echo $filters['candidate_id'] === (int) $candidate['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($candidate['nama']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="filter_dari" class="label">Dari tanggal</label>
                            <input id="filter_dari" type="date" name="dari" value="<?php echo e($filters['from']); ?>" class="input">
                        </div>
                        <div>
                            <label for="filter_sampai" class="label">Sampai tanggal</label>
                            <input id="filter_sampai" type="date" name="sampai" value="<?php echo e($filters['to']); ?>" class="input">
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?php echo ui_icon('search', 'h-4 w-4'); ?>
                            Terapkan Filter
                        </button>
                        <?php if (report_filter_active($filters)): ?>
                            <a href="admin_laporan.php" class="btn btn-secondary btn-sm">Hapus Filter</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <article class="report-sheet">
                <header class="report-kop">
                    <img src="<?php echo e(asset_url('assets/img/passmeksa-sm.png')); ?>" width="58" height="58" alt="Logo PASSMEKSA">
                    <div class="report-kop-text">
                        <span>PASSMEKSA</span>
                        <strong>Panitia Pemilihan Ketua &amp; Wakil Diklat IX</strong>
                        <small>Sekretariat Diklat 9 &middot; Laporan Rekapitulasi Suara</small>
                    </div>
                    <div class="report-kop-status">
                        <span class="<?php echo e(election_badge_class($status)); ?>"><?php echo e(election_label($status)); ?></span>
                        <small>No. LAP / <?php echo date('Ymd'); ?></small>
                    </div>
                </header>

                <div class="report-title">
                    <span class="kicker">Berita Acara Rekapitulasi</span>
                    <h3>Laporan Hasil Pemilihan Ketua &amp; Wakil Diklat IX</h3>
                    <p><?php echo e($filterSummary); ?></p>
                </div>

                <div class="report-meta">
                    <span><b>Dicetak</b> <?php echo e(date('d/m/Y H:i')); ?> WIB</span>
                    <span><b>Oleh</b> <?php echo e((string) ($_SESSION['admin_name'] ?? 'Admin')); ?></span>
                    <span><b>Status</b> <?php echo e(election_label($status)); ?></span>
                </div>

                <?php if ($voteFilterActive): ?>
                    <p class="report-note no-print">
                        Filter kandidat/tanggal aktif: daftar pemilih hanya menampilkan suara yang sesuai filter.
                        Partisipasi tetap dihitung dari seluruh pemilih terdaftar pada generasi terpilih.
                    </p>
                <?php endif; ?>

                <div class="report-summary">
                    <div class="report-summary-item">
                        <span>Pemilih terdaftar</span>
                        <strong><?php echo (int) $data['summary']['total_voters']; ?></strong>
                    </div>
                    <div class="report-summary-item">
                        <span>Sudah memilih</span>
                        <strong><?php echo (int) $data['summary']['voted']; ?></strong>
                    </div>
                    <div class="report-summary-item">
                        <span>Belum memilih</span>
                        <strong><?php echo (int) $data['summary']['not_voted']; ?></strong>
                    </div>
                    <div class="report-summary-item">
                        <span>Partisipasi</span>
                        <strong><?php echo e(report_percent_text((float) $data['summary']['participation'])); ?></strong>
                    </div>
                    <div class="report-summary-item">
                        <span>Suara pada filter</span>
                        <strong><?php echo (int) $data['summary']['total_votes']; ?></strong>
                    </div>
                    <div class="report-summary-item">
                        <span>Pasangan calon</span>
                        <strong><?php echo (int) $data['summary']['candidate_count']; ?></strong>
                    </div>
                </div>

                <section class="report-block report-winner report-print-only" aria-label="Suara Terbanyak">
                    <div class="report-winner-head">
                        <h4>Suara Terbanyak</h4>
                        <?php if ($topVotes > 0): ?>
                            <span class="badge <?php echo $topIsTie ? 'badge-neutral' : 'badge-navy'; ?>">
                                <?php echo $topIsTie ? 'Seri' : 'Pemenang'; ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($topVotes <= 0): ?>
                        <p class="report-winner-empty">Belum ada suara yang tercatat pada filter ini.</p>
                    <?php else: ?>
                        <div class="report-winner-grid">
                            <?php foreach ($topCandidates as $leader): ?>
                                <article class="report-winner-card">
                                    <div class="report-winner-person">
                                        <span>Ketua</span>
                                        <strong><?php echo e((string) $leader['nama']); ?></strong>
                                    </div>
                                    <div class="report-winner-person">
                                        <span>Wakil</span>
                                        <strong><?php echo e($leader['nama_wakil'] !== '' ? (string) $leader['nama_wakil'] : '-'); ?></strong>
                                    </div>
                                    <div class="report-winner-stats">
                                        <div>
                                            <span>Perolehan Suara</span>
                                            <strong><?php echo (int) $leader['suara']; ?></strong>
                                        </div>
                                        <div>
                                            <span>Persentase</span>
                                            <strong><?php echo e(report_percent_text((float) $leader['persen'])); ?></strong>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <div class="report-chart-grid">
                    <section class="report-block">
                        <h4>Perolehan Suara per Kandidat</h4>
                        <div class="report-chart-box">
                            <canvas id="reportVoteChart"></canvas>
                        </div>
                        <div class="report-chart-print">
                            <canvas id="reportVoteChartPrint" width="700" height="136" aria-hidden="true"></canvas>
                        </div>
                    </section>
                    <section class="report-block">
                        <h4>Partisipasi per Generasi</h4>
                        <div class="report-chart-box">
                            <canvas id="reportGenChart"></canvas>
                        </div>
                        <div class="report-chart-print">
                            <canvas id="reportGenChartPrint" width="700" height="136" aria-hidden="true"></canvas>
                        </div>
                    </section>
                    <section class="report-block report-chart-wide">
                        <h4>Suara Masuk per Hari</h4>
                        <div class="report-chart-box report-chart-box-wide">
                            <canvas id="reportTimelineChart"></canvas>
                        </div>
                        <div class="report-chart-print">
                            <canvas id="reportTimelineChartPrint" width="700" height="120" aria-hidden="true"></canvas>
                        </div>
                    </section>
                </div>

                <section class="report-block">
                    <h4>Rekap Kandidat</h4>
                    <div class="table-shell">
                        <table class="table report-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Ketua</th>
                                    <th>Nama Wakil</th>
                                    <th class="text-right">Suara</th>
                                    <th class="text-right">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data['candidates'] as $index => $candidate): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td class="font-semibold"><?php echo e($candidate['nama']); ?></td>
                                        <td><?php echo e($candidate['nama_wakil']); ?></td>
                                        <td class="text-right font-mono"><?php echo (int) $candidate['suara']; ?></td>
                                        <td class="text-right font-mono"><?php echo e(report_percent_text((float) $candidate['persen'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($data['candidates'])): ?>
                                    <tr><td colspan="5" class="empty-state">Belum ada kandidat.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="report-block">
                    <h4>Rekap Generasi</h4>
                    <div class="table-shell">
                        <table class="table report-table">
                            <thead>
                                <tr>
                                    <th>Generasi</th>
                                    <th class="text-right">Terdaftar</th>
                                    <th class="text-right">Sudah Memilih</th>
                                    <th class="text-right">Belum Memilih</th>
                                    <th class="text-right">Partisipasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data['generations'] as $generation): ?>
                                    <tr>
                                        <td class="font-semibold">Generasi <?php echo e($generation['generasi']); ?></td>
                                        <td class="text-right font-mono"><?php echo (int) $generation['terdaftar']; ?></td>
                                        <td class="text-right font-mono"><?php echo (int) $generation['sudah']; ?></td>
                                        <td class="text-right font-mono"><?php echo (int) $generation['belum']; ?></td>
                                        <td class="text-right font-mono"><?php echo e(report_percent_text((float) $generation['persen'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($data['generations'])): ?>
                                    <tr><td colspan="5" class="empty-state">Belum ada pemilih terdaftar.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="report-block no-print">
                    <h4>Daftar Pemilih</h4>
                    <div class="table-shell">
                        <table class="table report-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Gen</th>
                                    <th>WhatsApp</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Pilihan</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data['voters'] as $index => $voter): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td class="font-semibold"><?php echo e($voter['nama']); ?></td>
                                        <td><?php echo e($voter['generasi']); ?></td>
                                        <td class="font-mono"><?php echo e(format_phone_id((string) $voter['no_hp'])); ?></td>
                                        <td class="report-email"><?php echo e($voter['email']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $voter['status_text'] === 'Sudah memilih' ? 'badge-success' : 'badge-neutral'; ?>">
                                                <?php echo e($voter['status_text']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($voter['kandidat_nama'] !== ''): ?>
                                                <?php echo e($voter['kandidat_nama']); ?>
                                                <span class="report-wakil">&middot; <?php echo e($voter['kandidat_wakil']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="whitespace-nowrap font-mono text-[11px]">
                                            <?php echo e(report_format_datetime($voter['waktu'] ?? null)); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($data['voters'])): ?>
                                    <tr><td colspan="8" class="empty-state">Tidak ada pemilih yang cocok dengan filter.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="report-note">Token akses, alamat IP, dan identitas perangkat tidak ditampilkan di laporan ini.</p>
                </section>

                <footer class="report-signature">
                    <div class="report-signature-place">
                        <span>Ditetapkan di: ____________________</span>
                        <span>Tanggal: <?php echo e(date('d/m/Y')); ?></span>
                    </div>
                    <div class="report-signature-grid">
                        <div>
                            <span>Mengetahui,</span>
                            <strong>Ketua Panitia</strong>
                            <span class="report-sign-line"></span>
                            <small>Nama &amp; tanda tangan</small>
                        </div>
                        <div>
                            <span>Menyetujui,</span>
                            <strong>Sekretaris</strong>
                            <span class="report-sign-line"></span>
                            <small>Nama &amp; tanda tangan</small>
                        </div>
                    </div>
                </footer>
            </article>
        </div>
    </main>

    <script type="application/json" id="reportChartData">
        <?php
        echo json_encode([
            'candidateLabels' => array_map(static fn(array $row): string => (string) $row['nama'], $data['candidates']),
            'candidateVotes' => array_map(static fn(array $row): int => (int) $row['suara'], $data['candidates']),
            'generationLabels' => array_map(static fn(array $row): string => 'Gen ' . $row['generasi'], $data['generations']),
            'generationRegistered' => array_map(static fn(array $row): int => (int) $row['terdaftar'], $data['generations']),
            'generationVoted' => array_map(static fn(array $row): int => (int) $row['sudah'], $data['generations']),
            'timelineLabels' => $data['timeline_labels'],
            'timelineVotes' => $data['timeline_votes'],
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
    </script>
    <?php
    $pageScripts = [
        'assets/js/vendor/chart.umd.min.js',
        'assets/js/admin_report.js',
        'assets/js/admin_realtime.js',
    ];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
