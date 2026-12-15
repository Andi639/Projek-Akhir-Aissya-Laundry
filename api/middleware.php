<?php
declare(strict_types=1);

/**
 * Middleware Standar REST API
 * Sesuai Modul 09 Pemrograman Web OBE:
 * - Content-Type: application/json; charset=utf-8
 * - Response JSON konsisten
 * - Status code semantik (200, 201, 400, 422, 405, 500)
 * - Penanganan input JSON dari php://input
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Tangani Preflight OPTIONS request
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Fungsi pengirim respon JSON sukses
function jsonResponse(mixed $data, int $statusCode = 200, string $message = 'Sukses'): void {
    http_response_code($statusCode);
    echo json_encode([
        'status'  => $statusCode,
        'message' => $message,
        'data'    => $data
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Fungsi pengirim respon JSON error
function jsonError(string $message, int $statusCode = 400, mixed $errors = null): void {
    http_response_code($statusCode);
    $response = [
        'status'  => $statusCode,
        'error'   => $message
    ];
    if ($errors !== null) {
        $response['details'] = $errors;
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Membaca dan memvalidasi JSON payload dari php://input
function getJsonPayload(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            jsonError('Body JSON harus berupa object', 400);
        }
        return $decoded;
    } catch (JsonException $e) {
        jsonError('Format JSON tidak valid atau rusak: ' . $e->getMessage(), 400);
    }
}

// Validasi method HTTP yang diizinkan (Mengembalikan 405 bila tidak sesuai)
function assertMethod(array $allowedMethods): string {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $allowedMethods, true)) {
        header('Allow: ' . implode(', ', $allowedMethods));
        jsonError("Method {$method} tidak diizinkan. Gunakan: " . implode(', ', $allowedMethods), 405);
    }
    return $method;
}

// Inisialisasi sesi aman jika belum aktif (Modul 12 D.3: HttpOnly, SameSite=Lax, Secure saat HTTPS)
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @session_start();
} elseif (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Helper otorisasi API: Memeriksa apakah pengguna sudah login (Modul 12 D.4 & E.3 -> 401 Unauthorized)
function requireLoginApi(): int {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'status' => 401,
            'error'  => 'Silakan login terlebih dahulu untuk mengakses endpoint ini.'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    return (int)$_SESSION['user_id'];
}

// Helper otorisasi API berbasis role (Modul 12 D.4 & E.3 -> 403 Forbidden)
function requireRoleApi(array $allowedRoles): string {
    requireLoginApi();
    $role = (string)($_SESSION['user_role'] ?? 'pelanggan');
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        echo json_encode([
            'status' => 403,
            'error'  => 'Akses ditolak: role akun Anda (' . $role . ') tidak memiliki hak akses untuk operasi ini.'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    return $role;
}

// Penanganan error boundary aman tanpa membocorkan credential/stack trace (Modul 11 D.5 & E.3)
function jsonDbError(Throwable $e): void {
    error_log('Database Error: ' . $e->getMessage());
    jsonError('Terjadi kesalahan internal server basis data.', 500);
}


