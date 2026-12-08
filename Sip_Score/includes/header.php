<?php
/**
 * Shared Header Layout (Minimalist Black & Off-White Pill Navbar)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Sip Score — Cafe, Coffee & Food Rating System';
$activeNav = $activeNav ?? '';
$user      = current_user();
$flash     = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="top-nav-wrap">
    <div class="container">
      <nav class="top-nav" aria-label="Primary Navigation">
        <a class="brand-link" href="index.php">
          <span class="brand-dot" aria-hidden="true"></span>
          <span>Sip Score</span>
        </a>

        <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">
          Menu
        </button>

        <div id="primary-nav" class="nav-center" data-nav-links>
          <a class="nav-link <?= $activeNav === 'home' ? 'is-active' : '' ?>" href="index.php">Explore</a>
          <?php if (!is_owner()): ?>
            <a class="nav-link" href="index.php#rate-panel">Rate Directly</a>
          <?php endif; ?>
          <a class="nav-link" href="index.php#cafes-section">Coffee Shops</a>
          <a class="nav-link" href="index.php#food-section">Food &amp; Drinks</a>
          <a class="nav-link" href="index.php#reviews-feed">Reviews</a>
          <?php if (is_owner()): ?>
            <a class="nav-link <?= $activeNav === 'manage' ? 'is-active' : '' ?>" href="manage_cafe.php">Owner Studio</a>
          <?php endif; ?>
        </div>

        <div class="nav-actions">
          <?php if ($user): ?>
            <span class="user-chip">
              <span><?= e($user['username']) ?></span>
              <span class="role-pill"><?= e($user['role']) ?></span>
            </span>
            <a class="btn btn-outline btn-sm" href="logout.php">Log out</a>
          <?php else: ?>
            <a class="btn btn-outline btn-sm" href="register.php">Register</a>
            <a class="btn btn-black btn-sm" href="login.php">Sign In</a>
          <?php endif; ?>
        </div>
      </nav>
    </div>
  </header>

  <main class="main-content">
    <div class="container">
      <?php if ($flash): ?>
        <?php
          $flashClass = '';
          if ($flash['type'] === 'error') {
              $flashClass = 'is-error';
          } elseif ($flash['type'] === 'warning') {
              $flashClass = 'is-warning';
          }
        ?>
        <div class="flash-banner <?= $flashClass ?>" role="status">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
