<?php

/**
 * Handler reset audit log admin.
 * Dipanggil dari admin_audit.php sebelum data log diambil.
 */
function handle_admin_audit_actions(): void
{
    if (!is_post() || !isset($_POST['reset_audit_log'])) {
        return;
    }

    verify_csrf();

    $adminName = (string) ($_SESSION['admin_name'] ?? 'admin');
    $deleted = db_affected('DELETE FROM admin_audit_log');

    if ($deleted < 0) {
        app_log('Audit log reset failed.');
        flash('error', 'Gagal mereset audit log. Tidak ada catatan yang dihapus.');
        redirect('admin_audit.php');
    }

    app_log('Admin ' . $adminName . ' mereset audit log: ' . $deleted . ' catatan dihapus.');

    if ($deleted === 0) {
        flash('info', 'Audit log sudah kosong.');
    } else {
        flash('success', $deleted . ' catatan audit log berhasil dihapus.');
    }

    redirect('admin_audit.php');
}
