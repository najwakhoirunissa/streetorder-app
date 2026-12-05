-- =====================================================================
-- DATABASE STREETORDER (Coffee Street)
-- Sesuai ERD di Laporan UTS TPDB (9 tabel: D1 s/d D8 + Detail_Varian)
-- Untuk MySQL 8 / MariaDB (Laragon, XAMPP, phpMyAdmin)
-- Cara pakai: phpMyAdmin > tab "Import" > pilih file ini > Go
-- =====================================================================

DROP DATABASE IF EXISTS streetorder;
CREATE DATABASE streetorder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE streetorder;

-- ---------------------------------------------------------------------
-- 1. AKUN (D1) : login admin dan kasir
-- ---------------------------------------------------------------------
CREATE TABLE akun (
  id_akun       INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  peran         ENUM('admin','kasir') NOT NULL,
  status_aktif  BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. KATEGORI (D2)
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. MENU (D3)
-- ---------------------------------------------------------------------
CREATE TABLE menu (
  id_menu     INT AUTO_INCREMENT PRIMARY KEY,
  id_kategori INT NOT NULL,
  nama_menu   VARCHAR(100) NOT NULL,
  deskripsi   TEXT NULL,
  foto        VARCHAR(255) NULL,
  harga       DECIMAL(10,2) NOT NULL CHECK (harga >= 0),
  status_menu ENUM('tersedia','habis') NOT NULL DEFAULT 'tersedia',
  CONSTRAINT fk_menu_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori(id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. MEJA (D4) : token_qr dipakai di URL QR Code tiap meja
-- ---------------------------------------------------------------------
CREATE TABLE meja (
  id_meja    INT AUTO_INCREMENT PRIMARY KEY,
  nomor_meja VARCHAR(10)  NOT NULL UNIQUE,
  token_qr   VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. VARIAN_MENU (D8)
-- ---------------------------------------------------------------------
CREATE TABLE varian_menu (
  id_varian      INT AUTO_INCREMENT PRIMARY KEY,
  id_menu        INT NOT NULL,
  jenis_varian   ENUM('ukuran','suhu','gula','es','tambahan') NOT NULL,
  nama_varian    VARCHAR(50) NOT NULL,
  harga_tambahan DECIMAL(10,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_varian_menu FOREIGN KEY (id_menu)
    REFERENCES menu(id_menu) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. PESANAN (D5) : header pesanan
-- ---------------------------------------------------------------------
CREATE TABLE pesanan (
  id_pesanan        INT AUTO_INCREMENT PRIMARY KEY,
  id_meja           INT NOT NULL,
  nomor_pesanan     VARCHAR(30)  NOT NULL UNIQUE,
  nama_pemesan      VARCHAR(100) NOT NULL,
  status_pesanan    ENUM('menunggu_pembayaran','menunggu','diproses','siap','selesai','dibatalkan')
                    NOT NULL DEFAULT 'menunggu_pembayaran',
  alasan_pembatalan VARCHAR(255) NULL,
  waktu_pesan       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pesanan_meja FOREIGN KEY (id_meja)
    REFERENCES meja(id_meja) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. DETAIL_PESANAN (D6) : item di dalam pesanan
--    harga_satuan = harga menu + total harga tambahan varian
--    subtotal     = jumlah x harga_satuan
-- ---------------------------------------------------------------------
CREATE TABLE detail_pesanan (
  id_detail    INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan   INT NOT NULL,
  id_menu      INT NOT NULL,
  jumlah       INT NOT NULL CHECK (jumlah >= 1),
  catatan      VARCHAR(255) NULL,
  harga_satuan DECIMAL(10,2) NOT NULL,
  subtotal     DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan)
    REFERENCES pesanan(id_pesanan) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_menu FOREIGN KEY (id_menu)
    REFERENCES menu(id_menu) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. DETAIL_VARIAN (D6/D8) : varian yang dipilih per item (tabel penghubung)
-- ---------------------------------------------------------------------
CREATE TABLE detail_varian (
  id_detail      INT NOT NULL,
  id_varian      INT NOT NULL,
  harga_tambahan DECIMAL(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_detail, id_varian),
  CONSTRAINT fk_dv_detail FOREIGN KEY (id_detail)
    REFERENCES detail_pesanan(id_detail) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_dv_varian FOREIGN KEY (id_varian)
    REFERENCES varian_menu(id_varian) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. PEMBAYARAN (D7) : relasi 1:1 dengan pesanan (id_pesanan UNIQUE)
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id_pembayaran     INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan        INT NOT NULL UNIQUE,
  metode_bayar      ENUM('tunai','online') NOT NULL,
  status_bayar      ENUM('belum','lunas','kedaluwarsa') NOT NULL DEFAULT 'belum',
  referensi_gateway VARCHAR(100) NULL,
  batas_waktu       DATETIME NULL,
  waktu_lunas       DATETIME NULL,
  CONSTRAINT fk_bayar_pesanan FOREIGN KEY (id_pesanan)
    REFERENCES pesanan(id_pesanan) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DATA CONTOH (ganti menu & harga dengan data asli Coffee Street)
-- =====================================================================

-- Password: admin = Admin123!   kasir1 = Kasir123!   (sudah di-hash bcrypt)
INSERT INTO akun (username, password_hash, peran) VALUES
('admin',  '$2y$12$HyL.vbr7apjnMZZc3h3NBuo/Ip.nLhwslXeoYQ0pt6l9defHLCJgG', 'admin'),
('kasir1', '$2y$12$LUuo9HZ4ii.cN1/WE0sjIe87yBLhqvC6kkoQwI/V/WwsF6qSRcOmi', 'kasir');

INSERT INTO kategori (nama_kategori) VALUES ('Kopi'),('Non-Kopi'),('Teh'),('Snack');

INSERT INTO menu (id_kategori, nama_menu, deskripsi, foto, harga, status_menu) VALUES
(1,'Kopi Susu Street','Espresso, susu segar, dan gula aren','kopi-susu-street.jpg',18000,'tersedia'),
(1,'Americano','Espresso dengan air, rasa pekat','americano.jpg',15000,'tersedia'),
(1,'Cappuccino','Espresso dengan susu dan foam tebal','cappuccino.jpg',20000,'tersedia'),
(1,'Es Kopi Aren','Kopi dingin dengan gula aren','es-kopi-aren.jpg',19000,'tersedia'),
(2,'Matcha Latte','Matcha dengan susu','matcha-latte.jpg',22000,'tersedia'),
(2,'Coklat','Coklat panas atau dingin','coklat.jpg',20000,'habis'),
(3,'Es Teh Lemon','Teh dingin dengan perasan lemon','es-teh-lemon.jpg',12000,'tersedia'),
(3,'Teh Melati','Teh melati hangat','teh-melati.jpg',10000,'tersedia'),
(4,'Kentang Goreng','Kentang goreng renyah','kentang-goreng.jpg',15000,'tersedia'),
(4,'Roti Bakar Coklat Keju','Roti bakar isi coklat dan keju','roti-bakar.jpg',16000,'tersedia');

INSERT INTO meja (nomor_meja, token_qr) VALUES
('1','tkn-meja01-a9f3k2'),('2','tkn-meja02-b7d1m8'),('3','tkn-meja03-c4x9q5'),
('4','tkn-meja04-d2h6w7'),('5','tkn-meja05-e8r3t1'),('6','tkn-meja06-f5n0y4'),
('7','tkn-meja07-g1z8u6'),('8','tkn-meja08-h9j2p3');

INSERT INTO varian_menu (id_menu, jenis_varian, nama_varian, harga_tambahan) VALUES
(1,'ukuran','Reguler',0),(1,'ukuran','Large',4000),
(1,'suhu','Panas',0),(1,'suhu','Dingin',0),
(1,'gula','Normal',0),(1,'gula','Less Sugar',0),
(1,'tambahan','Extra Shot',5000),
(2,'ukuran','Reguler',0),(2,'ukuran','Large',4000),(2,'tambahan','Extra Shot',5000),
(4,'ukuran','Reguler',0),(4,'ukuran','Large',4000),
(4,'es','Normal',0),(4,'es','Less Ice',0);
-- id_varian otomatis 1..14 sesuai urutan di atas (Large kopi susu = 2, Large es kopi aren = 12)

-- ---- 3 pesanan contoh untuk menguji tampilan & query ----
INSERT INTO pesanan (id_meja, nomor_pesanan, nama_pemesan, status_pesanan, waktu_pesan) VALUES
(3,'SO-20261205-001','Rina','selesai','2026-12-05 10:15:00'),
(5,'SO-20261205-002','Budi','diproses','2026-12-05 10:40:00'),
(1,'SO-20261205-003','Sari','menunggu_pembayaran','2026-12-05 11:05:00');

INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, catatan, harga_satuan, subtotal) VALUES
(1,1,2,'gula dipisah',22000,44000),   -- id_detail 1: Kopi Susu Large x2
(1,9,1,NULL,15000,15000),             -- id_detail 2: Kentang Goreng
(2,4,1,NULL,23000,23000),             -- id_detail 3: Es Kopi Aren Large
(3,5,2,NULL,22000,44000);             -- id_detail 4: Matcha Latte x2

INSERT INTO detail_varian (id_detail, id_varian, harga_tambahan) VALUES
(1,2,4000),
(3,12,4000);

INSERT INTO pembayaran (id_pesanan, metode_bayar, status_bayar, referensi_gateway, batas_waktu, waktu_lunas) VALUES
(1,'tunai','lunas',NULL,NULL,'2026-12-05 10:18:00'),
(2,'online','lunas','MIDTRANS-SANDBOX-0002','2026-12-05 11:10:00','2026-12-05 10:43:00'),
(3,'online','belum',NULL,'2026-12-05 11:35:00',NULL);
