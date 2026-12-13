<?php

/**
 * Handler login admin.
 * Mengembalikan pesan error, atau null jika tidak ada POST / berhasil.
 */
function handle_admin_login(): ?string
{
    if (!is_post() || !isset($_POST['login'])) {
        return null;
    }

    verify_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $ip = client_ip();

    if ($username === '' || $password === '') {
        return 'Username dan password wajib diisi.';
    }

    if (login_attempt_count($ip, $username) >= 5) {
        return 'Terlalu banyak percobaan gagal. Coba lagi dalam 10 menit.';
    }

    $data = db_one('SELECT * FROM admins WHERE username = ? LIMIT 1', [$username]);
    $valid = false;

    if ($data) {
        if (password_verify($password, $data['password'])) {
            $valid = true;
        } elseif (hash_equals((string) $data['password'], $password)) {
            // Upgrade password plaintext lama ke hash.
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            db_exec('UPDATE admins SET password = ? WHERE id = ?', [$newHash, $data['id']]);
            $valid = true;
        }
    }

    if ($valid) {
        clear_login_attempts($ip, $username);
        login_admin($data);
        audit_admin('login', 'admin', (int) $data['id']);
        redirect('admin.php');
    }

    record_login_attempt($ip, $username);

    return 'Username atau password salah.';
}
