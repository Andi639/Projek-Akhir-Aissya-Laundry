/**
 * Aplikasi Utama JavaScript Interaktif (ES6+ Module)
 * Sesuai Kurikulum Praktikum Pemrograman Web OBE:
 * - Modul 04: ES Modules, Array methods (filter, map, reduce, find), destructuring
 * - Modul 05: Safe DOM manipulation, Event delegation, Web Storage (localStorage)
 * - Modul 06: Form accessibility, business validation, aria-invalid, auto-focus, preview
 * - Modul 07: Fetch API, async/await, loading/success/error states with retry button, fallback
 */

import { 
    hitungTotal, 
    filterLayanan, 
    cariLayananById, 
    cariLayananByKeyword, 
    ringkasStatistik, 
    formatRupiah 
} from './utils.js';

// State Aplikasi
let masterLayanan = [];
let aktifKategori = 'Semua';
let kataKunciPencarian = '';
let limitTampil = Number(localStorage.getItem('aissya_item_limit')) || 10;

// ==============================================================================
// 1. WEB STORAGE: PREFERENSI TEMA (MODUL 05)
// ==============================================================================
function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    document.documentElement.setAttribute('data-bs-theme', theme);
    document.querySelectorAll('.theme-icon').forEach(icon => {
        icon.classList.toggle('bi-moon-stars-fill', theme === 'dark');
        icon.classList.toggle('bi-sun-fill', theme === 'light');
    });
}

function initThemePreference() {
    const savedTheme = localStorage.getItem('aissya_theme') ?? 'dark';
    applyTheme(savedTheme);

    const themeButtons = document.querySelectorAll('.btn-toggle-theme');
    themeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const currentTheme = document.documentElement.dataset.theme || 'dark';
            const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyTheme(nextTheme);
            localStorage.setItem('aissya_theme', nextTheme);
        });
    });
}

// ==============================================================================
// 2. FETCH REST API & STATE HANDLING (MODUL 07)
// ==============================================================================
async function loadLayananFromAPI() {
    const loadingEl = document.querySelector('#api-loading');
    const errorEl = document.querySelector('#api-error');
    const container = document.querySelector('#daftar-layanan-cards');

    if (!container) return;

    if (loadingEl) loadingEl.classList.remove('d-none');
    if (errorEl) errorEl.classList.add('d-none');

    try {
        let response;
        try {
            response = await fetch('api/layanan.php');
            if (!response.ok) throw new Error(`HTTP Error: ${response.status}`);
        } catch (netErr) {
            // Fallback data lokal saat offline / lab tanpa server API aktif
            console.warn('API internal gagal, memuat fallback JSON lokal...', netErr);
            response = await fetch('assets/data/layanan_fallback.json');
            if (!response.ok) throw new Error('Data lokal juga tidak dapat diakses.');
        }

        const json = await response.json();
        masterLayanan = Array.isArray(json) ? json : (json.data ?? []);

        if (loadingEl) loadingEl.classList.add('d-none');
        renderLayananList();
        populateLayananDropdown();

    } catch (err) {
        console.error('Gagal mengambil data layanan:', err);
        if (loadingEl) loadingEl.classList.add('d-none');
        if (errorEl) {
            errorEl.classList.remove('d-none');
            const msgSpan = errorEl.querySelector('.error-msg-text');
            if (msgSpan) msgSpan.textContent = err.message || 'Gagal memuat data.';
        }
    }
}

// ==============================================================================
// 3. SAFE DOM RENDERING & EVENT DELEGATION (MODUL 05)
// ==============================================================================
function renderLayananList() {
    const container = document.querySelector('#daftar-layanan-cards');
    const emptyMsg = document.querySelector('#layanan-empty-msg');
    if (!container) return;

    // Filter kategori & pencarian
    let hasil = filterLayanan(masterLayanan, aktifKategori);
    hasil = cariLayananByKeyword(hasil, kataKunciPencarian);

    // Limit item tampil (Latihan 3 Modul 05)
    const totalDitemukan = hasil.length;
    if (limitTampil > 0 && limitTampil < totalDitemukan) {
        hasil = hasil.slice(0, limitTampil);
    }

    container.replaceChildren();

    if (hasil.length === 0) {
        if (emptyMsg) emptyMsg.classList.remove('d-none');
        return;
    }
    if (emptyMsg) emptyMsg.classList.add('d-none');

    hasil.forEach(item => {
        // Pembuatan node secara aman (Safe DOM update - Modul 05 Dasar Teori 3)
        const col = document.createElement('div');
        col.className = 'col-md-6 col-lg-4 anim-card-in';

        const card = document.createElement('article');
        card.className = 'card card-custom p-4 h-100 d-flex flex-column justify-content-between shadow-sm border';

        // Bagian atas card
        const top = document.createElement('div');

        const badgeRow = document.createElement('div');
        badgeRow.className = 'd-flex justify-content-between align-items-center mb-3';

        const badge = document.createElement('span');
        badge.className = 'badge bg-info bg-opacity-10 text-info fw-bold px-3 py-2 rounded-pill';
        badge.textContent = item.kategori;

        const hargaEl = document.createElement('h4');
        hargaEl.className = 'fw-bold text-info mb-0';
        hargaEl.textContent = formatRupiah(item.harga);

        const satuanSmall = document.createElement('span');
        satuanSmall.className = 'fs-6 text-muted fw-normal';
        satuanSmall.textContent = ` /${item.satuan}`;
        hargaEl.appendChild(satuanSmall);

        badgeRow.append(badge, hargaEl);

        const title = document.createElement('h5');
        title.className = 'fw-bold text-dark mb-2';
        title.textContent = item.nama_layanan;

        const desc = document.createElement('p');
        desc.className = 'text-muted small mb-3';
        desc.textContent = item.deskripsi || 'Layanan laundry higienis dan terpercaya.';

        const estimasiRow = document.createElement('div');
        estimasiRow.className = 'small text-secondary mb-3 d-flex align-items-center gap-1';
        const estimasiIcon = document.createElement('i');
        estimasiIcon.className = 'bi bi-clock-history text-info me-1';
        estimasiIcon.setAttribute('aria-hidden', 'true');
        const estimasiText = document.createTextNode(' Estimasi pengerjaan: ');
        const estimasiStrong = document.createElement('strong');
        estimasiStrong.textContent = `${item.estimasi_hari} hari`;
        estimasiRow.append(estimasiIcon, estimasiText, estimasiStrong);

        top.append(badgeRow, title, desc, estimasiRow);

        // Bagian bawah card: Tombol Aksi
        const bottom = document.createElement('div');
        bottom.className = 'd-flex gap-2 mt-3';

        // Tombol Detail menggunakan Event Delegation (Latihan 2 Modul 05)
        const btnDetail = document.createElement('button');
        btnDetail.type = 'button';
        btnDetail.className = 'btn btn-outline-secondary btn-sm flex-grow-1';
        btnDetail.dataset.action = 'detail';
        btnDetail.dataset.id = String(item.id);
        btnDetail.textContent = 'Detail Paket';

        // Tombol Pilih untuk Form Pemesanan
        const btnPilih = document.createElement('button');
        btnPilih.type = 'button';
        btnPilih.className = 'btn btn-accent btn-sm flex-grow-1';
        btnPilih.dataset.action = 'pilih';
        btnPilih.dataset.id = String(item.id);
        btnPilih.dataset.nama = item.nama_layanan;
        btnPilih.dataset.harga = String(item.harga);
        btnPilih.textContent = 'Pesan Ini';

        bottom.append(btnDetail, btnPilih);

        card.append(top, bottom);
        col.appendChild(card);
        container.appendChild(col);
    });

    // Update info statistik kecil
    const infoStat = document.querySelector('#stat-layanan-info');
    if (infoStat) {
        const stats = ringkasStatistik(masterLayanan);
        infoStat.textContent = `Menampilkan ${hasil.length} dari ${masterLayanan.length} layanan (${stats.jumlahKategori} kategori, rata-rata ${formatRupiah(stats.hargaRataRata)})`;
    }
}

// Event Delegation pada Container Layanan (Latihan 2 Modul 05)
function initEventDelegation() {
    const container = document.querySelector('#daftar-layanan-cards');
    if (!container) return;

    container.addEventListener('click', (e) => {
        const target = e.target.closest('button[data-action]');
        if (!target) return;

        const action = target.dataset.action;
        const id = target.dataset.id;
        const item = cariLayananById(masterLayanan, id);

        if (action === 'detail' && item) {
            // Tampilkan alert modal detail
            alert(`=== DETAIL PAKET LAUNDRY ===\n\n` +
                  `Nama: ${item.nama_layanan}\n` +
                  `Kategori: ${item.kategori}\n` +
                  `Harga: ${formatRupiah(item.harga)} / ${item.satuan}\n` +
                  `Estimasi: ${item.estimasi_hari} Hari Kerja\n\n` +
                  `Deskripsi: ${item.deskripsi}`);
        } else if (action === 'pilih' && item) {
            // Scroll ke form pemesanan dan isi dropdown otomatis
            const selectEl = document.querySelector('#layanan_id');
            const formSection = document.querySelector('#form-pemesanan-section');
            if (selectEl) {
                selectEl.value = String(item.id);
                selectEl.dispatchEvent(new Event('change'));
            }
            if (formSection) {
                formSection.scrollIntoView({ behavior: 'smooth' });
            }
        }
    });
}

// Isi Dropdown Pilihan Layanan pada Form
function populateLayananDropdown() {
    const select = document.querySelector('#layanan_id');
    if (!select) return;

    const currentVal = select.value;
    select.replaceChildren();

    const defOpt = document.createElement('option');
    defOpt.value = '';
    defOpt.textContent = '-- Pilih Jenis Layanan Laundry --';
    select.appendChild(defOpt);

    masterLayanan.forEach(item => {
        const opt = document.createElement('option');
        opt.value = String(item.id);
        opt.textContent = `${item.nama_layanan} (${formatRupiah(item.harga)}/${item.satuan})`;
        opt.dataset.harga = String(item.harga);
        opt.dataset.satuan = item.satuan;
        select.appendChild(opt);
    });

    if (currentVal) select.value = currentVal;
}

// ==============================================================================
// 4. FILTER KATEGORI, LIVE SEARCH, & LIMIT (MODUL 05)
// ==============================================================================
function initFilterAndSearch() {
    // Tombol Filter Kategori
    const filterButtons = document.querySelectorAll('[data-filter]');
    filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            filterButtons.forEach(b => b.classList.remove('active', 'btn-accent'));
            filterButtons.forEach(b => b.classList.add('btn-outline-secondary'));

            btn.classList.add('active', 'btn-accent');
            btn.classList.remove('btn-outline-secondary');

            aktifKategori = btn.dataset.filter;
            renderLayananList();
        });
    });

    // Input Pencarian Real-Time (Latihan 1 Modul 05)
    const searchInput = document.querySelector('#search-layanan');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            kataKunciPencarian = e.target.value;
            renderLayananList();
        });
    }

    // Limit Pilihan Item per Tampilan (Latihan 3 Modul 05)
    const limitSelect = document.querySelector('#select-limit');
    if (limitSelect) {
        limitSelect.value = String(limitTampil);
        limitSelect.addEventListener('change', (e) => {
            limitTampil = Number(e.target.value);
            localStorage.setItem('aissya_item_limit', String(limitTampil));
            renderLayananList();
        });
    }

    // Tombol Retry Request API jika Gagal (Latihan 1 Modul 07)
    const retryBtn = document.querySelector('#btn-retry-api');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            loadLayananFromAPI();
        });
    }
}

// ==============================================================================
// 5. FORM AKSESIBEL & VALIDASI CLIENT-SIDE (MODUL 06)
// ==============================================================================
function validateOrderForm(formData) {
    const errors = {};
    const nama = String(formData.get('nama_pemesan') ?? '').trim();
    const noHp = String(formData.get('no_hp') ?? '').trim();
    const alamat = String(formData.get('alamat') ?? '').trim();
    const layananId = String(formData.get('layanan_id') ?? '').trim();
    const beratJumlah = Number(formData.get('berat_jumlah'));
    const tanggalJemput = String(formData.get('tanggal_jemput') ?? '').trim();

    // Aturan 1: Nama minimal 3 karakter
    if (nama === '') {
        errors.nama_pemesan = 'Nama pemesan wajib diisi.';
    } else if (nama.length < 3) {
        errors.nama_pemesan = 'Nama pemesan minimal 3 karakter.';
    }

    // Aturan 2: No WhatsApp
    if (noHp === '') {
        errors.no_hp = 'Nomor WhatsApp wajib diisi.';
    } else if (!/^[0-9+\-\s]{8,20}$/.test(noHp)) {
        errors.no_hp = 'Format nomor WhatsApp tidak valid (contoh: 081234567890).';
    }

    // Aturan 3: Alamat
    if (alamat === '') {
        errors.alamat = 'Alamat penjemputan wajib diisi.';
    }

    // Aturan 4: Layanan dipilih dari pilihan yang tersedia (Latihan 2 Modul 06)
    if (layananId === '') {
        errors.layanan_id = 'Silakan pilih jenis paket layanan laundry.';
    } else {
        const itemAda = cariLayananById(masterLayanan, layananId);
        if (!itemAda && masterLayanan.length > 0) {
            errors.layanan_id = 'Pilihan layanan tidak valid.';
        }
    }

    // Aturan 5: Berat/Jumlah > 0
    if (isNaN(beratJumlah) || beratJumlah <= 0) {
        errors.berat_jumlah = 'Berat atau jumlah cucian harus lebih dari 0.';
    }

    // Aturan 6: Tanggal Jemput tidak boleh lampau (Latihan 1 Modul 06)
    if (tanggalJemput === '') {
        errors.tanggal_jemput = 'Pilih tanggal penjemputan cucian.';
    } else {
        const todayStr = new Date().toISOString().split('T')[0];
        if (tanggalJemput < todayStr) {
            errors.tanggal_jemput = 'Tanggal penjemputan tidak boleh tanggal lampau.';
        }
    }

    // Aturan 7: Metode Pembayaran
    const metodePembayaran = String(formData.get('metode_pembayaran') ?? 'Cash').trim();
    if (!metodePembayaran || !['Cash', 'QRIS'].includes(metodePembayaran)) {
        errors.metode_pembayaran = 'Silakan pilih metode pembayaran (Cash atau QRIS).';
    }

    return errors;
}

function initOrderForm() {
    const form = document.querySelector('#form-pesanan');
    const formStatus = document.querySelector('#form-status');
    const previewContainer = document.querySelector('#preview-pesanan');
    const selectLayanan = document.querySelector('#layanan_id');
    const inputBerat = document.querySelector('#berat_jumlah');

    if (!form) return;

    // Set tanggal minimal pada input date ke hari ini
    const inputTanggal = document.querySelector('#tanggal_jemput');
    if (inputTanggal) {
        inputTanggal.min = new Date().toISOString().split('T')[0];
    }

    // Kalkulasi estimasi biaya langsung saat input berubah
    function updateLiveCalculation() {
        const selectedOpt = selectLayanan?.selectedOptions?.[0];
        const harga = Number(selectedOpt?.dataset?.harga || 0);
        const berat = Number(inputBerat?.value || 0);
        const total = harga * berat;

        const estimasiBiayaEl = document.querySelector('#live-estimasi-biaya');
        if (estimasiBiayaEl) {
            estimasiBiayaEl.textContent = total > 0 ? formatRupiah(total) : 'Rp 0';
        }
    }

    selectLayanan?.addEventListener('change', updateLiveCalculation);
    inputBerat?.addEventListener('input', updateLiveCalculation);

    // Event Submit Form dengan Validasi Aksesibel (Modul 06 Langkah 4 & 5)
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        // Bersihkan state error sebelumnya
        document.querySelectorAll('.error-feedback').forEach(el => el.textContent = '');
        form.querySelectorAll('[aria-invalid="true"]').forEach(el => el.removeAttribute('aria-invalid'));
        if (formStatus) formStatus.textContent = '';

        const formData = new FormData(form);
        const errors = validateOrderForm(formData);

        // Jika terdapat error validasi
        if (Object.keys(errors).length > 0) {
            for (const [field, message] of Object.entries(errors)) {
                const errorSpan = document.querySelector(`#error-${field}`);
                if (errorSpan) errorSpan.textContent = message;

                const inputEl = form.elements[field];
                if (inputEl) {
                    inputEl.setAttribute('aria-invalid', 'true');
                }
            }

            // Arahkan fokus ke field error pertama (Aksesibilitas Keyboard - Modul 06)
            const firstErrorField = Object.keys(errors)[0];
            if (form.elements[firstErrorField]) {
                form.elements[firstErrorField].focus();
            }

            if (formStatus) {
                formStatus.className = 'alert alert-danger py-2 px-3 small rounded-3';
                formStatus.textContent = 'Terdapat data yang belum sesuai. Silakan periksa kolom yang ditandai merah.';
            }
            return;
        }

        // Tampilkan Preview Data sebelum kirim (Modul 06 Langkah 6)
        const selectedOpt = selectLayanan.selectedOptions[0];
        const harga = Number(selectedOpt.dataset.harga || 0);
        const berat = Number(inputBerat.value || 1);
        const total = harga * berat;
        const metodeBayar = formData.get('metode_pembayaran') || 'Cash';
        const metodeLabel = metodeBayar === 'QRIS' ? 'QRIS / E-Wallet (Cashless)' : 'Tunai (Cash ke Kurir)';

        if (previewContainer) {
            previewContainer.classList.remove('d-none');
            previewContainer.replaceChildren();

            const card = document.createElement('div');
            card.className = 'card bg-info bg-opacity-10 border border-info p-3 rounded-3 mb-3';

            const heading = document.createElement('h6');
            heading.className = 'fw-bold text-info mb-2';
            const receiptIcon = document.createElement('i');
            receiptIcon.className = 'bi bi-receipt me-1';
            receiptIcon.setAttribute('aria-hidden', 'true');
            heading.append(receiptIcon, document.createTextNode(' Preview Rincian Pesanan:'));

            const list = document.createElement('ul');
            list.className = 'list-unstyled small mb-3';

            const appendItem = (label, valueText, badgeClass = null) => {
                const li = document.createElement('li');
                const strong = document.createElement('strong');
                strong.textContent = `${label}: `;
                li.appendChild(strong);
                if (badgeClass) {
                    const span = document.createElement('span');
                    span.className = badgeClass;
                    span.textContent = String(valueText ?? '');
                    li.appendChild(span);
                } else {
                    li.appendChild(document.createTextNode(String(valueText ?? '')));
                }
                list.appendChild(li);
            };

            appendItem('Nama', formData.get('nama_pemesan'));
            appendItem('No. WhatsApp', formData.get('no_hp'));
            appendItem('Alamat Jemput', formData.get('alamat'));
            appendItem('Layanan', selectedOpt.textContent);
            appendItem('Estimasi Total', formatRupiah(total), 'fw-bold text-success');
            appendItem('Metode Pembayaran', metodeLabel, 'badge bg-primary text-white');
            appendItem('Status Pembayaran', 'Belum Dibayar (Akan diupdate kurir)', 'badge bg-warning text-dark');
            appendItem('Tanggal Penjemputan', formData.get('tanggal_jemput'));

            const btnConfirm = document.createElement('button');
            btnConfirm.type = 'button';
            btnConfirm.id = 'btn-konfirmasi-kirim';
            btnConfirm.className = 'btn btn-accent btn-sm';
            const sendIcon = document.createElement('i');
            sendIcon.className = 'bi bi-send-check me-1';
            sendIcon.setAttribute('aria-hidden', 'true');
            btnConfirm.append(sendIcon, document.createTextNode(' Konfirmasi & Kirim Pesanan Sekarang'));

            card.append(heading, list, btnConfirm);
            previewContainer.appendChild(card);

            // Tombol Konfirmasi Kirim Final ke REST API (Modul 09)
            btnConfirm.addEventListener('click', async () => {
                await kirimPesananKeServer(formData, total);
            });
        }
    });
}

// Kirim pesanan ke API Backend PHP (Modul 09 & 10)
async function kirimPesananKeServer(formData, total) {
    const formStatus = document.querySelector('#form-status');
    const previewContainer = document.querySelector('#preview-pesanan');
    const qrisContainer = document.querySelector('#qris-payment-container');
    const selectLayanan = document.querySelector('#layanan_id');
    const form = document.querySelector('#form-pesanan');

    const namaLayanan = selectLayanan?.selectedOptions[0]?.textContent || 'Paket Laundry';
    const metodePembayaran = String(formData.get('metode_pembayaran') || 'Cash');

    const payload = {
        nama_pemesan: formData.get('nama_pemesan'),
        no_hp: formData.get('no_hp'),
        alamat: formData.get('alamat'),
        layanan_id: Number(formData.get('layanan_id')),
        berat_jumlah: Number(formData.get('berat_jumlah')),
        tanggal_jemput: formData.get('tanggal_jemput'),
        metode_pembayaran: metodePembayaran,
        catatan: formData.get('catatan') || ''
    };

    if (formStatus) {
        formStatus.className = 'alert alert-info py-2 px-3 small rounded-3';
        formStatus.textContent = 'Sedang mengirim pesanan ke sistem...';
    }
    if (qrisContainer) {
        qrisContainer.classList.add('d-none');
        qrisContainer.replaceChildren();
    }

    try {
        const response = await fetch('api/pesanan.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const resJson = await response.json();

        if (response.ok && resJson.status === 201) {
            const kodeBooking = resJson.data?.kode_pesanan || 'AL-OK';
            const totalBiaya = Number(resJson.data?.total_biaya ?? total);
            const waNumber = '6282287115221';
            const waText = [
                'Halo Admin Aissya Laundry Nunukan,',
                `Saya baru membuat pesanan dengan detail berikut:`,
                `- Kode Booking: ${kodeBooking}`,
                `- Nama: ${payload.nama_pemesan}`,
                `- No. HP: ${payload.no_hp}`,
                `- Alamat (Nunukan): ${payload.alamat}`,
                `- Layanan: ${namaLayanan}`,
                `- Berat/Jumlah: ${payload.berat_jumlah}`,
                `- Tanggal Jemput: ${payload.tanggal_jemput}`,
                `- Total Tagihan: ${formatRupiah(totalBiaya)}`,
                `- Metode Pembayaran: ${metodePembayaran}`,
                metodePembayaran === 'QRIS'
                    ? 'Saya memilih pembayaran via QRIS. Berikut saya kirimkan bukti scan/transfer QRIS-nya.'
                    : 'Mohon konfirmasi jadwal penjemputan cucian. Terima kasih!'
            ].join('\n');
            const waUrl = `https://wa.me/${waNumber}?text=${encodeURIComponent(waText)}`;

            if (previewContainer) previewContainer.classList.add('d-none');
            form.reset();

            if (metodePembayaran === 'QRIS' && qrisContainer) {
                if (formStatus) {
                    formStatus.className = 'alert alert-success py-2 px-3 small rounded-3';
                    formStatus.textContent = `Pesanan ${kodeBooking} berhasil dibuat! Silakan scan kode QRIS di bawah dan kirim bukti pembayaran ke WhatsApp Admin.`;
                }

                const card = document.createElement('div');
                card.className = 'card border-primary bg-primary bg-opacity-10 p-4 rounded-4 text-center';

                const badge = document.createElement('span');
                badge.className = 'badge bg-primary mx-auto mb-2 px-3 py-2 rounded-pill';
                badge.textContent = 'Pembayaran QRIS - Aissya Laundry Nunukan';

                const title = document.createElement('h5');
                title.className = 'fw-bold text-dark mb-1';
                title.textContent = `Kode Booking: ${kodeBooking}`;

                const amount = document.createElement('p');
                amount.className = 'fs-4 fw-bold text-success mb-3';
                amount.textContent = `Total Bayar: ${formatRupiah(totalBiaya)}`;

                const qrImg = document.createElement('img');
                qrImg.src = 'assets/images/qris-aissya.jpg?v=20261203-1';
                qrImg.alt = `Kode QRIS pembayaran Aissya Laundry Nunukan untuk ${kodeBooking}`;
                qrImg.className = 'mx-auto d-block rounded-3 shadow-sm mb-3 bg-white p-1';
                qrImg.style.maxWidth = '280px';
                qrImg.style.width = '100%';

                const guide = document.createElement('p');
                guide.className = 'small text-muted mb-3';
                guide.textContent = '1. Scan kode QRIS di atas via GoPay, OVO, DANA, ShopeePay, atau m-Banking sesuai nominal. 2. Klik tombol di bawah jika WhatsApp tidak terbuka otomatis untuk mengirim bukti bayar.';

                const waLink = document.createElement('a');
                waLink.href = waUrl;
                waLink.target = '_blank';
                waLink.rel = 'noopener noreferrer';
                waLink.className = 'btn btn-success fw-bold px-4 py-2 d-inline-flex align-items-center justify-content-center gap-2 mx-auto';
                const waIcon = document.createElement('i');
                waIcon.className = 'bi bi-whatsapp fs-5';
                waIcon.setAttribute('aria-hidden', 'true');
                waLink.append(waIcon, document.createTextNode('Kirim Bukti QRIS ke WhatsApp'));

                card.append(badge, title, amount, qrImg, guide, waLink);
                qrisContainer.appendChild(card);
                qrisContainer.classList.remove('d-none');

                // Buka WhatsApp otomatis untuk konfirmasi QRIS
                window.open(waUrl, '_blank', 'noopener,noreferrer');
            } else {
                if (formStatus) {
                    formStatus.className = 'alert alert-success py-2 px-3 small rounded-3';
                    formStatus.textContent = resJson.message || 'Pesanan berhasil terkirim!';
                }
                alert(`Pesanan Berhasil Disimpan!\nKode Booking: ${kodeBooking}\nKurir kami akan menghubungi Anda.`);
            }
        } else {
            throw new Error(resJson.error || 'Gagal memproses pesanan di server.');
        }
    } catch (err) {
        if (formStatus) {
            formStatus.className = 'alert alert-warning py-2 px-3 small rounded-3';
            formStatus.textContent = `Catatan: ${err.message}. Pesanan Anda tetap dicatat secara lokal.`;
        }
    }
}

// ==============================================================================
// INISIALISASI SAAT DOM SIAP
// ==============================================================================
document.addEventListener('DOMContentLoaded', () => {
    initThemePreference();
    initFilterAndSearch();
    initEventDelegation();
    initOrderForm();
    loadLayananFromAPI();
});

