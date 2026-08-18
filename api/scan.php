<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!current_user()) {
    json_response(['ok' => false, 'message' => 'Please sign in again.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$payload = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$rawCode = trim((string) ($payload['qr_code'] ?? ''));
$entrance = trim((string) ($payload['entrance'] ?? setting('default_entrance', 'Main Entrance')));

if ($rawCode === '') {
    json_response(['ok' => false, 'message' => 'QR code is required.']);
}

// Entrance QR only identifies the gate — check-in needs the visitor's personal QR.
$decoded = json_decode($rawCode, true);
if (is_array($decoded) && ($decoded['type'] ?? '') === 'entrance') {
    json_response([
        'ok' => false,
        'message' => 'This is an entrance QR. Scan the visitor\'s personal QR code to check in or out.',
        'entrance' => (string) ($decoded['entrance'] ?? $entrance),
    ]);
}

$qr = strtoupper($rawCode);

$stmt = db()->prepare('SELECT * FROM visitors WHERE qr_code = ? LIMIT 1');
$stmt->execute([$qr]);
$visitor = $stmt->fetch();

if (!$visitor) {
    json_response(['ok' => false, 'message' => 'Visitor QR not found. Use a code from Visitors → View.']);
}

$blocked = is_blacklisted($visitor['full_name'], $visitor['email'], $visitor['phone']);
if ($blocked) {
    log_activity('check_in_blocked', "Blocked {$visitor['full_name']}: {$blocked['reason']}");
    json_response([
        'ok' => false,
        'message' => 'Access denied. This person is blacklisted.',
        'reason' => $blocked['reason'],
        'visitor' => [
            'name' => $visitor['full_name'],
            'company' => $visitor['company'],
        ],
    ]);
}

$openStmt = db()->prepare("SELECT * FROM visits WHERE visitor_id = ? AND status = 'inside' ORDER BY id DESC LIMIT 1");
$openStmt->execute([$visitor['id']]);
$openVisit = $openStmt->fetch();

if ($openVisit) {
    db()->prepare("UPDATE visits SET status='checked_out', check_out_at=NOW() WHERE id=?")
        ->execute([$openVisit['id']]);
    log_activity('check_out', "QR check-out: {$visitor['full_name']}");
    json_response([
        'ok' => true,
        'action' => 'check_out',
        'message' => 'Checked out successfully.',
        'visitor' => [
            'name' => $visitor['full_name'],
            'company' => $visitor['company'] ?: '—',
            'phone' => $visitor['phone'] ?: '—',
            'host' => $visitor['host_name'] ?: '—',
        ],
    ]);
}

$ins = db()->prepare(
    'INSERT INTO visits (visitor_id, check_in_at, entrance, status, checked_in_by) VALUES (?, NOW(), ?, ?, ?)'
);
$ins->execute([$visitor['id'], $entrance ?: 'Main Entrance', 'inside', current_user()['id']]);
log_activity('check_in', "QR check-in: {$visitor['full_name']} via {$entrance}");

json_response([
    'ok' => true,
    'action' => 'check_in',
    'message' => 'Checked in successfully.',
    'visitor' => [
        'name' => $visitor['full_name'],
        'company' => $visitor['company'] ?: '—',
        'phone' => $visitor['phone'] ?: '—',
        'host' => $visitor['host_name'] ?: '—',
        'purpose' => $visitor['purpose'] ?: '—',
    ],
]);
