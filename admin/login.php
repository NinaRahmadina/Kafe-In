<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) {
  header('Location: index.php');
  exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  $username = trim((string)($_POST['username'] ?? ''));
  $password = (string)($_POST['password'] ?? '');
  $stmt = $pdo->prepare('SELECT id_admin, username, password FROM admin WHERE username = ? LIMIT 1');
  $stmt->execute([$username]);
  $admin = $stmt->fetch();
  if ($admin && password_verify($password, $admin['password'])) {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id_admin'];
    $_SESSION['admin_name'] = $admin['username'];
    header('Location: index.php');
    exit;
  }
  $error = 'Username atau password tidak sesuai.';
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin | Kafe-in</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/admin.css">
</head>

<body class="login-body">
  <main class="login-card">
    <a class="brand login-brand" href="../"><span class="brand-mark">k</span><span class="brand-copy"><strong>Kafe-In</strong><small>COFFEE &amp; GOOD MOMENTS</small><em>Secangkir cerita, setiap hari.</em></span></a>
    <div class="login-heading"><span class="eyebrow">SELAMAT DATANG KEMBALI</span>
      <h1>Login Admin</h1>
      <p>Masuk untuk mengelola website Kafe-In.</p>
    </div>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="login-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Username<input type="text" name="username" placeholder="Masukkan username" required autocomplete="username"></label>
      <label>Password<input type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password"></label>
      <button class="btn btn-primary full" type="submit">Login</button>
    </form>
    <a class="back-link" href="../">← Kembali ke halaman pelanggan</a>
  </main>
</body>

</html>