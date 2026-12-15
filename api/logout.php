<?php
declare(strict_types=1);

/**
 * Endpoint REST API Logout (Modul 12 Langkah Praktikum D.6)
 * Menghancurkan session server, mengosongkan $_SESSION, dan membatalkan cookie klien via POST request.
 */

require_once __DIR__ . '/middleware.php';

assertMethod(['POST']);

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'] ?? '/',
        'domain'   => $params['domain'] ?? '',
        'secure'   => (bool)($params['secure'] ?? false),
        'httponly' => (bool)($params['httponly'] ?? true),
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

jsonResponse(['status' => 'logged_out'], 200, 'Logout berhasil, sesi telah dihancurkan');
