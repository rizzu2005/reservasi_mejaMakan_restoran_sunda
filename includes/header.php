<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Reservasi Meja Makan</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header style=" position:fixed; top:0; left:0; width:100%; z-index:1000; background-color: #521C0D; color: #F4E7E1; text-align: center; padding: 20px; display: flex; flex-direction: column; justify-content: center; align-items: center;">
  <h1 style="text-align:center; margin-bottom:40px;color : #F4E7E1">Reservasi Meja Makan</h1>
  <nav>
    <?php if (isset($_SESSION['username'])) : ?>
      <?php if (($_SESSION['role'] ?? '') === 'user') : ?>
        <a href="user_dashboard.php" style="color: #F4E7E1;">Dashboard User</a>
      <?php endif; ?>
      <?php if (($_SESSION['role'] ?? '') === 'admin') : ?>
        <a href="admin_dashboard.php" style="color: #F4E7E1;" >Dashboard Admin</a>
      <?php endif; ?>
      <a href="logout.php" style="color: #F4E7E1;">Logout</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
