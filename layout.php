<?php
// Shared page chrome for the logged-in portals.
function render_header(string $title, string $brandTitle, string $links = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | PLMun Clearance</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="portal">
<header class="top">
  <div class="brand">
    <img src="<?= e(logo_url()) ?>" alt="PLMun logo" onerror="this.style.display='none'">
    <div class="brand-text">
      <span class="brand-title"><?= e($brandTitle) ?></span>
      <span class="brand-subtitle"><?= e(SCHOOL_NAME) ?></span>
    </div>
  </div>
  <span class="top-links"><?= $links ?><?= e($_SESSION['user']['name'] ?? '') ?> · <a href="logout.php">Log out</a></span>
</header>
<main>
<?php
}

function render_footer(): void
{
    ?>
</main>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}
