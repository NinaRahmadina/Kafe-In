<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$page = (string)($_GET['page'] ?? 'dashboard');
$allowed = ['dashboard', 'menu', 'kategori', 'pesanan', 'pembayaran', 'penjualan', 'ulasan'];
if (!in_array($page, $allowed, true)) $page = 'dashboard';

// Semua perubahan data diproses di sini menggunakan prepared statement dan token CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'save_menu') {
            $id = (int)($_POST['id_menu'] ?? 0);
            $name = trim((string)($_POST['nama_menu'] ?? ''));
            $description = trim((string)($_POST['deskripsi'] ?? ''));
            $price = (int)($_POST['harga'] ?? 0);
            $category = (int)($_POST['id_kategori'] ?? 0);
            $image = trim((string)($_POST['gambar'] ?? ''));
            if ($name === '' || $price < 0) throw new RuntimeException('Nama menu wajib diisi dan harga tidak boleh negatif.');
            if ($category > 0) {
                $q = $pdo->prepare('SELECT COUNT(*) FROM kategori_menu WHERE id_kategori=?');
                $q->execute([$category]);
                if (!(int)$q->fetchColumn()) throw new RuntimeException('Kategori tidak ditemukan.');
            }
            if ($id > 0) {
                $q = $pdo->prepare('UPDATE menu SET nama_menu=?,deskripsi=?,harga=?,id_kategori=?,gambar=? WHERE id_menu=?');
                $q->execute([$name, $description, $price, $category ?: null, $image ?: null, $id]);
                flash('success', 'Data menu berhasil diperbarui.');
            } else {
                $q = $pdo->prepare('INSERT INTO menu (nama_menu,deskripsi,harga,id_kategori,gambar,aktif) VALUES (?,?,?,?,?,1)');
                $q->execute([$name, $description, $price, $category ?: null, $image ?: null]);
                flash('success', 'Menu baru berhasil ditambahkan.');
            }
            redirect_page('menu');
        }
        if ($action === 'delete_menu') {
            $q = $pdo->prepare('DELETE FROM menu WHERE id_menu=?');
            $q->execute([(int)$_POST['id_menu']]);
            flash('success', 'Menu berhasil dihapus.');
            redirect_page('menu');
        }
        if ($action === 'toggle_menu') {
            $q = $pdo->prepare('UPDATE menu SET aktif=IF(aktif=1,0,1) WHERE id_menu=?');
            $q->execute([(int)$_POST['id_menu']]);
            flash('success', 'Status ketersediaan menu diperbarui.');
            redirect_page('menu');
        }
        if ($action === 'save_category') {
            $id = (int)($_POST['id_kategori'] ?? 0);
            $name = trim((string)($_POST['nama_kategori'] ?? ''));
            if ($name === '') throw new RuntimeException('Nama kategori wajib diisi.');
            if ($id) {
                $q = $pdo->prepare('UPDATE kategori_menu SET nama_kategori=? WHERE id_kategori=?');
                $q->execute([$name, $id]);
                flash('success', 'Kategori berhasil diperbarui.');
            } else {
                $q = $pdo->prepare('INSERT INTO kategori_menu (nama_kategori) VALUES (?)');
                $q->execute([$name]);
                flash('success', 'Kategori berhasil ditambahkan.');
            }
            redirect_page('kategori');
        }
        if ($action === 'delete_category') {
            $q = $pdo->prepare('DELETE FROM kategori_menu WHERE id_kategori=?');
            $q->execute([(int)$_POST['id_kategori']]);
            flash('success', 'Kategori dihapus. Menu yang sebelumnya memakai kategori ini tetap tersimpan tanpa kategori.');
            redirect_page('kategori');
        }
        if ($action === 'update_order_status') {
            $status = (string)($_POST['status'] ?? '');
            if (!in_array($status, ['Diproses', 'Selesai', 'Dibatalkan'], true)) throw new RuntimeException('Status pesanan tidak valid.');
            $q = $pdo->prepare('UPDATE pesanan SET status=? WHERE id_pesanan=?');
            $q->execute([$status, (int)$_POST['id_pesanan']]);
            flash('success', 'Status pesanan berhasil diperbarui.');
            redirect_page('pesanan');
        }
        if ($action === 'delete_review') {
            $q = $pdo->prepare('DELETE FROM ulasan WHERE id_ulasan=?');
            $q->execute([(int)$_POST['id_ulasan']]);
            flash('success', 'Ulasan berhasil dihapus.');
            redirect_page('ulasan');
        }
    } catch (PDOException $ex) {
        $msg = $ex->getCode() === '23000' ? 'Data tidak dapat disimpan karena nama sudah digunakan atau masih memiliki relasi.' : 'Terjadi kesalahan database. Periksa struktur tabel dan koneksi.';
        flash('error', $msg);
        redirect_page($page);
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect_page($page);
    }
}

$titles = ['dashboard' => 'Dashboard', 'menu' => 'Kelola Menu', 'kategori' => 'Kelola Kategori', 'pesanan' => 'Kelola Pesanan', 'pembayaran' => 'Informasi Pembayaran', 'penjualan' => 'Laporan Penjualan', 'ulasan' => 'Kelola Ulasan'];
$pageTitle = $titles[$page];
$currentPage = $page;
require __DIR__ . '/includes/header.php';

if ($page === 'dashboard') {
    $totalMenu = (int)$pdo->query('SELECT COUNT(*) FROM menu')->fetchColumn();
    $totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM pesanan WHERE DATE(dibuat_pada)=CURDATE()')->fetchColumn();
    $pending = (int)$pdo->query("SELECT COUNT(*) FROM ulasan WHERE DATE(dibuat_pada)>=DATE_SUB(CURDATE(),INTERVAL 7 DAY)")->fetchColumn();
    $sales = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM pesanan WHERE status='Selesai' AND YEAR(dibuat_pada)=YEAR(CURDATE()) AND MONTH(dibuat_pada)=MONTH(CURDATE())")->fetchColumn();
    $recent = $pdo->query('SELECT id_pesanan,kode_pesanan,nama_pelanggan,total,status,dibuat_pada FROM pesanan ORDER BY dibuat_pada DESC LIMIT 5')->fetchAll();
    $daily = $pdo->query("SELECT DATE(dibuat_pada) tanggal, COALESCE(SUM(total),0) total FROM pesanan WHERE status='Selesai' AND DATE(dibuat_pada)>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(dibuat_pada)")->fetchAll();
    $dailyMap = [];
    foreach ($daily as $d) {
        $dailyMap[$d['tanggal']] = (float)$d['total'];
    }
    $dailyValues = [];
    for ($i = 6; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime('-' . $i . ' days'));
        $dailyValues[] = ['label' => date('D', strtotime($day)), 'value' => $dailyMap[$day] ?? 0];
    }
    $dailyMax = max(array_column($dailyValues, 'value')) ?: 1;
?>
    <div class="welcome-row">
        <div><span class="eyebrow">RINGKASAN AKTIVITAS</span>
            <h2>Selamat datang di Kafe-in</h2>
            <p>Pantau menu, pesanan, dan aktivitas kafe melalui halaman admin.</p>
        </div><a class="btn btn-primary" href="index.php?page=menu">+ Tambah Menu</a>
    </div>
    <div class="stats-grid">
        <article class="stat-card"><span class="stat-icon mint">▦</span><span class="stat-label">Total Menu</span><strong><?= $totalMenu ?></strong><small>Menu terdaftar</small></article>
        <article class="stat-card"><span class="stat-icon pale">▣</span><span class="stat-label">Pesanan Hari Ini</span><strong><?= $totalOrders ?></strong><small>Pesanan masuk hari ini</small></article>
        <article class="stat-card"><span class="stat-icon amber">☆</span><span class="stat-label">Ulasan Baru</span><strong><?= $pending ?></strong><small>Ulasan 7 hari terakhir</small></article>
        <article class="stat-card"><span class="stat-icon green">↗</span><span class="stat-label">Total Penjualan</span><strong><?= rupiah($sales) ?></strong><small>Penjualan bulan ini</small></article>
    </div>
    <div class="dashboard-grid">
        <section class="panel chart-panel">
            <div class="panel-heading">
                <div>
                    <h3>Grafik Penjualan 7 Hari Terakhir</h3>
                    <p>Akumulasi pesanan yang telah selesai.</p>
                </div><span class="chart-period">7 Hari</span>
            </div>
            <div class="bar-chart" role="img" aria-label="Grafik penjualan tujuh hari terakhir">
                <?php foreach ($dailyValues as $point): $height = max(4, ($point['value'] / $dailyMax) * 100); ?>
                    <div class="bar-column"><span class="bar-value"><?= $point['value'] > 0 ? e(number_format($point['value'] / 1000, 0, ',', '.')) . 'k' : '-' ?></span>
                        <div class="bar-track"><i style="height:<?= (float)$height ?>%"></i></div><span class="bar-label"><?= e($point['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="panel recent-panel">
            <div class="panel-heading">
                <div>
                    <h3>Pesanan Terbaru</h3>
                    <p>Pesanan yang terakhir masuk.</p>
                </div><a class="text-link" href="index.php?page=pesanan">Lihat Semua →</a>
            </div>
            <?php if (!$recent): ?><div class="empty-state">Belum ada pesanan yang masuk.</div><?php else: ?><div class="recent-list"><?php foreach ($recent as $r): ?><article class="recent-item"><span class="recent-order-icon">▣</span>
                            <div class="recent-order-copy"><strong><?= e($r['kode_pesanan']) ?></strong><small><?= e($r['nama_pelanggan']) ?> · <?= e(date('H:i', strtotime($r['dibuat_pada']))) ?></small></div><span class="status <?= $r['status'] === 'Selesai' ? 'done' : ($r['status'] === 'Dibatalkan' ? 'cancel' : 'process') ?>"><?= e($r['status']) ?></span>
                        </article><?php endforeach; ?></div><?php endif; ?>
        </section>
    </div>
<?php
}

if ($page === 'menu') {
    $edit = null;
    if (isset($_GET['edit'])) {
        $q = $pdo->prepare('SELECT * FROM menu WHERE id_menu=?');
        $q->execute([(int)$_GET['edit']]);
        $edit = $q->fetch() ?: null;
    }
    $categories = $pdo->query('SELECT * FROM kategori_menu ORDER BY nama_kategori')->fetchAll();
    $menus = $pdo->query('SELECT m.*,k.nama_kategori FROM menu m LEFT JOIN kategori_menu k ON k.id_kategori=m.id_kategori ORDER BY m.id_menu DESC')->fetchAll();
?>
    <div class="page-intro">
        <div><span class="eyebrow">DATA PRODUK</span>
            <h2>Kelola Menu</h2>
            <p>Atur daftar menu, harga, gambar, dan kategori produk.</p>
        </div><a class="btn btn-primary" href="index.php?page=kategori">Kelola Kategori</a>
    </div>
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <h3><?= $edit ? 'Edit Menu' : 'Tambah Menu' ?></h3>
                <p>Lengkapi informasi menu di bawah ini.</p>
            </div>
        </div>
        <form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_menu"><input type="hidden" name="id_menu" value="<?= e($edit['id_menu'] ?? 0) ?>">
            <label>Nama Menu<input name="nama_menu" required maxlength="120" value="<?= e($edit['nama_menu'] ?? '') ?>" placeholder="Contoh: Es Kopi Susu"></label>
            <label>Kategori<select name="id_kategori">
                    <option value="0">Pilih kategori</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id_kategori'] ?>" <?= (int)($edit['id_kategori'] ?? 0) === (int)$c['id_kategori'] ? 'selected' : '' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?>
                </select></label>
            <label>Harga (Rp)<input type="number" name="harga" min="0" required value="<?= e($edit['harga'] ?? '') ?>" placeholder="18000"></label>
            <label>Alamat Gambar<input name="gambar" maxlength="255" value="<?= e($edit['gambar'] ?? '') ?>" placeholder="assets/images/kopi-latte.jpg"></label>
            <label class="span-2">Deskripsi<textarea name="deskripsi" rows="3" maxlength="255" placeholder="Deskripsi singkat menu"><?= e($edit['deskripsi'] ?? '') ?></textarea></label>
            <div class="form-actions span-2"><button class="btn btn-primary" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan Menu' ?></button><?php if ($edit): ?><a class="btn btn-light" href="index.php?page=menu">Batal</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar Menu</h3>
                <p><?= count($menus) ?> menu terdaftar.</p>
            </div><input class="table-search" type="search" placeholder="Cari menu..." data-table-search="menu-table">
        </div>
        <div class="table-wrap">
            <table id="menu-table">
                <thead>
                    <tr>
                        <th>Gambar</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Ketersediaan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($menus as $m): ?><tr>
                            <td><?php if (!empty($m['gambar'])): ?><img class="menu-thumb" src="<?= e($m['gambar']) ?>" alt="<?= e($m['nama_menu']) ?>" loading="lazy" onerror="this.style.display='none'"><?php else: ?><span class="menu-thumb-placeholder">☕</span><?php endif; ?></td>
                            <td class="strong"><?= e($m['nama_menu']) ?><small class="subcell"><?= e($m['deskripsi']) ?></small></td>
                            <td><?= e($m['nama_kategori'] ?? 'Tanpa kategori') ?></td>
                            <td><?= rupiah($m['harga']) ?></td>
                            <td><span class="status <?= $m['aktif'] ? 'done' : 'cancel' ?>"><?= $m['aktif'] ? 'Tersedia' : 'Nonaktif' ?></span></td>
                            <td>
                                <div class="actions"><a class="btn-mini" href="index.php?page=menu&edit=<?= (int)$m['id_menu'] ?>">Edit</a>
                                    <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_menu"><input type="hidden" name="id_menu" value="<?= (int)$m['id_menu'] ?>"><button class="btn-mini" type="submit"><?= $m['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                                    <form method="post" onsubmit="return confirm('Hapus menu ini?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_menu"><input type="hidden" name="id_menu" value="<?= (int)$m['id_menu'] ?>"><button class="btn-mini danger" type="submit">Hapus</button></form>
                                </div>
                            </td>
                        </tr><?php endforeach; ?><?php if (!$menus): ?><tr>
                            <td colspan="5" class="empty-cell">Belum ada data menu.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </section>
<?php
}

if ($page === 'kategori') {
    $edit = null;
    if (isset($_GET['edit'])) {
        $q = $pdo->prepare('SELECT * FROM kategori_menu WHERE id_kategori=?');
        $q->execute([(int)$_GET['edit']]);
        $edit = $q->fetch() ?: null;
    }
    $cats = $pdo->query('SELECT k.*,COUNT(m.id_menu) jumlah_menu FROM kategori_menu k LEFT JOIN menu m ON m.id_kategori=k.id_kategori GROUP BY k.id_kategori ORDER BY k.nama_kategori')->fetchAll();
?>
    <div class="page-intro">
        <div><span class="eyebrow">PENGELOMPOKAN PRODUK</span>
            <h2>Kelola Kategori</h2>
            <p>Atur kategori agar pelanggan lebih mudah menemukan menu.</p>
        </div>
    </div>
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <h3><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
                <p>Nama kategori akan digunakan pada katalog pelanggan.</p>
            </div>
        </div>
        <form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_category"><input type="hidden" name="id_kategori" value="<?= e($edit['id_kategori'] ?? 0) ?>"><input name="nama_kategori" required maxlength="60" value="<?= e($edit['nama_kategori'] ?? '') ?>" placeholder="Contoh: Kopi"><button class="btn btn-primary"><?= $edit ? 'Simpan' : 'Tambah Kategori' ?></button><?php if ($edit): ?><a class="btn btn-light" href="index.php?page=kategori">Batal</a><?php endif; ?></form>
    </section>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar Kategori</h3>
                <p><?= count($cats) ?> kategori terdaftar.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Jumlah Menu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($cats as $c): ?><tr>
                            <td class="strong"><?= e($c['nama_kategori']) ?></td>
                            <td><?= (int)$c['jumlah_menu'] ?> menu</td>
                            <td>
                                <div class="actions"><a class="btn-mini" href="index.php?page=kategori&edit=<?= (int)$c['id_kategori'] ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Hapus kategori ini?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_category"><input type="hidden" name="id_kategori" value="<?= (int)$c['id_kategori'] ?>"><button class="btn-mini danger">Hapus</button></form>
                                </div>
                            </td>
                        </tr><?php endforeach; ?><?php if (!$cats): ?><tr>
                            <td colspan="3" class="empty-cell">Belum ada kategori.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </section>
<?php
}

if ($page === 'pesanan') {
    $orders = $pdo->query('SELECT * FROM pesanan ORDER BY dibuat_pada DESC')->fetchAll();
?>
    <div class="page-intro">
        <div><span class="eyebrow">TRANSAKSI PELANGGAN</span>
            <h2>Kelola Pesanan</h2>
            <p>Pantau pesanan pelanggan dan perbarui statusnya.</p>
        </div><a class="btn btn-light" href="index.php?page=pembayaran">Informasi Pembayaran</a>
    </div>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Semua Pesanan</h3>
                <p><?= count($orders) ?> pesanan tercatat.</p>
            </div><input class="table-search" type="search" placeholder="Cari nomor pesanan..." data-table-search="orders-table">
        </div>
        <div class="table-wrap">
            <table id="orders-table">
                <thead>
                    <tr>
                        <th>Kode / Pelanggan</th>
                        <th>Kontak</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Ubah Status</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($orders as $o): ?><tr>
                            <td class="strong"><?= e($o['kode_pesanan']) ?><small class="subcell"><?= e($o['nama_pelanggan']) ?></small></td>
                            <td><?= e($o['no_telepon']) ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($o['dibuat_pada']))) ?></td>
                            <td><?= rupiah($o['total']) ?></td>
                            <td><span class="status <?= $o['status'] === 'Selesai' ? 'done' : ($o['status'] === 'Dibatalkan' ? 'cancel' : 'process') ?>"><?= e($o['status']) ?></span></td>
                            <td>
                                <form method="post" class="status-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_order_status"><input type="hidden" name="id_pesanan" value="<?= (int)$o['id_pesanan'] ?>"><select name="status">
                                        <option <?= $o['status'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                        <option <?= $o['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        <option <?= $o['status'] === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                                    </select><button class="btn-mini" type="submit">Simpan</button></form>
                            </td>
                        </tr><?php endforeach; ?><?php if (!$orders): ?><tr>
                            <td colspan="6" class="empty-cell">Belum ada pesanan masuk.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </section>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Detail Item Pesanan</h3>
                <p>Rincian menu dari setiap pesanan.</p>
            </div>
        </div><?php foreach ($orders as $o): $q = $pdo->prepare('SELECT nama_menu,harga_satuan,jumlah,subtotal FROM detail_pesanan WHERE id_pesanan=?');
                    $q->execute([$o['id_pesanan']]);
                    $items = $q->fetchAll(); ?><div class="order-detail-row">
                <div><strong><?= e($o['kode_pesanan']) ?></strong><small><?= e($o['nama_pelanggan']) ?> · <?= e($o['catatan'] ?: 'Tanpa catatan') ?></small></div>
                <div class="order-item-list"><?php foreach ($items as $it): ?><span><?= e($it['nama_menu']) ?> × <?= (int)$it['jumlah'] ?> <b><?= rupiah($it['subtotal']) ?></b></span><?php endforeach; ?></div>
            </div><?php endforeach; ?><?php if (!$orders): ?><div class="empty-state">Belum ada rincian pesanan.</div><?php endif; ?>
    </section>
<?php
}

if ($page === 'pembayaran') {
    $payments = $pdo->query('SELECT id_pesanan,kode_pesanan,nama_pelanggan,metode_pembayaran,subtotal,pajak,total,status,dibuat_pada FROM pesanan ORDER BY dibuat_pada DESC')->fetchAll();
?>
    <div class="page-intro">
        <div><span class="eyebrow">RINCIAN TRANSAKSI</span>
            <h2>Informasi Pembayaran</h2>
            <p>Informasi metode pembayaran dan nominal yang tercatat pada pesanan.</p>
        </div>
    </div>
    <div class="notice-box">Catatan: pada database pelanggan saat ini, metode pembayaran dan nominal disimpan pada tabel <b>pesanan</b>. Belum ada tabel pembayaran terpisah atau verifikasi otomatis payment gateway.</div>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th>Subtotal</th>
                        <th>Pajak</th>
                        <th>Total</th>
                        <th>Status Pesanan</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($payments as $p): ?><tr>
                            <td class="strong"><?= e($p['kode_pesanan']) ?></td>
                            <td><?= e($p['nama_pelanggan']) ?></td>
                            <td><?= e($p['metode_pembayaran']) ?></td>
                            <td><?= rupiah($p['subtotal']) ?></td>
                            <td><?= rupiah($p['pajak']) ?></td>
                            <td class="strong"><?= rupiah($p['total']) ?></td>
                            <td><span class="status <?= $p['status'] === 'Selesai' ? 'done' : 'process' ?>"><?= e($p['status']) ?></span></td>
                        </tr><?php endforeach; ?><?php if (!$payments): ?><tr>
                            <td colspan="7" class="empty-cell">Belum ada data pembayaran.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </section>
<?php
}

if ($page === 'penjualan') {
    $start = (string)($_GET['mulai'] ?? date('Y-m-01'));
    $end = (string)($_GET['akhir'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = date('Y-m-01');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) $end = date('Y-m-d');
    $q = $pdo->prepare("SELECT COUNT(*) jumlah_pesanan,COALESCE(SUM(total),0) total_penjualan FROM pesanan WHERE status='Selesai' AND DATE(dibuat_pada) BETWEEN ? AND ?");
    $q->execute([$start, $end]);
    $summary = $q->fetch();
    $q = $pdo->prepare("SELECT COALESCE(SUM(dp.jumlah),0) FROM detail_pesanan dp JOIN pesanan p ON p.id_pesanan=dp.id_pesanan WHERE p.status='Selesai' AND DATE(p.dibuat_pada) BETWEEN ? AND ?");
    $q->execute([$start, $end]);
    $totalItems = (int)$q->fetchColumn();
    $q = $pdo->prepare("SELECT kode_pesanan,nama_pelanggan,total,dibuat_pada FROM pesanan WHERE status='Selesai' AND DATE(dibuat_pada) BETWEEN ? AND ? ORDER BY dibuat_pada DESC");
    $q->execute([$start, $end]);
    $rows = $q->fetchAll();
    $monthly = $pdo->query("SELECT DATE_FORMAT(dibuat_pada,'%Y-%m') bulan,COALESCE(SUM(total),0) total FROM pesanan WHERE status='Selesai' AND dibuat_pada>=DATE_SUB(CURDATE(),INTERVAL 5 MONTH) GROUP BY DATE_FORMAT(dibuat_pada,'%Y-%m') ORDER BY bulan")->fetchAll();
    $monthMax = max(array_map(fn($x) => (float)$x['total'], $monthly ?: [['total' => 0]])) ?: 1;
?>
    <div class="page-intro">
        <div><span class="eyebrow">RINGKASAN PENDAPATAN</span>
            <h2>Laporan Penjualan</h2>
            <p>Laporan dihitung dari pesanan dengan status Selesai.</p>
        </div>
    </div>
    <section class="panel form-panel">
        <form method="get" class="filter-form"><input type="hidden" name="page" value="penjualan"><label>Dari tanggal<input type="date" name="mulai" value="<?= e($start) ?>"></label><label>Sampai tanggal<input type="date" name="akhir" value="<?= e($end) ?>"></label><button class="btn btn-primary">Tampilkan Laporan</button></form>
    </section>
    <div class="stats-grid report-stats">
        <article class="stat-card"><span class="stat-icon mint">▣</span><span class="stat-label">Total Transaksi</span><strong><?= (int)$summary['jumlah_pesanan'] ?></strong><small>Pesanan selesai</small></article>
        <article class="stat-card"><span class="stat-icon mint">▤</span><span class="stat-label">Total Pendapatan</span><strong><?= rupiah($summary['total_penjualan']) ?></strong><small>Periode terpilih</small></article>
        <article class="stat-card"><span class="stat-icon mint">▦</span><span class="stat-label">Total Item</span><strong><?= $totalItems ?></strong><small>Item pada pesanan selesai</small></article>
    </div>
    <section class="panel chart-panel report-chart">
        <div class="panel-heading">
            <div>
                <h3>Grafik Penjualan Bulanan</h3>
                <p>Ringkasan pendapatan dari transaksi selesai.</p>
            </div>
        </div>
        <?php if (!$monthly): ?><div class="empty-state">Belum ada data penjualan untuk ditampilkan.</div><?php else: ?><div class="bar-chart monthly-chart" role="img" aria-label="Grafik penjualan bulanan"><?php foreach ($monthly as $point): $height = max(4, ((float)$point['total'] / $monthMax) * 100); ?><div class="bar-column"><span class="bar-value"><?= e(number_format((float)$point['total'] / 1000000, 1, ',', '.')) ?> jt</span>
                        <div class="bar-track"><i style="height:<?= (float)$height ?>%"></i></div><span class="bar-label"><?= e(date('M Y', strtotime($point['bulan'] . '-01'))) ?></span>
                    </div><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Rincian Penjualan</h3>
                <p>Daftar transaksi selesai pada periode yang dipilih.</p>
            </div><button class="btn btn-light" type="button" onclick="window.print()">Cetak Laporan</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($rows as $i => $r): ?><tr>
                            <td><?= $i + 1 ?></td>
                            <td class="strong"><?= e($r['kode_pesanan']) ?></td>
                            <td><?= e($r['nama_pelanggan']) ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($r['dibuat_pada']))) ?></td>
                            <td><?= rupiah($r['total']) ?></td>
                        </tr><?php endforeach; ?><?php if (!$rows): ?><tr>
                            <td colspan="5" class="empty-cell">Tidak ada penjualan selesai pada periode ini.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </section>
<?php
}

if ($page === 'ulasan') {
    $reviews = $pdo->query('SELECT * FROM ulasan ORDER BY dibuat_pada DESC')->fetchAll();
?>
    <div class="page-intro">
        <div><span class="eyebrow">MASUKAN PELANGGAN</span>
            <h2>Ulasan Pelanggan</h2>
            <p>Lihat ulasan yang dikirim melalui halaman pelanggan.</p>
        </div>
    </div>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar Ulasan</h3>
                <p><?= count($reviews) ?> ulasan tersimpan.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Rating</th>
                        <th>Ulasan</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($reviews as $r): ?><tr>
                            <td class="strong"><?= e($r['nama']) ?></td>
                            <td class="rating"><?= str_repeat('★', (int)$r['rating']) ?><span><?= str_repeat('☆', 5 - (int)$r['rating']) ?></span></td>
                            <td class="review-text"><?= e($r['isi_ulasan']) ?></td>
                            <td><?= e(date('d/m/Y', strtotime($r['dibuat_pada']))) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Hapus ulasan ini?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_review"><input type="hidden" name="id_ulasan" value="<?= (int)$r['id_ulasan'] ?>"><button class="btn-mini danger">Hapus</button></form>
                            </td>
                        </tr><?php endforeach; ?><?php if (!$reviews): ?><tr>
                            <td colspan="5" class="empty-cell">Belum ada ulasan pelanggan.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </section>
<?php
}
require __DIR__ . '/includes/footer.php';
