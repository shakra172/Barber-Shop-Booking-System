<?php
// User registration
require 'includes/functions.php';

$fields = ['first_name' => 'First name', 'last_name' => 'Last name', 'sex' => 'Sex', 'username' => 'Username',
           'password' => 'Password', 'phone' => 'Phone', 'email' => 'Email', 'user_type' => 'User type'];
$old = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $name => $label) {
        $old[$name] = trim((string)($_POST[$name] ?? ''));
        if ($error = validate($name, $label, $old[$name])) $errors[] = $error;
    }
    if (!in_array($old['sex'], ['Male', 'Female'])) $errors[] = 'Choose a valid sex.';
    // The public can never create an admin account
    if (!in_array($old['user_type'], ['customer', 'staff'])) $errors[] = 'Choose a valid user type.';
    if (!$errors && query('SELECT id FROM users WHERE username = ? OR email = ?', [$old['username'], $old['email']])) {
        $errors[] = 'Username or email already exists.';
    }
    $picture = $errors ? null : upload_image('picture', $errors);

    if (!$errors) {
        // Staff accounts stay "not active" until the admin approves them
        $status = $old['user_type'] === 'staff' ? 'not active' : 'active';
        query('INSERT INTO users (first_name,last_name,sex,username,password,phone,email,user_type,picture,status)
               VALUES (?,?,?,?,?,?,?,?,?,?)',
              [$old['first_name'], $old['last_name'], $old['sex'], $old['username'],
               password_hash($old['password'], PASSWORD_DEFAULT), $old['phone'], $old['email'],
               $old['user_type'], $picture, $status]);
        redirect('login.php?registered=' . ($status === 'active' ? '1' : '2'));
    }
}

require 'includes/header.php';
?>
<h2>Create Account</h2>
<?php show_errors($errors); ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <label>ID <input type="text" value="Auto generated" disabled></label>
  <label>First name <input name="first_name" value="<?= e($old['first_name'] ?? '') ?>" required></label>
  <label>Last name <input name="last_name" value="<?= e($old['last_name'] ?? '') ?>" required></label>
  <label>Sex
    <select name="sex" required>
      <option value="">-- choose --</option>
      <?php foreach (['Male', 'Female'] as $o): ?>
        <option <?= ($old['sex'] ?? '') === $o ? 'selected' : '' ?>><?= $o ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Username <input name="username" value="<?= e($old['username'] ?? '') ?>" required minlength="4"></label>
  <label>Password <input type="password" name="password" required minlength="6"></label>
  <label>Phone <input type="tel" name="phone" value="<?= e($old['phone'] ?? '') ?>" required></label>
  <label>Email <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required></label>
  <label>Profile picture <input type="file" name="picture" accept="image/*"></label>
  <label>User type
    <select name="user_type">
      <option value="customer">customer</option>
      <option value="staff">staff</option>
    </select>
  </label>
  <label>User status
    <select disabled><option>active (staff: not active until approved)</option></select>
  </label>
  <div><button type="submit">Submit</button> <button type="reset" class="secondary">Reset</button></div>
</form>
<?php require 'includes/footer.php';
