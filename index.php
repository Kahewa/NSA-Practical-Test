<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

auth_start();

// Already signed in? Go straight to the dashboard.
if (auth_check()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (auth_attempt($username, $password)) {
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#2A3985">
  <title>Sign in &middot; NSA Employee Management System</title>
  <script>
    // Applied before first paint so the page never flashes the wrong theme.
    (function () {
      try {
        var saved = localStorage.getItem('nsa-theme');
        if (!saved) {
          saved = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', saved);
      } catch (e) {
        document.documentElement.setAttribute('data-theme', 'light');
      }
    })();
  </script>
  <link rel="icon" href="assets/img/nsa-mark.png" type="image/png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body class="login-page">

  <div class="login-shell">

    <!-- brand panel (hidden on small screens) -->
    <aside class="login-aside">
      <div class="login-aside-inner">
        <span class="logo-plate logo-plate-lg">
          <img src="assets/img/nsa-logo.png" alt="Namibia Statistics Agency">
        </span>
        <h1>Employee<br><span>Management System</span></h1>
        <p>One place to keep every staff record accurate, current and close at hand.</p>

        <div class="login-meta">
          <div>
            <strong>Secure</strong>
            <span>Session based access</span>
          </div>
          <div>
            <strong>Live</strong>
            <span>Backed by MySQL</span>
          </div>
        </div>
      </div>
    </aside>

    <!-- sign-in form -->
    <main class="login-main">
      <div class="login-card">
        <img class="login-card-logo" src="assets/img/nsa-logo.png" alt="Namibia Statistics Agency">

        <h2>Welcome back</h2>
        <p class="login-lede">Sign in to manage employee records.</p>

        <?php if ($error !== ''): ?>
          <p class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="index.php" class="login-form" autocomplete="off">
          <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="admin" required autofocus
                   value="<?= htmlspecialchars((string) ($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>

        <p class="login-hint">Demo access &mdash; <b>admin</b> / <b>admin123</b></p>
      </div>
    </main>

  </div>

</body>
</html>
