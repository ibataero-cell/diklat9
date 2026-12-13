<?php
require_once __DIR__ . '/includes/init.php';

require_admin();

// Endpoint polling tidak perlu menahan session lock selama query.
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

$mode = ($_GET['mode'] ?? 'full');
$mode = is_string($mode) ? strtolower(trim($mode)) : 'full';
if (!in_array($mode, ['full', 'badge'], true)) {
    $mode = 'full';
}

$pendingRow = db_one("SELECT COUNT(*) AS total FROM pendaftar WHERE status = 'pending'");
$payload = ['pending' => (int) ($pendingRow['total'] ?? 0)];

if ($mode === 'full') {
    $totalRow = db_one('SELECT COUNT(*) AS total FROM votes');
    $candidateRows = db_all('SELECT id, nama FROM candidates ORDER BY id ASC');
    $genRows = db_all('SELECT generasi, COUNT(*) AS total FROM votes GROUP BY generasi ORDER BY total DESC');

    $labels = [];
    $votes = [];
    foreach ($candidateRows as $candidate) {
        $countRow = db_one('SELECT COUNT(*) AS total FROM votes WHERE candidate_id = ?', [$candidate['id']]);
        $labels[] = (string) $candidate['nama'];
        $votes[] = (int) ($countRow['total'] ?? 0);
    }

    $genLabels = [];
    $genVotes = [];
    foreach ($genRows as $gen) {
        $genLabels[] = 'Gen ' . $gen['generasi'];
        $genVotes[] = (int) $gen['total'];
    }

    $logRows = db_all(
        'SELECT v.nama, v.generasi, v.timestamp, c.nama AS nama_kandidat
         FROM votes v
         JOIN candidates c ON v.candidate_id = c.id
         ORDER BY v.id DESC
         LIMIT 5'
    );
    $logs = [];
    foreach ($logRows as $log) {
        $logs[] = [
            'nama' => (string) $log['nama'],
            'generasi' => (string) $log['generasi'],
            'kandidat' => (string) $log['nama_kandidat'],
            'waktu' => date('H:i:s', strtotime((string) $log['timestamp'])),
        ];
    }

    $payload = [
        'pending' => $payload['pending'],
        'total_votes' => (int) ($totalRow['total'] ?? 0),
        'candidates' => count($candidateRows),
        'labels' => $labels,
        'votes' => $votes,
        'genLabels' => $genLabels,
        'genVotes' => $genVotes,
        'logs' => $logs,
        'updated_at' => date('H:i:s'),
    ];
}

echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
