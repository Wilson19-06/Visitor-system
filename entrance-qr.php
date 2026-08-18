<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Entrance QR';
$currentPage = 'entrance';
$entrance = setting('default_entrance', 'Main Entrance');
$company = setting('company_name', 'Facility');
$payload = json_encode([
    'type' => 'entrance',
    'entrance' => $entrance,
    'company' => $company,
    'url' => APP_URL . '/scan.php',
], JSON_UNESCAPED_SLASHES);

$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
  new QRCode(document.getElementById("entrance-qr"), {
    text: ' . json_encode($payload) . ',
    width: 260,
    height: 260
  });
});
</script>';

require __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-head">
    <h2>Entrance access code</h2>
    <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
      <a class="btn btn-secondary btn-sm" href="<?= APP_BASE ?>/settings.php">Change entrance name</a>
    <?php endif; ?>
  </div>
  <div class="qr-hero">
    <div>
      <p class="eyebrow"><?= e($company) ?></p>
      <h2 style="margin:0.2rem 0 0.8rem;font-family:var(--display)"><?= e($entrance) ?></h2>
      <p class="muted">Display this QR at the gate. Staff can open the scanner from it, or visitors can present their personal visitor QR for check-in.</p>
    </div>
    <div id="entrance-qr"></div>
    <p class="muted">Tip: visitor check-in uses each visitor's personal QR from the Visitors page.</p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
