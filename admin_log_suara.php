<?php
require_once __DIR__ . '/includes/init.php';
require_admin();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow');

$filters = vote_log_filters();

$candidateOptions = [];
foreach (db_all('SELECT id, TRIM(nama) AS nama FROM candidates ORDER BY id ASC') as $candidate) {
    $candidateOptions[(int) $candidate['id']] = (string) $candidate['nama'];
}
$archivedCandidates = db_all(
    "SELECT DISTINCT candidate_id,
            COALESCE(NULLIF(TRIM(candidate_nama), ''), CONCAT('Kandidat #', candidate_id)) AS nama
     FROM votes_archive
     WHERE candidate_id > 0
     ORDER BY candidate_id ASC"
);
foreach ($archivedCandidates as $candidate) {
    $candidateId = (int) $candidate['candidate_id'];
    if (!isset($candidateOptions[$candidateId])) {
        $candidateOptions[$candidateId] = (string) $candidate['nama'];
    }
}
ksort($candidateOptions);

$generasiOptions = [];
foreach (db_all('SELECT DISTINCT generasi FROM votes UNION SELECT DISTINCT generasi FROM votes_archive ORDER BY generasi ASC') as $row) {
    $value = trim((string) ($row['generasi'] ?? ''));
    if ($value !== '') {
        $generasiOptions[] = $value;
    }
}

$perPage = 25;
$total = vote_log_count($filters);
$totalPages = max(1, (int) ceil($total / $perPage));
$pageParam = $_GET['page'] ?? 1;
$currentPage = max(1, is_string($pageParam) ? (int) $pageParam : 1);
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$logs = $total > 0 ? vote_log_page($filters, $perPage, $offset) : [];
$filterActive = vote_log_filter_active($filters);
$showingFrom = $total > 0 ? $offset + 1 : 0;
$showingTo = min($offset + count($logs), $total);

$pendingRow = db_one("SELECT COUNT(*) AS total FROM pendaftar WHERE status = 'pending'");
$pendingCount = (int) ($pendingRow['total'] ?? 0);

$paginationItems = [];
if ($totalPages > 1) {
    $windowStart = max(1, $currentPage - 2);
    $windowEnd = min($totalPages, $currentPage + 2);

    if ($windowStart > 1) {
        $paginationItems[] = 1;
        if ($windowStart > 2) {
            $paginationItems[] = null;
        }
    }
    for ($pageNumber = $windowStart; $pageNumber <= $windowEnd; $pageNumber++) {
        $paginationItems[] = $pageNumber;
    }
    if ($windowEnd < $totalPages) {
        if ($windowEnd < $totalPages - 1) {
            $paginationItems[] = null;
        }
        $paginationItems[] = $totalPages;
    }
}

$pageTitle = 'Log Suara Masuk - Diklat 9 PASSMEKSA';
$pageDescription = 'Semua log suara masuk Diklat 9 PASSMEKSA, termasuk arsip suara hasil reset dan siklus baru.';
$activeAdmin = 'log_suara';
$adminPageTitle = 'Log Suara Masuk';
$adminPageKicker = 'Riwayat Bilik Suara';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body admin-body" data-realtime="badge">
    <?php include __DIR__ . '/includes/partials/admin_header.php'; ?>

    <main id="main-content" class="admin-main">
        <div class="admin-content">
            <?php echo render_flash(); ?>

            <div class="admin-page-head">
                <div>
                    <span class="kicker">Jejak Suara Masuk</span>
                    <h2 class="page-title">Semua log suara masuk.</h2>
                    <p class="page-subtitle">Menampilkan log suara siklus pemilihan saat ini: suara aktif dan arsip reset. Siklus Baru akan mengosongkan daftar log untuk diisi suara siklus berikutnya.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-navy"><?php echo $total; ?> log</span>
                    <a href="admin.php" class="btn btn-secondary btn-sm">
                        <?php echo ui_icon('chart', 'h-4 w-4'); ?>
                        Dashboard
                    </a>
                </div>
            </div>

            <section class="panel mb-4">
                <div class="panel-head">
                    <div>
                        <h2>Filter Log Suara</h2>
                        <p>Cari pemilih, saring sumber, kandidat, dan generasi pada siklus saat ini.</p>
                    </div>
                    <?php echo ui_icon('search', 'h-5 w-5 text-gold-ink'); ?>
                </div>

                <form method="GET" action="admin_log_suara.php" class="panel-body">
                    <div class="log-filter-grid">
                        <div>
                            <label for="log_q" class="label">Cari pemilih</label>
                            <input id="log_q"
                                   type="search"
                                   name="q"
                                   value="<?php echo e($filters['q']); ?>"
                                   placeholder="Nama pemilih..."
                                   maxlength="100"
                                   class="input">
                        </div>
                        <div>
                            <label for="log_status" class="label">Sumber suara</label>
                            <select id="log_status" name="status" class="input">
                                <option value="">Aktif &amp; arsip</option>
                                <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Suara aktif</option>
                                <option value="archive" <?php echo $filters['status'] === 'archive' ? 'selected' : ''; ?>>Arsip suara</option>
                            </select>
                        </div>
                        <div>
                            <label for="log_kandidat" class="label">Kandidat</label>
                            <select id="log_kandidat" name="kandidat" class="input">
                                <option value="">Semua kandidat</option>
                                <?php foreach ($candidateOptions as $candidateId => $candidateName): ?>
                                    <option value="<?php echo (int) $candidateId; ?>" <?php echo $filters['candidate_id'] === (int) $candidateId ? 'selected' : ''; ?>>
                                        <?php echo e($candidateName); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="log_generasi" class="label">Generasi</label>
                            <select id="log_generasi" name="generasi" class="input">
                                <option value="">Semua generasi</option>
                                <?php foreach ($generasiOptions as $generasi): ?>
                                    <option value="<?php echo e($generasi); ?>" <?php echo $filters['generasi'] === $generasi ? 'selected' : ''; ?>>
                                        Generasi <?php echo e($generasi); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?php echo ui_icon('search', 'h-4 w-4'); ?>
                            Terapkan Filter
                        </button>
                        <?php if ($filterActive): ?>
                            <a href="admin_log_suara.php" class="btn btn-secondary btn-sm">Hapus Filter</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="panel overflow-hidden">
                <div class="panel-head">
                    <div>
                        <h2 class="flex items-center gap-2">
                            <?php echo ui_icon('list', 'h-4 w-4 text-gold-ink'); ?>
                            Daftar Log Suara
                        </h2>
                        <p>Urut dari suara terbaru. Suara arsip reset pada siklus ini tetap menjadi bagian riwayat.</p>
                    </div>
                    <span class="live-indicator hidden sm:inline-flex">
                        <span class="live-dot" aria-hidden="true"></span>
                        Riwayat
                    </span>
                </div>

                <?php if (empty($logs)): ?>
                    <p class="empty-state">
                        <?php echo $filterActive ? 'Belum ada log suara yang sesuai filter.' : 'Belum ada log suara masuk.'; ?>
                    </p>
                <?php else: ?>
                    <div class="space-y-2 px-4 py-4 sm:hidden">
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $isArchive = ($log['source'] ?? 'active') === 'archive';
                            $candidateName = (string) ($log['candidate_nama'] ?? '');
                            $candidateWakil = (string) ($log['candidate_wakil'] ?? '');
                            $reasonLabel = vote_log_reason_label($log['reason'] ?? '');
                            ?>
                            <div class="data-card">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="data-value truncate"><?php echo e($log['nama']); ?></p>
                                        <p class="data-label mt-1">Gen <?php echo e($log['generasi']); ?></p>
                                    </div>
                                    <span class="badge <?php echo $isArchive ? 'badge-neutral' : 'badge-success'; ?> shrink-0">
                                        <?php echo $isArchive ? 'Arsip' : 'Aktif'; ?>
                                    </span>
                                </div>
                                <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-line pt-4">
                                    <div class="min-w-0">
                                        <dt class="data-label">Waktu memilih</dt>
                                        <dd class="data-value text-[11px]"><?php echo e(vote_log_format_datetime($log['voted_at'] ?? null)); ?></dd>
                                    </div>
                                    <div class="min-w-0">
                                        <dt class="data-label">Memilih</dt>
                                        <dd class="log-choice text-xs"><?php echo e($candidateName !== '' ? $candidateName : '-'); ?></dd>
                                        <?php if ($candidateWakil !== ''): ?>
                                            <dd class="log-meta">Wakil: <?php echo e($candidateWakil); ?></dd>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($isArchive): ?>
                                        <div class="col-span-2 min-w-0">
                                            <dt class="data-label">Arsip</dt>
                                            <dd class="data-value text-[11px]">
                                                <?php echo e($reasonLabel !== '' ? $reasonLabel : 'Suara diarsipkan'); ?>
                                                &middot; <?php echo e(vote_log_format_datetime($log['archived_at'] ?? null)); ?>
                                            </dd>
                                        </div>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="table-shell hidden sm:block">
                        <table class="table min-w-[820px]">
                            <thead>
                                <tr>
                                    <th class="whitespace-nowrap">Waktu Memilih</th>
                                    <th>Pemilih</th>
                                    <th>Memilih</th>
                                    <th class="whitespace-nowrap">Sumber</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <?php
                                    $isArchive = ($log['source'] ?? 'active') === 'archive';
                                    $candidateName = (string) ($log['candidate_nama'] ?? '');
                                    $candidateWakil = (string) ($log['candidate_wakil'] ?? '');
                                    $reasonLabel = vote_log_reason_label($log['reason'] ?? '');
                                    ?>
                                    <tr class="align-top">
                                        <td class="whitespace-nowrap font-mono text-[11px] text-muted">
                                            <?php echo e(vote_log_format_datetime($log['voted_at'] ?? null)); ?>
                                        </td>
                                        <td class="font-semibold">
                                            <?php echo e($log['nama']); ?>
                                            <span class="log-gen">Gen <?php echo e($log['generasi']); ?></span>
                                        </td>
                                        <td>
                                            <span class="log-choice"><?php echo e($candidateName !== '' ? $candidateName : '-'); ?></span>
                                            <?php if ($candidateWakil !== ''): ?>
                                                <span class="log-meta">Wakil: <?php echo e($candidateWakil); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <span class="badge <?php echo $isArchive ? 'badge-neutral' : 'badge-success'; ?>">
                                                <?php echo $isArchive ? 'Arsip' : 'Aktif'; ?>
                                            </span>
                                            <?php if ($isArchive): ?>
                                                <span class="log-meta">
                                                    <?php echo e($reasonLabel !== '' ? $reasonLabel : 'Suara diarsipkan'); ?>
                                                    &middot; <?php echo e(vote_log_format_datetime($log['archived_at'] ?? null)); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="log-pagination">
                        <p class="log-pagination-info">
                            Menampilkan <?php echo $showingFrom; ?>&ndash;<?php echo $showingTo; ?>
                            dari <?php echo $total; ?> log suara
                        </p>
                        <?php if ($totalPages > 1): ?>
                            <nav class="log-pagination-links" aria-label="Navigasi halaman log suara">
                                <?php if ($currentPage > 1): ?>
                                    <a href="<?php echo e(vote_log_page_url($filters, $currentPage - 1)); ?>"
                                       class="btn btn-secondary btn-sm"
                                       rel="prev">
                                        <?php echo ui_icon('arrow-left', 'h-4 w-4'); ?>
                                        Sebelumnya
                                    </a>
                                <?php else: ?>
                                    <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">
                                        <?php echo ui_icon('arrow-left', 'h-4 w-4'); ?>
                                        Sebelumnya
                                    </span>
                                <?php endif; ?>

                                <?php foreach ($paginationItems as $item): ?>
                                    <?php if ($item === null): ?>
                                        <span class="log-pagination-gap" aria-hidden="true">&hellip;</span>
                                    <?php elseif ($item === $currentPage): ?>
                                        <span class="btn btn-primary btn-sm" aria-current="page"><?php echo $item; ?></span>
                                    <?php else: ?>
                                        <a href="<?php echo e(vote_log_page_url($filters, $item)); ?>" class="btn btn-secondary btn-sm">
                                            <?php echo $item; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>

                                <?php if ($currentPage < $totalPages): ?>
                                    <a href="<?php echo e(vote_log_page_url($filters, $currentPage + 1)); ?>"
                                       class="btn btn-secondary btn-sm"
                                       rel="next">
                                        Berikutnya
                                        <?php echo ui_icon('arrow-right', 'h-4 w-4'); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">
                                        Berikutnya
                                        <?php echo ui_icon('arrow-right', 'h-4 w-4'); ?>
                                    </span>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <p class="mt-4 flex items-start gap-2 text-[11px] leading-relaxed text-muted">
                <span class="mt-0.5 shrink-0"><?php echo ui_icon('info', 'h-4 w-4'); ?></span>
                <span>Log suara diambil dari suara aktif dan arsip reset pada siklus pemilihan saat ini. Reset suara tidak menghapus log siklus berjalan; Siklus Baru memulai log dari awal untuk siklus berikutnya.</span>
            </p>
        </div>
    </main>

    <?php
    $pageScripts = ['assets/js/admin_realtime.js'];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
