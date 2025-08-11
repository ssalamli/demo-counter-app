<?php
require_once __DIR__ . '/../../config.php';
if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
    require_admin();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - <?= h(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="/"><?= h(APP_NAME) ?></a>
    <ul class="navbar-nav ms-auto">
      <?php if (admin_logged_in()): ?>
      <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
      <li class="nav-item"><a class="nav-link" href="topics.php">Topics</a></li>
      <li class="nav-item"><a class="nav-link" href="assignments.php">Assignments</a></li>
      <li class="nav-item"><a class="nav-link" href="acknowledgments.php">Acknowledgements</a></li>
      <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      <?php endif; ?>
    </ul>
  </div>
</nav>
<div class="container py-4">