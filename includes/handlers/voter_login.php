<?php

/**
 * Handler login pemilih dengan token.
 * Mengembalikan pesan error, atau null jika tidak ada POST / berhasil.
 */
function handle_voter_login(): ?string
{
    if (!is_post() || !isset($_POST['login'])) {
        return null;
    }

    verify_csrf();

    $token_input = strtoupper(trim((string) ($_POST['token'] ?? '')));
    $ip = client_ip();

    if ($token_input === '') {
        return 'Token tidak boleh kosong.';
    }

    if (voter_login_attempt_count($ip) >= 15) {
        return 'Terlalu banyak percobaan. Coba lagi dalam 10 menit.';
    }

    $user = db_one(
        "SELECT * FROM pendaftar WHERE token = ? AND status = 'approved' LIMIT 1",
        [$token_input]
    );

    if (!$user) {
        record_voter_login_attempt($ip);
        return 'Token salah atau pendaftaran belum disetujui admin.';
    }

    clear_login_attempts($ip, 'voter');
    login_voter($user, $token_input);
    redirect('vote.php');

    return null;
}
