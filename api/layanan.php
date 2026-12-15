<?php
declare(strict_types=1);

/**
 * Endpoint REST API Master Data Layanan Laundry (Modul 11 & Modul 12)
 * Operasi CRUD Lengkap Terintegrasi UI-API-DB:
 * - GET: Read Collection (Filter Kategori, Search, Pagination) & Read by ID (404 jika tidak ada)
 * - POST: Tambah Layanan Baru dengan Validasi Input (422) & Prepared Statement (Role: Admin)
 * - PUT/PATCH: Update Layanan berdasarkan ID tervalidasi dengan Existence Check (404) (Role: Admin)
 * - DELETE: Hapus Layanan berdasarkan ID dengan Existence Check (404) (Role: Admin)
 */

require_once __DIR__ . '/middleware.php';
require_once dirname(__DIR__) . '/config/database.php';

$method = assertMethod(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
$pdo = db();

// Fallback data lokal jika database MySQL belum aktif
$fallbackLayanan = [
    [
        'id' => 1,
        'nama_layanan' => 'Cuci Komplit (Cuci + Setrika Uap)',
        'kategori' => 'Kiloan',
        'harga' => 8000,
        'satuan' => 'kg',
        'estimasi_hari' => 2,
        'deskripsi' => 'Pakaian dicuci bersih, diberi pewangi tahan lama, disetrika uap rapi, dan dikemas plastik kedap udara.'
    ],
    [
        'id' => 2,
        'nama_layanan' => 'Cuci Kering Lipat',
        'kategori' => 'Kiloan',
        'harga' => 6000,
        'satuan' => 'kg',
        'estimasi_hari' => 2,
        'deskripsi' => 'Pakaian dicuci bersih higienis, dikeringkan mesin hingga 100%, dan dilipat rapi.'
    ],
    [
        'id' => 3,
        'nama_layanan' => 'Setrika Uap Kiloan',
        'kategori' => 'Kiloan',
        'harga' => 5000,
        'satuan' => 'kg',
        'estimasi_hari' => 1,
        'deskripsi' => 'Layanan khusus setrika uap halus untuk pakaian yang sudah dicuci sendiri di rumah.'
    ],
    [
        'id' => 4,
        'nama_layanan' => 'Cuci Bed Cover & Selimut',
        'kategori' => 'Satuan',
        'harga' => 25000,
        'satuan' => 'pcs',
        'estimasi_hari' => 3,
        'deskripsi' => 'Pembersihan mendalam untuk bed cover besar dan selimut tebal bebas tungau dan debu.'
    ],
    [
        'id' => 5,
        'nama_layanan' => 'Cuci Sepatu Premium',
        'kategori' => 'Satuan',
        'harga' => 35000,
        'satuan' => 'pasang',
        'estimasi_hari' => 2,
        'deskripsi' => 'Deep cleaning khusus material sneakers, kanvas, suede dengan sabun premium anti-rusak.'
    ],
    [
        'id' => 6,
        'nama_layanan' => 'Express Kilat 6 Jam Selesai',
        'kategori' => 'Express',
        'harga' => 15000,
        'satuan' => 'kg',
        'estimasi_hari' => 1,
        'deskripsi' => 'Layanan prioritas selesai hari ini, siap antar kembali ke lokasi pelanggan dalam hitungan jam.'
    ]
];

// -----------------------------------------------------------------------------
// 1. GET: Read by ID (Modul 11 D.1, E.2) atau Read Collection (Modul 11 E.1)
// -----------------------------------------------------------------------------
if ($method === 'GET') {
    // Skenario 1.A: GET by ID
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            jsonError('Parameter ID layanan tidak valid.', 400);
        }

        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->prepare('SELECT id, nama_layanan, kategori, harga, satuan, estimasi_hari, deskripsi FROM layanan WHERE id = :id LIMIT 1');
                $stmt->execute(['id' => $id]);
                $item = $stmt->fetch();

                if (!$item) {
                    jsonError("Layanan dengan ID #{$id} tidak ditemukan.", 404);
                }

                jsonResponse($item, 200, "Data layanan #{$id} berhasil diambil");
            } catch (Throwable $e) {
                jsonDbError($e);
            }
        }

        // Fallback pencarian di array lokal
        foreach ($fallbackLayanan as $row) {
            if ($row['id'] === $id) {
                jsonResponse($row, 200, "Data layanan #{$id} berhasil diambil (data fallback)");
            }
        }
        jsonError("Layanan dengan ID #{$id} tidak ditemukan.", 404);
    }

    // Skenario 1.B: GET Collection dengan Filter Kategori, Pencarian & Pagination
    $kategori = isset($_GET['kategori']) ? trim((string)$_GET['kategori']) : null;
    $search   = isset($_GET['search']) ? trim((string)$_GET['search']) : null;
    $page     = max(1, filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1);
    $limit    = max(1, min(50, filter_var($_GET['limit'] ?? 10, FILTER_VALIDATE_INT) ?: 10));
    $offset   = ($page - 1) * $limit;

    if ($pdo instanceof PDO) {
        try {
            $where = ['1=1'];
            $params = [];

            if ($kategori !== null && $kategori !== '' && $kategori !== 'Semua') {
                $where[] = 'kategori = :kategori';
                $params['kategori'] = $kategori;
            }

            if ($search !== null && $search !== '') {
                $where[] = '(nama_layanan LIKE :search OR deskripsi LIKE :search)';
                $params['search'] = "%{$search}%";
            }

            $whereSql = implode(' AND ', $where);

            // Hitung total data
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM layanan WHERE {$whereSql}");
            $countStmt->execute($params);
            $totalRows = (int)$countStmt->fetchColumn();

            // Ambil data halaman aktif
            $sql = "SELECT id, nama_layanan, kategori, harga, satuan, estimasi_hari, deskripsi 
                    FROM layanan 
                    WHERE {$whereSql} 
                    ORDER BY id ASC 
                    LIMIT :limit OFFSET :offset";

            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetchAll();

            $totalPages = $totalRows > 0 ? (int)ceil($totalRows / $limit) : 1;

            jsonResponse($data, 200, 'Berhasil memuat daftar layanan', [
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $totalRows,
                    'total_pages' => $totalPages
                ]
            ]);
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    // Filter fallback lokal
    $filtered = $fallbackLayanan;
    if ($kategori !== null && $kategori !== '' && $kategori !== 'Semua') {
        $filtered = array_values(array_filter($filtered, fn($item) => $item['kategori'] === $kategori));
    }
    if ($search !== null && $search !== '') {
        $kw = mb_strtolower($search);
        $filtered = array_values(array_filter($filtered, fn($item) => 
            str_contains(mb_strtolower($item['nama_layanan']), $kw) || 
            str_contains(mb_strtolower($item['deskripsi']), $kw)
        ));
    }

    $totalRows = count($filtered);
    $totalPages = $totalRows > 0 ? (int)ceil($totalRows / $limit) : 1;
    $paged = array_slice($filtered, $offset, $limit);

    jsonResponse($paged, 200, 'Berhasil memuat daftar layanan (data fallback)', [
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $totalRows,
            'total_pages' => $totalPages
        ]
    ]);
}

// -----------------------------------------------------------------------------
// 2. POST: Tambah Layanan Baru dengan Validasi Input (Modul 11 D.2, Modul 12 RBAC)
// -----------------------------------------------------------------------------
if ($method === 'POST') {
    // Proteksi Role Admin (Modul 12 D.5)
    requireRoleApi(['admin']);

    $payload = getJsonPayload();

    $nama = trim((string)($payload['nama_layanan'] ?? ''));
    $kategori = trim((string)($payload['kategori'] ?? ''));
    $harga = filter_var($payload['harga'] ?? null, FILTER_VALIDATE_INT);
    $satuan = trim((string)($payload['satuan'] ?? 'kg'));
    $estimasi = filter_var($payload['estimasi_hari'] ?? 2, FILTER_VALIDATE_INT);
    $deskripsi = trim((string)($payload['deskripsi'] ?? ''));

    $errors = [];
    if ($nama === '') {
        $errors['nama_layanan'] = 'Nama layanan wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors['nama_layanan'] = 'Nama layanan maksimal 100 karakter.';
    }

    $validKategori = ['Kiloan', 'Satuan', 'Express'];
    if (!in_array($kategori, $validKategori, true)) {
        $errors['kategori'] = 'Kategori harus salah satu dari: ' . implode(', ', $validKategori);
    }

    if ($harga === false || $harga <= 0) {
        $errors['harga'] = 'Harga harus berupa bilangan bulat lebih dari 0.';
    }

    if ($estimasi === false || $estimasi <= 0) {
        $errors['estimasi_hari'] = 'Estimasi hari harus berupa bilangan bulat lebih dari 0.';
    }

    if (!empty($errors)) {
        jsonError('Validasi aturan bisnis gagal', 422, $errors);
    }

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare('INSERT INTO layanan (nama_layanan, kategori, harga, satuan, estimasi_hari, deskripsi) VALUES (:nama, :kategori, :harga, :satuan, :estimasi, :deskripsi)');
            $stmt->execute([
                'nama'      => $nama,
                'kategori'  => $kategori,
                'harga'     => $harga,
                'satuan'    => $satuan,
                'estimasi'  => $estimasi,
                'deskripsi' => $deskripsi
            ]);

            $newId = (int)$pdo->lastInsertId();
            jsonResponse([
                'id'           => $newId,
                'nama_layanan' => $nama,
                'kategori'     => $kategori,
                'harga'        => $harga,
                'satuan'       => $satuan,
                'estimasi_hari'=> $estimasi,
                'deskripsi'    => $deskripsi
            ], 201, 'Layanan baru berhasil ditambahkan');
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    // Jika DB offline
    jsonResponse([
        'id'           => count($fallbackLayanan) + 1,
        'nama_layanan' => $nama,
        'kategori'     => $kategori,
        'harga'        => $harga,
        'satuan'       => $satuan,
        'estimasi_hari'=> $estimasi,
        'deskripsi'    => $deskripsi
    ], 201, 'Layanan baru berhasil diterima (mode simulasi)');
}

// -----------------------------------------------------------------------------
// 3. PUT / PATCH: Update Layanan (Modul 11 D.3, Modul 12 RBAC)
// -----------------------------------------------------------------------------
if ($method === 'PUT' || $method === 'PATCH') {
    // Proteksi Role Admin (Modul 12 D.5)
    requireRoleApi(['admin']);

    $payload = getJsonPayload();
    $id = filter_var($payload['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);

    if ($id === false || $id === null || $id <= 0) {
        jsonError('ID layanan wajib diberikan dan harus bilangan bulat positif.', 400);
    }

    if ($pdo instanceof PDO) {
        try {
            // Periksa keberadaan data (Existence Check 404)
            $checkStmt = $pdo->prepare('SELECT id FROM layanan WHERE id = :id LIMIT 1');
            $checkStmt->execute(['id' => $id]);
            if (!$checkStmt->fetch()) {
                jsonError("Layanan dengan ID #{$id} tidak ditemukan untuk diperbarui.", 404);
            }

            // Validasi data masukan opsional/parsial
            $updates = [];
            $params = ['id' => $id];

            if (isset($payload['nama_layanan'])) {
                $nama = trim((string)$payload['nama_layanan']);
                if ($nama === '' || mb_strlen($nama) > 100) {
                    jsonError('Nama layanan tidak boleh kosong dan maksimal 100 karakter.', 422);
                }
                $updates[] = 'nama_layanan = :nama';
                $params['nama'] = $nama;
            }

            if (isset($payload['kategori'])) {
                $kategori = trim((string)$payload['kategori']);
                if (!in_array($kategori, ['Kiloan', 'Satuan', 'Express'], true)) {
                    jsonError('Kategori harus salah satu dari Kiloan, Satuan, atau Express.', 422);
                }
                $updates[] = 'kategori = :kategori';
                $params['kategori'] = $kategori;
            }

            if (isset($payload['harga'])) {
                $harga = filter_var($payload['harga'], FILTER_VALIDATE_INT);
                if ($harga === false || $harga <= 0) {
                    jsonError('Harga harus bilangan bulat positif.', 422);
                }
                $updates[] = 'harga = :harga';
                $params['harga'] = $harga;
            }

            if (isset($payload['satuan'])) {
                $updates[] = 'satuan = :satuan';
                $params['satuan'] = trim((string)$payload['satuan']);
            }

            if (isset($payload['estimasi_hari'])) {
                $estimasi = filter_var($payload['estimasi_hari'], FILTER_VALIDATE_INT);
                if ($estimasi === false || $estimasi <= 0) {
                    jsonError('Estimasi hari harus bilangan bulat positif.', 422);
                }
                $updates[] = 'estimasi_hari = :estimasi';
                $params['estimasi'] = $estimasi;
            }

            if (isset($payload['deskripsi'])) {
                $updates[] = 'deskripsi = :deskripsi';
                $params['deskripsi'] = trim((string)$payload['deskripsi']);
            }

            if (empty($updates)) {
                jsonError('Tidak ada field yang dikirimkan untuk diperbarui.', 400);
            }

            $updateSql = 'UPDATE layanan SET ' . implode(', ', $updates) . ' WHERE id = :id';
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute($params);

            // Ambil data terbaru
            $getStmt = $pdo->prepare('SELECT id, nama_layanan, kategori, harga, satuan, estimasi_hari, deskripsi FROM layanan WHERE id = :id');
            $getStmt->execute(['id' => $id]);
            $updated = $getStmt->fetch();

            jsonResponse($updated, 200, "Layanan #{$id} berhasil diperbarui.");
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    // Fallback mode jika DB offline
    jsonResponse([
        'id' => $id,
        'message' => 'Layanan berhasil diperbarui (mode simulasi)'
    ], 200, "Layanan #{$id} berhasil diperbarui (simulasi).");
}

// -----------------------------------------------------------------------------
// 4. DELETE: Hapus Layanan (Modul 11 D.4, Modul 12 RBAC)
// -----------------------------------------------------------------------------
if ($method === 'DELETE') {
    // Proteksi Role Admin (Modul 12 D.5)
    requireRoleApi(['admin']);

    $payload = getJsonPayload();
    $id = filter_var($_GET['id'] ?? ($payload['id'] ?? null), FILTER_VALIDATE_INT);

    if ($id === false || $id === null || $id <= 0) {
        jsonError('ID layanan wajib diberikan dan harus bilangan bulat positif.', 400);
    }

    if ($pdo instanceof PDO) {
        try {
            // Periksa keberadaan data (Existence Check 404 - Modul 11 D.4)
            $checkStmt = $pdo->prepare('SELECT id FROM layanan WHERE id = :id LIMIT 1');
            $checkStmt->execute(['id' => $id]);
            if (!$checkStmt->fetch()) {
                jsonError("Layanan dengan ID #{$id} tidak ditemukan untuk dihapus.", 404);
            }

            // Eksekusi penghapusan aman
            $delStmt = $pdo->prepare('DELETE FROM layanan WHERE id = :id');
            $delStmt->execute(['id' => $id]);

            jsonResponse(['id' => $id], 200, "Layanan #{$id} berhasil dihapus.");
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    // Fallback mode
    jsonResponse(['id' => $id], 200, "Layanan #{$id} berhasil dihapus (mode simulasi).");
}
