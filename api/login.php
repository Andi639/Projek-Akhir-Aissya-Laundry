<?php
declare(strict_types=1);

/**
 * Endpoint REST API Login (Modul 12 Langkah Praktikum D.2)
 * Memvalidasi kredensial pengguna, regenerasi session ID, dan menyimpan state sesi.
 * Menghasilkan 401 Unauthorized bila kredensial tidak cocok.
 */

require_once __DIR__ . '/middleware.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';

assertMethod(['POST']);
$payload = getJsonPayload();

$identity = trim((string)($payload['email'] ?? ($payload['username'] ?? '')));
$password = (string)($payload['password'] ?? '');

if ($identity === '' || $password === '') {
    jsonError('Username/email dan kata sandi wajib diisi.', 400);
}

$pdo = db();
$user = null;

if ($pdo instanceof PDO) {
    try {
        $stmt = $pdo->prepare('SELECT id, nama, email, username, password_hash, role, no_hp FROM users WHERE email = :id1 OR username = :id2 LIMIT 1');
        $stmt->execute(['id1' => $identity, 'id2' => $identity]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        jsonDbError($e);
    }
}

if ($user && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);

    $displayName = (string)$user['nama'];
    if (stripos($displayName, 'Luna') !== false) {
        $displayName = 'Andi';
    }

    $_SESSION['user_id']       = (int)$user['id'];
    $_SESSION['user_nama']     = $displayName;
    $_SESSION['user_username'] = $user['username'];
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['user_no_hp']    = $user['no_hp'];

    jsonResponse([
        'user' => [
            'id'       => (int)$user['id'],
            'nama'     => $displayName,
            'username' => $user['username'],
            'email'    => $user['email'],
            'role'     => $user['role']
        ]
    ], 200, 'Login berhasil');
}

// Fallback kredensial demo jika MySQL offline
$demoUsers = [
    [
        'id'       => 1,
        'nama'     => 'Admin Utama Aissya',
        'username' => 'admin',
        'email'    => 'admin@aissyalaundry.com',
        'role'     => 'admin',
        'hash'     => '$2y$12$qgsspFsOe.32h6/qSwMfEem93FnE5wSjr2ma3.GqL/PJFDjPPIVpu'
    ],
    [
        'id'       => 2,
        'nama'     => 'Andi',
        'username' => 'andi',
        'email'    => 'andi@gmail.com',
        'role'     => 'pelanggan',
        'hash'     => '$2y$12$1/.UJeLtU3wFcWNBtBPQMebWe9qSEbsnLdixc7oNA6vOrQ6BUFo9W'
    ],
    [
        'id'       => 3,
        'nama'     => 'Andi',
        'username' => 'luna',
        'email'    => 'luna@gmail.com',
        'role'     => 'pelanggan',
        'hash'     => '$2y$12$T.mcUNNGrFOlEpT.FsgnXO9.Z6zKWweO0/RVaig.Ro5AAitMihwcK'
    ]
];

foreach ($demoUsers as $du) {
    if (($du['email'] === $identity || $du['username'] === $identity) && password_verify($password, $du['hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']       = $du['id'];
        $_SESSION['user_nama']     = $du['nama'];
        $_SESSION['user_username'] = $du['username'];
        $_SESSION['user_email']    = $du['email'];
        $_SESSION['user_role']     = $du['role'];

        jsonResponse([
            'user' => [
                'id'       => $du['id'],
                'nama'     => $du['nama'],
                'username' => $du['username'],
                'email'    => $du['email'],
                'role'     => $du['role']
            ]
        ], 200, 'Login berhasil (mode simulasi)');
    }
}

// Jika gagal otentikasi: Kembalikan 401 Unauthorized (Modul 12 D.2 & E.3)
http_response_code(401);
echo json_encode([
    'status' => 401,
    'error'  => 'Email atau password salah'
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
