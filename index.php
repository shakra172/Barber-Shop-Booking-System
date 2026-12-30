<?php
// Public home page: every piece of content comes from the database
require 'includes/functions.php';

// Cookie that tracks the visitor's last visit
$last_visit = $_COOKIE['last_visit'] ?? null;
setcookie('last_visit', date('Y-m-d H:i'), time() + 60 * 60 * 24 * 30, '/');

require 'includes/header.php';
$view = $_GET['view'] ?? 'page';

if ($view === 'services'): ?>
  <h2>Our Services</h2>
  <div class="cards">
  <?php foreach (query('SELECT * FROM services ORDER BY name') as $s): ?>
    <div class="card">
      <h3><?= e($s['name']) ?></h3>
      <p><?= e($s['description']) ?></p>
      <p><strong>$<?= e($s['price']) ?></strong> &middot; <?= e($s['duration']) ?> min</p>
      <a class="btn" href="manage.php?t=bookings&action=add">Book now</a>
    </div>
  <?php endforeach; ?>
  </div>
<?php elseif ($view === 'barbers'): ?>
  <h2>Our Barbers</h2>
  <div class="cards">
  <?php foreach (query('SELECT * FROM barbers ORDER BY name') as $b): ?>
    <div class="card">
      <?php if ($b['photo']): ?><img src="uploads/<?= e($b['photo']) ?>" alt="<?= e($b['name']) ?>"><?php endif; ?>
      <h3><?= e($b['name']) ?></h3>
      <p><?= e($b['specialty']) ?></p>
      <p><?= e($b['phone']) ?></p>
    </div>
  <?php endforeach; ?>
  </div>
<?php else:
  $id = (int)($_GET['page'] ?? 0);
  $page = $id ? query('SELECT * FROM pages WHERE id = ?', [$id]) : query('SELECT * FROM pages ORDER BY id LIMIT 1');
  if ($page): ?>
    <h2><?= e($page[0]['title']) ?></h2>
    <p><?= nl2br(e($page[0]['content'])) ?></p>
    <a class="btn" href="manage.php?t=bookings&action=add">Book an appointment</a>
  <?php else: ?>
    <h2>Page not found</h2>
  <?php endif;
  if ($last_visit): ?><p class="muted">Your last visit: <?= e($last_visit) ?></p><?php endif;
endif;

require 'includes/footer.php';
