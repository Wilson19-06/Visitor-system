<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Activity Log';
$currentPage = 'activity';

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $stmt = db()->prepare(
        "SELECT a.*, u.username, u.full_name
         FROM activity_logs a
         LEFT JOIN users u ON u.id = a.user_id
         WHERE a.action LIKE ? OR a.details LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?
         ORDER BY a.created_at DESC
         LIMIT 200"
    );
    $like = '%' . $q . '%';
    $stmt->execute([$like, $like, $like, $like]);
} else {
    $stmt = db()->query(
        "SELECT a.*, u.username, u.full_name
         FROM activity_logs a
         LEFT JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC
         LIMIT 200"
    );
}
$rows = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="toolbar">
  <form class="search-form" method="get">
    <input type="search" name="q" placeholder="Search activity..." value="<?= e($q) ?>">
    <button class="btn btn-secondary" type="submit">Search</button>
  </form>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>When</th>
          <th>User</th>
          <th>Action</th>
          <th>Details</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="5" class="empty">No activity yet.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?= e(format_datetime($row['created_at'])) ?></td>
              <td><?= e($row['full_name'] ?: ($row['username'] ?: 'System')) ?></td>
              <td><span class="badge"><?= e($row['action']) ?></span></td>
              <td><?= e($row['details'] ?: '—') ?></td>
              <td><?= e($row['ip_address'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
