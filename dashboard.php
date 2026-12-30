<?php
// Control panel overview
require 'includes/functions.php';
$user = require_login();
$protected = true;
require 'includes/header.php';

$stats = [];
if ($user['user_type'] === 'customer') {
    $stats['My bookings'] = query('SELECT COUNT(*) c FROM bookings WHERE user_id = ?', [$user['id']])[0]['c'];
} else {
    $stats['Bookings'] = query('SELECT COUNT(*) c FROM bookings')[0]['c'];
    $stats['Pending'] = query("SELECT COUNT(*) c FROM bookings WHERE status = 'pending'")[0]['c'];
}
if ($user['user_type'] === 'admin') {
    foreach (['users' => 'Users', 'services' => 'Services', 'barbers' => 'Barbers'] as $table => $label) {
        $stats[$label] = query("SELECT COUNT(*) c FROM $table")[0]['c'];
    }
}
?>
<h2>Welcome, <?= e($user['first_name']) ?> (<?= e($user['user_type']) ?>)</h2>
<?php if ($user['picture']): ?><img class="avatar" src="uploads/<?= e($user['picture']) ?>" alt="Profile picture"><?php endif; ?>
<div class="cards">
  <?php foreach ($stats as $label => $count): ?>
    <div class="card"><h3><?= e($label) ?></h3><p class="big"><?= (int)$count ?></p></div>
  <?php endforeach; ?>
</div>
<p><a class="btn" href="manage.php?t=bookings&action=add">New booking</a></p>
<?php require 'includes/footer.php';
