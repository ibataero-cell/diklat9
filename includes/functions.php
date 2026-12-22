<?php

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * URL aset dengan versi berbasis waktu file untuk cache busting.
 */
function asset_url(string $path): string
{
    static $urls = [];

    $path = ltrim($path, '/');
    if (isset($urls[$path])) {
        return $urls[$path];
    }

    $absolute = dirname(__DIR__) . '/' . $path;
    $version = is_file($absolute) ? filemtime($absolute) : false;

    return $urls[$path] = $path . ($version !== false ? '?v=' . $version : '');
}

function current_page(): string
{
    return basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
}

function page_is(string $page): bool
{
    return current_page() === $page;
}

function nav_link_class(string $page, string $base = 'nav-link'): string
{
    return $base . (page_is($page) ? ' nav-link-active' : '');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function app_log(string $message): void
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] [' . client_ip() . '] ' . $message . PHP_EOL;
    @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
}

function db_prepare(string $sql, array $params = [])
{
    global $conn;

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        app_log('DB prepare failed: ' . mysqli_error($conn));
        return false;
    }

    $ok = $params ? $stmt->execute($params) : $stmt->execute();
    if (!$ok) {
        app_log('DB execute failed: ' . $stmt->error);
        $stmt->close();
        return false;
    }

    return $stmt;
}

function db_one(string $sql, array $params = []): ?array
{
    $stmt = db_prepare($sql, $params);
    if (!$stmt) {
        return null;
    }

    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function db_all(string $sql, array $params = []): array
{
    $stmt = db_prepare($sql, $params);
    if (!$stmt) {
        return [];
    }

    $result = $stmt->get_result();
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $stmt->close();

    return $rows;
}

function db_exec(string $sql, array $params = []): bool
{
    $stmt = db_prepare($sql, $params);
    if (!$stmt) {
        return false;
    }
    $stmt->close();

    return true;
}

function db_insert(string $sql, array $params = []): ?int
{
    global $conn;

    $stmt = db_prepare($sql, $params);
    if (!$stmt) {
        return null;
    }

    $id = (int) mysqli_insert_id($conn);
    $stmt->close();

    return $id > 0 ? $id : null;
}

function db_affected(string $sql, array $params = []): int
{
    $stmt = db_prepare($sql, $params);
    if (!$stmt) {
        return -1;
    }

    $affected = mysqli_stmt_affected_rows($stmt);
    $stmt->close();

    return $affected;
}

function db_error_code(): int
{
    global $conn;

    return (int) mysqli_errno($conn);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid (CSRF). Muat ulang halaman lalu coba lagi.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function render_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $type = in_array($flash['type'] ?? '', ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
    $classes = [
        'success' => 'alert-success',
        'error' => 'alert-error',
        'info' => 'alert-info',
    ][$type];

    return '<div class="alert ' . $classes . '" role="status">'
        . e($flash['message'] ?? '') . '</div>';
}

function generate_unique_token(int $length = 10): string
{
    do {
        $token = strtoupper(substr(bin2hex(random_bytes(8)), 0, $length));
        $exists = db_one(
            'SELECT 1 AS found FROM pendaftar WHERE token = ?
             UNION ALL
             SELECT 1 AS found FROM votes WHERE token_used = ?
             LIMIT 1',
            [$token, $token]
        );
    } while ($exists);

    return $token;
}

function mask_token(string $token): string
{
    $token = trim($token);
    $length = strlen($token);

    if ($length === 0) {
        return '••••••';
    }

    if ($length <= 4) {
        return str_repeat('•', $length);
    }

    return substr($token, 0, 2) . str_repeat('•', $length - 4) . substr($token, -2);
}

/**
 * Normalisasi nomor WhatsApp Indonesia ke format 62xxxxxxxxxx.
 * Menerima 0812..., 812..., +62..., 62..., termasuk spasi/tanda hubung.
 */
function normalize_phone_id(string $phone): string
{
    $digits = preg_replace('/[^0-9+]/', '', trim($phone));
    $digits = str_replace('+', '', (string) $digits);

    if ($digits === '') {
        return '';
    }

    if (preg_match('/^62[0-9]{8,13}$/', $digits)) {
        return $digits;
    }

    if ($digits[0] === '0') {
        $digits = '62' . substr($digits, 1);
    } elseif ($digits[0] === '8') {
        $digits = '62' . $digits;
    }

    return $digits;
}

/**
 * Tampilkan nomor dalam format lokal 08... agar mudah dibaca admin.
 */
function format_phone_id(string $phone): string
{
    $normalized = normalize_phone_id($phone);

    if (str_starts_with($normalized, '62') && strlen($normalized) > 2) {
        return '0' . substr($normalized, 2);
    }

    return $normalized;
}

/**
 * Pecah teks misi menjadi poin-poin bersih tanpa nomor/bullet manual.
 * Nomor dari input admin atau data lama dibuang agar penomoran tampilan
 * tidak menjadi ganda.
 *
 * @return string[]
 */
function candidate_mission_lines(string $misi): array
{
    $text = str_replace(["\r\n", "\r"], "\n", $misi);
    $points = [];

    foreach (explode("\n", $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        do {
            $before = $line;
            $cleaned = preg_replace('/^(?:\d+\s*[.)\]:-]\s*|\(\d+\)\s*|[-*•·–—](?:\s+|$))/u', '', $line);
            $line = $cleaned === null ? $before : trim($cleaned);
        } while ($line !== $before && $line !== '');

        if ($line !== '') {
            $points[] = $line;
        }
    }

    return $points;
}

function normalize_candidate_mission_text(string $misi): string
{
    return implode("\n", candidate_mission_lines($misi));
}

function whatsapp_token_notice_message(string $nama): string
{
    $pesan = "*PEMBERITAHUAN PEMILIHAN DIKLAT 9 PASSMEKSA*\n\n";
    $pesan .= "Halo kak, *$nama*! 👋\n";
    $pesan .= "Pendaftaran akun Anda telah disetujui Admin.\n\n";
    $pesan .= "Kode token akses Anda dikirim di *pesan berikutnya* (hanya berisi 10 karakter).\n\n";
    $pesan .= "Tekan lama pesan token tersebut, pilih *Salin* (Copy), lalu tempel di kolom Kode Token pada halaman utama. Anda juga bisa menekan tombol *Tempel* di halaman depan.\n\n";
    $pesan .= "_Mohon rahasiakan token ini. Satu token hanya berlaku untuk satu suara._\n\n";
    $pesan .= "Terima kasih,\nPanitia Diklat 9 PASSMEKSA";

    return $pesan;
}

function fonnte_response_status(string $response): array
{
    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return [false, 'respons bukan JSON'];
    }

    $status = $decoded['status'] ?? false;
    if ($status === true || $status === 1 || $status === 'true') {
        return [true, ''];
    }

    return [false, (string) ($decoded['reason'] ?? 'status tidak diketahui')];
}

function send_fonnte_message(string $no_hp, string $message, array $config, string $label = ''): bool
{
    $apiKey = trim((string) ($config['fonnte_api_key'] ?? ''));
    if ($apiKey === '' || str_starts_with($apiKey, 'ISI_API_KEY')) {
        return false;
    }

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => ['target' => $no_hp, 'message' => $message],
        CURLOPT_HTTPHEADER => ['Authorization: ' . $apiKey],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
    ]);

    $response = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    $prefix = 'Fonnte send failed' . ($label !== '' ? ' (' . $label . ')' : '') . ': HTTP ';

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        app_log($prefix . $httpCode . ' ' . $error);
        return false;
    }

    $wa = fonnte_response_status((string) $response);
    if (!$wa[0]) {
        app_log($prefix . $httpCode . ' ' . $wa[1]);
        return false;
    }

    return true;
}

function send_whatsapp_token(string $nama, string $no_hp, string $token, array $config): bool
{
    if (!send_fonnte_message($no_hp, whatsapp_token_notice_message($nama), $config, 'pemberitahuan')) {
        return false;
    }

    // Jeda singkat agar pesan token terkirim setelah pesan pemberitahuan.
    usleep(800000);

    return send_fonnte_message($no_hp, $token, $config, 'token');
}

function handle_image_upload(array $file, string $uploadDir, int $maxBytes = 2097152): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'File upload tidak valid.'];
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah file (kode ' . (int) $file['error'] . ').'];
    }

    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal ' . round($maxBytes / 1024 / 1024, 1) . ' MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
    }

    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'File gambar tidak valid.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0775, true)) {
        return ['ok' => false, 'error' => 'Folder upload tidak tersedia.'];
    }

    $target = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file upload.'];
    }

    @chmod($target, 0644);

    return ['ok' => true, 'filename' => $filename];
}

function delete_uploaded_file(?string $filename, string $uploadDir): void
{
    if (!$filename) {
        return;
    }

    $filename = basename($filename);
    $path = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}
