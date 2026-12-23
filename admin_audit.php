<?php
require_once __DIR__ . '/includes/init.php';
require_admin();

require_once __DIR__ . '/includes/handlers/admin_audit.php';
handle_admin_audit_actions();

$logs = db_all('SELECT * FROM admin_audit_log ORDER BY id DESC LIMIT 200');

$pendingRow = db_one("SELECT COUNT(*) AS total FROM pendaftar WHERE status = 'pending'");
$pendingCount = (int) ($pendingRow['total'] ?? 0);

$actionLabels = [
    'login' => 'Login',
    'logout' => 'Logout',
    'candidate_create' => 'Tambah kandidat',
    'candidate_update' => 'Edit kandidat',
    'candidate_delete' => 'Hapus kandidat',
    'voter_approve' => 'Approve pendaftar',
    'voter_delete' => 'Hapus pendaftar',
    'votes_reset' => 'Reset suara',
    'election_status' => 'Ubah status pemilihan',
    'election_auto_open' => 'Buka otomatis (jadwal)',
    'election_auto_close' => 'Tutup otomatis (jadwal)',
    'election_schedule' => 'Ubah jadwal pemilihan',
    'election_new_cycle' => 'Mulai siklus pemilihan baru',
    'report_export' => 'Ekspor laporan',
];

function audit_target_text(array $row): string
{
    $type = trim((string) ($row['target_type'] ?? ''));
    $id = (int) ($row['target_id'] ?? 0);

    if ($type === '' && $id === 0) {
        return '-';
    }

    return $type . ($id > 0 ? ' #' . $id : '');
}

function audit_details_text(?string $json): string
{
    if ($json === null || $json === '') {
        return '-';
    }

    $data = json_decode($json, true);
    if (!is_array($data)) {
        return $json;
    }

    $parts = [];
    foreach ($data as $key => $value) {
        if (is_bool($value)) {
            $value = $value ? 'ya' : 'tidak';
        } elseif (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $parts[] = $key . ': ' . $value;
    }

    return $parts ? implode(' • ', $parts) : '-';
}

$pageTitle = 'Audit Log Admin - Diklat 9 PASSMEKSA';
$pageDescription = 'Catatan aktivitas admin Diklat 9 PASSMEKSA. Maksimal 200 aksi terakhir.';
$activeAdmin = 'audit';
$adminPageTitle = 'Audit Log';
$adminPageKicker = 'Keamanan & Riwayat';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body admin-body" data-realtime="badge">
    <?php include __DIR__ . '/includes/partials/admin_header.php'; ?>

    <main id="main-content" class="admin-main">
        <div class="admin-content">
            <?php echo render_flash(); ?>

            <div class="admin-page-head">
                <div>
                    <span class="kicker">Jejak Aktivitas</span>
                    <h2 class="page-title">Audit log admin.</h2>
                    <p class="page-subtitle">Maksimal 200 aksi terakhir. Catatan ini hanya dapat dilihat oleh admin.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-navy"><?php echo count($logs); ?> catatan</span>
                    <form method="POST" action="admin_audit.php" id="form-reset-audit-log">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="reset_audit_log" value="1">
                        <button type="button"
                                onclick="showModal('form-reset-audit-log', 'Reset Audit Log?', 'Semua catatan audit log akan dihapus permanen. Log suara, arsip suara, dan data pemilihan tidak ikut terhapus.', 'red')"
                                class="btn btn-danger btn-sm"
                                <?php echo empty($logs) ? 'disabled' : ''; ?>>
                            <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                            Reset Log
                        </button>
                    </form>
                </div>
            </div>

            <section class="panel overflow-hidden">
                <div class="panel-head">
                    <div>
                        <h2 class="flex items-center gap-2">
                            <?php echo ui_icon('history', 'h-4 w-4 text-gold-ink'); ?>
                            Riwayat Aksi
                        </h2>
                        <p>Login, perubahan kandidat, approval, dan reset suara</p>
                    </div>
                    <span class="live-indicator hidden sm:inline-flex">
                        <span class="live-dot" aria-hidden="true"></span>
                        Tercatat
                    </span>
                </div>

                <div class="panel-body">
                    <div class="admin-audit-cards space-y-3 sm:hidden">
                        <?php foreach ($logs as $row): ?>
                            <?php $detailText = audit_details_text($row['details']); ?>
                            <div class="data-card admin-audit-card">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="data-value truncate"><?php echo e($row['username']); ?></p>
                                        <p class="mt-1 font-mono text-[11px] text-muted"><?php echo e($row['created_at']); ?></p>
                                    </div>
                                    <span class="badge badge-info shrink-0 whitespace-nowrap"><?php echo e($actionLabels[$row['action']] ?? $row['action']); ?></span>
                                </div>
                                <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-line pt-4">
                                    <div class="min-w-0">
                                        <dt class="data-label">Target</dt>
                                        <dd class="data-value break-all font-mono text-[11px]"><?php echo e(audit_target_text($row)); ?></dd>
                                    </div>
                                    <div class="min-w-0">
                                        <dt class="data-label">IP</dt>
                                        <dd class="data-value break-all font-mono text-[11px]"><?php echo e($row['ip_address'] ?? '-'); ?></dd>
                                    </div>
                                    <?php if ($detailText !== '-'): ?>
                                        <div class="col-span-2 min-w-0">
                                            <dt class="data-label">Detail</dt>
                                            <dd class="data-value break-words text-[11px] font-medium leading-relaxed"><?php echo e($detailText); ?></dd>
                                        </div>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                            <p class="empty-state">Belum ada aktivitas admin yang tercatat.</p>
                        <?php endif; ?>
                    </div>

                    <div class="table-shell hidden sm:block">
                        <table class="table min-w-[900px]">
                            <thead>
                                <tr>
                                    <th class="whitespace-nowrap">Waktu</th>
                                    <th>Admin</th>
                                    <th>Aksi</th>
                                    <th>Target</th>
                                    <th>Detail</th>
                                    <th class="whitespace-nowrap">IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $row): ?>
                                    <tr class="align-top">
                                        <td class="whitespace-nowrap font-mono text-[11px] text-muted"><?php echo e($row['created_at']); ?></td>
                                        <td class="whitespace-nowrap font-bold text-navy"><?php echo e($row['username']); ?></td>
                                        <td class="whitespace-nowrap">
                                            <span class="badge badge-info whitespace-nowrap"><?php echo e($actionLabels[$row['action']] ?? $row['action']); ?></span>
                                        </td>
                                        <td class="whitespace-nowrap font-mono text-[11px] text-muted"><?php echo e(audit_target_text($row)); ?></td>
                                        <td class="max-w-md text-[11px] leading-relaxed text-ink"><?php echo e(audit_details_text($row['details'])); ?></td>
                                        <td class="whitespace-nowrap font-mono text-[11px] text-muted"><?php echo e($row['ip_address'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($logs)): ?>
                                    <tr><td colspan="6" class="empty-state">Belum ada aktivitas admin yang tercatat.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <p class="mt-4 flex items-start gap-2 text-[11px] leading-relaxed text-muted">
                <span class="mt-0.5 shrink-0"><?php echo ui_icon('info', 'h-4 w-4'); ?></span>
                <span>Log mencatat login, logout, perubahan kandidat, approval/hapus pendaftar, dan reset suara. Token dan password tidak pernah disimpan di log ini.</span>
            </p>
        </div>
    </main>

    <?php
    $modalConfirmLabel = 'Ya, Hapus Semua Log';
    include __DIR__ . '/includes/partials/modal.php';
    ?>

    <?php
    $pageScripts = ['assets/js/script.js', 'assets/js/admin_realtime.js'];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
