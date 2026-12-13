<?php

function require_admin(): void
{
    if (empty($_SESSION['admin'])) {
        redirect('akses_rahasia.php');
    }
}

function require_voter(): void
{
    if (empty($_SESSION['voter_login'])) {
        redirect('index.php');
    }
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_name'] = $admin['username'];
    $_SESSION['last_activity'] = time();
}

function login_voter(array $voter, string $token): void
{
    session_regenerate_id(true);
    $_SESSION['voter_login'] = true;
    $_SESSION['voter_data'] = $voter;
    $_SESSION['voter_token'] = $token;
    $_SESSION['last_activity'] = time();
}

function destroy_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function login_attempt_count(string $ip, string $username): int
{
    $row = db_one(
        "SELECT COUNT(*) AS total FROM login_attempts
         WHERE ip_address = ? AND username = ?
           AND attempted_at >= (NOW() - INTERVAL 10 MINUTE)",
        [$ip, $username]
    );

    return (int) ($row['total'] ?? 0);
}

function record_login_attempt(string $ip, string $username): void
{
    db_exec('INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)', [$ip, $username]);
}

function clear_login_attempts(string $ip, string $username): void
{
    db_exec('DELETE FROM login_attempts WHERE ip_address = ? AND username = ?', [$ip, $username]);
}

function voter_login_attempt_count(string $ip): int
{
    $row = db_one(
        "SELECT COUNT(*) AS total FROM login_attempts
         WHERE ip_address = ? AND username = 'voter'
           AND attempted_at >= (NOW() - INTERVAL 10 MINUTE)",
        [$ip]
    );

    return (int) ($row['total'] ?? 0);
}

function record_voter_login_attempt(string $ip): void
{
    db_exec("INSERT INTO login_attempts (ip_address, username) VALUES (?, 'voter')", [$ip]);
}
