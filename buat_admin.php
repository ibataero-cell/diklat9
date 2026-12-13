<?php
/**
 * Membuat akun admin baru (khusus terminal/CLI).
 *
 * Cara pakai:
 *   C:\xampp\php\php.exe buat_admin.php
 *   C:\xampp\php\php.exe buat_admin.php <username> [password]
 *
 * Jika password dikosongkan saat mode interaktif, password acak dibuatkan.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('File ini hanya boleh dijalankan melalui terminal (CLI).');
}

$config = require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/functions.php';

function baca_baris(string $label): string
{
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);

    return $line === false ? '' : rtrim($line, "\r\n");
}

fwrite(STDOUT, '=== Buat Admin Baru - Diklat 9 PASSMEKSA ===' . PHP_EOL);

$daftarAdmin = array_map(
    static fn(array $row): string => (string) $row['username'],
    db_all('SELECT username FROM admins ORDER BY username')
);
fwrite(STDOUT, 'Admin saat ini: ' . ($daftarAdmin ? implode(', ', $daftarAdmin) : '(belum ada)') . PHP_EOL . PHP_EOL);

$username = trim((string) ($argv[1] ?? ''));
if ($username === '') {
    $username = trim(baca_baris('Username admin baru: '));
}

if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
    fwrite(STDERR, '[GAGAL] Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.' . PHP_EOL);
    exit(1);
}

if (db_one('SELECT id FROM admins WHERE username = ? LIMIT 1', [$username])) {
    fwrite(STDERR, '[GAGAL] Username "' . $username . '" sudah dipakai.' . PHP_EOL);
    exit(1);
}

$password = (string) ($argv[2] ?? '');
$passwordOtomatis = false;

if ($password === '') {
    fwrite(STDOUT, 'Password (min. 8 karakter, akan terlihat saat diketik).' . PHP_EOL);
    fwrite(STDOUT, 'Kosongkan untuk dibuatkan otomatis: ');
    $password = rtrim((string) fgets(STDIN), "\r\n");

    if ($password === '') {
        $password = bin2hex(random_bytes(9));
        $passwordOtomatis = true;
    } else {
        fwrite(STDOUT, 'Ulangi password: ');
        $ulangi = rtrim((string) fgets(STDIN), "\r\n");

        if (!hash_equals($password, $ulangi)) {
            fwrite(STDERR, '[GAGAL] Konfirmasi password tidak sama.' . PHP_EOL);
            exit(1);
        }
    }
}

// Password default memakai bcrypt yang hanya membaca 72 byte pertama.
if (strlen($password) < 8) {
    fwrite(STDERR, '[GAGAL] Password minimal 8 karakter.' . PHP_EOL);
    exit(1);
}

if (strlen($password) > 72) {
    fwrite(STDERR, '[GAGAL] Password maksimal 72 byte. Gunakan password yang lebih pendek.' . PHP_EOL);
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$id = db_insert('INSERT INTO admins (username, password) VALUES (?, ?)', [$username, $hash]);

if ($id === null) {
    fwrite(STDERR, '[GAGAL] Tidak bisa menyimpan admin baru. Periksa koneksi database.' . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, PHP_EOL . '[OK] Admin "' . $username . '" berhasil dibuat (ID ' . $id . ').' . PHP_EOL);

if ($passwordOtomatis) {
    fwrite(STDOUT, 'Password otomatis: ' . $password . PHP_EOL);
    fwrite(STDOUT, 'Simpan password ini sekarang; password tidak ditampilkan lagi.' . PHP_EOL);
}

fwrite(STDOUT, 'Login di: http://localhost/pemiliihan/akses_rahasia.php' . PHP_EOL);
exit(0);
