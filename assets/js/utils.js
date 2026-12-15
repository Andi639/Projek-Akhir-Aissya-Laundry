/**
 * Modul Utilitas Logika JavaScript Modern (ES6+)
 * Sesuai Modul 04 Pemrograman Web OBE:
 * - Menggunakan ES Modules (export / import)
 * - Arrow functions, template literals, destructuring, spread/rest
 * - Method array: filter, map, reduce, find
 * - Error handling terstruktur (try...catch)
 */

/**
 * Menghitung total nilai dari sekumpulan item menggunakan Array.reduce()
 * @param {Array<{harga: number, jumlah: number}>} items
 * @returns {number}
 */
export function hitungTotal(items) {
    if (!Array.isArray(items)) {
        throw new TypeError('Parameter items harus berupa array.');
    }
    return items.reduce((total, { harga = 0, jumlah = 1 }) => {
        return total + (Number(harga) * Number(jumlah));
    }, 0);
}

/**
 * Memfilter daftar layanan berdasarkan kategori menggunakan Array.filter()
 * @param {Array} items 
 * @param {string} kategori 
 * @returns {Array}
 */
export function filterLayanan(items, kategori = 'Semua') {
    if (!Array.isArray(items)) return [];
    if (!kategori || kategori === 'Semua') return [...items];
    return items.filter(item => item.kategori === kategori);
}

/**
 * Mencari layanan berdasarkan ID atau kata kunci nama menggunakan Array.find() dan filter()
 * @param {Array} items 
 * @param {string|number} identifier 
 * @returns {Object|null}
 */
export function cariLayananById(items, id) {
    if (!Array.isArray(items)) return null;
    return items.find(item => Number(item.id) === Number(id)) ?? null;
}

/**
 * Mencari layanan dengan pencocokan string nama atau deskripsi
 * @param {Array} items 
 * @param {string} keyword 
 * @returns {Array}
 */
export function cariLayananByKeyword(items, keyword = '') {
    if (!Array.isArray(items)) return [];
    const query = keyword.toLowerCase().trim();
    if (query === '') return [...items];
    return items.filter(({ nama_layanan = '', deskripsi = '' }) => 
        nama_layanan.toLowerCase().includes(query) || deskripsi.toLowerCase().includes(query)
    );
}

/**
 * Membuat ringkasan statistik dari kumpulan data layanan (Modul 04 Langkah 6)
 * @param {Array} data 
 * @returns {Object}
 */
export function ringkasStatistik(data) {
    if (!Array.isArray(data)) {
        throw new TypeError('Data harus berupa array untuk diringkas.');
    }

    const totalLayanan = data.length;
    const kategoriSet = new Set(data.map(({ kategori }) => kategori));
    const hargaRataRata = totalLayanan > 0
        ? Math.round(data.reduce((sum, item) => sum + Number(item.harga || 0), 0) / totalLayanan)
        : 0;

    return {
        totalLayanan,
        jumlahKategori: kategoriSet.size,
        hargaRataRata,
        kategoriList: [...kategoriSet]
    };
}

/**
 * Format angka ke format mata uang Rupiah Indonesia
 * @param {number} amount 
 * @returns {string}
 */
export function formatRupiah(amount) {
    const num = Number(amount) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(num);
}

