<?php
// One page that performs SELECT, INSERT, UPDATE and DELETE for every table
require 'includes/functions.php';
$user = require_login();
$protected = true;
$role = $user['user_type'];

// Build "id => name" options from a table
function options($sql, $params = [])
{
    return array_column(query($sql, $params), 'label', 'id');
}
function same($list) { return array_combine($list, $list); }

// Field format: column => [label, type, options]
$tables = [
    'users' => [
        'first_name' => ['First name', 'text'], 'last_name' => ['Last name', 'text'],
        'sex' => ['Sex', 'select', same(['Male', 'Female'])], 'username' => ['Username', 'text'],
        'password' => ['Password', 'password'], 'phone' => ['Phone', 'text'], 'email' => ['Email', 'email'],
        'picture' => ['Picture', 'file'], 'user_type' => ['User type', 'select', same(['admin', 'staff', 'customer'])],
        'status' => ['Status', 'select', same(['active', 'not active'])],
    ],
    'services' => ['name' => ['Name', 'text'], 'price' => ['Price', 'number'], 'duration' => ['Duration (min)', 'number'], 'description' => ['Description', 'textarea']],
    'barbers'  => ['name' => ['Name', 'text'], 'specialty' => ['Specialty', 'text'], 'phone' => ['Phone', 'text'], 'photo' => ['Photo', 'file']],
    'pages'    => ['title' => ['Title', 'text'], 'content' => ['Content', 'textarea']],
    'sidebar'  => ['title' => ['Title', 'text'], 'content' => ['Content', 'textarea']],
    'settings' => ['site_name' => ['Site name', 'text'], 'tagline' => ['Tagline', 'text'], 'footer' => ['Footer', 'text']],
    'bookings' => [
        'user_id'    => ['Customer', 'select', $role === 'customer'
            ? [$user['id'] => $user['first_name'] . ' ' . $user['last_name']]
            : options("SELECT id, CONCAT(first_name,' ',last_name) label FROM users ORDER BY first_name")],
        'service_id' => ['Service', 'select', options("SELECT id, CONCAT(name,' ($',price,')') label FROM services")],
        'barber_id'  => ['Barber', 'select', options('SELECT id, name label FROM barbers')],
        'booking_date' => ['Date', 'date'], 'booking_time' => ['Time', 'time'],
        'status' => ['Status', 'select', same($role === 'customer' ? ['pending', 'cancelled'] : ['pending', 'confirmed', 'completed', 'cancelled'])],
    ],
];

// Access control: only the admin manages everything; others manage bookings
$t = (string)($_GET['t'] ?? 'bookings');
if (!isset($tables[$t]) || ($t !== 'bookings' && $role !== 'admin')) {
    http_response_code(403);
    die('Access denied. <a href="dashboard.php">Back</a>');
}
$fields = $tables[$t];
$self = "manage.php?t=$t";

// Customers may only touch their own bookings
$own = ($t === 'bookings' && $role === 'customer') ? ' AND user_id = ' . (int)$user['id'] : '';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$errors = [];
$row = [];

if ($id) {
    $found = query("SELECT * FROM $t WHERE id = ?$own", [$id]);
    if (!$found) redirect($self);
    $row = $found[0];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // DELETE
    if (isset($_POST['delete'])) {
        $delete_id = (int)$_POST['delete'];
        if ($t === 'users' && $delete_id === (int)$user['id']) redirect("$self&msg=self");
        if ($t === 'settings') redirect($self);
        query("DELETE FROM $t WHERE id = ?$own", [$delete_id]);
        redirect("$self&msg=deleted");
    }

    // Validate the form
    $data = [];
    foreach ($fields as $name => $f) {
        [$label, $type] = $f;
        if ($type === 'file') {
            if ($file = upload_image($name, $errors)) $data[$name] = $file;
            continue;
        }
        $value = trim((string)($_POST[$name] ?? ''));
        if ($type === 'password' && $value === '' && $id) continue; // keep old password
        if ($error = validate($name, $label, $value)) $errors[] = $error;
        elseif ($type === 'select' && !array_key_exists($value, $f[2])) $errors[] = "Invalid $label.";
        $row[$name] = $value;
        $data[$name] = $value;
    }

    // Extra rules
    if (!$errors && $t === 'users') {
        if (query('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ?', [$data['username'], $data['email'], $id])) {
            $errors[] = 'Username or email already exists.';
        }
        if ($id === (int)$user['id'] && ($data['user_type'] !== 'admin' || $data['status'] !== 'active')) {
            $errors[] = 'You cannot remove your own admin access.';
        }
        if (isset($data['password'])) $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    if (!$errors && $t === 'bookings' && $data['status'] !== 'cancelled') {
        if (strtotime($data['booking_date'] . ' ' . $data['booking_time']) < time() && $data['status'] === 'pending') {
            $errors[] = 'Choose a future date and time.';
        }
        if (query("SELECT id FROM bookings WHERE barber_id = ? AND booking_date = ? AND booking_time = ? AND status <> 'cancelled' AND id <> ?",
                  [$data['barber_id'], $data['booking_date'], $data['booking_time'], $id])) {
            $errors[] = 'This barber is already booked at that time.';
        }
    }

    if (!$errors) {
        $columns = array_keys($data);
        if ($id) { // UPDATE
            $set = implode(', ', array_map(fn($c) => "$c = ?", $columns));
            query("UPDATE $t SET $set WHERE id = ?$own", [...array_values($data), $id]);
        } else {   // INSERT
            $marks = implode(',', array_fill(0, count($columns), '?'));
            query("INSERT INTO $t (" . implode(',', $columns) . ") VALUES ($marks)", array_values($data));
        }
        redirect("$self&msg=saved");
    }
    $action = $id ? 'edit' : 'add';
}

require 'includes/header.php';
$title = $t === 'settings' ? 'Header / Footer' : ucfirst($t);
echo "<h2>Manage " . e($title) . "</h2>";

$messages = ['saved' => 'Saved successfully.', 'deleted' => 'Deleted successfully.', 'self' => 'You cannot delete your own account.'];
if (isset($messages[$_GET['msg'] ?? ''])) echo '<p class="alert ok">' . $messages[$_GET['msg']] . '</p>';
show_errors($errors);

if ($action === 'add' || $action === 'edit'): ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => $f): [$label, $type] = $f; $value = $row[$name] ?? ''; ?>
      <label><?= e($label) ?>
      <?php if ($type === 'select'): ?>
        <select name="<?= $name ?>" required>
          <?php foreach ($f[2] as $key => $text): ?>
            <option value="<?= e($key) ?>" <?= (string)$value === (string)$key ? 'selected' : '' ?>><?= e($text) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($type === 'textarea'): ?>
        <textarea name="<?= $name ?>" rows="5" required><?= e($value) ?></textarea>
      <?php elseif ($type === 'file'): ?>
        <input type="file" name="<?= $name ?>" accept="image/*">
      <?php elseif ($type === 'password'): ?>
        <input type="password" name="<?= $name ?>" <?= $id ? 'placeholder="Leave empty to keep current"' : 'required' ?>>
      <?php else: ?>
        <input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($value) ?>" <?= $type === 'number' ? 'step="0.01" min="0"' : '' ?> required>
      <?php endif; ?>
      </label>
    <?php endforeach; ?>
    <div><button type="submit">Save</button> <a class="btn secondary" href="<?= $self ?>">Cancel</a></div>
  </form>
<?php else: // SELECT: list the records ?>
  <?php if ($t !== 'settings'): ?><p><a class="btn" href="<?= $self ?>&action=add">+ Add new</a></p><?php endif; ?>
  <div class="table-wrap">
  <table>
    <tr>
      <th>ID</th>
      <?php foreach ($fields as $name => $f) if ($name !== 'password') echo '<th>' . e($f[0]) . '</th>'; ?>
      <th>Actions</th>
    </tr>
    <?php foreach (query("SELECT * FROM $t WHERE 1$own ORDER BY id DESC") as $item): ?>
    <tr>
      <td><?= $item['id'] ?></td>
      <?php foreach ($fields as $name => $f):
        if ($name === 'password') continue;
        if ($f[1] === 'file') {
            echo '<td>' . ($item[$name] ? '<img class="thumb" src="uploads/' . e($item[$name]) . '" alt="">' : '-') . '</td>';
        } else {
            $shown = $f[1] === 'select' ? ($f[2][$item[$name]] ?? $item[$name]) : $item[$name];
            echo '<td>' . e(mb_strimwidth((string)$shown, 0, 60, '...')) . '</td>';
        }
      endforeach; ?>
      <td class="actions">
        <a class="btn" href="<?= $self ?>&action=edit&id=<?= $item['id'] ?>">Edit</a>
        <?php if ($t !== 'settings'): ?>
        <form method="post" action="<?= $self ?>" onsubmit="return confirm('Delete this record?')">
          <?= csrf_field() ?>
          <button class="danger" name="delete" value="<?= $item['id'] ?>">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
<?php endif;
require 'includes/footer.php';
