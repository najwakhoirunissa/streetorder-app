-- Query contoh StreetOrder (jalankan di tab SQL phpMyAdmin, pilih database streetorder)

-- 1. Daftar menu per kategori (halaman menu pelanggan)
SELECT k.nama_kategori, m.nama_menu, m.harga, m.status_menu
FROM menu m JOIN kategori k ON k.id_kategori = m.id_kategori
ORDER BY k.nama_kategori, m.nama_menu;

-- 2. Total tiap pesanan + status bayar (dashboard kasir)
SELECT p.nomor_pesanan, p.nama_pemesan, mj.nomor_meja, p.status_pesanan,
       SUM(d.subtotal) AS total, b.metode_bayar, b.status_bayar
FROM pesanan p
JOIN meja mj ON mj.id_meja = p.id_meja
JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
GROUP BY p.id_pesanan, mj.nomor_meja, b.metode_bayar, b.status_bayar
ORDER BY p.waktu_pesan DESC;

-- 3. Rincian satu pesanan beserta variannya (struk)
SELECT d.id_detail, m.nama_menu, d.jumlah, d.harga_satuan, d.subtotal, d.catatan,
       GROUP_CONCAT(v.nama_varian SEPARATOR ', ') AS varian
FROM detail_pesanan d
JOIN menu m ON m.id_menu = d.id_menu
LEFT JOIN detail_varian dv ON dv.id_detail = d.id_detail
LEFT JOIN varian_menu v ON v.id_varian = dv.id_varian
WHERE d.id_pesanan = 1
GROUP BY d.id_detail, m.nama_menu, d.jumlah, d.harga_satuan, d.subtotal, d.catatan;

-- 4. Laporan penjualan harian (hanya yang sudah lunas)
SELECT DATE(p.waktu_pesan) AS tanggal, COUNT(DISTINCT p.id_pesanan) AS jumlah_pesanan,
       SUM(d.subtotal) AS pendapatan
FROM pesanan p
JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
WHERE b.status_bayar = 'lunas'
GROUP BY DATE(p.waktu_pesan);

-- 5. Menu terlaris
SELECT m.nama_menu, SUM(d.jumlah) AS terjual
FROM detail_pesanan d JOIN menu m ON m.id_menu = d.id_menu
GROUP BY m.id_menu, m.nama_menu
ORDER BY terjual DESC;

-- 6. Pesanan yang belum dibayar
SELECT p.nomor_pesanan, p.nama_pemesan, b.batas_waktu
FROM pesanan p JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
WHERE b.status_bayar = 'belum';
