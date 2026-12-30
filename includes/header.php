<?php
// Header, horizontal navigation and left sidebar (all read from the database)
$user = $user ?? current_user();
$site = query('SELECT * FROM settings LIMIT 1')[0] ?? ['site_name' => 'Barber Shop', 'tagline' => '', 'footer' => ''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if (!empty($protected)): // reload after timeout so the expiry message is shown ?>
  <meta http-equiv="refresh" content="<?= TIMEOUT + 2 ?>;url=dashboard.php">
  <?php endif; ?>
  <title><?= e($site['site_name']) ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header>
  <h1><?= e($site['site_name']) ?></h1>
  <p><?= e($site['tagline']) ?></p>
</header>
<nav>
  <?php foreach (query('SELECT id, title FROM pages ORDER BY id') as $p): ?>
    <a href="index.php?page=<?= $p['id'] ?>"><?= e($p['title']) ?></a>
  <?php endforeach; ?>
  <a href="index.php?view=services">Services</a>
  <a href="index.php?view=barbers">Barbers</a>
  <span class="spacer"></span>
  <?php if ($user): ?>
    <a href="dashboard.php">Dashboard</a>
    <a href="logout.php">Logout (<?= e($user['username']) ?>)</a>
  <?php else: ?>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
  <?php endif; ?>
</nav>
<div class="layout">
  <aside>
    <?php if (!empty($protected)): ?>
      <div class="box menu">
        <h3>Control Panel</h3>
        <a href="dashboard.php">Overview</a>
        <?php
        $menu = ['bookings' => 'Bookings'];
        if ($user['user_type'] === 'admin') {
            $menu += ['users' => 'Users', 'services' => 'Services', 'barbers' => 'Barbers',
                      'pages' => 'Pages', 'sidebar' => 'Sidebar', 'settings' => 'Header / Footer'];
        }
        foreach ($menu as $key => $label): ?>
          <a href="manage.php?t=<?= $key ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <?php foreach (query('SELECT * FROM sidebar ORDER BY id') as $box): ?>
        <div class="box"><h3><?= e($box['title']) ?></h3><p><?= nl2br(e($box['content'])) ?></p></div>
      <?php endforeach; ?>
    <?php endif; ?>
  </aside>
  <main>
