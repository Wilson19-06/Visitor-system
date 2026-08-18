<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } elseif (attempt_login($username, $password)) {
        redirect('dashboard.php');
    } else {
        $error = 'Invalid username or password.';
    }
}

$siteName = setting('site_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign in · <?= e($siteName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/app.css">
</head>
<body class="login-page">
  <div class="login-card">
    <p class="eyebrow">Visitor Management</p>
    <h1><?= e($siteName) ?></h1>
    <p>Sign in to manage check-ins, QR scanning, and visitor records.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <label>
        Username
        <input type="text" name="username" value="admin" required autofocus>
      </label>
      <label>
        Password
        <input type="password" name="password" value="123" required>
      </label>
      <button class="btn" type="submit">Sign in</button>
    </form>

    <div class="hint">
      Demo credentials are filled in: <strong>admin</strong> / <strong>123</strong>
    </div>
  </div>
</body>
</html>
