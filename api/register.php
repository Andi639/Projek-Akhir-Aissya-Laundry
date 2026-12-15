<?php
declare(strict_types=1);

/**
 * Endpoint REST API Registrasi Akun (Modul 12 D.1 & Tugas OBE)
 * Menerapkan enkripsi password aman (password_hash BCRYPT), validasi duplikasi, dan prepared statements.
 */

require_once __DIR__ . '/middleware.php';
require_once dirname(__DIR__) . '/config/database.php';

assertMethod(['POST']);
$payload = getJsonPayload();

$nama     = trim((string)($payload['nama'] ?? ''));
$email    = trim((string)($payload['email'] ?? ''));
$username = trim((string)($payload['username'] ?? ''));
$password = (string)($payload['password'] ?? '');
$noHp     = trim((string)($payload['no_hp'] ?? '082200000000'));
$alamat   = trim((string)($payload['alamat'] ?? ''));
$role     = trim((string)($payload['role'] ?? 'pelanggan'));

if ($nama === '' || $email === '' || $username === '' || $password === '') {
    jsonError('Bidang nama, email, username, dan password wajib diisi.', 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonError('Format email tidak valid.', 422);
}

if (strlen($password) < 6) {
    jsonError('Kata sandi minimal 6 karakter.', 422);
}

// Batasi pilihan role yang valid
$role = ($role === 'admin') ? 'admin' : 'pelanggan';

$pdo = db();
if ($pdo instanceof PDO) {
    try {
        // Cek duplikasi email atau username (HTTP 409 Conflict)
        $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
        $stmtCheck->execute(['email' => $email, 'username' => $username]);
        if ($stmtCheck->fetch()) {
            jsonError('Email atau username sudah terdaftar dalam sistem.', 409);
        }

        // Enkripsi password menggunakan BCRYPT (Modul 12 D.1)
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $stmtInsert = $pdo->prepare('INSERT INTO users (nama, email, username, password_hash, role, no_hp, alamat) 
                                     VALUES (:nama, :email, :username, :hash, :role, :hp, :alamat)');
        $stmtInsert->execute([
            'nama'     => $nama,
            'email'    => $email,
            'username' => $username,
            'hash'     => $passwordHash,
            'role'     => $role,
            'hp'       => $noHp,
            'alamat'   => $alamat
        ]);

        $newId = (int)$pdo->lastInsertId();

        jsonResponse([
            'id'       => $newId,
            'nama'     => $nama,
            'email'    => $email,
            'username' => $username,
            'role'     => $role
        ], 201, 'Registrasi akun berhasil');
    } catch (Throwable $e) {
        jsonDbError($e);
    }
}

// Fallback simulasi
jsonResponse([
    'nama'     => $nama,
    'email'    => $email,
    'username' => $username,
    'role'     => $role
], 201, 'Registrasi akun berhasil (mode simulasi)');
