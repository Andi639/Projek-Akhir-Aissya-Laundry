<?php
declare(strict_types=1);

/**
 * Endpoint REST API Transaksi & Pemesanan Laundry (Modul 11 & Modul 12)
 * Operasi CRUD Lengkap Terintegrasi UI-API-DB:
 * - GET: Read Collection (Filter, Search, Pagination) & Read by ID (404 jika tidak ada)
 * - POST: Create Pesanan baru dengan Prepared Statement dan Validasi
 * - PUT/PATCH: Update status / catatan pesanan berdasarkan ID tervalidasi
 * - DELETE: Delete pesanan dengan pemeriksaan existence dan proteksi role Admin
 */

require_once __DIR__ . '/middleware.php';
require_once dirname(__DIR__) . '/config/database.php';

$method = assertMethod(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
$pdo = db();

// -----------------------------------------------------------------------------
// 1. GET: Read by ID (Modul 11 D.1, E.2) atau Read Collection (Modul 11 E.1)
// -----------------------------------------------------------------------------
if ($method === 'GET') {
    // Skenario 1.A: GET by ID
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            jsonError('Parameter ID pesanan tidak valid.', 400);
        }

        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->prepare('
                    SELECT p.id, p.kode_pesanan, p.berat_jumlah, p.total_biaya, p.metode_pembayaran, p.status_pembayaran, p.tanggal_pesan, p.tanggal_jemput, p.status, p.catatan, 
                           u.nama as nama_pelanggan, u.no_hp, u.alamat,
                           l.nama_layanan, l.kategori, l.harga, l.satuan
                    FROM pesanan p
                    JOIN users u ON p.user_id = u.id
                    JOIN layanan l ON p.layanan_id = l.id
                    WHERE p.id = :id
                    LIMIT 1
                ');
                $stmt->execute(['id' => $id]);
                $order = $stmt->fetch();

                if (!$order) {
                    // Respons 404 jika ID tidak ditemukan (Modul 11 E.2)
                    jsonError("Pesanan dengan ID #{$id} tidak ditemukan.", 404);
                }

                jsonResponse($order, 200, "Data pesanan #{$id} berhasil diambil");
            } catch (Throwable $e) {
                jsonDbError($e);
            }
        }

        // Fallback demo by ID
        if ($id === 1) {
            jsonResponse([
                'id' => 1,
                'kode_pesanan' => 'AL-2026-001',
                'nama_pelanggan' => 'Andi',
                'no_hp' => '082198765432',
                'nama_layanan' => 'Cuci Komplit (Cuci + Setrika Uap)',
                'kategori' => 'Kiloan',
                'berat_jumlah' => 4.0,
                'total_biaya' => 32000,
                'status' => 'Diproses'
            ], 200, 'Data pesanan berhasil diambil (mode simulasi)');
        }
        jsonError("Pesanan dengan ID #{$id} tidak ditemukan.", 404);
    }

    // Skenario 1.B: GET Collection dengan Filter & Pagination (Modul 11 E.1)
    $status = isset($_GET['status']) ? trim((string)$_GET['status']) : null;
    $userId = isset($_GET['user_id']) ? filter_var($_GET['user_id'], FILTER_VALIDATE_INT) : null;
    $search = isset($_GET['search']) ? trim((string)$_GET['search']) : null;
    $page   = max(1, filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1);
    $limit  = max(1, min(50, filter_var($_GET['limit'] ?? 10, FILTER_VALIDATE_INT) ?: 10));
    $offset = ($page - 1) * $limit;

    if ($pdo instanceof PDO) {
        try {
            $where = ['1=1'];
            $params = [];

            if ($status !== null && $status !== '' && $status !== 'Semua') {
                $where[] = 'p.status = :status';
                $params['status'] = $status;
            }
            if ($userId !== false && $userId !== null) {
                $where[] = 'p.user_id = :user_id';
                $params['user_id'] = $userId;
            }
            if ($search !== null && $search !== '') {
                $where[] = '(p.kode_pesanan LIKE :search OR u.nama LIKE :search OR l.nama_layanan LIKE :search)';
                $params['search'] = "%{$search}%";
            }

            $whereSql = implode(' AND ', $where);

            // Hitung total data untuk pagination (Modul 11 E.1)
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan p JOIN users u ON p.user_id = u.id JOIN layanan l ON p.layanan_id = l.id WHERE {$whereSql}");
            $countStmt->execute($params);
            $totalRows = (int)$countStmt->fetchColumn();

            // Ambil data halaman aktif
            $sql = "SELECT p.id, p.kode_pesanan, p.berat_jumlah, p.total_biaya, p.metode_pembayaran, p.status_pembayaran, p.tanggal_pesan, p.tanggal_jemput, p.status, p.catatan, 
                           u.nama as nama_pelanggan, u.no_hp, u.alamat,
                           l.nama_layanan, l.kategori, l.harga, l.satuan
                    FROM pesanan p
                    JOIN users u ON p.user_id = u.id
                    JOIN layanan l ON p.layanan_id = l.id
                    WHERE {$whereSql}
                    ORDER BY p.id DESC
                    LIMIT :limit OFFSET :offset";

            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $orders = $stmt->fetchAll();

            $totalPages = (int)ceil($totalRows / $limit);

            http_response_code(200);
            echo json_encode([
                'status'     => 200,
                'message'    => 'Berhasil memuat daftar pesanan',
                'pagination' => [
                    'total'       => $totalRows,
                    'page'        => $page,
                    'limit'       => $limit,
                    'total_pages' => $totalPages
                ],
                'data'       => $orders
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    // Fallback data simulasi
    $demoOrders = [
        [
            'id' => 1,
            'kode_pesanan' => 'AL-2026-001',
            'nama_pelanggan' => 'Andi',
            'no_hp' => '082198765432',
            'nama_layanan' => 'Cuci Komplit (Cuci + Setrika Uap)',
            'kategori' => 'Kiloan',
            'berat_jumlah' => 4.0,
            'total_biaya' => 32000,
            'tanggal_jemput' => date('Y-m-d'),
            'status' => 'Diproses',
            'catatan' => 'Jangan pakai pewangi menyengat.'
        ]
    ];
    jsonResponse($demoOrders, 200, 'Berhasil memuat data pesanan (mode fallback)');
}

// -----------------------------------------------------------------------------
// 2. POST: Create Pesanan Baru (Modul 11 D.2)
// -----------------------------------------------------------------------------
if ($method === 'POST') {
    $payload = getJsonPayload();

    $nama = trim((string)($payload['nama_pemesan'] ?? ''));
    $noHp = trim((string)($payload['no_hp'] ?? ''));
    $alamat = trim((string)($payload['alamat'] ?? ''));
    $layananId = filter_var($payload['layanan_id'] ?? null, FILTER_VALIDATE_INT);
    $beratJumlah = filter_var($payload['berat_jumlah'] ?? null, FILTER_VALIDATE_FLOAT);
    $tanggalJemput = trim((string)($payload['tanggal_jemput'] ?? ''));
    $metodePembayaran = trim((string)($payload['metode_pembayaran'] ?? 'Cash'));
    if (!in_array($metodePembayaran, ['Cash', 'QRIS'], true)) {
        $metodePembayaran = 'Cash';
    }
    $catatan = trim((string)($payload['catatan'] ?? ''));

    $errors = [];

    if ($nama === '' || mb_strlen($nama) < 3) {
        $errors['nama_pemesan'] = 'Nama pemesan minimal 3 karakter.';
    }

    if ($noHp === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $noHp)) {
        $errors['no_hp'] = 'Nomor WhatsApp tidak valid (minimal 8 digit angka).';
    }

    if ($alamat === '') {
        $errors['alamat'] = 'Alamat penjemputan wajib diisi.';
    }

    if ($layananId === false || $layananId === null || $layananId <= 0) {
        $errors['layanan_id'] = 'Pilih salah satu layanan yang valid.';
    }

    if ($beratJumlah === false || $beratJumlah === null || $beratJumlah <= 0) {
        $errors['berat_jumlah'] = 'Berat/jumlah cucian minimal 1.';
    }

    if ($tanggalJemput === '') {
        $errors['tanggal_jemput'] = 'Tanggal penjemputan wajib diisi.';
    } else {
        $today = date('Y-m-d');
        if ($tanggalJemput < $today) {
            $errors['tanggal_jemput'] = 'Tanggal penjemputan tidak boleh tanggal lampau.';
        }
    }

    if (!empty($errors)) {
        jsonError('Validasi input pesanan gagal', 422, $errors);
    }

    $kodePesanan = 'AL-' . date('Ymd') . '-' . str_pad((string)rand(100, 999), 3, '0', STR_PAD_LEFT);
    $totalBiaya = 0;

    if ($pdo instanceof PDO) {
        try {
            $stmtLayanan = $pdo->prepare('SELECT id, nama_layanan, harga, satuan FROM layanan WHERE id = :id LIMIT 1');
            $stmtLayanan->execute(['id' => $layananId]);
            $layananData = $stmtLayanan->fetch();

            if (!$layananData) {
                jsonError('Layanan yang dipilih tidak ditemukan di sistem', 422);
            }

            $totalBiaya = (int)round($beratJumlah * (int)$layananData['harga']);

            $userId = 2; // Default user Andi
            if (isset($_SESSION['user_id'])) {
                $userId = (int)$_SESSION['user_id'];
            } else {
                $stmtUser = $pdo->prepare('SELECT id FROM users WHERE no_hp = :hp LIMIT 1');
                $stmtUser->execute(['hp' => $noHp]);
                $foundUser = $stmtUser->fetch();
                if ($foundUser) {
                    $userId = (int)$foundUser['id'];
                } else {
                    $username = 'cust_' . substr(preg_replace('/\D/', '', $noHp), -6);
                    $email = $username . '@laundry.local';
                    $hash = password_hash('cust123', PASSWORD_BCRYPT);
                    $stmtNew = $pdo->prepare('INSERT INTO users (nama, email, username, password_hash, role, no_hp, alamat) VALUES (:n, :e, :u, :h, "pelanggan", :hp, :a)');
                    $stmtNew->execute([
                        'n' => $nama,
                        'e' => $email,
                        'u' => $username,
                        'h' => $hash,
                        'hp' => $noHp,
                        'a' => $alamat
                    ]);
                    $userId = (int)$pdo->lastInsertId();
                }
            }

            $stmtInsert = $pdo->prepare('INSERT INTO pesanan (kode_pesanan, user_id, layanan_id, berat_jumlah, total_biaya, metode_pembayaran, status_pembayaran, tanggal_jemput, status, catatan) 
                                         VALUES (:kode, :uid, :lid, :berat, :total, :metode, "Belum Dibayar", :tgl, "Menunggu", :catatan)');
            $stmtInsert->execute([
                'kode'    => $kodePesanan,
                'uid'     => $userId,
                'lid'     => $layananId,
                'berat'   => $beratJumlah,
                'total'   => $totalBiaya,
                'metode'  => $metodePembayaran,
                'tgl'     => $tanggalJemput,
                'catatan' => $catatan
            ]);

            $orderId = (int)$pdo->lastInsertId();

            jsonResponse([
                'id'                => $orderId,
                'kode_pesanan'      => $kodePesanan,
                'nama_pemesan'      => $nama,
                'layanan'           => $layananData['nama_layanan'],
                'berat_jumlah'      => $beratJumlah,
                'satuan'            => $layananData['satuan'],
                'total_biaya'       => $totalBiaya,
                'metode_pembayaran' => $metodePembayaran,
                'status_pembayaran' => 'Belum Dibayar',
                'tanggal_jemput'    => $tanggalJemput,
                'status'            => 'Menunggu'
            ], 201, 'Pesanan berhasil dibuat');
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    jsonResponse([
        'kode_pesanan'  => $kodePesanan,
        'nama_pemesan'  => $nama,
        'total_biaya'   => (int)($beratJumlah * 8000),
        'status'        => 'Menunggu'
    ], 201, 'Pesanan diterima (mode simulasi)');
}

// -----------------------------------------------------------------------------
// 3. PUT / PATCH: Update Pesanan by ID (Modul 11 D.3)
// -----------------------------------------------------------------------------
if ($method === 'PUT' || $method === 'PATCH') {
    // Proteksi hak akses otorisasi role Admin (Modul 13 D.4: cegah Broken Access Control A01)
    requireRoleApi(['admin']);

    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id <= 0) {
        jsonError('Parameter ID pesanan yang akan diupdate wajib disertakan.', 400);
    }

    $payload = getJsonPayload();
    $validStatus = ['Menunggu', 'Diproses', 'Siap Diantar', 'Selesai', 'Batal'];
    $validStatusPembayaran = ['Belum Dibayar', 'Sudah Dibayar'];

    if ($pdo instanceof PDO) {
        try {
            // Pemeriksaan existence (Modul 11 D.3, E.2 -> 404 jika tidak ada)
            $stmtCheck = $pdo->prepare('SELECT id, status, catatan, metode_pembayaran, status_pembayaran FROM pesanan WHERE id = :id LIMIT 1');
            $stmtCheck->execute(['id' => $id]);
            $existing = $stmtCheck->fetch();

            if (!$existing) {
                jsonError("Pesanan dengan ID #{$id} tidak ditemukan untuk diupdate.", 404);
            }

            $statusBaru = isset($payload['status']) ? trim((string)$payload['status']) : $existing['status'];
            $catatanBaru = isset($payload['catatan']) ? trim((string)$payload['catatan']) : $existing['catatan'];
            $statusBayarBaru = isset($payload['status_pembayaran']) ? trim((string)$payload['status_pembayaran']) : ($existing['status_pembayaran'] ?? 'Belum Dibayar');
            $metodeBaru = isset($payload['metode_pembayaran']) ? trim((string)$payload['metode_pembayaran']) : ($existing['metode_pembayaran'] ?? 'Cash');

            if (!in_array($statusBaru, $validStatus, true)) {
                jsonError('Status pesanan tidak valid. Pilihan: ' . implode(', ', $validStatus), 422);
            }
            if (!in_array($statusBayarBaru, $validStatusPembayaran, true)) {
                jsonError('Status pembayaran tidak valid. Pilihan: Belum Dibayar, Sudah Dibayar', 422);
            }

            $stmtUpdate = $pdo->prepare('UPDATE pesanan SET status = :status, status_pembayaran = :status_bayar, metode_pembayaran = :metode, catatan = :catatan WHERE id = :id');
            $stmtUpdate->execute([
                'status'       => $statusBaru,
                'status_bayar' => $statusBayarBaru,
                'metode'       => $metodeBaru,
                'catatan'      => $catatanBaru,
                'id'           => $id
            ]);

            jsonResponse([
                'id'                => $id,
                'status'            => $statusBaru,
                'status_pembayaran' => $statusBayarBaru,
                'metode_pembayaran' => $metodeBaru,
                'catatan'           => $catatanBaru
            ], 200, "Pesanan #{$id} berhasil diperbarui");
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    jsonResponse(['id' => $id, 'status' => $payload['status'] ?? 'Diproses'], 200, "Pesanan #{$id} berhasil diperbarui (mode simulasi)");
}

// -----------------------------------------------------------------------------
// 4. DELETE: Hapus Pesanan by ID (Modul 11 D.4 & Modul 12 Protected Role)
// -----------------------------------------------------------------------------
if ($method === 'DELETE') {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id <= 0) {
        jsonError('Parameter ID pesanan yang akan dihapus wajib disertakan.', 400);
    }

    // Proteksi hak akses otorisasi role Admin (Modul 12 D.5, E.3 -> 401/403)
    requireRoleApi(['admin']);

    if ($pdo instanceof PDO) {
        try {
            // Pemeriksaan existence sebelum penghapusan (Modul 11 D.4, E.2 -> 404)
            $stmtCheck = $pdo->prepare('SELECT id, kode_pesanan FROM pesanan WHERE id = :id LIMIT 1');
            $stmtCheck->execute(['id' => $id]);
            $order = $stmtCheck->fetch();

            if (!$order) {
                jsonError("Pesanan dengan ID #{$id} tidak ditemukan di sistem.", 404);
            }

            $stmtDel = $pdo->prepare('DELETE FROM pesanan WHERE id = :id');
            $stmtDel->execute(['id' => $id]);

            jsonResponse([
                'id' => $id,
                'kode_pesanan' => $order['kode_pesanan']
            ], 200, "Pesanan #{$id} ({$order['kode_pesanan']}) berhasil dihapus dari sistem");
        } catch (Throwable $e) {
            jsonDbError($e);
        }
    }

    jsonResponse(['id' => $id], 200, "Pesanan #{$id} berhasil dihapus (mode simulasi)");
}
