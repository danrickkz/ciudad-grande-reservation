<?php
// POST /admin/audit/action: an auditor records the audit of an approved or paid reservation.
// Fields: csrf, id, result (verified | flagged | clear), note (required to flag), back (audit | view).
// Every audit is also kept in reservation_audits, so the history stays even after a later change clears the current audit.
declare(strict_types=1);
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../auth.php';

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
// Fixed list, so this can't redirect off-site
$to = ($_POST['back'] ?? '') === 'view' && $id ? url('/admin/reservations/view') . '?id=' . $id : url('/admin/audit');
$back = function (bool $ok, string $text) use ($to): never {
    $_SESSION['flash'] = ['ok' => $ok, 'text' => $text];
    header('Location: ' . $to, true, 303);
    exit;
};

$admin = current_admin();
if (!$admin) {
    header('Location: ' . url('/admin/login'), true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $back(false, 'Method not allowed.');
if (!$admin['is_auditor']) $back(false, 'Only auditors can record an audit.');
if (!csrf_ok($_POST['csrf'] ?? null)) $back(false, 'Your session expired. Reload the page and try again.');

$result = (string)($_POST['result'] ?? '');
$note = trim((string)($_POST['note'] ?? ''));
if (!$id || ($result !== 'clear' && !isset(AUDIT_RESULTS[$result]))) $back(false, 'Unknown reservation or audit result.');
if ($result === 'flagged' && $note === '') $back(false, 'Add a note saying what is wrong before flagging.');
if (mb_strlen($note) > 255) $back(false, 'Keep the note to 255 characters.');

require __DIR__ . '/../../db.php';
$q = $conn->prepare('SELECT id, reference, status, total_amount FROM reservations WHERE id = ? AND ' . AUDIT_SCOPE_SQL);
$q->bind_param('i', $id);
$q->execute();
$r = $q->get_result()->fetch_assoc();
if (!$r) $back(false, 'Only approved and paid reservations can be audited. Reload to see its status.');

$dbResult = $result === 'clear' ? null : $result;
$dbNote = $note === '' ? null : $note;
// Same status as just read, so an audit never lands on a reservation that changed in between
$q = $result === 'clear'
    ? $conn->prepare('UPDATE reservations SET ' . AUDIT_RESET_SQL . ' WHERE id = ? AND status = ?')
    : $conn->prepare('UPDATE reservations SET audit_result = ?, audit_note = ?, audited_by = ?, audited_at = NOW() WHERE id = ? AND status = ?');
$result === 'clear' ? $q->bind_param('is', $id, $r['status']) : $q->bind_param('ssiis', $dbResult, $dbNote, $admin['id'], $id, $r['status']);
$q->execute();
if ($result !== 'clear' && $q->affected_rows !== 1) $back(false, 'This reservation changed while you were reviewing it. Reload and check it again.');

$log = $conn->prepare('INSERT INTO reservation_audits (reservation_id, auditor_id, result, note, reservation_status, total_amount) VALUES (?, ?, ?, ?, ?, ?)');
$logResult = $result; // verified | flagged | clear
$log->bind_param('iisssd', $id, $admin['id'], $logResult, $dbNote, $r['status'], $r['total_amount']);
$log->execute();

$back(true, match ($result) {
    'verified' => "{$r['reference']} marked as verified.",
    'flagged'  => "{$r['reference']} flagged. Admins will see your note on the reservation.",
    default    => "Audit cleared for {$r['reference']}. It is back in the To audit list.",
});
