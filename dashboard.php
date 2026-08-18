<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

$totalVisitors = (int) db()->query('SELECT COUNT(*) FROM visitors')->fetchColumn();
$currentlyInside = (int) db()->query("SELECT COUNT(*) FROM visits WHERE status = 'inside'")->fetchColumn();
$todaysVisits = (int) db()->query("SELECT COUNT(*) FROM visits WHERE DATE(check_in_at) = CURDATE()")->fetchColumn();
$pending = (int) db()->query("SELECT COUNT(*) FROM visits WHERE status = 'pending'")->fetchColumn();

$recentStmt = db()->query(
    "SELECT v.id, v.check_in_at, v.status, v.entrance, vis.full_name, vis.company
     FROM visits v
     JOIN visitors vis ON vis.id = v.visitor_id
     WHERE DATE(v.check_in_at) = CURDATE()
     ORDER BY v.check_in_at DESC
     LIMIT 8"
);
$recent = $recentStmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="stats-grid">
  <article class="stat" data-tone="total">
    <span>Total Visitors</span>
    <strong><?= $totalVisitors ?></strong>
  </article>
  <article class="stat" data-tone="inside">
    <span>Currently Inside</span>
    <strong><?= $currentlyInside ?></strong>
  </article>
  <article class="stat" data-tone="today">
    <span>Today's Visits</span>
    <strong><?= $todaysVisits ?></strong>
  </article>
  <article class="stat" data-tone="pending">
    <span>Pending</span>
    <strong><?= $pending ?></strong>
  </article>
</section>

<section class="panel-grid">
  <div class="panel">
    <div class="panel-head">
      <h2>Recent check-ins</h2>
      <a class="btn btn-secondary btn-sm" href="<?= APP_BASE ?>/visitors.php">Visitor List</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Visitor</th>
            <th>Company</th>
            <th>Entrance</th>
            <th>Time</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$recent): ?>
            <tr><td colspan="5" class="empty">No check-ins today.</td></tr>
          <?php else: ?>
            <?php foreach ($recent as $row): ?>
              <tr>
                <td><?= e($row['full_name']) ?></td>
                <td><?= e($row['company'] ?: '—') ?></td>
                <td><?= e($row['entrance']) ?></td>
                <td><?= e(format_datetime($row['check_in_at'])) ?></td>
                <td>
                  <?php
                    $badge = match ($row['status']) {
                        'inside' => 'badge-inside',
                        'pending' => 'badge-pending',
                        default => 'badge-out',
                    };
                  ?>
                  <span class="badge <?= $badge ?>"><?= e(str_replace('_', ' ', $row['status'])) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Scan QR</h2>
    </div>
    <div class="stack">
      <p class="muted">Open the camera scanner to check visitors in or out with their QR code.</p>
      <a class="btn" href="<?= APP_BASE ?>/scan.php">Open scanner</a>
      <a class="btn btn-secondary" href="<?= APP_BASE ?>/entrance-qr.php">Show entrance QR</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
