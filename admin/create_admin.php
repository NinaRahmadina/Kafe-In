
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$username = 'admin@kafein.test';
$password = 'kafein123';

$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO admin (username, password)
    VALUES (?, ?)
    ON DUPLICATE KEY UPDATE password = VALUES(password)
");

$stmt->execute([$username, $password_hash]);

echo "Akun Admin berhasil dibuat!";
