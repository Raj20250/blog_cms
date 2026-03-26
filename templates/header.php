<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CRUD App</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php">CRUD App</a>
    <div>
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="index.php">Posts</a></li>
      </ul>
    </div>
    <div>
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
        <?php
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (isset($_SESSION['user_id'])):
        ?>
          <li class="nav-item"><a class="nav-link" href="profile.php">Hi, <?= htmlspecialchars($_SESSION['display_name'] ?? $_SESSION['username'] ?? 'User') ?></a></li>
          <?php if (isset($_SESSION['role_id']) && in_array($_SESSION['role_id'], [1,2])): ?>
            <li class="nav-item"><a class="nav-link" href="create_post.php">Add Post</a></li>
          <?php endif; ?>
          <?php if (isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1): ?>
            <li class="nav-item"><a class="nav-link" href="admin_users.php">Manage Users</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
          <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container">
