<?php

/**
 * Mencatat aksi otomatis sistem ke tabel admin_audit_log.
 *
 * Kegagalan audit tidak boleh menggagalkan aksi utama. Detail sensitif
 * seperti token atau password tidak boleh dimasukkan ke parameter $details.
 */
function audit_system(string $action, string $targetType = '', ?int $targetId = null, array $details = []): void
{
    $payload = $details
        ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : null;
    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    try {
        db_insert(
            'INSERT INTO admin_audit_log
                (admin_id, username, action, target_type, target_id, details, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                null,
                'system',
                $action,
                $targetType !== '' ? $targetType : null,
                $targetId !== null && $targetId > 0 ? $targetId : null,
                $payload,
                client_ip(),
                $userAgent !== '' ? $userAgent : null,
            ]
        );
    } catch (Throwable $e) {
        app_log('System audit log failed: ' . $e->getMessage());
    }
}

/**
 * Mencatat aksi admin ke tabel admin_audit_log.
 *
 * Kegagalan audit tidak boleh menggagalkan aksi utama. Detail sensitif
 * seperti token atau password tidak boleh dimasukkan ke parameter $details.
 */
function audit_admin(string $action, string $targetType = '', ?int $targetId = null, array $details = []): void
{
    if (empty($_SESSION['admin'])) {
        return;
    }

    $payload = $details
        ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : null;
    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $adminId = (int) ($_SESSION['admin_id'] ?? 0);

    try {
        db_insert(
            'INSERT INTO admin_audit_log
                (admin_id, username, action, target_type, target_id, details, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $adminId > 0 ? $adminId : null,
                (string) ($_SESSION['admin_name'] ?? 'unknown'),
                $action,
                $targetType !== '' ? $targetType : null,
                $targetId !== null && $targetId > 0 ? $targetId : null,
                $payload,
                client_ip(),
                $userAgent !== '' ? $userAgent : null,
            ]
        );
    } catch (Throwable $e) {
        app_log('Audit log failed: ' . $e->getMessage());
    }
}
