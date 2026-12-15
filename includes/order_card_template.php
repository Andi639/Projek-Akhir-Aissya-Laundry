<?php
declare(strict_types=1);

/**
 * Reusable Card Template untuk Menampilkan Status & Rincian Pesanan Laundry
 */

$status = $item['status'] ?? 'Menunggu';
$badgeClass = match($status) {
    'Menunggu'     => 'bg-warning text-dark',
    'Diproses'     => 'bg-info text-dark',
    'Siap Diantar' => 'bg-primary text-white',
    'Selesai'      => 'bg-success text-white',
    default        => 'bg-secondary text-white'
};
$statusLabel = match($status) {
    'Menunggu'     => 'Menunggu Penjemputan Kurir',
    'Diproses'     => 'Sedang Dicuci & Setrika Uap',
    'Siap Diantar' => 'Siap Diantar ke Rumah',
    'Selesai'      => 'Cucian Selesai Diterima',
    default        => $status
};
?>
<?php
$metode = $item['metode_pembayaran'] ?? 'Cash';
$statusBayar = $item['status_pembayaran'] ?? 'Belum Dibayar';
$isLunas = ($statusBayar === 'Sudah Dibayar');
$bayarBadge = $isLunas 
    ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' 
    : 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25';
$bayarIcon = $isLunas ? 'bi-check-circle-fill' : 'bi-hourglass-split';
?>
<div class="card card-custom shadow-sm border p-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 border-bottom pb-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fw-bold fs-5 text-primary">#<?= e($item['kode_pesanan']) ?></span>
                <span class="badge <?= $badgeClass ?> px-3 py-1 rounded-pill small"><?= $statusLabel ?></span>
            </div>
            <div class="small text-muted">
                <i class="bi bi-calendar3 me-1"></i> Tgl Jemput: <?= date('d M Y', strtotime($item['tanggal_jemput'])) ?>
                <span class="mx-2">&bull;</span>
                <i class="bi bi-clock-history me-1"></i> Estimasi: <?= e((string)($item['estimasi_hari'] ?? 2)) ?> Hari Kerja
                <?php if (!empty($item['nama_pelanggan'])): ?>
                    <span class="mx-2">&bull;</span>
                    <i class="bi bi-person me-1"></i> Pemesan: <strong><?= e($item['nama_pelanggan']) ?></strong>
                <?php endif; ?>
            </div>
        </div>
        <div class="text-md-end">
            <span class="small text-muted d-block">Total Biaya</span>
            <span class="fs-4 fw-bold text-success">Rp <?= number_format((float)($item['total_biaya'] ?? 0), 0, ',', '.') ?></span>
            <div class="mt-1 d-flex flex-wrap gap-1 justify-content-md-end align-items-center">
                <span class="badge bg-light text-dark border small">
                    <i class="bi <?= ($metode === 'QRIS') ? 'bi-qr-code text-primary' : 'bi-cash-stack text-success' ?> me-1"></i><?= e($metode) ?>
                </span>
                <span class="badge <?= $bayarBadge ?> small">
                    <i class="bi <?= $bayarIcon ?> me-1"></i><?= e($statusBayar) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Stepper Visual Progress Cucian -->
    <div class="order-stepper-wrap py-2 my-2">
        <div class="order-stepper position-relative d-flex justify-content-between">
            <?php
            $steps = ['Menunggu', 'Diproses', 'Siap Diantar', 'Selesai'];
            $currIdx = array_search($status, $steps, true);
            if ($currIdx === false) $currIdx = 0;
            ?>
            <?php foreach ($steps as $idx => $stepName): ?>
                <?php
                $isPassed = $idx <= $currIdx;
                $isActive = $idx === $currIdx;
                $icon = match($stepName) {
                    'Menunggu'     => 'bi-clock',
                    'Diproses'     => 'bi-water',
                    'Siap Diantar' => 'bi-truck',
                    'Selesai'      => 'bi-check-lg'
                };
                ?>
                <div class="step-node text-center <?= $isActive ? 'active' : '' ?> <?= $isPassed ? 'completed' : '' ?>">
                    <div class="step-icon mb-1">
                        <i class="bi <?= $icon ?>"></i>
                    </div>
                    <span class="step-label d-block small"><?= $stepName ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Rincian Paket & Info Catatan -->
    <div class="row g-3 bg-light p-3 rounded-3 mt-2 border">
        <div class="col-sm-6 col-md-3">
            <span class="small text-muted d-block">Paket Layanan</span>
            <strong class="text-dark"><?= e($item['nama_layanan']) ?></strong>
        </div>
        <div class="col-sm-6 col-md-3">
            <span class="small text-muted d-block">Bobot / Jumlah</span>
            <strong class="text-dark"><?= e((string)$item['berat_jumlah']) ?> <?= e($item['satuan'] ?? 'kg') ?></strong>
        </div>
        <div class="col-sm-6 col-md-3">
            <span class="small text-muted d-block">Metode &amp; Pembayaran</span>
            <strong class="text-dark">
                <i class="bi <?= ($metode === 'QRIS') ? 'bi-qr-code text-primary' : 'bi-cash-stack text-success' ?> me-1"></i><?= e($metode) ?>
                &bull; <span class="<?= $isLunas ? 'text-success' : 'text-danger' ?>"><?= e($statusBayar) ?></span>
            </strong>
        </div>
        <div class="col-12 col-md-3">
            <span class="small text-muted d-block">Catatan Khusus</span>
            <span class="small text-dark"><?= e($item['catatan'] ?: 'Tidak ada catatan khusus') ?></span>
        </div>
    </div>

    <!-- Tombol Aksi Pengelola (Khusus Admin / Kurir) -->
    <?php if (!empty($isAdmin)): ?>
        <div class="mt-3 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <!-- Aksi Update Status Pembayaran oleh Kurir -->
            <form action="cek_pesanan.php" method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?? '' ?>">
                <input type="hidden" name="aksi" value="update_pembayaran">
                <input type="hidden" name="pesanan_id" value="<?= (int)$item['id'] ?>">
                <input type="hidden" name="status_pembayaran" value="<?= $isLunas ? 'Belum Dibayar' : 'Sudah Dibayar' ?>">
                <?php if (!$isLunas): ?>
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm">
                        <i class="bi bi-cash-coin me-1"></i> Tandai Sudah Dibayar (Kurir)
                    </button>
                <?php else: ?>
                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Batalkan Lunas
                    </button>
                <?php endif; ?>
            </form>

            <!-- Aksi Majukan Status Pengerjaan -->
            <?php if ($status !== 'Selesai'): ?>
            <form action="cek_pesanan.php" method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?? '' ?>">
                <input type="hidden" name="aksi" value="advance_status">
                <input type="hidden" name="pesanan_id" value="<?= (int)$item['id'] ?>">
                <input type="hidden" name="current_status" value="<?= e($status) ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-arrow-right-circle me-1"></i> Majukan Status Pengerjaan
                </button>
            </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
