<?php

/**
 * Handler aksi approval pendaftar (terima / hapus).
 * Dipanggil dari admin_approval.php sebelum halaman dirender.
 */
function handle_admin_approval_actions(array $config): void
{
    if (!is_post() || !isset($_POST['aksi'], $_POST['id'])) {
        return;
    }

    verify_csrf();

    if (!election_can_approve(true)) {
        flash('error', 'Approval pendaftar hanya bisa dilakukan saat pemilihan berstatus draft atau dibuka.');
        redirect('admin_approval.php');
    }

    $aksi = (string) $_POST['aksi'];
    $id = (int) $_POST['id'];

    if ($id > 0 && $aksi === 'terima') {
        $data = db_one("SELECT * FROM pendaftar WHERE id = ? AND status = 'pending' LIMIT 1", [$id]);

        if ($data) {
            $token_baru = generate_unique_token();
            $updated = db_affected(
                "UPDATE pendaftar SET status = 'approved', token = ? WHERE id = ? AND status = 'pending'",
                [$token_baru, $id]
            );

            if ($updated === 1) {
                $wa_ok = send_whatsapp_token($data['nama'], $data['no_hp'], $token_baru, $config);
                audit_admin('voter_approve', 'pendaftar', $id, [
                    'nama' => $data['nama'],
                    'wa_terkirim' => $wa_ok,
                ]);
                if ($wa_ok) {
                    flash('success', 'Token berhasil dibuat dan dikirim ke WhatsApp ' . $data['nama'] . '.');
                } else {
                    flash('info', 'Token berhasil dibuat, tetapi pengiriman WhatsApp gagal. Kirim token manual dari tabel User Aktif.');
                }
            } else {
                flash('error', 'Gagal menyetujui pendaftar.');
            }
        } else {
            flash('error', 'Pendaftar tidak ditemukan atau sudah diproses.');
        }

        redirect('admin_approval.php');
    }

    if ($id > 0 && $aksi === 'hapus') {
        $data = db_one('SELECT nama, token FROM pendaftar WHERE id = ? LIMIT 1', [$id]);

        if ($data) {
            $voteRow = !empty($data['token'])
                ? db_one('SELECT COUNT(*) AS total FROM votes WHERE token_used = ?', [$data['token']])
                : null;
            $voteCount = (int) ($voteRow['total'] ?? 0);

            if ($voteCount > 0) {
                flash('error', 'Pemilih ini sudah memberikan suara dan tidak bisa dihapus. Suara hanya bisa diarsipkan lewat reset saat status draft.');
            } else {
                db_exec('DELETE FROM pendaftar WHERE id = ?', [$id]);
                audit_admin('voter_delete', 'pendaftar', $id, [
                    'nama' => $data['nama'],
                    'token_pernah_ada' => !empty($data['token']),
                    'jumlah_suara' => 0,
                ]);
                flash('success', 'Data pendaftar dihapus permanen.');
            }
        } else {
            flash('error', 'Pendaftar tidak ditemukan.');
        }

        redirect('admin_approval.php');
    }

    flash('error', 'Permintaan tidak valid.');
    redirect('admin_approval.php');
}
