<?php

/**
 * Handler aksi status dan jadwal pemilihan.
 * Dipanggil dari admin_pemilihan.php sebelum halaman dirender.
 */
function handle_admin_election_actions(): void
{
    if (!is_post() || !isset($_POST['aksi'])) {
        return;
    }

    verify_csrf();

    $adminName = (string) ($_SESSION['admin_name'] ?? 'admin');
    $aksi = (string) $_POST['aksi'];

    if ($aksi === 'simpan_jadwal') {
        $result = election_save_schedule(
            isset($_POST['opens_at']) ? (string) $_POST['opens_at'] : null,
            isset($_POST['closes_at']) ? (string) $_POST['closes_at'] : null,
            $adminName
        );

        if ($result['ok']) {
            $settings = election_settings(true);
            audit_admin('election_schedule', 'election', 1, [
                'status' => $settings['status'],
                'buka' => $settings['opens_at'],
                'tutup' => $settings['closes_at'],
            ]);
            flash('success', 'Jadwal pemilihan disimpan.');
        } else {
            flash('error', (string) $result['error']);
        }

        redirect('admin_pemilihan.php');
    }

    if ($aksi === 'ubah_status') {
        $to = election_valid_status((string) ($_POST['status'] ?? ''));
        $from = election_status(true);

        $phraseMap = [
            'locked' => 'KUNCI',
            'draft' => 'DRAFT',
        ];

        $phrase = null;
        if ($from === 'locked' && $to === 'closed') {
            $phrase = 'BUKA';
        } elseif (isset($phraseMap[$to])) {
            $phrase = $phraseMap[$to];
        }

        if ($phrase !== null) {
            $input = strtoupper(trim((string) ($_POST['konfirmasi'] ?? '')));
            if ($input !== $phrase) {
                flash('error', 'Ketik ' . $phrase . ' untuk mengonfirmasi perubahan status ini.');
                redirect('admin_pemilihan.php');
            }
        }

        $result = election_set_status($to, $adminName);

        if ($result['ok']) {
            audit_admin('election_status', 'election', 1, [
                'dari' => $from,
                'ke' => $to,
                'jumlah_suara' => election_vote_count(true),
                'jumlah_kandidat' => election_candidate_count(),
            ]);
            flash('success', 'Status pemilihan diubah dari ' . election_label($from) . ' ke ' . election_label($to) . '.');
        } else {
            flash('error', (string) $result['error']);
        }

        redirect('admin_pemilihan.php');
    }

    if ($aksi === 'siklus_baru') {
        $input = strtoupper(trim((string) ($_POST['konfirmasi'] ?? '')));

        if ($input !== 'SIKLUS BARU') {
            flash('error', 'Ketik SIKLUS BARU untuk mengonfirmasi permulaan siklus baru.');
            redirect('admin_pemilihan.php');
        }

        $result = election_start_new_cycle($adminName);

        if ($result['ok']) {
            audit_admin('election_new_cycle', 'election', 1, [
                'batch_id' => $result['batch_id'],
                'jumlah_suara_diarsipkan' => $result['votes'],
                'jumlah_pemilih_diarsipkan' => $result['voters'],
            ]);
            flash('success', 'Siklus baru dimulai. ' . (int) $result['votes'] . ' suara dan ' . (int) $result['voters'] . ' data pemilih diarsipkan; status kembali ke Draft.');
        } else {
            flash('error', (string) $result['error']);
        }

        redirect('admin_pemilihan.php');
    }

    flash('error', 'Aksi pemilihan tidak dikenal.');
    redirect('admin_pemilihan.php');
}
