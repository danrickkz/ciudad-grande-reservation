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

// Runs one DELETE for this reservation: [MySQL error number (0 = ok), message]. Works with or without mysqli exceptions.
$delete = function (string $sql) use ($conn, $id): array {
    try {
        $q = $conn->prepare($sql);
        if (!$q) return [$conn->errno, $conn->error];
        $q->bind_param('i', $id);
        return $q->execute() ? [0, ''] : [$q->errno, $q->error];
    } catch (mysqli_sql_exception $e) {
        return [$e->getCode(), $e->getMessage()];
    }
};

// Child rows first, all or nothing. A history table the database doesn't have yet (1146) or that has no
// reservation_id column (1054) holds nothing to delete, so it is skipped.
$conn->begin_transaction();
foreach (['reservation_audits', 'reservation_edits', 'mail_failures'] as $table) { // fixed list
    [$errno, $error] = $delete("DELETE FROM $table WHERE reservation_id = ?");
    if ($errno && $errno !== 1146 && $errno !== 1054) break;
    $errno = 0;
}
if (!$errno) [$errno, $error] = $delete('DELETE FROM reservations WHERE id = ?');
if ($errno) {
    $conn->rollback();
    error_log("Delete reservation $id failed: $errno $error");
    // 1451: another table still points at this reservation; its name is in the message
    $blocker = $errno === 1451 && preg_match('/fails \\(`[^`]*`\\.`([^`]+)`/', $error, $m) ? " Another table ({$m[1]}) still refers to it." : '';
    $back(false, "The reservation could not be deleted (database error $errno).$blocker Nothing was changed.");
}
$conn->commit();

// Files go only after the rows are gone, and only from inside the upload folder
$base = realpath(UPLOAD_DIR);
foreach (['valid_id_path', 'selfie_path', 'payment_proof_path', 'receipt_path'] as $col) {
    $path = $r[$col] ? realpath(UPLOAD_DIR . '/' . $r[$col]) : false;
    if ($base && $path && str_starts_with($path, $base . '/') && is_file($path)) @unlink($path);
}
$back(true, 'Reservation ' . $r['reference'] . ' was deleted.');
