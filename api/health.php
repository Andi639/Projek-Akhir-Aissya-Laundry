<?php
declare(strict_types=1);

/**
 * Health Check API Endpoint
 * Sesuai Modul 09 Langkah Praktikum 3 & Latihan 1:
 * Endpoint GET /api/health.php mengembalikan status API {status: "ok"}
 */

require_once __DIR__ . '/middleware.php';
require_once dirname(__DIR__) . '/config/database.php';

assertMethod(['GET']);

$dbConnected = false;
$pdo = db();
if ($pdo instanceof PDO) {
    try {
        $pdo->query('SELECT 1');
        $dbConnected = true;
    } catch (Exception $e) {
        $dbConnected = false;
    }
}

jsonResponse([
    'status'      => 'ok',
    'app'         => 'Aissya Laundry System',
    'environment' => envRequired('APP_ENV', 'local'),
    'php_version' => PHP_VERSION,
    'database'    => $dbConnected ? 'connected' : 'disconnected',
    'timestamp'   => date('Y-m-d H:i:s T')
], 200, 'Layanan API Aissya Laundry beroperasi normal');

