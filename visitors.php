<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Visitors';
$currentPage = 'visitors';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'save') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $company = trim((string) ($_POST['company'] ?? ''));
        $purpose = trim((string) ($_POST['purpose'] ?? ''));
        $hostName = trim((string) ($_POST['host_name'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $editId = (int) ($_POST['id'] ?? 0);

        if ($fullName === '') {
            flash('error', 'Visitor name is required.');
            redirect($editId ? 'visitors.php?action=edit&id=' . $editId : 'visitors.php?action=create');
        }

        $blocked = is_blacklisted($fullName, $email ?: null, $phone ?: null);
        if ($blocked) {
            flash('error', 'This person is on the blacklist: ' . $blocked['reason']);
            redirect($editId ? 'visitors.php?action=edit&id=' . $editId : 'visitors.php?action=create');
        }

        if ($editId > 0) {
            $stmt = db()->prepare(
                'UPDATE visitors SET full_name=?, email=?, phone=?, company=?, purpose=?, host_name=?, notes=? WHERE id=?'
            );
            $stmt->execute([$fullName, $email ?: null, $phone ?: null, $company ?: null, $purpose ?: null, $hostName ?: null, $notes ?: null, $editId]);
            log_activity('visitor_update', "Updated visitor #{$editId}: {$fullName}");
            flash('success', 'Visitor updated.');
            redirect('visitors.php?action=view&id=' . $editId);
        }

        $qr = generate_qr_code();
        $stmt = db()->prepare(
            'INSERT INTO visitors (full_name, email, phone, company, purpose, host_name, qr_code, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $fullName,
            $email ?: null,
            $phone ?: null,
            $company ?: null,
            $purpose ?: null,
            $hostName ?: null,
            $qr,
            $notes ?: null,
            current_user()['id'],
        ]);
        $newId = (int) db()->lastInsertId();
        log_activity('visitor_create', "Created visitor #{$newId}: {$fullName}");
        flash('success', 'Visitor created.');
        redirect('visitors.php?action=view&id=' . $newId);
    }

    if ($postAction === 'delete') {
        $deleteId = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT full_name FROM visitors WHERE id = ?');
        $stmt->execute([$deleteId]);
        $name = $stmt->fetchColumn();
        if ($name) {
            db()->prepare('DELETE FROM visitors WHERE id = ?')->execute([$deleteId]);
            log_activity('visitor_delete', "Deleted visitor #{$deleteId}: {$name}");
            flash('success', 'Visitor deleted.');
        }
        redirect('visitors.php');
    }

    if ($postAction === 'checkin') {
        $visitorId = (int) ($_POST['visitor_id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM visitors WHERE id = ?');
        $stmt->execute([$visitorId]);
        $visitor = $stmt->fetch();
        if (!$visitor) {
            flash('error', 'Visitor not found.');
            redirect('visitors.php');
        }

        $blocked = is_blacklisted($visitor['full_name'], $visitor['email'], $visitor['phone']);
        if ($blocked) {
            flash('error', 'Check-in blocked. Blacklisted: ' . $blocked['reason']);
            redirect('visitors.php?action=view&id=' . $visitorId);
        }

        $open = db()->prepare("SELECT id FROM visits WHERE visitor_id = ? AND status = 'inside' LIMIT 1");
        $open->execute([$visitorId]);
        if ($open->fetch()) {
            flash('error', 'Visitor is already checked in.');
            redirect('visitors.php?action=view&id=' . $visitorId);
        }

        $entrance = setting('default_entrance', 'Main Entrance');
        $ins = db()->prepare(
            'INSERT INTO visits (visitor_id, check_in_at, entrance, status, checked_in_by) VALUES (?, NOW(), ?, ?, ?)'
        );
        $ins->execute([$visitorId, $entrance, 'inside', current_user()['id']]);
        log_activity('check_in', "Checked in {$visitor['full_name']}");
        flash('success', 'Visitor checked in.');
        redirect('visitors.php?action=view&id=' . $visitorId);
    }

    if ($postAction === 'checkout') {
        $visitorId = (int) ($_POST['visitor_id'] ?? 0);
        $stmt = db()->prepare("SELECT id FROM visits WHERE visitor_id = ? AND status = 'inside' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$visitorId]);
        $visitId = $stmt->fetchColumn();
        if ($visitId) {
            db()->prepare("UPDATE visits SET status='checked_out', check_out_at=NOW() WHERE id=?")->execute([$visitId]);
            log_activity('check_out', "Checked out visitor #{$visitorId}");
            flash('success', 'Visitor checked out.');
        } else {
            flash('error', 'No active check-in found.');
        }
        redirect('visitors.php?action=view&id=' . $visitorId);
    }
}

$visitor = null;
if (in_array($action, ['edit', 'view'], true) && $id > 0) {
    $stmt = db()->prepare('SELECT * FROM visitors WHERE id = ?');
    $stmt->execute([$id]);
    $visitor = $stmt->fetch();
    if (!$visitor) {
        flash('error', 'Visitor not found.');
        redirect('visitors.php');
    }
}

$extraScripts = '';
if ($action === 'view' && $visitor) {
    $extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
  new QRCode(document.getElementById("visitor-qr"), {
    text: ' . json_encode($visitor['qr_code']) . ',
    width: 180,
    height: 180
  });
});
</script>';
}

require __DIR__ . '/includes/header.php';

if ($action === 'create' || $action === 'edit'):
    $isEdit = $action === 'edit';
?>
<div class="panel">
  <div class="panel-head">
    <h2><?= $isEdit ? 'Edit visitor' : 'Add visitor' ?></h2>
    <a class="btn btn-secondary btn-sm" href="<?= APP_BASE ?>/visitors.php">Back</a>
  </div>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) ($visitor['id'] ?? 0) ?>">
    <label>
      Full name *
      <input type="text" name="full_name" required value="<?= e($visitor['full_name'] ?? '') ?>">
    </label>
    <label>
      Email
      <input type="email" name="email" value="<?= e($visitor['email'] ?? '') ?>">
    </label>
    <label>
      Phone
      <input type="tel" name="phone" value="<?= e($visitor['phone'] ?? '') ?>">
    </label>
    <label>
      Company
      <input type="text" name="company" value="<?= e($visitor['company'] ?? '') ?>">
    </label>
    <label>
      Purpose
      <input type="text" name="purpose" value="<?= e($visitor['purpose'] ?? '') ?>">
    </label>
    <label>
      Host
      <input type="text" name="host_name" value="<?= e($visitor['host_name'] ?? '') ?>">
    </label>
    <label class="full">
      Notes
      <textarea name="notes"><?= e($visitor['notes'] ?? '') ?></textarea>
    </label>
    <div class="full actions">
      <button class="btn" type="submit"><?= $isEdit ? 'Save changes' : 'Create visitor' ?></button>
    </div>
  </form>
</div>
<?php
elseif ($action === 'view' && $visitor):
    $openStmt = db()->prepare("SELECT * FROM visits WHERE visitor_id = ? AND status = 'inside' ORDER BY id DESC LIMIT 1");
    $openStmt->execute([$visitor['id']]);
    $openVisit = $openStmt->fetch();

    $historyStmt = db()->prepare('SELECT * FROM visits WHERE visitor_id = ? ORDER BY check_in_at DESC LIMIT 10');
    $historyStmt->execute([$visitor['id']]);
    $history = $historyStmt->fetchAll();
?>
<div class="panel-grid">
  <div class="panel">
    <div class="panel-head">
      <h2><?= e($visitor['full_name']) ?></h2>
      <div class="actions">
        <a class="btn btn-secondary btn-sm" href="<?= APP_BASE ?>/visitors.php?action=edit&id=<?= (int) $visitor['id'] ?>">Edit</a>
        <a class="btn btn-secondary btn-sm" href="<?= APP_BASE ?>/visitors.php">Back</a>
      </div>
    </div>
    <div class="form-grid">
      <div><span class="muted">Email</span><div><?= e($visitor['email'] ?: '—') ?></div></div>
      <div><span class="muted">Phone</span><div><?= e($visitor['phone'] ?: '—') ?></div></div>
      <div><span class="muted">Company</span><div><?= e($visitor['company'] ?: '—') ?></div></div>
      <div><span class="muted">Host</span><div><?= e($visitor['host_name'] ?: '—') ?></div></div>
      <div class="full"><span class="muted">Purpose</span><div><?= e($visitor['purpose'] ?: '—') ?></div></div>
      <div class="full"><span class="muted">Notes</span><div><?= e($visitor['notes'] ?: '—') ?></div></div>
      <div class="full"><span class="muted">QR Code</span><div><code><?= e($visitor['qr_code']) ?></code></div></div>
    </div>
    <div class="actions" style="margin-top:1rem">
      <?php if ($openVisit): ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="checkout">
          <input type="hidden" name="visitor_id" value="<?= (int) $visitor['id'] ?>">
          <button class="btn btn-secondary" type="submit">Check out</button>
        </form>
        <span class="badge badge-inside">Currently inside</span>
      <?php else: ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="checkin">
          <input type="hidden" name="visitor_id" value="<?= (int) $visitor['id'] ?>">
          <button class="btn" type="submit">Check in</button>
        </form>
      <?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $visitor['id'] ?>">
        <button class="btn btn-danger" type="submit" data-confirm="Delete this visitor?">Delete</button>
      </form>
    </div>
  </div>
  <div class="panel">
    <div class="panel-head"><h2>Visitor QR</h2></div>
    <div class="qr-hero">
      <div id="visitor-qr"></div>
      <p class="muted">Scan this code at the entrance to check in or out.</p>
    </div>
  </div>
</div>

<div class="panel" style="margin-top:1rem">
  <div class="panel-head"><h2>Visit history</h2></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Check-in</th>
          <th>Check-out</th>
          <th>Entrance</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$history): ?>
          <tr><td colspan="4" class="empty">No visits yet.</td></tr>
        <?php else: ?>
          <?php foreach ($history as $row): ?>
            <tr>
              <td><?= e(format_datetime($row['check_in_at'])) ?></td>
              <td><?= e(format_datetime($row['check_out_at'])) ?></td>
              <td><?= e($row['entrance']) ?></td>
              <td><span class="badge"><?= e(str_replace('_', ' ', $row['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
else:
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $stmt = db()->prepare(
            "SELECT v.*,
              (SELECT status FROM visits WHERE visitor_id = v.id AND status = 'inside' LIMIT 1) AS inside_status
             FROM visitors v
             WHERE v.full_name LIKE ? OR v.email LIKE ? OR v.phone LIKE ? OR v.company LIKE ? OR v.qr_code LIKE ?
             ORDER BY v.created_at DESC"
        );
        $like = '%' . $q . '%';
        $stmt->execute([$like, $like, $like, $like, $like]);
    } else {
        $stmt = db()->query(
            "SELECT v.*,
              (SELECT status FROM visits WHERE visitor_id = v.id AND status = 'inside' LIMIT 1) AS inside_status
             FROM visitors v
             ORDER BY v.created_at DESC"
        );
    }
    $rows = $stmt->fetchAll();
?>
<div class="toolbar">
  <form class="search-form" method="get">
    <input type="search" name="q" placeholder="Search visitors..." value="<?= e($q) ?>">
    <button class="btn btn-secondary" type="submit">Search</button>
  </form>
  <a class="btn" href="<?= APP_BASE ?>/visitors.php?action=create">Add visitor</a>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Company</th>
          <th>Phone</th>
          <th>Host</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="6" class="empty">No visitors found.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?= e($row['full_name']) ?></td>
              <td><?= e($row['company'] ?: '—') ?></td>
              <td><?= e($row['phone'] ?: '—') ?></td>
              <td><?= e($row['host_name'] ?: '—') ?></td>
              <td>
                <?php if ($row['inside_status']): ?>
                  <span class="badge badge-inside">Inside</span>
                <?php else: ?>
                  <span class="badge badge-out">Out</span>
                <?php endif; ?>
              </td>
              <td><a class="btn btn-secondary btn-sm" href="<?= APP_BASE ?>/visitors.php?action=view&id=<?= (int) $row['id'] ?>">View</a></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
endif;

require __DIR__ . '/includes/footer.php';
?>
