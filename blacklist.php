<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Blacklist';
$currentPage = 'blacklist';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));

        if ($fullName === '' || $reason === '') {
            flash('error', 'Name and reason are required.');
            redirect('blacklist.php');
        }

        $stmt = db()->prepare(
            'INSERT INTO blacklist (full_name, email, phone, reason, created_by) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $fullName,
            $email ?: null,
            $phone ?: null,
            $reason,
            current_user()['id'],
        ]);
        log_activity('blacklist_add', "Added {$fullName} to blacklist");
        flash('success', 'Person added to blacklist.');
        redirect('blacklist.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT full_name FROM blacklist WHERE id = ?');
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();
        if ($name) {
            db()->prepare('DELETE FROM blacklist WHERE id = ?')->execute([$id]);
            log_activity('blacklist_remove', "Removed {$name} from blacklist");
            flash('success', 'Removed from blacklist.');
        }
        redirect('blacklist.php');
    }
}

$rows = db()->query(
    'SELECT b.*, u.full_name AS created_by_name
     FROM blacklist b
     LEFT JOIN users u ON u.id = b.created_by
     ORDER BY b.created_at DESC'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="panel-grid">
  <div class="panel">
    <div class="panel-head"><h2>Add to blacklist</h2></div>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <label>
        Full name *
        <input type="text" name="full_name" required>
      </label>
      <label>
        Reason *
        <input type="text" name="reason" required>
      </label>
      <label>
        Email
        <input type="email" name="email">
      </label>
      <label>
        Phone
        <input type="tel" name="phone">
      </label>
      <div class="full">
        <button class="btn" type="submit">Add person</button>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Blocked people</h2></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Contact</th>
            <th>Reason</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="4" class="empty">Blacklist is empty.</td></tr>
          <?php else: ?>
            <?php foreach ($rows as $row): ?>
              <tr>
                <td><?= e($row['full_name']) ?></td>
                <td>
                  <?= e($row['email'] ?: '—') ?><br>
                  <span class="muted"><?= e($row['phone'] ?: '') ?></span>
                </td>
                <td><?= e($row['reason']) ?></td>
                <td>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit" data-confirm="Remove from blacklist?">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
