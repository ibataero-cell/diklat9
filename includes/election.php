<?php

/**
 * Pengaturan siklus pemilihan: draft, open, closed, locked.
 * Semua guard membaca status dari tabel election_settings (id = 1).
 */

function election_settings(bool $refresh = false): array
{
    static $cache = null;

    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $defaults = [
        'id' => 1,
        'status' => 'draft',
        'opens_at' => null,
        'closes_at' => null,
        'updated_at' => null,
        'updated_by' => null,
    ];

    $row = db_one('SELECT * FROM election_settings WHERE id = 1 LIMIT 1');

    if (!$row) {
        return $cache = $defaults;
    }

    $row['status'] = election_valid_status((string) ($row['status'] ?? 'draft'));

    return $cache = array_merge($defaults, $row);
}

function election_valid_status(string $status): string
{
    return in_array($status, ['draft', 'open', 'closed', 'locked'], true) ? $status : 'draft';
}

function election_status(bool $refresh = false): string
{
    return election_valid_status((string) election_settings($refresh)['status']);
}

function election_label(string $status): string
{
    return [
        'draft' => 'Draft',
        'open' => 'Dibuka',
        'closed' => 'Ditutup',
        'locked' => 'Final',
    ][election_valid_status($status)] ?? 'Draft';
}

function election_badge_class(string $status): string
{
    return [
        'draft' => 'badge badge-neutral',
        'open' => 'badge badge-success',
        'closed' => 'badge badge-gold',
        'locked' => 'badge badge-navy',
    ][election_valid_status($status)] ?? 'badge badge-neutral';
}

/**
 * Posisi jadwal terhadap waktu sekarang: before, within, after.
 */
function election_schedule_state(bool $refresh = false): string
{
    $settings = election_settings($refresh);
    $now = time();
    $opens = election_timestamp($settings['opens_at'] ?? null);
    $closes = election_timestamp($settings['closes_at'] ?? null);

    if ($opens !== null && $now < $opens) {
        return 'before';
    }

    if ($closes !== null && $now >= $closes) {
        return 'after';
    }

    return 'within';
}

function election_timestamp(?string $value): ?int
{
    if ($value === null || trim($value) === '') {
        return null;
    }

    $ts = strtotime($value);

    return $ts === false ? null : $ts;
}

/**
 * Terapkan jadwal buka/tutup secara otomatis sesuai waktu server.
 *
 * Aturan:
 * - Draft + opens_at tiba + minimal 1 kandidat -> Dibuka, atau langsung Ditutup
 *   jika closes_at juga sudah lewat.
 * - Dibuka + closes_at lewat -> Ditutup.
 * - Hanya transisi Draft -> Dibuka dan Dibuka -> Ditutup yang otomatis.
 */
function election_sync_schedule(): void
{
    $settings = election_settings(true);
    $from = election_valid_status((string) ($settings['status'] ?? 'draft'));

    if ($from !== 'draft' && $from !== 'open') {
        return;
    }

    $now = time();
    $opens = election_timestamp($settings['opens_at'] ?? null);
    $closes = election_timestamp($settings['closes_at'] ?? null);
    $to = null;

    if ($from === 'draft') {
        if ($opens === null || $now < $opens || election_candidate_count() < 1) {
            return;
        }

        $to = ($closes !== null && $now >= $closes) ? 'closed' : 'open';
    } else {
        if ($closes === null || $now < $closes) {
            return;
        }

        $to = 'closed';
    }

    $updated = db_affected(
        'UPDATE election_settings SET status = ?, updated_by = ? WHERE id = 1 AND status = ?',
        [$to, 'system', $from]
    );

    if ($updated < 0) {
        app_log('Election schedule sync failed: status transition ' . $from . ' -> ' . $to . ' tidak tersimpan.');
        election_settings(true);
        return;
    }

    if ($updated > 0) {
        audit_system(
            $to === 'open' ? 'election_auto_open' : 'election_auto_close',
            'election',
            1,
            [
                'dari' => $from,
                'ke' => $to,
                'buka' => $settings['opens_at'],
                'tutup' => $settings['closes_at'],
            ]
        );
    }

    election_settings(true);
}

/**
 * Timestamp transisi otomatis berikutnya yang akan mengubah status.
 */
function election_next_transition_at(bool $refresh = false): ?int
{
    $settings = election_settings($refresh);
    $status = election_valid_status((string) ($settings['status'] ?? 'draft'));
    $now = time();
    $opens = election_timestamp($settings['opens_at'] ?? null);
    $closes = election_timestamp($settings['closes_at'] ?? null);

    if ($status === 'draft' && $opens !== null && $opens > $now && election_candidate_count() >= 1) {
        return $opens;
    }

    if ($status === 'open' && $closes !== null && $closes > $now) {
        return $closes;
    }

    return null;
}

/**
 * Data hitung mundur untuk halaman publik, atau null bila tidak relevan.
 *
 * @return array{mode: string, label: string, target: int, date_label: string, note: string, server_now: int}|null
 */
function election_public_countdown(bool $refresh = false): ?array
{
    $settings = election_settings($refresh);
    $status = election_valid_status((string) ($settings['status'] ?? 'draft'));
    $now = time();
    $opens = election_timestamp($settings['opens_at'] ?? null);
    $closes = election_timestamp($settings['closes_at'] ?? null);

    if ($status === 'draft' && $opens !== null && $opens > $now && election_candidate_count() >= 1) {
        return [
            'mode' => 'open',
            'label' => 'Bilik suara dibuka dalam',
            'target' => $opens,
            'date_label' => 'Buka ' . election_format_datetime($settings['opens_at']),
            'note' => 'Halaman akan memuat ulang otomatis saat bilik suara dibuka.',
            'server_now' => $now,
        ];
    }

    if ($status === 'open' && $closes !== null && $closes > $now) {
        return [
            'mode' => 'close',
            'label' => 'Batas akhir voting dalam',
            'target' => $closes,
            'date_label' => 'Tutup ' . election_format_datetime($settings['closes_at']),
            'note' => 'Voting akan ditutup otomatis saat hitung mundur berakhir.',
            'server_now' => $now,
        ];
    }

    return null;
}

function election_is_open(bool $refresh = false): bool
{
    return election_status($refresh) === 'open'
        && election_schedule_state($refresh) === 'within';
}

function election_block_reason(bool $refresh = false): ?string
{
    $status = election_status($refresh);
    $schedule = election_schedule_state($refresh);
    $settings = election_settings($refresh);

    if ($status === 'draft') {
        $opensTs = election_timestamp($settings['opens_at'] ?? null);

        if ($opensTs !== null && $opensTs > time() && election_candidate_count() >= 1) {
            return 'Bilik suara dijadwalkan dibuka pada ' . election_format_datetime($settings['opens_at']) . '.';
        }

        return 'Pemilihan belum dibuka oleh panitia.';
    }

    if ($status === 'open' && $schedule === 'before') {
        return 'Bilik suara dibuka pada ' . election_format_datetime($settings['opens_at']) . '.';
    }

    if ($status === 'open' && $schedule === 'after') {
        return 'Bilik suara sudah ditutup pada ' . election_format_datetime($settings['closes_at']) . '.';
    }

    if ($status === 'closed') {
        return 'Bilik suara sudah ditutup.';
    }

    if ($status === 'locked') {
        return 'Pemilihan telah final dan bilik suara ditutup.';
    }

    return null;
}

function election_vote_count(bool $refresh = false): int
{
    static $cache = null;

    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $row = db_one('SELECT COUNT(*) AS total FROM votes');

    return $cache = (int) ($row['total'] ?? 0);
}

function election_candidate_count(): int
{
    $row = db_one('SELECT COUNT(*) AS total FROM candidates');

    return (int) ($row['total'] ?? 0);
}

/**
 * Alasan kandidat tidak boleh diubah, atau null jika masih boleh.
 */
function election_candidate_lock_reason(bool $refresh = false): ?string
{
    if (election_status($refresh) !== 'draft') {
        return 'Kandidat terkunci karena pemilihan sudah dibuka.';
    }

    if (election_vote_count($refresh) > 0) {
        return 'Kandidat terkunci karena sudah ada suara. Arsipkan suara lewat reset saat masih draft untuk mengubah data.';
    }

    return null;
}

function election_can_approve(bool $refresh = false): bool
{
    return in_array(election_status($refresh), ['draft', 'open'], true);
}

function election_can_reset(bool $refresh = false): bool
{
    return election_status($refresh) === 'draft';
}

function election_can_edit_schedule(bool $refresh = false): bool
{
    return election_status($refresh) !== 'locked';
}

function election_transition_error(string $to, bool $refresh = false): ?string
{
    $from = election_status($refresh);
    $to = election_valid_status($to);

    $allowed = [
        'draft' => ['open'],
        'open' => ['draft', 'closed'],
        'closed' => ['open', 'locked', 'draft'],
        'locked' => ['closed', 'draft'],
    ];

    if (!in_array($to, $allowed[$from] ?? [], true)) {
        return 'Perubahan status dari ' . election_label($from) . ' ke ' . election_label($to) . ' tidak diizinkan.';
    }

    if ($to === 'open' && election_candidate_count() < 1) {
        return 'Tambahkan minimal satu pasangan calon sebelum membuka pemilihan.';
    }

    if ($to === 'draft' && election_vote_count($refresh) > 0) {
        return 'Pemilihan tidak bisa langsung dikembalikan ke Draft karena sudah ada suara. Gunakan Siklus Baru untuk mengarsipkan suara dan data pemilih.';
    }

    return null;
}

/**
 * Ubah status pemilihan dan catat waktu buka/tutup aktual.
 *
 * @return array{ok: bool, error: ?string}
 */
function election_set_status(string $to, string $adminName): array
{
    $to = election_valid_status($to);
    $error = election_transition_error($to, true);

    if ($error !== null) {
        return ['ok' => false, 'error' => $error];
    }

    $settings = election_settings(true);
    $from = (string) $settings['status'];
    $now = date('Y-m-d H:i:s');
    $opensAt = $settings['opens_at'];
    $closesAt = $settings['closes_at'];

    if ($to === 'open') {
        $closesTs = election_timestamp($closesAt);

        if ($from === 'closed') {
            // Buka kembali: jadwal tutup lama sudah lewat, mulai jadwal baru.
            $closesAt = null;
        } elseif ($closesTs !== null && $closesTs <= time()) {
            return ['ok' => false, 'error' => 'Jadwal tutup sudah lewat. Perbarui jadwal terlebih dahulu.'];
        }

        $opensAt = $now;
    }

    if ($to === 'closed' && $from !== 'locked') {
        $closesAt = $now;
    }

    $updated = db_affected(
        'UPDATE election_settings SET status = ?, opens_at = ?, closes_at = ?, updated_by = ? WHERE id = 1',
        [$to, $opensAt, $closesAt, $adminName]
    );

    if ($updated < 0) {
        return ['ok' => false, 'error' => 'Gagal menyimpan status pemilihan.'];
    }

    election_settings(true);

    return ['ok' => true, 'error' => null];
}

/**
 * @return array{ok: bool, error: ?string}
 */
function election_save_schedule(?string $opensAt, ?string $closesAt, string $adminName): array
{
    if (!election_can_edit_schedule(true)) {
        return ['ok' => false, 'error' => 'Jadwal tidak dapat diubah setelah hasil dikunci.'];
    }

    $opens = election_parse_datetime_input($opensAt);
    $closes = election_parse_datetime_input($closesAt);

    if ($opensAt !== null && trim($opensAt) !== '' && $opens === null) {
        return ['ok' => false, 'error' => 'Format jadwal buka tidak valid.'];
    }

    if ($closesAt !== null && trim($closesAt) !== '' && $closes === null) {
        return ['ok' => false, 'error' => 'Format jadwal tutup tidak valid.'];
    }

    if ($opens !== null && $closes !== null && strtotime($closes) <= strtotime($opens)) {
        return ['ok' => false, 'error' => 'Jadwal tutup harus setelah jadwal buka.'];
    }

    $status = election_status(true);
    $now = time();

    if ($status === 'draft' && $opens !== null && strtotime($opens) <= $now) {
        return ['ok' => false, 'error' => 'Jadwal buka harus di masa depan. Untuk membuka sekarang, gunakan tombol Buka Pemilihan Sekarang.'];
    }

    if (in_array($status, ['draft', 'open'], true) && $closes !== null && strtotime($closes) <= $now) {
        return ['ok' => false, 'error' => 'Jadwal tutup harus di masa depan. Untuk menutup sekarang, gunakan tombol Tutup Bilik Suara.'];
    }

    $updated = db_affected(
        'UPDATE election_settings SET opens_at = ?, closes_at = ?, updated_by = ? WHERE id = 1',
        [$opens, $closes, $adminName]
    );

    if ($updated < 0) {
        return ['ok' => false, 'error' => 'Gagal menyimpan jadwal pemilihan.'];
    }

    election_settings(true);

    return ['ok' => true, 'error' => null];
}

function election_parse_datetime_input(?string $value): ?string
{
    if ($value === null || trim($value) === '') {
        return null;
    }

    $value = trim($value);
    $formats = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'];

    foreach ($formats as $format) {
        $date = DateTime::createFromFormat($format, $value);
        if ($date instanceof DateTime) {
            return $date->format('Y-m-d H:i:s');
        }
    }

    return null;
}

function election_datetime_input(?string $value): string
{
    $ts = election_timestamp($value);

    return $ts === null ? '' : date('Y-m-d\TH:i', $ts);
}

function election_format_datetime(?string $value): string
{
    $ts = election_timestamp($value);

    return $ts === null ? '-' : date('d/m/Y H:i', $ts) . ' WIB';
}

function election_summary_text(bool $refresh = false): string
{
    $status = election_status($refresh);
    $settings = election_settings($refresh);

    if ($status === 'draft') {
        return 'Pemilihan masih draft. Kandidat bebas diubah dan bilik suara tertutup.';
    }

    if ($status === 'open') {
        return 'Bilik suara dibuka ' . election_format_datetime($settings['opens_at'])
            . ($settings['closes_at'] ? ' dan dijadwalkan tutup ' . election_format_datetime($settings['closes_at']) : ' tanpa batas waktu tutup.')
            . '.';
    }

    if ($status === 'closed') {
        return 'Bilik suara ditutup ' . election_format_datetime($settings['closes_at']) . '. Hasil belum dikunci.';
    }

    return 'Hasil pemilihan sudah final. Buka kunci hanya untuk koreksi, atau mulai siklus baru untuk pemilihan berikutnya.';
}

function election_can_start_new_cycle(bool $refresh = false): bool
{
    return in_array(election_status($refresh), ['draft', 'closed', 'locked'], true);
}

/**
 * Arsipkan suara dan seluruh pendaftar siklus ini, lalu kembalikan status ke draft.
 * Kandidat tetap disimpan agar bisa dipakai ulang atau diedit pada siklus berikutnya.
 *
 * @return array{ok: bool, error: ?string, batch_id?: string, votes?: int, voters?: int}
 */
function election_start_new_cycle(string $adminName): array
{
    global $conn;

    if (!election_can_start_new_cycle(true)) {
        return ['ok' => false, 'error' => 'Tutup bilik suara terlebih dahulu sebelum memulai siklus baru.'];
    }

    $batchId = date('YmdHis') . '-' . bin2hex(random_bytes(3));
    $voteRows = db_all(
        'SELECT v.*, c.nama AS candidate_nama, c.nama_wakil AS candidate_wakil
         FROM votes v
         LEFT JOIN candidates c ON c.id = v.candidate_id
         ORDER BY v.id ASC'
    );
    $voterRows = db_all('SELECT * FROM pendaftar ORDER BY id ASC');
    $voteCount = count($voteRows);
    $voterCount = count($voterRows);

    mysqli_begin_transaction($conn);

    try {
        foreach ($voteRows as $row) {
            $archived = db_insert(
                'INSERT INTO votes_archive
                    (batch_id, vote_id, nama, generasi, email, no_hp, candidate_id,
                     candidate_nama, candidate_wakil, waktu, token_used, ip_address,
                     device_id, reason, archived_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $batchId,
                    (int) $row['id'],
                    $row['nama'],
                    $row['generasi'],
                    $row['email'],
                    $row['no_hp'],
                    (int) $row['candidate_id'],
                    $row['candidate_nama'],
                    $row['candidate_wakil'],
                    $row['waktu'],
                    $row['token_used'],
                    $row['ip_address'],
                    $row['device_id'],
                    'new_cycle',
                    $adminName,
                ]
            );

            if ($archived === null) {
                throw new RuntimeException('Gagal mengarsipkan suara.');
            }
        }

        foreach ($voterRows as $row) {
            $archived = db_insert(
                'INSERT INTO pendaftar_archive
                    (batch_id, pendaftar_id, nama, email, no_hp, generasi, token,
                     status, tanggal_daftar, reason, archived_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $batchId,
                    (int) $row['id'],
                    $row['nama'],
                    $row['email'],
                    $row['no_hp'],
                    $row['generasi'],
                    $row['token'],
                    $row['status'],
                    $row['tanggal_daftar'],
                    'new_cycle',
                    $adminName,
                ]
            );

            if ($archived === null) {
                throw new RuntimeException('Gagal mengarsipkan data pemilih.');
            }
        }

        $deletedVotes = db_affected('DELETE FROM votes');
        if ($deletedVotes !== $voteCount) {
            throw new RuntimeException('Jumlah suara terhapus tidak sesuai: ' . $deletedVotes . ' dari ' . $voteCount);
        }

        $deletedVoters = db_affected('DELETE FROM pendaftar');
        if ($deletedVoters !== $voterCount) {
            throw new RuntimeException('Jumlah pemilih terhapus tidak sesuai: ' . $deletedVoters . ' dari ' . $voterCount);
        }

        $updated = db_affected(
            "UPDATE election_settings
             SET status = 'draft', opens_at = NULL, closes_at = NULL, updated_by = ?
             WHERE id = 1",
            [$adminName]
        );

        if ($updated < 0) {
            throw new RuntimeException('Gagal mengembalikan status pemilihan.');
        }

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        app_log('New election cycle failed: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Gagal memulai siklus baru. Tidak ada data yang diubah.'];
    }

    election_settings(true);
    election_vote_count(true);

    return [
        'ok' => true,
        'error' => null,
        'batch_id' => $batchId,
        'votes' => $voteCount,
        'voters' => $voterCount,
    ];
}
