<?php

$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';

$isLocalhost = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
    || str_contains($host, '.local');

if ($isLocalhost) {
    // Local XAMPP database
    $dsn = "mysql:host=localhost;dbname=maorin_builders;charset=utf8mb4";
    $user = "marcatech";
    $pass = "marcatech";
} else {
    // Hostinger production database
    $dsn = "mysql:host=localhost;dbname=u934498006_maorinbuilders;charset=utf8mb4";
    $user = "u934498006_maorinbuilders";
    $pass = "Maorinbuilders23";
}

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/helpers.php';

ensure_site_settings_table($pdo);

if (!empty($_SESSION['user_id'])) {
    $staffId = (int)$_SESSION['user_id'];
    $staffAccess = $pdo->prepare("SELECT u.id FROM users u
        LEFT JOIN site_settings s ON s.setting_key = CONCAT('staff_disabled_', u.id)
        WHERE u.id = ? AND COALESCE(s.setting_value, '0') <> '1'");
    $staffAccess->execute([$staffId]);
    if (!$staffAccess->fetchColumn()) {
        unset($_SESSION['user_id'], $_SESSION['name']);
    }
}
if (!empty($_SESSION['client_id'])) {
    $clientAccess = $pdo->prepare('SELECT id FROM website_clients WHERE id=?');
    $clientAccess->execute([(int)$_SESSION['client_id']]);
    if (!$clientAccess->fetchColumn()) {
        unset($_SESSION['client_id']);
    }
}


$maintenanceEnabled = maintenance_mode_is_enabled($pdo);
if ($maintenanceEnabled) {
    $maintenanceAdmin = current_user_is_admin($pdo);
    // Check the executed file so nested login routes cannot inherit the exception.
    $maintenanceLogin = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__DIR__ . '/login.php');
    header('Cache-Control: no-store');

    if (!$maintenanceAdmin && !$maintenanceLogin) {
        $message = maintenance_mode_message($pdo);
        $retryAfter = max(60, (int)site_setting_get($pdo, 'maintenance_retry_after', '3600'));
        http_response_code(503);
        header('Retry-After: ' . $retryAfter);
        $title = 'Maintenance Mode';
        include __DIR__ . '/maintenance.php';
        exit;
    }
}
?>
