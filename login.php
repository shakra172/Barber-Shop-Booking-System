<?php
// Login with sessions and "remember me" cookie
require 'includes/functions.php';
if (current_user()) redirect('dashboard.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errors[] = 'Enter your username and password.';
    } else {
        $rows = query('SELECT * FROM users WHERE username = ?', [$username]);
        if (!$rows || !password_verify($password, $rows[0]['password'])) {
            $errors[] = 'Wrong username or password.';
        } elseif ($rows[0]['status'] !== 'active') {
            $errors[] = 'Your account is not active. Contact the admin.';
        } else {
            start_login($rows[0]);
            if (!empty($_POST['remember'])) {
                $token = bin2hex(random_bytes(32));
                query('UPDATE users SET remember_token = ? WHERE id = ?', [hash('sha256', $token), $rows[0]['id']]);
                set_remember_cookie($token, time() + REMEMBER);
                setcookie('username', $username, time() + REMEMBER, '/');
            } else {
                setcookie('username', '', time() - 3600, '/');
            }
            redirect('dashboard.php');
        }
    }
}

require 'includes/header.php';
?>
<h2>Login</h2>
<?php if (isset($_GET['expired'])): ?><p class="alert error">Your session expired after 5 minutes of inactivity. Please login again.</p><?php endif; ?>
<?php if (($_GET['registered'] ?? '') === '1'): ?><p class="alert ok">Account created. You can login now.</p><?php endif; ?>
<?php if (($_GET['registered'] ?? '') === '2'): ?><p class="alert ok">Account created. Wait for the admin to activate it.</p><?php endif; ?>
<?php if (isset($_GET['logout'])): ?><p class="alert ok">You have logged out.</p><?php endif; ?>
<?php if (isset($_GET['reset'])): ?><p class="alert ok">Password changed. Login with the new password.</p><?php endif; ?>
<?php show_errors($errors); ?>
<form method="post">
  <?= csrf_field() ?>
  <label>Username <input name="username" value="<?= e($_COOKIE['username'] ?? '') ?>" required></label>
  <label>Password <input type="password" name="password" required></label>
  <label class="inline"><input type="checkbox" name="remember"> Remember me</label>
  <div><button type="submit">Login</button></div>
  <p><a href="register.php">Sign up</a> | <a href="forgot.php">Forgot password?</a></p>
</form>
<?php require 'includes/footer.php';
