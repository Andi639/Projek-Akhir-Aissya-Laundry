<?php
declare(strict_types=1);

/**
 * Helper Autentikasi, Otorisasi, dan Keamanan Sesi
 * Sesuai Panduan Proyek Individu OBE (Bagian 5.E & 5.F Security)
 */

if (session_status() === PHP_SESSION_NONE) {
    // Pengaturan parameter cookie sesi yang aman
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

require_once __DIR__ . '/database.php';

// Escape output untuk mencegah Serangan Cross-Site Scripting (XSS)
function e(?string $string): string {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

// Token CSRF untuk keamanan form submit
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Pemeriksaan status login pengguna
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Data pengguna yang sedang login
function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    $nama = (string)($_SESSION['user_nama'] ?? 'Pengguna');
    if (stripos($nama, 'Luna') !== false) {
        $nama = 'Andi';
        $_SESSION['user_nama'] = 'Andi';
    }
    return [
        'id'       => (int)($_SESSION['user_id'] ?? 0),
        'nama'     => $nama,
        'username' => (string)($_SESSION['user_username'] ?? ''),
        'email'    => (string)($_SESSION['user_email'] ?? ''),
        'role'     => (string)($_SESSION['user_role'] ?? 'pelanggan'),
        'no_hp'    => (string)($_SESSION['user_no_hp'] ?? '')
    ];
}

// Pemeriksaan hak akses admin
function isAdmin(): bool {
    return isLoggedIn() && (($_SESSION['user_role'] ?? '') === 'admin');
}

// Proteksi halaman: wajib login
function requireLogin(string $redirectPath = '../index.php'): void {
    if (!isLoggedIn()) {
        header("Location: {$redirectPath}?pesan=belum_login");
        exit;
    }
}

// Proteksi halaman: wajib role admin
function requireAdmin(string $redirectPath = '../beranda_utama.php', string $loginPath = '../index.php'): void {
    if (!isLoggedIn()) {
        header("Location: {$loginPath}?pesan=belum_login");
        exit;
    }
    if (!isAdmin()) {
        header("Location: {$redirectPath}?pesan=akses_ditolak");
        exit;
    }
}

// Fungsi proses Login pengguna (Verifikasi Password Hash)
function attemptLogin(string $usernameOrEmail, string $password): bool {
    $usernameOrEmail = trim($usernameOrEmail);
    if ($usernameOrEmail === '' || $password === '') {
        return false;
    }

    $pdo = db();
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT id, nama, email, username, password_hash, role, no_hp FROM users WHERE username = :input1 OR email = :input2 LIMIT 1');
        $stmt->execute([
            'input1' => $usernameOrEmail,
            'input2' => $usernameOrEmail
        ]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Mencegah Session Fixation
            session_regenerate_id(true);

            $nama = (string)$user['nama'];
            if (stripos($nama, 'Luna') !== false) {
                $nama = 'Andi';
                try {
                    $pdo->prepare("UPDATE users SET nama = 'Andi' WHERE id = :id")->execute(['id' => $user['id']]);
                } catch (Exception $e) {}
            }

            $_SESSION['user_id']       = $user['id'];
            $_SESSION['user_nama']     = $nama;
            $_SESSION['user_username'] = $user['username'];
            $_SESSION['user_email']    = $user['email'];
            $_SESSION['user_role']     = $user['role'];
            $_SESSION['user_no_hp']    = $user['no_hp'];
            return true;
        }
    }

    // Fallback akun demo terenkripsi jika MySQL belum aktif/dibuat
    $demoUsers = [
        [
            'id' => 1,
            'nama' => 'Admin Utama Aissya',
            'username' => 'admin',
            'email' => 'admin@aissyalaundry.com',
            'role' => 'admin',
            'no_hp' => '081234567890',
            // admin123
            'hash' => '$2y$12$qgsspFsOe.32h6/qSwMfEem93FnE5wSjr2ma3.GqL/PJFDjPPIVpu'
        ],
        [
            'id' => 2,
            'nama' => 'Andi',
            'username' => 'luna',
            'email' => 'luna@gmail.com',
            'role' => 'pelanggan',
            'no_hp' => '082198765432',
            // luna123
            'hash' => '$2y$12$T.mcUNNGrFOlEpT.FsgnXO9.Z6zKWweO0/RVaig.Ro5AAitMihwcK'
        ],
        [
            'id' => 3,
            'nama' => 'Andi',
            'username' => 'andi',
            'email' => 'AndiMuhammadArsa@gmail.com',
            'role' => 'pelanggan',
            'no_hp' => '082287115221',
            // umkm123
            'hash' => '$2y$12$1/.UJeLtU3wFcWNBtBPQMebWe9qSEbsnLdixc7oNA6vOrQ6BUFo9W'
        ]
    ];

    foreach ($demoUsers as $du) {
        if (($du['username'] === $usernameOrEmail || $du['email'] === $usernameOrEmail) && password_verify($password, $du['hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']       = $du['id'];
            $_SESSION['user_nama']     = $du['nama'];
            $_SESSION['user_username'] = $du['username'];
            $_SESSION['user_email']    = $du['email'];
            $_SESSION['user_role']     = $du['role'];
            $_SESSION['user_no_hp']    = $du['no_hp'];
            return true;
        }
    }

    return false;
}

/**
 * Fungsi proses Login khusus Administrator.
 * Memvalidasi kredensial dan menolak otentikasi jika role pengguna di database bukan 'admin'.
 * 
 * @return array{status: bool, message: string}
 */
function attemptAdminLogin(string $usernameOrEmail, string $password): array {
    $usernameOrEmail = trim($usernameOrEmail);
    if ($usernameOrEmail === '' || $password === '') {
        return [
            'status'  => false,
            'message' => 'Username dan kata sandi wajib diisi.'
        ];
    }

    $pdo = db();
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare('SELECT id, nama, email, username, password_hash, role, no_hp FROM users WHERE username = :input1 OR email = :input2 LIMIT 1');
            $stmt->execute([
                'input1' => $usernameOrEmail,
                'input2' => $usernameOrEmail
            ]);
            $user = $stmt->fetch();

            if ($user) {
                if (!password_verify($password, $user['password_hash'])) {
                    return [
                        'status'  => false,
                        'message' => 'Kombinasi username dan kata sandi admin tidak sesuai.'
                    ];
                }

                // Penolakan tegas jika role di basis data bukan 'admin'
                if (($user['role'] ?? '') !== 'admin') {
                    return [
                        'status'  => false,
                        'message' => 'Akses ditolak: Akun Anda terdaftar sebagai pelanggan dan tidak memiliki kewenangan administrator.'
                    ];
                }

                session_regenerate_id(true);
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['user_nama']     = $user['nama'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['user_no_hp']    = $user['no_hp'];

                return [
                    'status'  => true,
                    'message' => 'Otentikasi administrator berhasil.'
                ];
            }
        } catch (Exception $e) {
            // Lanjutkan ke fallback demo jika terjadi kendala akses database
        }
    }

    // Fallback akun terenkripsi jika MySQL belum aktif
    $demoUsers = [
        [
            'id'       => 1,
            'nama'     => 'Admin Utama Aissya',
            'username' => 'admin',
            'email'    => 'admin@aissyalaundry.com',
            'role'     => 'admin',
            'no_hp'    => '081234567890',
            // admin123
            'hash'     => '$2y$12$qgsspFsOe.32h6/qSwMfEem93FnE5wSjr2ma3.GqL/PJFDjPPIVpu'
        ],
        [
            'id'       => 2,
            'nama'     => 'Andi',
            'username' => 'luna',
            'email'    => 'luna@gmail.com',
            'role'     => 'pelanggan',
            'no_hp'    => '082198765432',
            // luna123
            'hash'     => '$2y$12$T.mcUNNGrFOlEpT.FsgnXO9.Z6zKWweO0/RVaig.Ro5AAitMihwcK'
        ]
    ];

    foreach ($demoUsers as $du) {
        if ($du['username'] === $usernameOrEmail || $du['email'] === $usernameOrEmail) {
            if (!password_verify($password, $du['hash'])) {
                return [
                    'status'  => false,
                    'message' => 'Kombinasi username dan kata sandi admin tidak sesuai.'
                ];
            }

            // Tolak jika role bukan admin
            if ($du['role'] !== 'admin') {
                return [
                    'status'  => false,
                    'message' => 'Akses ditolak: Akun Anda terdaftar sebagai pelanggan dan tidak memiliki kewenangan administrator.'
                ];
            }

            session_regenerate_id(true);
            $_SESSION['user_id']       = $du['id'];
            $_SESSION['user_nama']     = $du['nama'];
            $_SESSION['user_username'] = $du['username'];
            $_SESSION['user_email']    = $du['email'];
            $_SESSION['user_role']     = $du['role'];
            $_SESSION['user_no_hp']    = $du['no_hp'];

            return [
                'status'  => true,
                'message' => 'Otentikasi administrator berhasil.'
            ];
        }
    }

    return [
        'status'  => false,
        'message' => 'Akun administrator tidak ditemukan di sistem.'
    ];
}

// Logout pengguna
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// Kunci rahasia untuk menandatangani token ingat saya
const REMEMBER_SECRET = 'aissya_laundry_remember_key_2026';

// Pasang cookie Ingat Saya selama 30 hari
function setRememberMe(string $username, int $userId): void {
    $expiry = time() + (30 * 24 * 3600);
    $token = hash_hmac('sha256', "{$userId}:{$username}", REMEMBER_SECRET);
    
    setcookie('aissya_remember_user', $username, $expiry, '/', '', false, true);
    setcookie('aissya_remember_token', $token, $expiry, '/', '', false, true);
}

// Hapus cookie Ingat Saya
function clearRememberMe(): void {
    setcookie('aissya_remember_user', '', time() - 3600, '/');
    setcookie('aissya_remember_token', '', time() - 3600, '/');
    unset($_COOKIE['aissya_remember_user'], $_COOKIE['aissya_remember_token']);
}

// Periksa cookie dan lakukan login otomatis jika token valid
function checkRememberMe(): bool {
    if (empty($_COOKIE['aissya_remember_user']) || empty($_COOKIE['aissya_remember_token'])) {
        return false;
    }

    $username = trim((string)$_COOKIE['aissya_remember_user']);
    $token = (string)$_COOKIE['aissya_remember_token'];

    $pdo = db();
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT id, nama, email, username, role, no_hp FROM users WHERE username = :u OR email = :e LIMIT 1');
        $stmt->execute(['u' => $username, 'e' => $username]);
        $user = $stmt->fetch();

        if ($user) {
            $expectedToken = hash_hmac('sha256', "{$user['id']}:{$user['username']}", REMEMBER_SECRET);
            if (hash_equals($expectedToken, $token)) {
                session_regenerate_id(true);
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['user_nama']     = $user['nama'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['user_no_hp']    = $user['no_hp'];
                return true;
            }
        }
    }

    $demoUsers = [
        ['id' => 1, 'nama' => 'Admin Utama Aissya', 'username' => 'admin', 'email' => 'admin@aissyalaundry.com', 'role' => 'admin', 'no_hp' => '081234567890'],
        ['id' => 2, 'nama' => 'Andi', 'username' => 'luna', 'email' => 'luna@gmail.com', 'role' => 'pelanggan', 'no_hp' => '082198765432'],
        ['id' => 3, 'nama' => 'Andi', 'username' => 'andi', 'email' => 'AndiMuhammadArsa@gmail.com', 'role' => 'pelanggan', 'no_hp' => '082287115221']
    ];

    foreach ($demoUsers as $du) {
        if ($du['username'] === $username || $du['email'] === $username) {
            $expectedToken = hash_hmac('sha256', "{$du['id']}:{$du['username']}", REMEMBER_SECRET);
            if (hash_equals($expectedToken, $token)) {
                session_regenerate_id(true);
                $_SESSION['user_id']       = $du['id'];
                $_SESSION['user_nama']     = $du['nama'];
                $_SESSION['user_username'] = $du['username'];
                $_SESSION['user_email']    = $du['email'];
                $_SESSION['user_role']     = $du['role'];
                $_SESSION['user_no_hp']    = $du['no_hp'];
                return true;
            }
        }
    }

    return false;
}

