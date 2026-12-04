<?php
// POST /admin/reservations/receipt: an admin or staff user uploads the official receipt (OR) issued for a paid reservation.
// Fields: csrf, id, or_number, receipt (file). Adds the receipt, or replaces the current one (the old file stays on the server).
// Each upload is logged in reservation_edits, so it shows in the reservation's edit history. Always redirects back with a flash message.
declare(strict_types=1);
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../auth.php';
require __DIR__ . '/../../payment-proof.php';

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$back = function (bool $ok, string $text) use ($id): never {
    $_SESSION['flash'] = ['ok' => $ok, 'text' => $text];
    header('Location: ' . ($id ? url('/admin/reservations/view') . '?id=' . $id : url('/admin/reservations/all')), true, 303);
    exit;
};

$admin = current_admin();
if (!$admin) {
    header('Location: ' . url('/admin/login'), true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $back(false, 'Method not allowed.');
if ($admin['is_auditor']) $back(false, 'Auditors can review reservations but not change them.');
if (!csrf_ok($_POST['csrf'] ?? null)) $back(false, 'Your session expired. Reload the page and try again.');

require __DIR__ . '/../../db.php';
$q = $conn->prepare('SELECT id, status, receipt_path, receipt_number FROM reservations WHERE id = ?');
$q->bind_param('i', $id);
$q->execute();
$r = $id ? $q->get_result()->fetch_assoc() : null;
if (!$r) $back(false, 'That reservation no longer exists.');
if ($r['status'] !== 'paid') $back(false, 'The official receipt can only be uploaded once the reservation is marked as paid.');

$number = trim((string)($_POST['or_number'] ?? ''));
$file = $_FILES['receipt'] ?? null;
$errors = [];
if (!preg_match('/^[A-Za-z0-9 -]{1,60}$/', $number)) $errors[] = 'OR number: 1 to 60 letters, numbers, spaces or dashes.';
if (!$file || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) $errors[] = 'Please attach the official receipt.';
else {
    store_payment_proof($file, $fileError, true);
    if ($fileError) $errors[] = $fileError;
}
if ($errors) $back(false, "Official receipt not saved.\n" . implode("\n", $errors));

$rel = store_payment_proof($file, $fileError);
if (!$rel) $back(false, $fileError);

// Only if nothing changed since the page was loaded (still paid, same receipt)
$q = $conn->prepare("UPDATE reservations SET receipt_path = ?, receipt_number = ?, receipt_added_by = ?, receipt_added_at = NOW()
    WHERE id = ? AND status = 'paid' AND receipt_path <=> ?");
$q->bind_param('ssiis', $rel, $number, $admin['id'], $id, $r['receipt_path']);
$q->execute();
if ($q->affected_rows !== 1) {
    @unlink(UPLOAD_DIR . "/$rel");
    $back(false, 'This reservation changed while you were working on it. Reload and try again.');
}

$changes = json_encode(['receipt_number' => [$r['receipt_number'], $number], 'receipt_path' => [$r['receipt_path'], $rel]], JSON_UNESCAPED_UNICODE);
$reason = $r['receipt_path'] ? 'Replaced the official receipt' : 'Uploaded the official receipt';
$log = $conn->prepare('INSERT INTO reservation_edits (reservation_id, admin_id, reason, changes) VALUES (?, ?, ?, ?)');
$log->bind_param('iiss', $id, $admin['id'], $reason, $changes);
$log->execute();

$back(true, $r['receipt_path'] ? 'Official receipt replaced.' : 'Official receipt uploaded.');
