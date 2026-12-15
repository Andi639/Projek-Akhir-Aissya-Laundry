<?php
declare(strict_types=1);

/**
 * Endpoint Profil Pengguna Terautentikasi (Modul 12 Latihan E.2)
 * Mengembalikan data profil pengguna aktif dari session tanpa mengekspos password_hash.
 * Menghasilkan 401 Unauthorized jika pengguna belum login.
 */

require_once __DIR__ . '/middleware.php';
require_once dirname(__DIR__) . '/config/database.php';

assertMethod(['GET']);

// Wajib login: mengembalikan 401 jika session kosong (Modul 12 E.3)
$userId = requireLoginApi();
$pdo = db();

if ($pdo instanceof PDO) {
    try {
        $stmt = $pdo->prepare('SELECT id, nama, email, username, role, no_hp, alamat, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();

        if ($user) {
            jsonResponse($user, 200, 'Profil pengguna terautentikasi berhasil diambil');
        }
    } catch (Throwable $e) {
        jsonDbError($e);
    }
}

// Fallback profil dari sesi jika database offline
$profile = [
    'id'       => $userId,
    'nama'     => (string)($_SESSION['user_nama'] ?? 'Andi'),
    'username' => (string)($_SESSION['user_username'] ?? 'andi'),
    'email'    => (string)($_SESSION['user_email'] ?? 'andi@gmail.com'),
    'role'     => (string)($_SESSION['user_role'] ?? 'pelanggan'),
    'no_hp'    => (string)($_SESSION['user_no_hp'] ?? '082287115221')
];

jsonResponse($profile, 200, 'Profil pengguna terautentikasi (mode sesi)');
