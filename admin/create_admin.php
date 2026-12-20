<?php
require_once __DIR__ . '/includes/bootstrap.php';
$count = (int)$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn();
$message = '';
if ($count > 0) { exit('Akun admin sudah dibuat. Hapus file create_admin.php dari server demi keamanan.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (mb_strlen($username) < 3 || strlen($password) < 8) {
        $message = 'Username minimal 3 karakter dan password minimal 8 karakter.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO admin (username, password) VALUES (?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        $message = 'Akun admin berhasil dibuat. Sekarang hapus file create_admin.php, lalu login.';
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Buat Admin Kafe-in</title><link rel="stylesheet" href="assets/css/admin.css"></head><body class="login-body"><main class="login-card"><div class="login-heading"><span class="eyebrow">PENGATURAN AWAL</span><h1>Buat Akun Admin</h1><p>Halaman ini hanya digunakan sekali untuk membuat akun pertama.</p></div><?php if ($message): ?><div class="alert info"><?= e($message) ?></div><?php endif; ?><form method="post" class="login-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Username<input name="username" required minlength="3"></label><label>Password<input type="password" name="password" required minlength="8"></label><button class="btn btn-primary full">Buat Akun</button></form></main></body></html>
