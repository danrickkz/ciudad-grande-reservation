<?php
// POST /admin/reservations/delete: an admin permanently deletes a reservation. Fields: csrf, id.
// Removes its audit and edit history and its failed-email rows too, then its uploaded files (ID, selfie, proof, receipt).
// No email goes to the guest. Cannot be undone, so the view page asks first. Always redirects with a flash message.
declare(strict_types=1);
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../auth.php';

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$back = function (bool $ok, string $text) use ($id): never {
    $_SESSION['flash'] = ['ok' => $ok, 'text' => $text];
    header('Location: ' . ($ok || !$id ? url('/admin/reservations/all') : url('/admin/reservations/view') . '?id=' . $id), true, 303);
    exit;
};

$admin = current_admin();
if (!$admin) {
    header('Location: ' . url('/admin/login'), true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $back(false, 'Method not allowed.');
if (!$admin['is_admin']) $back(false, 'Only admins can delete reservations.');
if (!csrf_ok($_POST['csrf'] ?? null)) $back(false, 'Your session expired. Reload the page and try again.');
if (!$id) $back(false, 'Unknown reservation.');

require __DIR__ . '/../../db.php';
$q = $conn->prepare('SELECT reference, valid_id_path, selfie_path, payment_proof_path, receipt_path FROM reservations WHERE id = ?');
$q->bind_param('i', $id);
$q->execute();
$r = $q->get_result()->fetch_assoc();
if (!$r) $back(false, 'This reservation was already deleted.');

// Child rows first, all or nothing
$conn->begin_transaction();
try {
    foreach (['reservation_audits', 'reservation_edits', 'mail_failures', 'reservations'] as $table) {
        $q = $conn->prepare('DELETE FROM ' . $table . ' WHERE ' . ($table === 'reservations' ? 'id' : 'reservation_id') . ' = ?'); // fixed table list
        $q->bind_param('i', $id);
        $q->execute();
    }
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log("Delete reservation $id failed: " . $e->getMessage());
    $back(false, 'The reservation could not be deleted. Please try again.');
}

// Files go only after the rows are gone, and only from inside the upload folder
$base = realpath(UPLOAD_DIR);
foreach (['valid_id_path', 'selfie_path', 'payment_proof_path', 'receipt_path'] as $col) {
    $path = $r[$col] ? realpath(UPLOAD_DIR . '/' . $r[$col]) : false;
    if ($base && $path && str_starts_with($path, $base . '/') && is_file($path)) @unlink($path);
}
$back(true, 'Reservation ' . $r['reference'] . ' was deleted.');
