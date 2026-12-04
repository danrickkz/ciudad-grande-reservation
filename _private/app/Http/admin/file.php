<?php
// Streams a reservation's valid ID, selfie or payment proof or official receipt to a signed-in admin.  ?id=N&kind=validId|selfie|payment|receipt
declare(strict_types=1);
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../auth.php';

if (!current_admin()) {
    http_response_code(401);
    exit;
}
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$column = ['validId' => 'valid_id_path', 'selfie' => 'selfie_path', 'payment' => 'payment_proof_path', 'receipt' => 'receipt_path'][$_GET['kind'] ?? ''] ?? null;
if (!$id || !$column) {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../../db.php';
$q = $conn->prepare("SELECT $column FROM reservations WHERE id = ?"); // $column comes from the fixed list above
$q->bind_param('i', $id);
$q->execute();
$rel = $q->get_result()->fetch_row()[0] ?? null;

// The stored path must resolve inside the upload folder
$base = realpath(UPLOAD_DIR);
$path = $rel ? realpath(UPLOAD_DIR . '/' . $rel) : false;
if (!$base || !$path || !str_starts_with($path, $base . '/') || !is_file($path)) {
    http_response_code(404);
    exit;
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
