<?php

/**
 * Log suara admin: gabungan suara aktif (votes) dan arsip reset pada siklus
 * pemilihan saat ini. Arsip dari siklus sebelumnya tetap tersimpan di
 * votes_archive, tetapi tidak ditampilkan setelah Siklus Baru dimulai.
 */

function vote_log_filters(): array
{
    $statusRaw = $_GET['status'] ?? '';
    $status = strtolower(trim(is_string($statusRaw) ? $statusRaw : ''));
    if (!in_array($status, ['active', 'archive'], true)) {
        $status = '';
    }

    $qRaw = $_GET['q'] ?? '';
    $q = trim(is_string($qRaw) ? $qRaw : '');
    $q = function_exists('mb_substr') ? mb_substr($q, 0, 100) : substr($q, 0, 100);

    $candidateRaw = $_GET['kandidat'] ?? 0;
    $candidateId = is_scalar($candidateRaw) ? (int) $candidateRaw : 0;
    if ($candidateId < 0) {
        $candidateId = 0;
    }

    $generasiRaw = $_GET['generasi'] ?? '';
    $generasi = trim(is_string($generasiRaw) ? $generasiRaw : '');
    if ($generasi !== '' && !preg_match('/^[0-9]{1,2}$/', $generasi)) {
        $generasi = '';
    }

    return [
        'status' => $status,
        'q' => $q,
        'candidate_id' => $candidateId,
        'generasi' => $generasi,
    ];
}

function vote_log_filter_active(array $filters): bool
{
    return $filters['status'] !== ''
        || $filters['q'] !== ''
        || $filters['candidate_id'] > 0
        || $filters['generasi'] !== '';
}

function vote_log_like_param(string $value): string
{
    return '%' . addcslashes($value, '\\%_') . '%';
}

/**
 * Batas awal siklus pemilihan saat ini berdasarkan arsip Siklus Baru terakhir.
 * Sumbernya votes_archive dan pendaftar_archive karena satu siklus bisa
 * diarsipkan tanpa suara (hanya data pemilih) atau sebaliknya.
 *
 * @return array{batch_id: string, archived_at: string}|null
 */
function vote_log_cycle_boundary(): ?array
{
    $row = db_one(
        "SELECT batch_id, archived_at
         FROM (
             SELECT batch_id, archived_at FROM votes_archive WHERE reason = 'new_cycle'
             UNION ALL
             SELECT batch_id, archived_at FROM pendaftar_archive WHERE reason = 'new_cycle'
         ) AS cycle_archive
         ORDER BY archived_at DESC, batch_id DESC
         LIMIT 1"
    );

    if (!$row || empty($row['archived_at'])) {
        return null;
    }

    return [
        'batch_id' => (string) $row['batch_id'],
        'archived_at' => (string) $row['archived_at'],
    ];
}

/**
 * Susun potongan query UNION untuk suara aktif dan arsip sesuai filter.
 *
 * @return array{0: string[], 1: array<int, string|int>}
 */
function vote_log_query_parts(array $filters): array
{
    $activeWhere = [];
    $activeParams = [];
    $archiveWhere = [];
    $archiveParams = [];

    if ($filters['generasi'] !== '') {
        $activeWhere[] = 'v.generasi = ?';
        $activeParams[] = $filters['generasi'];
        $archiveWhere[] = 'a.generasi = ?';
        $archiveParams[] = $filters['generasi'];
    }

    if ($filters['candidate_id'] > 0) {
        $activeWhere[] = 'v.candidate_id = ?';
        $activeParams[] = (int) $filters['candidate_id'];
        $archiveWhere[] = 'a.candidate_id = ?';
        $archiveParams[] = (int) $filters['candidate_id'];
    }

    if ($filters['q'] !== '') {
        $like = vote_log_like_param((string) $filters['q']);
        $activeWhere[] = 'v.nama LIKE ?';
        $activeParams[] = $like;
        $archiveWhere[] = 'a.nama LIKE ?';
        $archiveParams[] = $like;
    }

    $boundary = vote_log_cycle_boundary();
    if ($boundary !== null) {
        $archiveWhere[] = "a.reason <> 'new_cycle'";
        $archiveWhere[] = 'a.archived_at > ?';
        $archiveParams[] = $boundary['archived_at'];
    }

    $parts = [];
    $params = [];

    if ($filters['status'] !== 'archive') {
        $sql = "SELECT 'active' AS source,
                       v.id AS record_id,
                       v.nama,
                       v.generasi,
                       v.candidate_id,
                       COALESCE(c.nama, '') AS candidate_nama,
                       COALESCE(c.nama_wakil, '') AS candidate_wakil,
                       v.waktu AS voted_at,
                       NULL AS archived_at,
                       NULL AS reason,
                       NULL AS batch_id
                FROM votes v
                LEFT JOIN candidates c ON c.id = v.candidate_id";

        if ($activeWhere) {
            $sql .= ' WHERE ' . implode(' AND ', $activeWhere);
        }

        $parts[] = $sql;
        $params = array_merge($params, $activeParams);
    }

    if ($filters['status'] !== 'active') {
        $sql = "SELECT 'archive' AS source,
                       a.id AS record_id,
                       a.nama,
                       a.generasi,
                       a.candidate_id,
                       COALESCE(a.candidate_nama, '') AS candidate_nama,
                       COALESCE(a.candidate_wakil, '') AS candidate_wakil,
                       a.waktu AS voted_at,
                       a.archived_at,
                       a.reason,
                       a.batch_id
                FROM votes_archive a";

        if ($archiveWhere) {
            $sql .= ' WHERE ' . implode(' AND ', $archiveWhere);
        }

        $parts[] = $sql;
        $params = array_merge($params, $archiveParams);
    }

    return [$parts, $params];
}

function vote_log_count(array $filters): int
{
    [$parts, $params] = vote_log_query_parts($filters);
    if (!$parts) {
        return 0;
    }

    $sql = 'SELECT COUNT(*) AS total FROM (' . implode(' UNION ALL ', $parts) . ') AS vote_log_union';
    $row = db_one($sql, $params);

    return (int) ($row['total'] ?? 0);
}

function vote_log_page(array $filters, int $limit, int $offset): array
{
    [$parts, $params] = vote_log_query_parts($filters);
    if (!$parts) {
        return [];
    }

    $limit = max(1, min(200, $limit));
    $offset = max(0, $offset);

    $sql = implode(' UNION ALL ', $parts)
        . ' ORDER BY voted_at DESC, record_id DESC, source DESC'
        . ' LIMIT ' . $limit . ' OFFSET ' . $offset;

    return db_all($sql, $params);
}

function vote_log_latest(int $limit = 5): array
{
    return vote_log_page([
        'status' => '',
        'q' => '',
        'candidate_id' => 0,
        'generasi' => '',
    ], $limit, 0);
}

function vote_log_format_datetime(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '-';
    }

    $ts = strtotime($value);
    if ($ts === false) {
        return (string) $value;
    }

    return date('d/m/Y H:i', $ts);
}

function vote_log_short_time(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '-';
    }

    $ts = strtotime($value);
    if ($ts === false) {
        return (string) $value;
    }

    if (date('Y-m-d', $ts) === date('Y-m-d')) {
        return date('H:i:s', $ts);
    }

    return date('d/m H:i', $ts);
}

function vote_log_reason_label(?string $reason): string
{
    $reason = trim((string) $reason);
    if ($reason === '') {
        return '';
    }

    $labels = [
        'reset' => 'Reset suara',
        'new_cycle' => 'Siklus baru',
    ];

    return $labels[$reason] ?? $reason;
}

function vote_log_page_url(array $filters, int $page = 1): string
{
    $query = [];

    if ($filters['q'] !== '') {
        $query['q'] = $filters['q'];
    }
    if ($filters['status'] !== '') {
        $query['status'] = $filters['status'];
    }
    if ($filters['candidate_id'] > 0) {
        $query['kandidat'] = (int) $filters['candidate_id'];
    }
    if ($filters['generasi'] !== '') {
        $query['generasi'] = $filters['generasi'];
    }
    if ($page > 1) {
        $query['page'] = $page;
    }

    $queryString = http_build_query($query);

    return 'admin_log_suara.php' . ($queryString !== '' ? '?' . $queryString : '');
}
