CREATE DATABASE kafein;
CREATE TABLE IF NOT EXISTS kategori_menu (
  id_kategori INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu (
  id_menu INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_kategori INT UNSIGNED NULL,
  nama_menu VARCHAR(120) NOT NULL,
  deskripsi VARCHAR(255) NULL,
  harga INT UNSIGNED NOT NULL,
  gambar VARCHAR(255) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_menu_kategori FOREIGN KEY (id_kategori) REFERENCES kategori_menu(id_kategori)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin (
  id_admin INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pesanan (
  id_pesanan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan VARCHAR(24) NOT NULL UNIQUE,
  nama_pelanggan VARCHAR(120) NOT NULL,
  no_telepon VARCHAR(20) NOT NULL,
  catatan TEXT NULL,
  metode_pembayaran ENUM('COD','Transfer Bank','E-Wallet / QRIS') NOT NULL DEFAULT 'COD',
  status ENUM('Diproses','Selesai','Dibatalkan') NOT NULL DEFAULT 'Diproses',
  subtotal INT UNSIGNED NOT NULL,
  pajak INT UNSIGNED NOT NULL DEFAULT 0,
  total INT UNSIGNED NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pesanan_telepon (no_telepon),
  INDEX idx_pesanan_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS detail_pesanan (
  id_detail BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pesanan BIGINT UNSIGNED NOT NULL,
  id_menu INT UNSIGNED NULL,
  nama_menu VARCHAR(120) NOT NULL,
  harga_satuan INT UNSIGNED NOT NULL,
  jumlah SMALLINT UNSIGNED NOT NULL,
  subtotal INT UNSIGNED NOT NULL,
  CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_menu FOREIGN KEY (id_menu) REFERENCES menu(id_menu)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_detail_order (id_pesanan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO kategori_menu (nama_kategori) VALUES ('Kopi'),('Non-Kopi'),('Camilan');

-- Data demo ditambahkan hanya jika nama menu tersebut belum ada.
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Kopi Latte','Espresso lembut dengan susu creamy.',18000 FROM kategori_menu k
WHERE k.nama_kategori='Kopi' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Kopi Latte') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Es Kopi Susu','Kopi susu segar dengan gula aren.',16000 FROM kategori_menu k
WHERE k.nama_kategori='Kopi' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Es Kopi Susu') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Americano','Espresso dengan rasa tegas.',14000 FROM kategori_menu k
WHERE k.nama_kategori='Kopi' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Americano') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Matcha Latte','Matcha lembut dengan susu segar.',22000 FROM kategori_menu k
WHERE k.nama_kategori='Non-Kopi' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Matcha Latte') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Chocolate Milk','Cokelat creamy untuk teman santai.',19000 FROM kategori_menu k
WHERE k.nama_kategori='Non-Kopi' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Chocolate Milk') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Roti Bakar Cokelat','Roti hangat dengan cokelat lumer.',12000 FROM kategori_menu k
WHERE k.nama_kategori='Camilan' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Roti Bakar Cokelat') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Croissant','Pastry renyah dengan lapisan buttery.',15000 FROM kategori_menu k
WHERE k.nama_kategori='Camilan' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Croissant') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga)
SELECT k.id_kategori,'Kentang Goreng','Camilan gurih untuk menemani kopi.',17000 FROM kategori_menu k
WHERE k.nama_kategori='Camilan' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu='Kentang Goreng') LIMIT 1;


-- Tabel untuk fitur ulasan pada bagian tugas ini.
CREATE TABLE IF NOT EXISTS ulasan (
  id_ulasan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  isi_ulasan VARCHAR(500) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_ulasan_rating CHECK (rating BETWEEN 1 AND 5),
  INDEX idx_ulasan_tanggal (dibuat_pada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Katalog tambahan Kafe-in dengan foto makanan/minuman.
INSERT IGNORE INTO kategori_menu (nama_kategori) VALUES ('Makanan'),('Pastry'),('Dessert');

-- Foto menu menggunakan foto produk nyata dari Unsplash dan situs foto/menu terkait.
-- URL gambar disimpan di database agar kartu menu dapat menampilkan foto.
UPDATE menu SET gambar='https://images.unsplash.com/photo-1744296357005-817be7239f36?auto=format&fit=crop&w=700&q=85' WHERE nama_menu IN ('Kopi Latte','Cappuccino');
UPDATE menu SET gambar='https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=700&q=85' WHERE nama_menu IN ('Es Kopi Susu','Caramel Macchiato','Cold Brew');
UPDATE menu SET gambar='https://pepstop.se/cdn/shop/files/Matchapepstop_sommar.jpg?v=1780575447&width=900' WHERE nama_menu IN ('Matcha Latte','Strawberry Matcha');
UPDATE menu SET gambar='https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810' WHERE nama_menu IN ('Chocolate Milk','Strawberry Smoothie','Lemon Tea');
UPDATE menu SET gambar='https://tb-static.uber.com/prod/image-proc/processed_images/38715084f80b0fbf968fa071c1fcc875/8dc943a74b6bb40c68ebe46123465da2.jpeg' WHERE nama_menu IN ('Croissant','Waffle','Pancake Berry');
UPDATE menu SET gambar='https://img.cdn4dd.com/cdn-cgi/image/fit%3Dcontain%2Cformat%3Dauto/https%3A/doordash-static.s3.amazonaws.com/media/store/header/824ff659-e75d-4e8e-b5ac-09ad1e1b9bc2.png' WHERE nama_menu IN ('Brownies Cokelat','Chocolate Cake');
UPDATE menu SET gambar='https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg' WHERE nama_menu IN ('Kentang Goreng','Chicken Burger','Club Sandwich','Pizza Mini');
UPDATE menu SET gambar='https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=700&q=85' WHERE gambar IS NULL OR gambar='';

-- Tambahan menu kopi.
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Cappuccino','Espresso dengan susu steamed dan foam lembut.',20000,'https://images.unsplash.com/photo-1744296357005-817be7239f36?auto=format&fit=crop&w=700&q=85' FROM kategori_menu k WHERE k.nama_kategori='Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Cappuccino') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Caramel Macchiato','Kopi susu dengan sentuhan sirup karamel.',24000,'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=700&q=85' FROM kategori_menu k WHERE k.nama_kategori='Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Caramel Macchiato') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Cold Brew','Kopi seduh dingin dengan rasa halus dan segar.',21000,'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=700&q=85' FROM kategori_menu k WHERE k.nama_kategori='Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Cold Brew') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Vanilla Latte','Latte creamy dengan aroma vanilla.',23000,'https://images.unsplash.com/photo-1744296357005-817be7239f36?auto=format&fit=crop&w=700&q=85' FROM kategori_menu k WHERE k.nama_kategori='Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Vanilla Latte') LIMIT 1;

-- Tambahan minuman non-kopi.
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Strawberry Matcha','Matcha dingin dengan lapisan stroberi.',25000,'https://pepstop.se/cdn/shop/files/Matchapepstop_sommar.jpg?v=1780575447&width=900' FROM kategori_menu k WHERE k.nama_kategori='Non-Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Strawberry Matcha') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Strawberry Smoothie','Minuman stroberi dingin yang segar.',22000,'https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810' FROM kategori_menu k WHERE k.nama_kategori='Non-Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Strawberry Smoothie') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Lemon Tea','Teh dingin dengan lemon segar.',15000,'https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810' FROM kategori_menu k WHERE k.nama_kategori='Non-Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Lemon Tea') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Chocolate Frappe','Minuman cokelat dingin dengan tekstur blended.',24000,'https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810' FROM kategori_menu k WHERE k.nama_kategori='Non-Kopi' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Chocolate Frappe') LIMIT 1;

-- Tambahan makanan dan pastry.
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Chicken Burger','Burger ayam dengan sayuran dan saus khas.',28000,'https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg' FROM kategori_menu k WHERE k.nama_kategori='Makanan' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Chicken Burger') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Club Sandwich','Roti lapis dengan isian sayur dan protein.',26000,'https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg' FROM kategori_menu k WHERE k.nama_kategori='Makanan' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Club Sandwich') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Pizza Mini','Pizza mini dengan topping keju dan sayuran.',25000,'https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg' FROM kategori_menu k WHERE k.nama_kategori='Makanan' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Pizza Mini') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Waffle','Waffle hangat dengan topping buah dan saus.',22000,'https://tb-static.uber.com/prod/image-proc/processed_images/38715084f80b0fbf968fa071c1fcc875/8dc943a74b6bb40c68ebe46123465da2.jpeg' FROM kategori_menu k WHERE k.nama_kategori='Pastry' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Waffle') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Pancake Berry','Pancake lembut dengan buah beri.',24000,'https://tb-static.uber.com/prod/image-proc/processed_images/38715084f80b0fbf968fa071c1fcc875/8dc943a74b6bb40c68ebe46123465da2.jpeg' FROM kategori_menu k WHERE k.nama_kategori='Pastry' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Pancake Berry') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Brownies Cokelat','Brownies cokelat pekat dengan tekstur fudgy.',18000,'https://img.cdn4dd.com/cdn-cgi/image/fit%3Dcontain%2Cformat%3Dauto/https%3A/doordash-static.s3.amazonaws.com/media/store/header/824ff659-e75d-4e8e-b5ac-09ad1e1b9bc2.png' FROM kategori_menu k WHERE k.nama_kategori='Dessert' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Brownies Cokelat') LIMIT 1;
INSERT INTO menu (id_kategori,nama_menu,deskripsi,harga,gambar)
SELECT k.id_kategori,'Chocolate Cake','Potongan cake cokelat dengan lapisan krim.',23000,'https://img.cdn4dd.com/cdn-cgi/image/fit%3Dcontain%2Cformat%3Dauto/https%3A/doordash-static.s3.amazonaws.com/media/store/header/824ff659-e75d-4e8e-b5ac-09ad1e1b9bc2.png' FROM kategori_menu k WHERE k.nama_kategori='Dessert' AND NOT EXISTS(SELECT 1 FROM menu WHERE nama_menu='Chocolate Cake') LIMIT 1;
