<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if (!empty($_SESSION["csrf_token"])): ?>
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
  <?php endif; ?>
  <title>practice fetch</title>
  <link rel="stylesheet" href="assets/css/all.min.css">
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body dir="ltr">
  <nav class="navbar navbar-expand sticky-top site-navbar border-bottom">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.php" aria-label="AUTOHAUS">
        <span class="brand-mark d-inline-flex align-items-center justify-content-center rounded-2"></span>
        <span class="brand-name">shop</span>
      </a>
      <div class="navbar-nav flex-row align-items-center gap-2 gap-sm-3 ms-auto me-3">
        <a class="nav-link px-1" href="index.php">product</a>
        <a class="nav-link px-1" href="register.php">register</a>
        <?php if (isset($_SESSION["username"])): ?>
          <a class="nav-link px-1" href="dashboard.php" id="currentUsername">
            <?= htmlspecialchars($_SESSION["username"], ENT_QUOTES, "UTF-8") ?>
          </a>
          <a class="nav-link px-1" href="logout.php">logout</a>
        <?php else: ?>
          <a class="nav-link px-1" href="login.php">log in</a>
        <?php endif; ?>
        <i class="fa-solid fa-cart-shopping"></i>
        <span class="badge bg-danger me-2" id="cartCount">0</span>
      </div>
    </div>
  </nav>
