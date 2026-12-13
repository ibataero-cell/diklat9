<?php

/**
 * Data dan ekspor laporan pemilihan.
 * Tidak pernah menyertakan token, IP, atau device ID di file ekspor.
 */

function report_filters(): array
{
    $source = is_post() ? $_POST : $_GET;

    $generasi = trim((string) ($source['generasi'] ?? ''));
    if ($generasi !== '' && !preg_match('/^[0-9]{1,2}$/', $generasi)) {
        $generasi = '';
    }

    $candidateId = (int) ($source['kandidat'] ?? 0);
    if ($candidateId < 0) {
        $candidateId = 0;
    }

    $from = report_valid_date((string) ($source['dari'] ?? ''));
    $to = report_valid_date((string) ($source['sampai'] ?? ''));

    if ($from !== '' && $to !== '' && $from > $to) {
        [$from, $to] = [$to, $from];
    }

    return [
        'generasi' => $generasi,
        'candidate_id' => $candidateId,
        'from' => $from,
        'to' => $to,
    ];
}

function report_valid_date(string $value): string
{
    $value = trim($value);

    if ($value === '') {
        return '';
    }

    $date = DateTime::createFromFormat('Y-m-d', $value);

    return $date instanceof DateTime && $date->format('Y-m-d') === $value ? $value : '';
}

function report_filter_active(array $filters): bool
{
    return $filters['generasi'] !== ''
        || $filters['candidate_id'] > 0
        || $filters['from'] !== ''
        || $filters['to'] !== '';
}

function report_filter_vote_active(array $filters): bool
{
    return $filters['candidate_id'] > 0 || $filters['from'] !== '' || $filters['to'] !== '';
}

function report_filter_summary(array $filters, array $candidates): string{
    $parts = [];
    $parts[] = $filters['generasi'] !== '' ? 'Generasi ' . $filters['generasi'] : 'Semua generasi';

    if ($filters['candidate_id'] > 0) {
        foreach ($candidates as $candidate) {
            if ((int) $candidate['id'] === $filters['candidate_id']) {
                $parts[] = $candidate['nama'];
                break;
            }
        }
    } else {
        $parts[] = 'Semua kandidat';
    }

    if ($filters['from'] !== '' || $filters['to'] !== '') {
        $parts[] = 'tanggal ' . ($filters['from'] !== '' ? report_format_date($filters['from']) : 'awal')
            . ' - ' . ($filters['to'] !== '' ? report_format_date($filters['to']) : 'akhir');
    }

    return implode(' · ', $parts);
}

function report_format_date(string $date): string
{
    $ts = strtotime($date);

    return $ts === false ? $date : date('d/m/Y', $ts);
}

function report_format_datetime(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '-';
    }

    $ts = strtotime($value);

    return $ts === false ? (string) $value : date('d/m/Y H:i', $ts);
}

function report_percent(int $part, int $total): float
{
    return $total > 0 ? ($part / $total) * 100 : 0.0;
}

function report_percent_text(float $percent): string
{
    return number_format($percent, 2, ',', '.') . '%';
}

function report_data(array $filters): array
{
    $candidates = db_all('SELECT id, TRIM(nama) AS nama, TRIM(COALESCE(nama_wakil, \'\')) AS nama_wakil FROM candidates ORDER BY id ASC');

    $voterSql = "SELECT p.id, p.nama, p.generasi, p.no_hp, p.email, p.token,
                        v.id AS vote_id, v.waktu, v.candidate_id
                 FROM pendaftar p
                 LEFT JOIN votes v ON v.token_used = p.token
                 WHERE p.status = 'approved'";
    $voterParams = [];

    if ($filters['generasi'] !== '') {
        $voterSql .= ' AND p.generasi = ?';
        $voterParams[] = $filters['generasi'];
    }

    $voterSql .= ' ORDER BY p.nama ASC';
    $voters = db_all($voterSql, $voterParams);

    $voteSql = "SELECT v.id, v.nama, v.generasi, v.email, v.no_hp, v.candidate_id, v.waktu,
                       c.nama AS kandidat_nama, c.nama_wakil AS kandidat_wakil
                FROM votes v
                LEFT JOIN candidates c ON c.id = v.candidate_id
                WHERE 1 = 1";
    $voteParams = [];

    if ($filters['generasi'] !== '') {
        $voteSql .= ' AND v.generasi = ?';
        $voteParams[] = $filters['generasi'];
    }

    if ($filters['candidate_id'] > 0) {
        $voteSql .= ' AND v.candidate_id = ?';
        $voteParams[] = $filters['candidate_id'];
    }

    if ($filters['from'] !== '') {
        $voteSql .= ' AND DATE(v.waktu) >= ?';
        $voteParams[] = $filters['from'];
    }

    if ($filters['to'] !== '') {
        $voteSql .= ' AND DATE(v.waktu) <= ?';
        $voteParams[] = $filters['to'];
    }

    $voteSql .= ' ORDER BY v.waktu ASC, v.id ASC';
    $votes = db_all($voteSql, $voteParams);

    $candidateCounts = [];
    foreach ($candidates as $candidate) {
        $candidateCounts[(int) $candidate['id']] = 0;
    }
    foreach ($votes as $vote) {
        $cid = (int) $vote['candidate_id'];
        $candidateCounts[$cid] = ($candidateCounts[$cid] ?? 0) + 1;
    }

    $totalVotes = count($votes);
    $candidateRows = [];
    foreach ($candidates as $candidate) {
        $cid = (int) $candidate['id'];
        $count = (int) ($candidateCounts[$cid] ?? 0);
        $candidateRows[] = [
            'id' => $cid,
            'nama' => trim((string) $candidate['nama']),
            'nama_wakil' => trim((string) ($candidate['nama_wakil'] ?? '')),
            'suara' => $count,
            'persen' => report_percent($count, $totalVotes),
        ];
    }

    $totalVoters = count($voters);
    $votedVoters = 0;
    $generationMap = [];

    foreach ($voters as $voter) {
        $gen = (string) $voter['generasi'];
        if (!isset($generationMap[$gen])) {
            $generationMap[$gen] = ['generasi' => $gen, 'terdaftar' => 0, 'sudah' => 0];
        }
        $generationMap[$gen]['terdaftar']++;

        if (!empty($voter['vote_id'])) {
            $votedVoters++;
            $generationMap[$gen]['sudah']++;
        }
    }

    ksort($generationMap, SORT_NUMERIC);
    $generationRows = [];
    foreach ($generationMap as $row) {
        $notVoted = $row['terdaftar'] - $row['sudah'];
        $row['belum'] = $notVoted;
        $row['persen'] = report_percent($row['sudah'], $row['terdaftar']);
        $generationRows[] = $row;
    }

    $voteFilterActive = report_filter_vote_active($filters);
    $voterRows = [];

    foreach ($voters as $voter) {
        $hasVote = !empty($voter['vote_id']);
        $matchesVoteFilter = true;

        if ($voteFilterActive && $hasVote) {
            if ($filters['candidate_id'] > 0 && (int) $voter['candidate_id'] !== $filters['candidate_id']) {
                $matchesVoteFilter = false;
            }

            $voteDate = !empty($voter['waktu']) ? substr((string) $voter['waktu'], 0, 10) : '';
            if ($filters['from'] !== '' && ($voteDate === '' || $voteDate < $filters['from'])) {
                $matchesVoteFilter = false;
            }
            if ($filters['to'] !== '' && ($voteDate === '' || $voteDate > $filters['to'])) {
                $matchesVoteFilter = false;
            }
        } elseif ($voteFilterActive && !$hasVote) {
            $matchesVoteFilter = false;
        }

        if (!$matchesVoteFilter) {
            continue;
        }

        $candidateName = '';
        $candidateWakil = '';
        if ($hasVote) {
            foreach ($candidates as $candidate) {
                if ((int) $candidate['id'] === (int) $voter['candidate_id']) {
                    $candidateName = trim((string) $candidate['nama']);
                    $candidateWakil = trim((string) ($candidate['nama_wakil'] ?? ''));
                    break;
                }
            }
        }

        $voter['kandidat_nama'] = $candidateName;
        $voter['kandidat_wakil'] = $candidateWakil;
        $voter['status_text'] = $hasVote ? 'Sudah memilih' : 'Belum memilih';
        $voterRows[] = $voter;
    }

    usort($voterRows, static function (array $a, array $b): int {
        $aVoted = !empty($a['vote_id']);
        $bVoted = !empty($b['vote_id']);

        if ($aVoted !== $bVoted) {
            return $aVoted ? -1 : 1;
        }

        if ($aVoted && $bVoted) {
            return strcmp((string) $b['waktu'], (string) $a['waktu']);
        }

        return strcmp((string) $a['nama'], (string) $b['nama']);
    });

    $timelineMap = [];
    foreach ($votes as $vote) {
        $date = substr((string) $vote['waktu'], 0, 10);
        $timelineMap[$date] = ($timelineMap[$date] ?? 0) + 1;
    }
    ksort($timelineMap);

    $timelineLabels = [];
    $timelineVotes = [];
    foreach ($timelineMap as $date => $count) {
        $timelineLabels[] = report_format_date((string) $date);
        $timelineVotes[] = $count;
    }

    return [
        'candidates' => $candidateRows,
        'generations' => $generationRows,
        'voters' => $voterRows,
        'votes' => $votes,
        'timeline_labels' => $timelineLabels,
        'timeline_votes' => $timelineVotes,
        'summary' => [
            'total_voters' => $totalVoters,
            'voted' => $votedVoters,
            'not_voted' => $totalVoters - $votedVoters,
            'participation' => report_percent($votedVoters, $totalVoters),
            'total_votes' => $totalVotes,
            'candidate_count' => count($candidates),
        ],
    ];
}

function report_filter_hidden_fields(array $filters): string
{
    $fields = [
        'generasi' => $filters['generasi'],
        'kandidat' => $filters['candidate_id'] > 0 ? (string) $filters['candidate_id'] : '',
        'dari' => $filters['from'],
        'sampai' => $filters['to'],
    ];

    $html = '';
    foreach ($fields as $name => $value) {
        if ($value === '') {
            continue;
        }
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }

    return $html;
}

function report_csv_line(array $cells): string
{
    $out = [];

    foreach ($cells as $cell) {
        $value = (string) $cell;
        $trimmed = ltrim($value, " \t\r\n");
        if ($trimmed !== '' && preg_match('/^[=+\-@]/', $trimmed)) {
            $value = "'" . $value;
        }

        $out[] = '"' . str_replace('"', '""', $value) . '"';
    }

    return implode(';', $out) . "\r\n";
}

function report_csv_preamble(array $filters, array $candidates): array
{
    $settings = election_settings(true);

    return [
        ['LAPORAN HASIL PEMILIHAN KETUA & WAKIL DIKLAT IX PASSMEKSA'],
        ['Status pemilihan', election_label((string) $settings['status'])],
        ['Filter', report_filter_summary($filters, $candidates)],
        ['Dicetak', date('d/m/Y H:i') . ' WIB'],
        ['Oleh', (string) ($_SESSION['admin_name'] ?? 'Admin')],
        [],
    ];
}

/**
 * @param string $type rekap|pemilih
 */
function report_send_csv(string $type, array $data, array $filters, array $candidates): void
{
    session_write_close();

    $adminName = (string) ($_SESSION['admin_name'] ?? 'Admin');
    $settings = election_settings(true);
    $rows = [];

    if ($type === 'pemilih') {
        $filename = 'laporan-pemilih-' . date('Ymd-Hi') . '.csv';
        $rows = report_csv_preamble($filters, $candidates);
        $rows[] = ['DAFTAR PEMILIH'];
        $rows[] = ['No', 'Nama', 'Generasi', 'WhatsApp', 'Email', 'Status', 'Pilihan Ketua', 'Pilihan Wakil', 'Waktu Memilih'];
        $nomor = 0;

        foreach ($data['voters'] as $voter) {
            $nomor++;
            $rows[] = [
                $nomor,
                $voter['nama'],
                $voter['generasi'],
                format_phone_id((string) $voter['no_hp']),
                $voter['email'],
                $voter['status_text'],
                $voter['kandidat_nama'] !== '' ? $voter['kandidat_nama'] : '-',
                $voter['kandidat_wakil'] !== '' ? $voter['kandidat_wakil'] : '-',
                !empty($voter['waktu']) ? report_format_datetime($voter['waktu']) : '-',
            ];
        }
    } else {
        $filename = 'laporan-rekap-' . date('Ymd-Hi') . '.csv';
        $rows = report_csv_preamble($filters, $candidates);

        $rows[] = ['RINGKASAN'];
        $rows[] = ['Metrik', 'Jumlah'];
        $rows[] = ['Total pemilih terdaftar', $data['summary']['total_voters']];
        $rows[] = ['Sudah memilih', $data['summary']['voted']];
        $rows[] = ['Belum memilih', $data['summary']['not_voted']];
        $rows[] = ['Tingkat partisipasi', report_percent_text($data['summary']['participation'])];
        $rows[] = ['Suara pada filter aktif', $data['summary']['total_votes']];
        $rows[] = ['Jumlah pasangan calon', $data['summary']['candidate_count']];
        $rows[] = [];

        $rows[] = ['REKAP KANDIDAT'];
        $rows[] = ['No', 'Nama Ketua', 'Nama Wakil', 'Suara', 'Persentase'];
        $nomor = 0;
        foreach ($data['candidates'] as $candidate) {
            $nomor++;
            $rows[] = [
                $nomor,
                $candidate['nama'],
                $candidate['nama_wakil'],
                $candidate['suara'],
                report_percent_text($candidate['persen']),
            ];
        }
        $rows[] = [];

        $rows[] = ['REKAP GENERASI'];
        $rows[] = ['Generasi', 'Terdaftar', 'Sudah Memilih', 'Belum Memilih', 'Partisipasi'];
        foreach ($data['generations'] as $generation) {
            $rows[] = [
                $generation['generasi'],
                $generation['terdaftar'],
                $generation['sudah'],
                $generation['belum'],
                report_percent_text($generation['persen']),
            ];
        }
    }

    audit_admin('report_export', 'laporan', null, [
        'jenis' => $type,
        'jumlah_suara' => (int) $data['summary']['total_votes'],
        'jumlah_pemilih' => count($data['voters']),
        'filter' => [
            'generasi' => $filters['generasi'],
            'kandidat' => $filters['candidate_id'],
            'dari' => $filters['from'],
            'sampai' => $filters['to'],
        ],
        'status_pemilihan' => $settings['status'],
    ]);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, private');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');

    echo "\xEF\xBB\xBF";

    foreach ($rows as $row) {
        echo report_csv_line($row);
    }

    exit;
}
