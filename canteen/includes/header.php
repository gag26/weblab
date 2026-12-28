<?php
// Shared top of every page. $pageTitle must be set before including this file.
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($pageTitle); ?> · College Canteen</title>
  <link rel="stylesheet" href="<?php echo e(url('assets/css/style.css')); ?>">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
  <script>
    // Apply saved theme before paint to avoid a flash of the wrong colours.
    if (localStorage.getItem('canteen_theme') === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  </script>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?php echo e(url('index.php')); ?>">College Canteen</a>
    <nav class="nav">
      <a href="<?php echo e(url('index.php')); ?>">Home</a>
      <?php if (!is_logged_in()): ?>
        <a href="<?php echo e(url('login.php')); ?>">Login</a>
        <a href="<?php echo e(url('register.php')); ?>">Register</a>
      <?php elseif (current_role() === 'staff'): ?>
        <a href="<?php echo e(url('admin/index.php')); ?>">Dashboard</a>
        <a href="<?php echo e(url('admin/orders.php')); ?>">Student Orders</a>
        <a href="<?php echo e(url('admin/menu.php')); ?>">Menu</a>
        <a href="<?php echo e(url('admin/slots.php')); ?>">Slots</a>
        <a href="<?php echo e(url('admin/reports.php')); ?>">Reports</a>
        <form class="inline-form" method="post" action="<?php echo e(url('logout.php')); ?>">
          <?php echo csrf_field(); ?>
          <button type="submit" class="link-btn">Logout</button>
        </form>
      <?php else: ?>
        <a href="<?php echo e(url('student/menu.php')); ?>">Menu</a>
        <a href="<?php echo e(url('student/cart.php')); ?>">Cart (<span id="cartCount">0</span>)</a>
        <a href="<?php echo e(url('student/orders.php')); ?>">My Orders</a>
        <span class="nav-user"><?php echo e($_SESSION['name']); ?></span>
        <form class="inline-form" method="post" action="<?php echo e(url('logout.php')); ?>">
          <?php echo csrf_field(); ?>
          <button type="submit" class="link-btn">Logout</button>
        </form>
      <?php endif; ?>
      <button type="button" class="theme-btn" id="themeToggle">Dark mode</button>
    </nav>
  </header>

  <main class="page">
    <?php if ($flash): ?>
      <div class="alert alert-<?php echo e($flash['type']); ?>"><?php echo e($flash['message']); ?></div>
    <?php endif; ?>
