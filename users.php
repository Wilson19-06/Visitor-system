<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pageTitle = 'Users';
$currentPage = 'users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';

        if ($username === '' || $fullName === '' || $password === '') {
            flash('error', 'All fields are required.');
            redirect('users.php');
        }

        try {
            $stmt = db()->prepare(
                'INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role]);
            log_activity('user_create', "Created user {$username}");
            flash('success', 'User created.');
        } catch (PDOException $e) {
            flash('error', 'Username already exists.');
        }
        redirect('users.php');
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) current_user()['id']) {
            flash('error', 'You cannot deactivate your own account.');
            redirect('users.php');
        }
        db()->prepare('UPDATE users SET is_active = IF(is_active=1,0,1) WHERE id = ?')->execute([$id]);
        log_activity('user_toggle', "Toggled user #{$id}");
        flash('success', 'User status updated.');
        redirect('users.php');
    }

    if ($action === 'reset_password') {
        $id = (int) ($_POST['id'] ?? 0);
        $password = (string) ($_POST['password'] ?? '');
        if (strlen($password) < 3) {
            flash('error', 'Password must be at least 3 characters.');
            redirect('users.php');
        }
        db()->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        log_activity('user_password_reset', "Reset password for user #{$id}");
        flash('success', 'Password updated.');
        redirect('users.php');
    }
}

$users = db()->query('SELECT id, username, full_name, role, is_active, created_at FROM users ORDER BY id ASC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="panel-grid">
  <div class="panel">
    <div class="panel-head"><h2>Create user</h2></div>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <label>
        Full name
        <input type="text" name="full_name" required>
      </label>
      <label>
        Username
        <input type="text" name="username" required>
      </label>
      <label>
        Password
        <input type="text" name="password" required>
      </label>
      <label>
        Role
        <select name="role">
          <option value="staff">Staff</option>
          <option value="admin">Admin</option>
        </select>
      </label>
      <div class="full">
        <button class="btn" type="submit">Create user</button>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>All users</h2></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $user): ?>
            <tr>
              <td><?= e($user['full_name']) ?></td>
              <td><?= e($user['username']) ?></td>
              <td><span class="badge <?= $user['role'] === 'admin' ? 'badge-admin' : '' ?>"><?= e($user['role']) ?></span></td>
              <td><?= $user['is_active'] ? 'Active' : 'Inactive' ?></td>
              <td class="actions">
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                  <button class="btn btn-secondary btn-sm" type="submit"><?= $user['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
                <form method="post" class="actions">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reset_password">
                  <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                  <input type="text" name="password" placeholder="New password" required style="width:120px">
                  <button class="btn btn-sm" type="submit">Reset</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
