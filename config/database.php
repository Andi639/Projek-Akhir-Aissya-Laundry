<?php
declare(strict_types=1);

/**
 * Konfigurasi Koneksi Basis Data PDO
 * Sesuai Modul 10 Pemrograman Web OBE:
 * - Menggunakan PDO dengan Prepared Statement
 * - Konfigurasi dibaca dari .env (tidak hard-coded)
 * - Error mode exception aktif
 * - Emulated prepares dimatikan untuk keamanan terhadap SQL Injection
 */

// Fungsi pembantu pembacaan file .env sederhana (Fallback tanpa Composer)
if (!function_exists('loadEnvFile')) {
    function loadEnvFile(string $filePath): void {
        if (!file_exists($filePath)) {
            return;
        }
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                // Hapus tanda petik jika ada
                $value = trim($value, "\"'");
                if (!array_key_exists($key, $_ENV)) {
                    $_ENV[$key] = $value;
                    putenv("{$key}={$value}");
                }
            }
        }
    }
}

// Muat .env dari root folder proyek
loadEnvFile(dirname(__DIR__) . '/.env');

// Dukungan Composer phpdotenv jika vendor/autoload.php tersedia
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    if (class_exists('Dotenv\Dotenv')) {
        $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
        $dotenv->safeLoad();
    }
}

function envRequired(string $key, string $default = ''): string {
    $val = $_ENV[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return (string)$val;
}

// Konfigurasi error reporting aman untuk environment production (Modul 14 D.7 & E.3)
$appEnv = strtolower(envRequired('APP_ENV', 'local'));
$appDebug = strtolower(envRequired('APP_DEBUG', 'true'));
if ($appEnv === 'production' || $appDebug === 'false' || $appDebug === '0') {
    @ini_set('display_errors', '0');
    @ini_set('display_startup_errors', '0');
    @ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

function db(): ?PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = envRequired('DB_HOST', '127.0.0.1');
    $port = envRequired('DB_PORT', '3306');
    $name = envRequired('DB_NAME', 'aissya_laundry');
    $user = envRequired('DB_USER', 'root');
    $pass = envRequired('DB_PASS', '');

    try {
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false
        ]);

        return $pdo;
    } catch (PDOException $e) {
        // Jika database belum dibuat, coba inisialisasi otomatis
        try {
            $dsnNoDb = "mysql:host={$host};port={$port};charset=utf8mb4";
            $tempPdo = new PDO($dsnNoDb, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
            
            // Reconnect ke database yang baru dibuat
            $pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);

            // Eksekusi skema database otomatis jika ada
            $sqlFile = dirname(__DIR__) . '/database/database.sql';
            if (file_exists($sqlFile)) {
                $sqlContent = file_get_contents($sqlFile);
                if ($sqlContent !== false) {
                    $pdo->exec($sqlContent);
                }
            }

            return $pdo;
        } catch (Exception $inner) {
            // Log internal error dan jangan bocorkan credential ke publik (Modul 9 & Panduan OBE)
            error_log("Database connection failure: " . $inner->getMessage());
            return null;
        }
    }
}

