SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE kafein;

CREATE TABLE `admin` (
  `id_admin` int UNSIGNED NOT NULL,
  `username` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `username`, `password`, `dibuat_pada`) VALUES
(1, 'admin@kafein.test', '$2y$10$np3aiIsoYXFkqsrlU0.D1u.SqfTeURTg0Von4SaQisPhrIkqx5f5q', '2026-12-16 08:11:48');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` bigint UNSIGNED NOT NULL,
  `id_pesanan` bigint UNSIGNED NOT NULL,
  `id_menu` int UNSIGNED DEFAULT NULL,
  `nama_menu` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga_satuan` int UNSIGNED NOT NULL,
  `jumlah` smallint UNSIGNED NOT NULL,
  `subtotal` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kategori_menu`
--

CREATE TABLE `kategori_menu` (
  `id_kategori` int UNSIGNED NOT NULL,
  `nama_kategori` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_menu`
--

INSERT INTO `kategori_menu` (`id_kategori`, `nama_kategori`) VALUES
(3, 'Camilan'),
(9, 'Dessert'),
(1, 'Kopi'),
(7, 'Makanan'),
(2, 'Non-Kopi'),
(8, 'Pastry');

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id_menu` int UNSIGNED NOT NULL,
  `id_kategori` int UNSIGNED DEFAULT NULL,
  `nama_menu` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga` int UNSIGNED NOT NULL,
  `gambar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `id_kategori`, `nama_menu`, `deskripsi`, `harga`, `gambar`, `aktif`, `dibuat_pada`) VALUES
(1, 1, 'Kopi Latte', 'Espresso lembut dengan susu creamy.', 18000, 'https://images.unsplash.com/photo-1744296357005-817be7239f36?auto=format&fit=crop&w=700&q=85', 1, '2026-12-15 16:16:09'),
(2, 1, 'Es Kopi Susu', 'Kopi susu segar dengan gula aren.', 16000, 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=700&q=85', 1, '2026-12-15 16:16:09'),
(3, 1, 'Americano', 'Espresso dengan rasa tegas.', 14000, 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=700&q=85', 1, '2026-12-15 16:16:09'),
(4, 2, 'Matcha Latte', 'Matcha lembut dengan susu segar.', 22000, 'https://pepstop.se/cdn/shop/files/Matchapepstop_sommar.jpg?v=1780575447&width=900', 1, '2026-12-15 16:16:09'),
(5, 2, 'Chocolate Milk', 'Cokelat creamy untuk teman santai.', 19000, 'https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810', 1, '2026-12-15 16:16:09'),
(6, 3, 'Roti Bakar Cokelat', 'Roti hangat dengan cokelat lumer.', 12000, 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=700&q=85', 1, '2026-12-15 16:16:10'),
(7, 3, 'Croissant', 'Pastry renyah dengan lapisan buttery.', 15000, 'https://tb-static.uber.com/prod/image-proc/processed_images/38715084f80b0fbf968fa071c1fcc875/8dc943a74b6bb40c68ebe46123465da2.jpeg', 1, '2026-12-15 16:16:10'),
(8, 3, 'Kentang Goreng', 'Camilan gurih untuk menemani kopi.', 17000, 'https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg', 1, '2026-12-15 16:16:10'),
(9, 1, 'Cappuccino', 'Espresso dengan susu steamed dan foam lembut.', 20000, 'https://images.unsplash.com/photo-1744296357005-817be7239f36?auto=format&fit=crop&w=700&q=85', 1, '2026-12-20 06:07:30'),
(10, 1, 'Caramel Macchiato', 'Kopi susu dengan sentuhan sirup karamel.', 24000, 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=700&q=85', 1, '2026-12-20 06:07:30'),
(11, 1, 'Cold Brew', 'Kopi seduh dingin dengan rasa halus dan segar.', 21000, 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=700&q=85', 1, '2026-12-20 06:07:30'),
(12, 1, 'Vanilla Latte', 'Latte creamy dengan aroma vanilla.', 23000, 'https://images.unsplash.com/photo-1744296357005-817be7239f36?auto=format&fit=crop&w=700&q=85', 1, '2026-12-20 06:07:30'),
(13, 2, 'Strawberry Matcha', 'Matcha dingin dengan lapisan stroberi.', 25000, 'https://pepstop.se/cdn/shop/files/Matchapepstop_sommar.jpg?v=1780575447&width=900', 1, '2026-12-20 06:07:31'),
(14, 2, 'Strawberry Smoothie', 'Minuman stroberi dingin yang segar.', 22000, 'https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810', 1, '2026-12-20 06:07:31'),
(15, 2, 'Lemon Tea', 'Teh dingin dengan lemon segar.', 15000, 'https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810', 1, '2026-12-20 06:07:31'),
(16, 2, 'Chocolate Frappe', 'Minuman cokelat dingin dengan tekstur blended.', 24000, 'https://ijavacafe.com/pluto-images/funnel/images/5e28f7da-387c-4dc7-a1d0-5023b5fb8a82?fit=cover&w=810', 1, '2026-12-20 06:07:31'),
(17, 7, 'Chicken Burger', 'Burger ayam dengan sayuran dan saus khas.', 28000, 'https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg', 1, '2026-12-20 06:07:31'),
(18, 7, 'Club Sandwich', 'Roti lapis dengan isian sayur dan protein.', 26000, 'https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg', 1, '2026-12-20 06:07:31'),
(19, 7, 'Pizza Mini', 'Pizza mini dengan topping keju dan sayuran.', 25000, 'https://b.zmtcdn.com/data/pictures/4/22591574/6a14ff8e5546017af39054196f4a36f5_o2_featured_v2.jpg', 1, '2026-12-20 06:07:31'),
(20, 8, 'Waffle', 'Waffle hangat dengan topping buah dan saus.', 22000, 'https://tb-static.uber.com/prod/image-proc/processed_images/38715084f80b0fbf968fa071c1fcc875/8dc943a74b6bb40c68ebe46123465da2.jpeg', 1, '2026-12-20 06:07:31'),
(21, 8, 'Pancake Berry', 'Pancake lembut dengan buah beri.', 24000, 'https://tb-static.uber.com/prod/image-proc/processed_images/38715084f80b0fbf968fa071c1fcc875/8dc943a74b6bb40c68ebe46123465da2.jpeg', 1, '2026-12-20 06:07:31'),
(22, 9, 'Brownies Cokelat', 'Brownies cokelat pekat dengan tekstur fudgy.', 18000, 'https://img.cdn4dd.com/cdn-cgi/image/fit%3Dcontain%2Cformat%3Dauto/https%3A/doordash-static.s3.amazonaws.com/media/store/header/824ff659-e75d-4e8e-b5ac-09ad1e1b9bc2.png', 1, '2026-12-20 06:07:31'),
(23, 9, 'Chocolate Cake', 'Potongan cake cokelat dengan lapisan krim.', 23000, 'https://img.cdn4dd.com/cdn-cgi/image/fit%3Dcontain%2Cformat%3Dauto/https%3A/doordash-static.s3.amazonaws.com/media/store/header/824ff659-e75d-4e8e-b5ac-09ad1e1b9bc2.png', 1, '2026-12-20 06:07:31');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` bigint UNSIGNED NOT NULL,
  `kode_pesanan` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_pelanggan` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_telepon` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `metode_pembayaran` enum('COD','Transfer Bank','E-Wallet / QRIS') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'COD',
  `status` enum('Diproses','Selesai','Dibatalkan') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diproses',
  `subtotal` int UNSIGNED NOT NULL,
  `pajak` int UNSIGNED NOT NULL DEFAULT '0',
  `total` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ulasan`
--

CREATE TABLE `ulasan` (
  `id_ulasan` bigint UNSIGNED NOT NULL,
  `nama` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `isi_ulasan` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_menu` (`id_menu`),
  ADD KEY `idx_detail_order` (`id_pesanan`);

--
-- Indexes for table `kategori_menu`
--
ALTER TABLE `kategori_menu`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`),
  ADD KEY `fk_menu_kategori` (`id_kategori`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD KEY `idx_pesanan_telepon` (`no_telepon`),
  ADD KEY `idx_pesanan_status` (`status`);

--
-- Indexes for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id_ulasan`),
  ADD KEY `idx_ulasan_tanggal` (`dibuat_pada`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kategori_menu`
--
ALTER TABLE `kategori_menu`
  MODIFY `id_kategori` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id_menu` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id_ulasan` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `menu`
--
ALTER TABLE `menu`
  ADD CONSTRAINT `fk_menu_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_menu` (`id_kategori`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
