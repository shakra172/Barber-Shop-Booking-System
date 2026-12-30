<?php
// Password reset for customers: username, email and phone must all match
require 'includes/functions.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = [];
    foreach (['username', 'email', 'phone', 'password'] as $f) {
        $v[$f] = trim((string)($_POST[$f] ?? ''));
        if ($error = validate($f, ucfirst($f), $v[$f])) $errors[] = $error;
    }
    if (!$errors) {
        $rows = query("SELECT id FROM users WHERE username = ? AND email = ? AND phone = ? AND user_type = 'customer'",
                      [$v['username'], $v['email'], $v['phone']]);
        if ($rows) {
            query('UPDATE users SET password = ?, remember_token = NULL WHERE id = ?',
                  [password_hash($v['password'], PASSWORD_DEFAULT), $rows[0]['id']]);
            redirect('login.php?reset=1');
        }
        $errors[] = 'Details do not match. Staff and admins must ask the admin.';
    }
}

require 'includes/header.php';
?>
<h2>Forgot Password</h2>
<?php show_errors($errors); ?>
<form method="post">
  <?= csrf_field() ?>
  <label>Username <input name="username" required></label>
  <label>Email <input type="email" name="email" required></label>
  <label>Phone <input type="tel" name="phone" required></label>
  <label>New password <input type="password" name="password" required minlength="6"></label>
  <div><button type="submit">Reset password</button></div>
</form>
<?php require 'includes/footer.php';
