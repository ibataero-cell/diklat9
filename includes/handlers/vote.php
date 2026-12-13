<?php

/**
 * Handler pengiriman suara.
 * Mengembalikan pesan error, atau null jika tidak ada POST / berhasil
 * (redirect sudah dilakukan di dalam handler).
 */
function handle_vote_submission(array $user, string $token): ?string
{
    if (!is_post() || !isset($_POST['pilih'])) {
        return null;
    }

    global $conn;

    verify_csrf();

    if (!election_is_open()) {
        return election_block_reason() ?? 'Bilik suara sedang ditutup.';
    }

    $kid = filter_var($_POST['kandidat_id'] ?? null, FILTER_VALIDATE_INT);
    $dev = substr(trim((string) ($_POST['device_id'] ?? '')), 0, 255);
    if ($dev === '') {
        $dev = 'unknown';
    }

    if (!$kid) {
        return 'Pilihan kandidat tidak valid.';
    }

    mysqli_begin_transaction($conn);

    try {
        // Kunci baris pemilih: dua request bersamaan akan diproses bergantian.
        $locked = db_one(
            "SELECT id FROM pendaftar WHERE token = ? AND status = 'approved' FOR UPDATE",
            [$token]
        );

        if (!$locked) {
            mysqli_rollback($conn);
            unset($_SESSION['voter_login'], $_SESSION['voter_data'], $_SESSION['voter_token']);
            flash('error', 'Akun pemilih tidak ditemukan atau belum disetujui admin.');
            redirect('index.php');
        }

        $existing = db_one('SELECT id FROM votes WHERE token_used = ? LIMIT 1 FOR UPDATE', [$token]);

        if ($existing) {
            mysqli_rollback($conn);
            redirect('vote.php');
        }

        // Status bisa berubah ketika transaksi lain sedang berjalan.
        if (!election_is_open(true)) {
            mysqli_rollback($conn);
            return election_block_reason(true) ?? 'Bilik suara sudah ditutup.';
        }

        $candidate = db_one('SELECT id FROM candidates WHERE id = ? LIMIT 1', [$kid]);

        if (!$candidate) {
            mysqli_rollback($conn);
            return 'Kandidat tidak ditemukan.';
        }

        $inserted = db_insert(
            'INSERT INTO votes (no_hp, nama, generasi, email, candidate_id, device_id, token_used)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$user['no_hp'], $user['nama'], $user['generasi'], $user['email'], $kid, $dev, $token]
        );

        if ($inserted) {
            mysqli_commit($conn);
            redirect('terimakasih.php');
        }

        // 1062 = duplicate key, artinya token ini sudah dipakai.
        $duplicate = db_error_code() === 1062;
        mysqli_rollback($conn);

        if ($duplicate) {
            redirect('vote.php');
        }

        return 'Gagal menyimpan suara. Silakan coba lagi.';
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        app_log('Vote transaction failed: ' . $e->getMessage());

        return 'Gagal menyimpan suara. Silakan coba lagi.';
    }
}
