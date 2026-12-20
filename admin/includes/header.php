<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = $currentPage ?? 'dashboard';
$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$flashMessage = get_flash();
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Admin Kafe-in</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/admin.css">
</head>

<body class="admin-body">
  <div class="admin-shell">
    <aside class="sidebar" id="sidebar">
      <a class="brand" href="index.php">
        <span class="brand-mark">k</span>
        <span class="brand-copy"><strong>Kafe-in</strong><small>COFFEE & GOOD MOMENTS</small></span>
      </a>
      <div class="side-caption">MENU UTAMA</div>
      <nav class="side-nav">
        <a class="side-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard"><span class="side-icon">⌂</span>Dashboard</a>
        <a class="side-link <?= in_array($currentPage, ['menu', 'kategori'], true) ? 'active' : '' ?>" href="index.php?page=menu"><span class="side-icon">▦</span>Kelola Menu</a>
        <a class="side-link <?= in_array($currentPage, ['pesanan', 'pembayaran'], true) ? 'active' : '' ?>" href="index.php?page=pesanan"><span class="side-icon">▣</span>Kelola Pesanan</a>
        <a class="side-link <?= $currentPage === 'penjualan' ? 'active' : '' ?>" href="index.php?page=penjualan"><span class="side-icon">▥</span>Laporan</a>
        <a class="side-link <?= $currentPage === 'ulasan' ? 'active' : '' ?>" href="index.php?page=ulasan"><span class="side-icon">☆</span>Kelola Ulasan</a>
      </nav>
      <div class="sidebar-bottom">

        <a class="side-link" href="logout.php"><span class="side-icon">↪</span>Keluar</a>

      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka navigasi">☰</button>
        <div>
          <div class="top-eyebrow">COFFEE &amp; GOOD MOMENTS</div>
          <h1><?= e($pageTitle) ?></h1>
        </div>
        <div class="admin-profile"><span class="profile-avatar"> <?= e(mb_strtoupper(mb_substr($adminName, 0, 1))) ?> </span><span><strong><?= e($adminName) ?></strong><small>Administrator</small></span></div>
      </header>
      <section class="content-area">
        <?php if ($flashMessage): ?>
          <div class="alert <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div>
        <?php endif; ?>