<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/includes/purchase_photo_scan.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function scan_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    scan_response(405, ['message' => 'Submit a photo to scan.']);
    exit;
}

redirect_if_not_logged_in();
if (!can_use_purchase_photo_scan($pdo)) {
    scan_response(403, ['message' => 'Experimental photo scanning is disabled or unavailable for your role.']);
    exit;
}

try {
    csrf_verify();
} catch (RuntimeException $e) {
    scan_response(403, ['message' => 'Refresh the purchase form and try again.']);
    exit;
}
session_write_close();

$upload = $_FILES['photo'] ?? null;
if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
    !is_uploaded_file($upload['tmp_name']) || $upload['size'] > 10 * 1024 * 1024) {
    scan_response(422, ['message' => 'Choose a JPEG or PNG photo up to 10 MB.']);
    exit;
}
$path = $upload['tmp_name'];
$image = @getimagesize($path);
if (!$image || !in_array($image[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) ||
    $image[0] * $image[1] > 32000000) {
    scan_response(422, ['message' => 'Choose a valid JPEG or PNG photo up to 32 megapixels.']);
    exit;
}

try {
    $fields = purchase_photo_fields(purchase_photo_text($path));
    scan_response(200, ['fields' => (object)$fields]);
} catch (RuntimeException $e) {
    scan_response(503, ['message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('Purchase photo scan failed (' . get_class($e) . ').');
    scan_response(503, ['message' => 'The scan could not finish. You can still enter the purchase manually.']);
}
