# Kafe-in

Website pemesanan makanan dan minuman untuk kafe. Pelanggan dapat melihat menu, memesan tanpa login, dan memantau pesanan. Admin mengelola menu, pesanan, pembayaran, laporan penjualan, dan ulasan.

## Fitur

**Pelanggan (tanpa login)**
- Melihat menu, mencari menu, dan menyaring berdasarkan kategori
- Keranjang belanja (tambah, kurangi, hapus menu)
- Pemesanan dengan nama, nomor telepon, dan catatan
- Memilih metode pembayaran: COD, Transfer Bank, E-Wallet / QRIS
- Pajak 10% dihitung otomatis
- Cek status dan riwayat pesanan berdasarkan nomor telepon
- Memberi rating dan ulasan untuk menu yang pernah dipesan

**Admin**
- Login dan logout
- Dashboard ringkasan
- Kelola menu (tambah, ubah, hapus, aktif/nonaktif)
- Kelola kategori
- Kelola pesanan dan ubah status (Diproses, Selesai, Dibatalkan)
- Informasi pembayaran
- Laporan penjualan per periode, grafik, dan cetak
- Kelola ulasan

## Teknologi

- PHP 8.1 atau lebih baru (PDO)
- MySQL
- HTML, CSS, dan JavaScript tanpa framework
- Font Awesome 6.7.2 (CDN)

## Struktur Folder

```
Kafe-In/
├── index.html          Halaman pelanggan
├── style.css           Tampilan halaman pelanggan
├── script.js           Logika halaman pelanggan
├── api.php             API JSON (menu, pesanan, ulasan)
├── database.sql        Skema dan data awal database
├── config/
│   └── db.php          Koneksi database
├── pages/              Halaman ulasan dan status pesanan
├── pelanggan/          Halaman contoh (tidak dipakai)
└── admin/
    ├── index.php       Dashboard dan halaman admin
    ├── login.php       Login admin
    ├── logout.php      Logout admin
    ├── create_admin.php  Pembuat akun admin awal
    ├── includes/       bootstrap.php, header.php, footer.php
    └── assets/         css/admin.css, js/admin.js
```

## Cara Menjalankan

1. Pasang server lokal yang menyediakan Apache, PHP 8.1+, dan MySQL (misalnya XAMPP).
2. Salin folder `Kafe-In` ke folder web server (misalnya `htdocs`).
3. Jalankan Apache dan MySQL.
4. Impor `database.sql` melalui phpMyAdmin atau perintah:
   ```
   mysql -u root < database.sql
   ```
5. Sesuaikan koneksi di `config/db.php` bila perlu. Bawaannya: host `localhost`, database `kafein`, user `root`, tanpa password.
6. Buka di browser:
   - Pelanggan: `http://localhost/Kafe-In/`
   - Admin: `http://localhost/Kafe-In/admin/login.php`

Website harus dibuka lewat server (localhost), bukan dengan membuka `index.html` langsung.

## Akun Admin

Jika akun admin belum ada, buka `http://localhost/Kafe-In/admin/create_admin.php` satu kali. Setelah akun terbentuk, **hapus file `create_admin.php`** karena berisi kredensial awal. Segera ganti password bawaan sebelum website dipublikasikan.

## Database

Database `kafein` memiliki 6 tabel:

| Tabel | Isi |
|---|---|
| `admin` | Akun admin (password disimpan sebagai hash) |
| `kategori_menu` | Kategori menu |
| `menu` | Data menu, harga, gambar, status aktif |
| `pesanan` | Data pelanggan, metode pembayaran, status, dan total |
| `detail_pesanan` | Item pada setiap pesanan |
| `ulasan` | Rating dan ulasan pelanggan |

## Endpoint API

| Endpoint | Metode | Fungsi |
|---|---|---|
| `api.php?action=menu` | GET | Daftar menu aktif |
| `api.php?action=create_order` | POST | Membuat pesanan |
| `api.php?action=orders&phone=...` | GET | Pesanan berdasarkan nomor telepon |
| `api.php?action=reviews` | GET | Daftar ulasan |
| `api.php?action=reviews` | POST | Menyimpan ulasan |

## Keamanan

- Prepared statement PDO pada semua query
- Password admin di-hash dan diperiksa dengan `password_verify`
- Sesi admin dengan token CSRF pada semua form
- Output di-escape untuk mencegah XSS
- Harga dan total pesanan dihitung ulang di server

## Anggota Kelompok

| Nama | NIM |
|---|---|
| Rifky Bintang Adi Seventnovan | 25091397100 |
| Kautsarina | 25091397104 |
| Nina Ernita Rahmadina | 25091397114 |