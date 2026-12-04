<?php
// POST /admin/reservations/payment: an admin or staff user adds the proof of payment by hand, for a guest who paid
// but could not upload it (paid by cash, sent the receipt by Viber or email, missed the upload page...).
// Fields: csrf, id, method (PAYMENT_METHOD_LABELS key), account, number, proof (file), mark_paid (checkbox).
// Only for approved or paid reservations that have no proof yet. Always redirects back to the reservation with a flash message.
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
$load = function () use ($conn, $id): ?array {
    $q = $conn->prepare('SELECT * FROM reservations WHERE id = ?');
    $q->bind_param('i', $id);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
};
$r = $id ? $load() : null;
if (!$r) $back(false, 'That reservation no longer exists.');
if (!in_array($r['status'], ['approved', 'paid'], true)) $back(false, 'Proof of payment can only be added to an approved or paid reservation.');
if ($r['payment_proof_path']) $back(false, 'This reservation already has a proof of payment.');

$method = (string)($_POST['method'] ?? '');
$account = trim((string)($_POST['account'] ?? ''));
$number = trim((string)($_POST['number'] ?? ''));
$markPaid = $r['status'] === 'approved' && !empty($_POST['mark_paid']);

$errors = [];
if (!isset(PAYMENT_METHOD_LABELS[$method])) $errors[] = 'Choose the payment method.';
if (mb_strlen($account) > 150) $errors[] = 'Account name is too long (150 characters at most).';
if ($method !== 'cash' && $account === '') $errors[] = 'Enter the account name the guest paid from.';
if ($number !== '' && !preg_match('/^[A-Za-z0-9 -]{4,60}$/', $number)) $errors[] = 'Reference number: 4 to 60 letters, numbers, spaces or dashes.';
if ($method !== 'cash' && $number === '') $errors[] = 'Enter the reference number from the receipt.';
store_payment_proof($_FILES['proof'] ?? null, $proofError, true);
if ($proofError) $errors[] = $proofError;
if ($errors) $back(false, "Proof of payment not added.\n" . implode("\n", $errors));

$rel = store_payment_proof($_FILES['proof'] ?? null, $proofError);
if (!$rel) $back(false, $proofError);

// Only if nothing changed since the page was loaded (same status, still no proof). Any change clears the audit.
$account = $account === '' ? null : $account;
$number = $number === '' ? null : $number;
$newStatus = $markPaid ? 'paid' : $r['status'];
$q = $conn->prepare("UPDATE reservations SET payment_proof_path = ?, payment_method = ?, payment_account_name = ?, payment_reference = ?,
        payment_submitted_at = COALESCE(payment_submitted_at, NOW()), payment_added_by = ?, status = ?,
        paid_at = IF(? = 'paid', COALESCE(paid_at, NOW()), paid_at), " . AUDIT_RESET_SQL . "
    WHERE id = ? AND status = ? AND payment_proof_path IS NULL");
$q->bind_param('ssssissis', $rel, $method, $account, $number, $admin['id'], $newStatus, $newStatus, $id, $r['status']);
$q->execute();
if ($q->affected_rows !== 1) {
    @unlink(UPLOAD_DIR . "/$rel");
    $back(false, 'This reservation changed while you were working on it. Reload and try again.');
}

if (!$markPaid) $back(true, $r['status'] === 'paid' ? 'Proof of payment added.' : 'Proof of payment added. Mark the reservation as paid once you have checked it.');

// Marked paid: send the guest the same confirmation email as the "Mark as paid" button
require __DIR__ . '/../../mailer.php';
require __DIR__ . '/../../reservation-mail.php';
$mailed = send_reservation_mail($load(), 'confirmed');
$back(true, $mailed
    ? 'Proof of payment added and the reservation is marked as paid. Confirmation email sent.'
    : 'Proof of payment added and marked as paid, but the confirmation email could not be sent. It is listed under Failed emails, where you can retry it.');
