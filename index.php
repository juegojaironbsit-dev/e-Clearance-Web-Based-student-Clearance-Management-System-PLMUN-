<?php
require 'config.php';

// Create a default admin account ONLY if the users table is completely empty.
$userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($userCount === 0) {
    $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)')
        ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'System Administrator', 'admin']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['full_name'],
            'role' => $user['role'],
        ];
        $dest = [
            'student' => 'student.php',
            'signatory' => 'signatory.php',
            'professor' => 'professor.php',
            'admin' => 'admin.php',
        ][$user['role']] ?? 'index.php';
        header("Location: $dest");
        exit;
    }

    // Tell the person if their registration is still waiting or was rejected.
    $pend = $pdo->prepare('SELECT status FROM registration_requests WHERE username = ? ORDER BY id DESC LIMIT 1');
    $pend->execute([$username]);
    $reqStatus = $pend->fetchColumn();
    if ($reqStatus === 'pending') {
        $error = 'Your registration is still pending administrator approval.';
    } elseif ($reqStatus === 'rejected') {
        $error = 'Your registration request was rejected. Please contact the administrator.';
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PLMun Clearance — Login</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth">
  <div class="auth-header">
    <img src="<?= e(logo_url()) ?>" alt="PLMun logo" onerror="this.style.display='none'">
    <h1><?= e(SCHOOL_NAME) ?></h1>
    <p><?= e(SYSTEM_TITLE) ?> (<?= e(strtoupper(SCHOOL_SHORT)) ?>)</p>
  </div>

  <form class="auth-card" method="post">
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <label>Username
      <input name="username" required autofocus>
    </label>
    <label>Password
      <div class="pw">
        <input type="password" name="password" id="pw" required>
        <button type="button" id="toggle" aria-label="Show password">👁</button>
      </div>
    </label>
    <button class="primary" type="submit">Log in</button>
    <a href="register.php" class="btn">Register student account</a>
  </form>
<script src="assets/app.js"></script>
</body>
</html>
