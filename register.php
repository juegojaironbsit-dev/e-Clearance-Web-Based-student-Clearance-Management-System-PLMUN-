<?php
require 'config.php';

$professors = $pdo->query("SELECT id, full_name FROM users WHERE role = 'professor' ORDER BY full_name")->fetchAll();
$err = ''; $done = false;
$old = ['full_name' => '', 'username' => '', 'student_no' => '', 'program' => '', 'year_level' => '', 'section' => '', 'professor_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) { $old[$k] = trim($_POST[$k] ?? ''); }
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $year = (int)$old['year_level'];
    $prof = (int)$old['professor_id'] ?: null;

    if (!empty($_POST['website'])) {            // honeypot: bots fill this in
        $done = true;
    } elseif ($old['full_name'] === '' || $old['program'] === '' || $old['section'] === '') {
        $err = 'Please fill in your full name, program and section.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $old['username'])) {
        $err = 'Username must be 3-30 characters: letters, numbers, dot, dash or underscore.';
    } elseif (!preg_match('/^[A-Za-z0-9-]{4,20}$/', $old['student_no'])) {
        $err = 'Student number must be 4-20 characters (letters, numbers or dashes).';
    } elseif ($year < 1 || $year > 4) {
        $err = 'Please choose your year level (1st to 4th year).';
    } elseif (strlen($pass) < 6) {
        $err = 'Password must be at least 6 characters.';
    } elseif ($pass !== $pass2) {
        $err = 'The two passwords do not match.';
    } else {
        $c = $pdo->prepare(
            "SELECT
               (SELECT COUNT(*) FROM users WHERE username = :u1)
             + (SELECT COUNT(*) FROM registration_requests WHERE username = :u2 AND status = 'pending')
             + (SELECT COUNT(*) FROM students WHERE student_no = :s1)
             + (SELECT COUNT(*) FROM registration_requests WHERE student_no = :s2 AND status = 'pending')"
        );
        $c->execute([':u1' => $old['username'], ':u2' => $old['username'], ':s1' => $old['student_no'], ':s2' => $old['student_no']]);
        if ((int)$c->fetchColumn() > 0) {
            $err = 'That username or student number is already registered or waiting for approval.';
        } else {
            $pdo->prepare(
                'INSERT INTO registration_requests (full_name, username, password_hash, student_no, program, year_level, section, professor_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $old['full_name'], $old['username'], password_hash($pass, PASSWORD_DEFAULT),
                $old['student_no'], $old['program'], $year, $old['section'], $prof,
            ]);
            $done = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PLMun Clearance — Register</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth">
  <div class="auth-header">
    <img src="<?= e(logo_url()) ?>" alt="PLMun logo" onerror="this.style.display='none'">
    <h1><?= e(SCHOOL_NAME) ?></h1>
    <p>Student registration</p>
  </div>

  <?php if ($done): ?>
    <div class="auth-card" style="text-align:center">
      <h2 style="margin-top:0">Request sent</h2>
      <p class="muted">Your registration is waiting for administrator approval. You can log in once it is approved.</p>
      <a class="btn primary" href="index.php">Back to login</a>
    </div>
  <?php else: ?>
  <form class="auth-card" method="post" autocomplete="off">
    <?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>

    <label>Full name <input name="full_name" required value="<?= e($old['full_name']) ?>"></label>
    <label>Student number <input name="student_no" required maxlength="20" value="<?= e($old['student_no']) ?>"></label>
    <label>Program / course <input name="program" required placeholder="e.g. BS Information Technology" value="<?= e($old['program']) ?>"></label>
    <label>Year level
      <select name="year_level" required>
        <option value="">— Select year level —</option>
        <?php for ($y = 1; $y <= 4; $y++): ?>
          <option value="<?= $y ?>" <?= $old['year_level'] === (string)$y ? 'selected' : '' ?>><?= e(year_label($y)) ?></option>
        <?php endfor; ?>
      </select>
    </label>
    <label>Section <input name="section" required value="<?= e($old['section']) ?>"></label>
    <label>Professor / adviser
      <select name="professor_id">
        <option value="">— I don't know yet —</option>
        <?php foreach ($professors as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= (string)$p['id'] === $old['professor_id'] ? 'selected' : '' ?>><?= e($p['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Username <input name="username" required value="<?= e($old['username']) ?>"></label>
    <label>Password (min 6) <input type="password" name="password" required minlength="6"></label>
    <label>Confirm password <input type="password" name="password2" required minlength="6"></label>

    <div style="position:absolute; left:-9999px;" aria-hidden="true">
      <input name="website" tabindex="-1" autocomplete="off">
    </div>

    <button class="primary" type="submit">Send registration</button>
    <div class="back-link"><a href="index.php">← Back to login</a></div>
  </form>
  <?php endif; ?>
</body>
</html>
