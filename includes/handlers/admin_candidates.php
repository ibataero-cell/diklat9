<?php

/**
 * Handler aksi admin untuk kandidat, arsip suara, dan reset.
 * Dipanggil dari admin.php sebelum halaman dirender.
 */
function handle_admin_candidate_actions(array $config): void
{
    if (!is_post()) {
        return;
    }

    verify_csrf();

    $uploadDir = $config['app']['upload_dir'];
    $maxUpload = (int) $config['app']['max_upload_size'];
    $adminName = (string) ($_SESSION['admin_name'] ?? 'admin');

    if (isset($_POST['tambah_paslon'])) {
        $lockReason = election_candidate_lock_reason(true);
        if ($lockReason !== null) {
            flash('error', $lockReason);
            redirect('admin.php');
        }

        $nama = trim((string) ($_POST['nama'] ?? ''));
        $wakil = trim((string) ($_POST['wakil'] ?? ''));
        $visi = trim((string) ($_POST['visi'] ?? ''));
        $misi = normalize_candidate_mission_text((string) ($_POST['misi'] ?? ''));

        if ($nama === '' || $wakil === '') {
            flash('error', 'Nama ketua dan wakil wajib diisi.');
        } else {
            $upload = handle_image_upload($_FILES['foto'] ?? [], $uploadDir, $maxUpload);

            if (!$upload['ok']) {
                flash('error', $upload['error']);
            } elseif (empty($upload['filename'])) {
                flash('error', 'Foto kandidat wajib diunggah.');
            } else {
                $inserted = db_insert(
                    'INSERT INTO candidates (nama, nama_wakil, foto, visi, misi) VALUES (?, ?, ?, ?, ?)',
                    [$nama, $wakil, $upload['filename'], $visi, $misi]
                );

                if ($inserted) {
                    audit_admin('candidate_create', 'candidate', $inserted, [
                        'nama' => $nama,
                        'wakil' => $wakil,
                    ]);
                    flash('success', 'Paslon berhasil ditambahkan.');
                } else {
                    delete_uploaded_file($upload['filename'], $uploadDir);
                    flash('error', 'Gagal menambahkan paslon.');
                }
            }
        }

        redirect('admin.php');
    }

    if (isset($_POST['update_paslon'])) {
        $lockReason = election_candidate_lock_reason(true);
        if ($lockReason !== null) {
            flash('error', $lockReason);
            redirect('admin.php');
        }

        $id = (int) ($_POST['id_edit'] ?? 0);
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $wakil = trim((string) ($_POST['wakil'] ?? ''));
        $visi = trim((string) ($_POST['visi'] ?? ''));
        $misi = normalize_candidate_mission_text((string) ($_POST['misi'] ?? ''));
        $existing = $id > 0 ? db_one('SELECT * FROM candidates WHERE id = ? LIMIT 1', [$id]) : null;

        if (!$existing) {
            flash('error', 'Kandidat tidak ditemukan.');
        } elseif ($nama === '' || $wakil === '') {
            flash('error', 'Nama ketua dan wakil wajib diisi.');
        } else {
            $newFoto = null;

            if (!empty($_FILES['foto']['name'])) {
                $upload = handle_image_upload($_FILES['foto'], $uploadDir, $maxUpload);
                if (!$upload['ok']) {
                    flash('error', $upload['error']);
                    redirect('admin.php');
                }
                $newFoto = $upload['filename'];
            }

            if ($newFoto) {
                $updated = db_exec(
                    'UPDATE candidates SET nama = ?, nama_wakil = ?, visi = ?, misi = ?, foto = ? WHERE id = ?',
                    [$nama, $wakil, $visi, $misi, $newFoto, $id]
                );
            } else {
                $updated = db_exec(
                    'UPDATE candidates SET nama = ?, nama_wakil = ?, visi = ?, misi = ? WHERE id = ?',
                    [$nama, $wakil, $visi, $misi, $id]
                );
            }

            if ($updated) {
                if ($newFoto) {
                    delete_uploaded_file($existing['foto'], $uploadDir);
                }
                audit_admin('candidate_update', 'candidate', $id, [
                    'nama' => $nama,
                    'wakil' => $wakil,
                    'foto_diganti' => (bool) $newFoto,
                ]);
                flash('success', 'Data paslon berhasil diupdate.');
            } else {
                if ($newFoto) {
                    delete_uploaded_file($newFoto, $uploadDir);
                }
                flash('error', 'Gagal update data paslon.');
            }
        }

        redirect('admin.php');
    }

    if (isset($_POST['hapus_kandidat'])) {
        $lockReason = election_candidate_lock_reason(true);
        if ($lockReason !== null) {
            flash('error', $lockReason);
            redirect('admin.php');
        }

        $id = (int) $_POST['hapus_kandidat'];
        $candidate = $id > 0 ? db_one('SELECT * FROM candidates WHERE id = ? LIMIT 1', [$id]) : null;

        if (!$candidate) {
            flash('error', 'Kandidat tidak ditemukan.');
        } else {
            $voteRow = db_one('SELECT COUNT(*) AS total FROM votes WHERE candidate_id = ?', [$id]);
            $voteCount = (int) ($voteRow['total'] ?? 0);

            if ($voteCount > 0) {
                flash('error', 'Paslon tidak bisa dihapus karena sudah memiliki ' . $voteCount . ' suara. Arsipkan suara lewat reset saat masih draft.');
            } else {
                $deleted = db_exec('DELETE FROM candidates WHERE id = ?', [$id]);

                if ($deleted) {
                    delete_uploaded_file($candidate['foto'], $uploadDir);
                    audit_admin('candidate_delete', 'candidate', $id, [
                        'nama' => $candidate['nama'],
                        'jumlah_suara' => 0,
                    ]);
                    flash('success', 'Paslon dihapus.');
                } else {
                    flash('error', 'Gagal menghapus paslon.');
                }
            }
        }

        redirect('admin.php');
    }

    if (isset($_POST['reset_data'])) {
        global $conn;

        if (!election_can_reset(true)) {
            flash('error', 'Reset hanya boleh dilakukan saat status pemilihan masih draft.');
            redirect('admin.php');
        }

        if (trim((string) ($_POST['konfirmasi'] ?? '')) !== 'HAPUS') {
            flash('error', 'Ketik HAPUS untuk mengonfirmasi reset suara.');
            redirect('admin.php');
        }

        $reason = 'reset';
        $batchId = date('YmdHis') . '-' . bin2hex(random_bytes(3));
        $rows = db_all(
            'SELECT v.*, c.nama AS candidate_nama, c.nama_wakil AS candidate_wakil
             FROM votes v
             LEFT JOIN candidates c ON c.id = v.candidate_id
             ORDER BY v.id ASC'
        );
        $totalVotes = count($rows);

        if ($totalVotes === 0) {
            flash('info', 'Belum ada suara yang perlu direset.');
            redirect('admin.php');
        }

        mysqli_begin_transaction($conn);

        try {
            foreach ($rows as $row) {
                db_insert(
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
                        $reason,
                        $adminName,
                    ]
                );
            }

            $deleted = db_affected('DELETE FROM votes');

            if ($deleted !== $totalVotes) {
                throw new RuntimeException('Jumlah suara terhapus tidak sesuai: ' . $deleted . ' dari ' . $totalVotes);
            }

            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            app_log('Vote reset failed: ' . $e->getMessage());
            flash('error', 'Gagal mereset suara. Tidak ada data yang dihapus.');
            redirect('admin.php');
        }

        audit_admin('votes_reset', 'votes', null, [
            'jumlah_suara_diarsipkan' => $totalVotes,
            'batch_id' => $batchId,
            'alasan' => $reason,
        ]);
        flash('success', $totalVotes . ' suara diarsipkan ke votes_archive, lalu tabel suara dikosongkan.');
        redirect('admin.php');
    }
}
