<?php

/**
 * Handler pendaftaran pemilih baru.
 * Mengembalikan pesan error, atau null jika tidak ada POST / berhasil.
 */
function handle_registration_submission(): ?string
{
    if (!is_post() || !isset($_POST['daftar'])) {
        return null;
    }

    verify_csrf();

    $status = election_status(true);

    if (!in_array($status, ['draft', 'open'], true)) {
        return 'Pendaftaran ditutup karena pemilihan sudah ' . election_label($status) . '.';
    }

    $nama = trim((string) ($_POST['nama'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $no_hp_input = trim((string) ($_POST['no_hp'] ?? ''));
    $generasi = trim((string) ($_POST['generasi'] ?? ''));

    if ($nama === '' || $email === '' || $no_hp_input === '' || $generasi === '') {
        return 'Semua kolom wajib diisi.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Format email tidak valid.';
    }

    $no_hp = normalize_phone_id($no_hp_input);

    if (!preg_match('/^62[0-9]{8,13}$/', $no_hp)) {
        return 'Nomor WhatsApp tidak valid. Contoh: 081234567890.';
    }

    if (!in_array($generasi, array_map('strval', range(1, 13)), true)) {
        return 'Generasi tidak valid.';
    }

    $existing = db_one(
        'SELECT id, no_hp, email, token, status FROM pendaftar
         WHERE no_hp = ? OR LOWER(email) = ?
         LIMIT 1',
        [$no_hp, $email]
    );

    if ($existing) {
        $phoneMatch = normalize_phone_id((string) $existing['no_hp']) === $no_hp;
        $emailMatch = strtolower(trim((string) $existing['email'])) === $email;

        if ($phoneMatch && $emailMatch) {
            $hasVote = false;

            if (!empty($existing['token'])) {
                $hasVote = db_one(
                    'SELECT id FROM votes WHERE token_used = ? LIMIT 1',
                    [$existing['token']]
                ) !== null;
            }

            if ($hasVote) {
                return 'Nomor WhatsApp dan email ini sudah digunakan untuk memilih. Gunakan token yang sudah dikirim.';
            }

            if ($existing['status'] === 'approved' && $status !== 'draft') {
                return 'Pendaftaran ulang untuk akun yang sudah disetujui hanya bisa saat status Draft. Gunakan token lama atau hubungi admin.';
            }

            $updated = db_affected(
                "UPDATE pendaftar
                 SET nama = ?, email = ?, no_hp = ?, generasi = ?, status = 'pending', token = NULL
                 WHERE id = ?",
                [$nama, $email, $no_hp, $generasi, (int) $existing['id']]
            );

            if ($updated >= 0) {
                $_SESSION['registration_complete'] = true;
                $_SESSION['registration_updated'] = true;
                redirect('daftar.php');
            }

            return 'Gagal memperbarui pendaftaran. Silakan coba lagi.';
        }

        if ($phoneMatch) {
            return 'Nomor WhatsApp sudah terdaftar. Gunakan email yang sama dengan pendaftaran sebelumnya.';
        }

        return 'Email sudah terdaftar. Gunakan nomor WhatsApp yang sama dengan pendaftaran sebelumnya.';
    }

    $inserted = db_insert(
        "INSERT INTO pendaftar (nama, email, no_hp, generasi, status) VALUES (?, ?, ?, ?, 'pending')",
        [$nama, $email, $no_hp, $generasi]
    );

    if ($inserted) {
        $_SESSION['registration_complete'] = true;
        redirect('daftar.php');
    }

    // 1062 = duplicate key; bisa terjadi jika dua pendaftaran bersamaan
    // memakai nomor atau email yang sama. Unique index tetap menjaga data.
    return db_error_code() === 1062
        ? 'Nomor WhatsApp atau email sudah terdaftar.'
        : 'Gagal menyimpan pendaftaran. Silakan coba lagi.';
}
