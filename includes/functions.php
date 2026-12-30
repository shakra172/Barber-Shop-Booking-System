<?php
// Shared functions: sessions, cookies, access control, validation and uploads
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
date_default_timezone_set('Africa/Mogadishu');
require_once __DIR__ . '/db.php';

define('TIMEOUT', 300);              // session expires after 5 minutes of inactivity
define('REMEMBER', 60 * 60 * 24 * 7); // "remember me" lasts 7 days

// Escape output to prevent XSS
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function redirect($url) { header("Location: $url"); exit; }

// Hidden security token placed in every form
function csrf_field()
{
    $_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_check()
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        die('Invalid request. Go back, refresh the page and try again.');
    }
}

function set_remember_cookie($value, $expires)
{
    setcookie('remember', $value, ['expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function start_login($user)
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['last_activity'] = time();
}

// Destroy the session and cookies completely
function end_login()
{
    if (isset($_SESSION['user_id'])) {
        query('UPDATE users SET remember_token = NULL WHERE id = ?', [$_SESSION['user_id']]);
    }
    set_remember_cookie('', time() - 3600);
    $_SESSION = [];
    setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
}

// Returns the logged-in user, or null
function current_user()
{
    // 1) automatic session expiry
    if (isset($_SESSION['user_id']) && time() - $_SESSION['last_activity'] > TIMEOUT) {
        end_login();
        redirect('login.php?expired=1');
    }
    // 2) "remember me" cookie restores the login after the browser was closed
    if (!isset($_SESSION['user_id']) && !empty($_COOKIE['remember'])) {
        $found = query("SELECT * FROM users WHERE remember_token = ? AND status = 'active'",
                       [hash('sha256', $_COOKIE['remember'])]);
        if ($found) start_login($found[0]);
    }
    if (!isset($_SESSION['user_id'])) return null;

    $rows = query("SELECT * FROM users WHERE id = ? AND status = 'active'", [$_SESSION['user_id']]);
    if (!$rows) { end_login(); redirect('login.php'); }
    $_SESSION['last_activity'] = time();
    return $rows[0];
}

// Protect a page: only logged-in users
function require_login()
{
    $user = current_user();
    if (!$user) redirect('login.php');
    header('Cache-Control: no-store'); // no "Back" button view after logout
    return $user;
}

// Validate and save an uploaded image; returns file name or null
function upload_image($field, &$errors)
{
    if (empty($_FILES[$field]['name'])) return null;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Image upload failed (maximum size 2MB).';
        return null;
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) { $errors[] = 'Only JPG, PNG or WEBP images are allowed.'; return null; }
    $name = bin2hex(random_bytes(8)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        $errors[] = 'Could not save the image.';
        return null;
    }
    return $name;
}

// Validation rules shared by registration and dashboard forms. Returns an error or ''.
function validate($name, $label, $value)
{
    if ($value === '') return "$label is required.";
    if (in_array($name, ['first_name', 'last_name']) && !preg_match("/^[\p{L}' -]{2,50}$/u", $value)) return "$label must contain letters only.";
    if ($name === 'username' && !preg_match('/^\w{4,30}$/', $value)) return 'Username: 4-30 letters, numbers or _.';
    if ($name === 'password' && strlen($value) < 6) return 'Password must be at least 6 characters.';
    if ($name === 'phone' && !preg_match('/^\+?\d{7,15}$/', $value)) return 'Phone must be 7-15 digits.';
    if ($name === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) return 'Email is not valid.';
    if (in_array($name, ['price', 'duration']) && (!is_numeric($value) || $value <= 0)) return "$label must be a positive number.";
    if ($name === 'booking_date') {
        $d = DateTime::createFromFormat('Y-m-d', $value);
        if (!$d || $d->format('Y-m-d') !== $value) return 'Date is not valid.';
    }
    if ($name === 'booking_time' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:\d\d)?$/', $value)) return 'Time is not valid.';
    return '';
}

function show_errors($errors)
{
    foreach ($errors as $error) echo '<p class="alert error">' . e($error) . '</p>';
}
