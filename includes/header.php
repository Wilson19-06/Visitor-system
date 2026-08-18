<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var string $currentPage */
$user = current_user();
$flash = get_flash();
$siteName = setting('site_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Dashboard') ?> · <?= e($siteName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/app.css">
  <?php if (!empty($extraHead)) echo $extraHead; ?>
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <div class="brand">
        <span class="brand-mark" aria-hidden="true"></span>
        <div>
          <strong><?= e($siteName) ?></strong>
          <small>Visitor Control</small>
        </div>
      </div>
      <nav class="side-nav">
        <a class="<?= active_nav('dashboard', $currentPage) ?>" href="<?= APP_BASE ?>/dashboard.php">Dashboard</a>
        <a class="<?= active_nav('visitors', $currentPage) ?>" href="<?= APP_BASE ?>/visitors.php">Visitors</a>
        <a class="<?= active_nav('scan', $currentPage) ?>" href="<?= APP_BASE ?>/scan.php">Scan QR</a>
        <a class="<?= active_nav('entrance', $currentPage) ?>" href="<?= APP_BASE ?>/entrance-qr.php">Entrance QR</a>
        <a class="<?= active_nav('blacklist', $currentPage) ?>" href="<?= APP_BASE ?>/blacklist.php">Blacklist</a>
        <a class="<?= active_nav('activity', $currentPage) ?>" href="<?= APP_BASE ?>/activity-log.php">Activity Log</a>
        <a class="<?= active_nav('manual', $currentPage) ?>" href="<?= APP_BASE ?>/user-manual.php">User Manual</a>
        <?php if (($user['role'] ?? '') === 'admin'): ?>
          <a class="<?= active_nav('users', $currentPage) ?>" href="<?= APP_BASE ?>/users.php">Users</a>
          <a class="<?= active_nav('settings', $currentPage) ?>" href="<?= APP_BASE ?>/settings.php">Settings</a>
        <?php endif; ?>
      </nav>
      <div class="sidebar-foot">
        <a class="logout-link" href="<?= APP_BASE ?>/logout.php">Logout</a>
      </div>
    </aside>

    <div class="main-pane">
      <header class="topbar">
        <div>
          <p class="eyebrow">Operations</p>
          <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
        </div>
        <div class="topbar-meta">
          <span class="lang-chip">English</span>
          <div class="user-chip">
            <span class="user-avatar"><?= e(strtoupper(substr($user['full_name'] ?? 'U', 0, 1))) ?></span>
            <div>
              <strong><?= e($user['full_name'] ?? '') ?></strong>
              <small><?= e(ucfirst($user['role'] ?? 'staff')) ?></small>
            </div>
          </div>
        </div>
      </header>

      <main class="content">
        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
