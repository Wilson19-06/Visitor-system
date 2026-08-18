<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    if (!str_starts_with($path, 'http')) {
        $path = APP_BASE . '/' . ltrim($path, '/');
    }
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), (string) $token)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }
}

function generate_qr_code(): string
{
    return strtoupper(bin2hex(random_bytes(8)));
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $stmt = db()->query('SELECT setting_key, setting_value FROM settings');
        $cache = [];
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

function log_activity(string $action, string $details = ''): void
{
    $stmt = db()->prepare(
        'INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $_SESSION['user']['id'] ?? null,
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

function is_blacklisted(?string $name, ?string $email, ?string $phone): ?array
{
    $sql = 'SELECT * FROM blacklist WHERE 1=0';
    $params = [];

    $conditions = [];
    if ($name !== null && $name !== '') {
        $conditions[] = 'LOWER(full_name) = LOWER(?)';
        $params[] = $name;
    }
    if ($email !== null && $email !== '') {
        $conditions[] = 'LOWER(email) = LOWER(?)';
        $params[] = $email;
    }
    if ($phone !== null && $phone !== '') {
        $conditions[] = 'phone = ?';
        $params[] = $phone;
    }

    if ($conditions === []) {
        return null;
    }

    $sql = 'SELECT * FROM blacklist WHERE ' . implode(' OR ', $conditions) . ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function format_datetime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    return date('M j, Y g:i A', strtotime($dt));
}

function active_nav(string $page, string $current): string
{
    return $page === $current ? 'is-active' : '';
}