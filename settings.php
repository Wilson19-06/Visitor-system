<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pageTitle = 'Settings';
$currentPage = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fields = [
        'site_name' => trim((string) ($_POST['site_name'] ?? '')),
        'company_name' => trim((string) ($_POST['company_name'] ?? '')),
        'default_entrance' => trim((string) ($_POST['default_entrance'] ?? '')),
        'timezone' => trim((string) ($_POST['timezone'] ?? '')),
        'require_checkout' => isset($_POST['require_checkout']) ? '1' : '0',
        'language' => 'en',
    ];

    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    foreach ($fields as $key => $value) {
        if ($value === '' && $key !== 'require_checkout') {
            continue;
        }
        $stmt->execute([$key, $value]);
    }

    log_activity('settings_update', 'Updated system settings');
    flash('success', 'Settings saved.');
    redirect('settings.php');
}

require __DIR__ . '/includes/header.php';
?>

<div class="panel" style="max-width:720px">
  <div class="panel-head"><h2>System settings</h2></div>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <label>
      Site name
      <input type="text" name="site_name" value="<?= e(setting('site_name', APP_NAME)) ?>" required>
    </label>
    <label>
      Company name
      <input type="text" name="company_name" value="<?= e(setting('company_name', 'Acme Facilities')) ?>" required>
    </label>
    <label>
      Default entrance
      <input type="text" name="default_entrance" value="<?= e(setting('default_entrance', 'Main Entrance')) ?>" required>
    </label>
    <label>
      Timezone
      <input type="text" name="timezone" value="<?= e(setting('timezone', 'Asia/Kuala_Lumpur')) ?>" required>
    </label>
    <label class="full" style="display:flex;align-items:center;gap:0.55rem">
      <input type="checkbox" name="require_checkout" value="1" <?= setting('require_checkout', '1') === '1' ? 'checked' : '' ?>>
      Encourage check-out before new visit
    </label>
    <label>
      Language
      <input type="text" value="English" disabled>
    </label>
    <div class="full">
      <button class="btn" type="submit">Save settings</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
