<?php
require_once __DIR__ . '/includes/init.php';
require_admin();

require_once __DIR__ . '/includes/handlers/admin_approval.php';
handle_admin_approval_actions($config);

$pending = db_all("SELECT * FROM pendaftar WHERE status = 'pending' ORDER BY id DESC");
$approved = db_all("SELECT * FROM pendaftar WHERE status = 'approved' ORDER BY id DESC");

$canApprove = election_can_approve(true);
$votedTokens = [];
foreach (db_all('SELECT token_used FROM votes WHERE token_used IS NOT NULL') as $voteRow) {
    $votedTokens[(string) $voteRow['token_used']] = true;
}

$pageTitle = 'Approval Pendaftar - Diklat 9 PASSMEKSA';
$pageDescription = 'Kelola persetujuan pendaftar dan token akses Diklat 9 PASSMEKSA.';
$activeAdmin = 'approval';
$adminPageTitle = 'Approval Pendaftar';
$adminPageKicker = 'Verifikasi & Token';
$pendingCount = count($pending);
$modalIconRed = '!';
$modalConfirmColor = 'emerald';
include __DIR__ . '/includes/partials/head.php';
?>
<body class="app-body admin-body" data-realtime="badge">
    <?php include __DIR__ . '/includes/partials/admin_header.php'; ?>

    <main id="main-content" class="admin-main">
        <div class="admin-content">
            <?php echo render_flash(); ?>

            <div class="admin-page-head">
                <div>
                    <span class="kicker">Antrean Pendaftar</span>
                    <h2 class="page-title">Verifikasi pemilih baru.</h2>
                    <p class="page-subtitle">Setujui pendaftar untuk membuat token, atau tolak data yang tidak valid.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="<?php echo e(election_badge_class(election_status())); ?>"><?php echo e(election_label(election_status())); ?></span>
                    <a href="admin.php" class="btn btn-secondary btn-sm">
                        <?php echo ui_icon('arrow-left', 'h-4 w-4'); ?>
                        <span>Dashboard</span>
                    </a>
                </div>
            </div>

            <?php if (!$canApprove): ?>
                <div class="alert alert-error mb-4" role="alert">
                    <?php echo ui_icon('lock', 'h-4 w-4 shrink-0'); ?>
                    <span>Approval dan penghapusan pendaftar dihentikan karena pemilihan sudah ditutup. Status saat ini: <?php echo e(election_label(election_status())); ?>.</span>
                </div>
            <?php endif; ?>

            <section class="panel mb-4">
                <div class="panel-head">
                    <div>
                        <h2 class="flex items-center gap-2">
                            <?php echo ui_icon('clipboard', 'h-4 w-4 text-gold-ink'); ?>
                            Menunggu Persetujuan
                        </h2>
                        <p>Pendaftar yang belum memiliki token akses</p>
                    </div>
                    <span class="badge badge-gold<?php echo count($pending) < 1 ? ' hidden' : ''; ?>" data-pending-badge data-pending-suffix=" pending"><?php echo count($pending); ?> pending</span>
                </div>

                <div class="panel-body">
                    <div class="space-y-3 sm:hidden">
                        <?php foreach ($pending as $r): ?>
                            <div class="data-card">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="data-value truncate"><?php echo e($r['nama']); ?></p>
                                        <p class="data-label mt-2">Kontak</p>
                                        <p class="mt-0.5 text-xs font-semibold text-ink">
                                            <?php echo e($r['generasi']); ?>
                                            <span class="ml-1 font-mono text-[11px] font-medium text-muted"><?php echo e(format_phone_id($r['no_hp'])); ?></span>
                                        </p>
                                    </div>
                                    <span class="badge badge-gold shrink-0">Pending</span>
                                </div>
                                <div class="mt-4 grid grid-cols-2 gap-2 border-t border-line pt-4">
                                    <button type="button"
                                            onclick="showModal('form-terima-<?php echo (int) $r['id']; ?>', 'Setujui Akun', 'Kirim token login ke WhatsApp pendaftar ini?', 'green')"
                                            class="btn btn-success btn-sm btn-block"
                                            <?php echo $canApprove ? '' : 'disabled'; ?>>
                                        <?php echo ui_icon('check', 'h-4 w-4'); ?>
                                        Terima
                                    </button>
                                    <button type="button"
                                            onclick="showModal('form-tolak-<?php echo (int) $r['id']; ?>', 'Tolak Pendaftaran', 'Hapus data pendaftar ini secara permanen?', 'red')"
                                            class="btn btn-danger btn-sm btn-block"
                                            <?php echo $canApprove ? '' : 'disabled'; ?>>
                                        <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                                        Tolak
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($pending)): ?>
                            <p class="empty-state">Tidak ada pendaftar baru.</p>
                        <?php endif; ?>
                    </div>

                    <div class="table-shell hidden sm:block">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama Pemilih</th>
                                    <th>Kontak</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending as $r): ?>
                                    <tr>
                                        <td class="font-bold text-navy"><?php echo e($r['nama']); ?></td>
                                        <td>
                                            <span class="text-xs font-semibold text-ink"><?php echo e($r['generasi']); ?></span><br>
                                            <span class="font-mono text-[11px] text-muted"><?php echo e(format_phone_id($r['no_hp'])); ?></span>
                                        </td>
                                        <td><span class="badge badge-gold whitespace-nowrap">Pending</span></td>
                                        <td>
                                            <div class="flex justify-center gap-2">
                                                <button type="button"
                                                        onclick="showModal('form-terima-<?php echo (int) $r['id']; ?>', 'Setujui Akun', 'Kirim token login ke WhatsApp pendaftar ini?', 'green')"
                                                        class="btn btn-success btn-sm"
                                                        <?php echo $canApprove ? '' : 'disabled'; ?>>
                                                    <?php echo ui_icon('check', 'h-4 w-4'); ?>
                                                    Terima
                                                </button>
                                                <button type="button"
                                                        onclick="showModal('form-tolak-<?php echo (int) $r['id']; ?>', 'Tolak Pendaftaran', 'Hapus data pendaftar ini secara permanen?', 'red')"
                                                        class="btn btn-danger btn-sm"
                                                        <?php echo $canApprove ? '' : 'disabled'; ?>>
                                                    <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                                                    Tolak
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($pending)): ?>
                                    <tr><td colspan="4" class="empty-state">Tidak ada pendaftar baru.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="flex items-center gap-2">
                            <?php echo ui_icon('users', 'h-4 w-4 text-success'); ?>
                            User Aktif
                        </h2>
                        <p>Pemilih yang sudah memiliki token akses</p>
                    </div>
                    <span class="badge badge-success"><?php echo count($approved); ?> aktif</span>
                </div>

                <div class="panel-body">
                    <div class="space-y-3 sm:hidden">
                        <?php foreach ($approved as $r2): ?>
                            <?php $isVoted = isset($votedTokens[(string) $r2['token']]); ?>
                            <div class="data-card">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="data-value truncate"><?php echo e($r2['nama']); ?></p>
                                        <p class="data-label mt-2">Token Akses</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-2">
                                            <code class="select-all rounded-lg border border-gold/30 bg-gold-soft px-2.5 py-1.5 font-mono text-sm font-bold tracking-[0.18em] text-gold-ink"><?php echo e($r2['token']); ?></code>
                                            <button type="button" class="btn btn-secondary btn-sm"
                                                    data-copy-token="<?php echo e($r2['token']); ?>"
                                                    title="Salin token <?php echo e($r2['nama']); ?>">
                                                <?php echo ui_icon('copy', 'h-4 w-4'); ?>
                                                <span data-copy-label>Salin</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1">
                                        <span class="badge badge-success whitespace-nowrap">Aktif</span>
                                        <?php if ($isVoted): ?>
                                            <span class="badge badge-navy whitespace-nowrap">Sudah memilih</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mt-4 border-t border-line pt-4">
                                    <?php if (!$isVoted && $canApprove): ?>
                                        <button type="button"
                                                onclick="showModal('form-hapus-<?php echo (int) $r2['id']; ?>', 'Hapus User', 'Hapus data pendaftar ini secara permanen?', 'red')"
                                                class="btn btn-danger btn-sm btn-block">
                                            <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                                            Hapus
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-secondary btn-sm btn-block" disabled
                                                title="<?php echo $isVoted ? 'Pemilih sudah memberikan suara.' : 'Penghapusan dihentikan karena pemilihan sudah ditutup.'; ?>">
                                            <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                                            <?php echo $isVoted ? 'Suara terlindungi' : 'Penghapusan terkunci'; ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($approved)): ?>
                            <p class="empty-state">Belum ada user aktif.</p>
                        <?php endif; ?>
                    </div>

                    <div class="table-shell hidden sm:block">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Token Akses</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($approved as $r2): ?>
                                    <?php $isVoted = isset($votedTokens[(string) $r2['token']]); ?>
                                    <tr>
                                        <td class="font-semibold text-navy"><?php echo e($r2['nama']); ?></td>
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <code class="select-all rounded-lg border border-gold/30 bg-gold-soft px-2 py-1 font-mono text-xs font-bold tracking-[0.18em] text-gold-ink"><?php echo e($r2['token']); ?></code>
                                                <button type="button" class="btn btn-secondary btn-sm"
                                                        data-copy-token="<?php echo e($r2['token']); ?>"
                                                        title="Salin token <?php echo e($r2['nama']); ?>">
                                                    <?php echo ui_icon('copy', 'h-4 w-4'); ?>
                                                    <span data-copy-label>Salin</span>
                                                </button>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap gap-1">
                                                <span class="badge badge-success whitespace-nowrap">Aktif</span>
                                                <?php if ($isVoted): ?>
                                                    <span class="badge badge-navy whitespace-nowrap">Sudah memilih</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <?php if (!$isVoted && $canApprove): ?>
                                                <button type="button"
                                                        onclick="showModal('form-hapus-<?php echo (int) $r2['id']; ?>', 'Hapus User', 'Hapus data pendaftar ini secara permanen?', 'red')"
                                                        class="btn btn-danger btn-sm">
                                                    <?php echo ui_icon('trash', 'h-4 w-4'); ?>
                                                    Hapus
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-secondary btn-sm" disabled
                                                        title="<?php echo $isVoted ? 'Pemilih sudah memberikan suara.' : 'Penghapusan dihentikan karena pemilihan sudah ditutup.'; ?>">
                                                    <?php echo ui_icon('lock', 'h-4 w-4'); ?>
                                                    <?php echo $isVoted ? 'Terlindungi' : 'Terkunci'; ?>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($approved)): ?>
                                    <tr><td colspan="4" class="empty-state">Belum ada user aktif.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <div class="hidden" aria-hidden="true">
                <?php foreach ($pending as $r): ?>
                    <form method="POST" action="admin_approval.php" id="form-terima-<?php echo (int) $r['id']; ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="aksi" value="terima">
                        <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
                    </form>
                    <form method="POST" action="admin_approval.php" id="form-tolak-<?php echo (int) $r['id']; ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
                    </form>
                <?php endforeach; ?>
                <?php foreach ($approved as $r2): ?>
                    <form method="POST" action="admin_approval.php" id="form-hapus-<?php echo (int) $r2['id']; ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?php echo (int) $r2['id']; ?>">
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/includes/partials/modal.php'; ?>
    <?php
    $pageScripts = ['assets/js/script.js', 'assets/js/token-tools.js', 'assets/js/admin_realtime.js'];
    include __DIR__ . '/includes/partials/footer_scripts.php';
    ?>
</body>
</html>
