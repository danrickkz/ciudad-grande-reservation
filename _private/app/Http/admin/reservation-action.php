<?php
// POST id, action, csrf. Pending: approve | reject. Approved (waiting for payment): mark_paid | cancel. Paid: cancel.
// cancel also needs reason (shown to the guest in the cancellation email, saved as cancel_reason).
// Guest asked to cancel (cancel_requested): approve_cancel | deny_cancel.
// resend_payment: approved and still unpaid, or late (deadline passed, slot still free): a fresh deadline and a new payment email.
declare(strict_types=1);
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../auth.php';
header('Content-Type: application/json; charset=utf-8');

// HTML forms (approvals / view pages) send back=approvals|view and get a redirect with a flash message instead of JSON.
// Fixed list, so this can't redirect off-site.
$back = ['approvals' => url('/admin/approvals'), 'view' => url('/admin/reservations/view') . '?id=' . (int)($_POST['id'] ?? 0)][$_POST['back'] ?? ''] ?? null;
$reply = function (int $code, array $body) use ($back): never {
    if ($back) {
        if ($code === 401) $back = url('/admin/login');
        $_SESSION['flash'] = ['ok' => $code === 200, 'text' => $body['error'] ?? match (true) {
            $body['status'] === 'rejected'  => 'Reservation rejected.',
            $body['action'] === 'deny_cancel' && $body['mailed'] === false => 'Kept the reservation, but the email to the guest could not be sent. It is listed under Failed emails, where you can retry it.',
            $body['action'] === 'deny_cancel' => 'Reservation kept. The guest was emailed.',
            $body['status'] === 'cancelled' && $body['mailed'] === false => 'Cancelled, but the email to the guest could not be sent. It is listed under Failed emails, where you can retry it.',
            $body['status'] === 'cancelled' => 'Reservation cancelled. The guest was emailed.',
            $body['action'] === 'mark_paid' && $body['mailed'] === false => 'Marked as paid, but the confirmation email could not be sent. It is listed under Failed emails, where you can retry it.',
            $body['action'] === 'mark_paid' => 'Marked as paid. Confirmation email sent.',
            $body['action'] === 'resend_payment' && $body['mailed'] === false => 'The payment email could not be sent. It is listed under Failed emails, where you can retry it.',
            $body['action'] === 'resend_payment' => 'Payment email sent again. The guest has until ' . date('M j, g:i A', strtotime($body['due'])) . ' to pay.',
            $body['status'] === 'paid' && $body['mailed'] === false => 'Approved (free, no payment needed), but the confirmation email could not be sent. It is listed under Failed emails, where you can retry it.',
            $body['status'] === 'paid'     => 'Approved. It is free, so it is confirmed and the guest was emailed.',
            $body['mailed'] === false      => 'Approved, but the payment email could not be sent. It is listed under Failed emails, where you can retry it.',
            default                        => 'Reservation approved. Payment instructions sent to the guest.',
        }];
        header('Location: ' . $back, true, 303);
        exit;
    }
    http_response_code($code); echo json_encode($body); exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') $reply(405, ['error' => 'Method not allowed.']);
if (!current_admin()) $reply(401, ['error' => 'Please sign in again.']);
if (current_admin()['is_auditor']) $reply(403, ['error' => 'Auditors can review reservations but not change them.']);
if (!csrf_ok($_POST['csrf'] ?? null)) $reply(403, ['error' => 'Your session expired. Reload the page and try again.']);

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$action = (string)($_POST['action'] ?? '');
// action => [new status, statuses it may come from]
[$status, $from] = ['approve' => ['approved', ['pending']], 'reject' => ['rejected', ['pending']], 'mark_paid' => ['paid', ['approved']],
    'cancel' => ['cancelled', ['approved', 'paid']], 'approve_cancel' => ['cancelled', ['cancel_requested']],
    'deny_cancel' => ['approved', ['cancel_requested']], 'resend_payment' => ['approved', ['approved', 'late']]][$action] ?? [null, null];
if (!$id || !$status) $reply(422, ['error' => 'Unknown reservation or action.']);
$reason = $action === 'cancel' ? mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 255) : null;
if ($reason === '') $reply(422, ['error' => 'Please give a reason for cancelling.']);

require __DIR__ . '/../../db.php';
$load = function () use ($conn, $id): ?array {
    $q = $conn->prepare('SELECT * FROM reservations WHERE id = ?');
    $q->bind_param('i', $id);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
};
$r = $load();
if (!$r || !in_array($r['status'], $from, true)) $reply(409, ['error' => 'This reservation was already reviewed. Reload to see its status.']);

require __DIR__ . '/../../mailer.php';
require __DIR__ . '/../../reservation-mail.php';
require __DIR__ . '/../../mail-retry.php';

if ($action === 'resend_payment') {
    // For a guest who never got (or lost) the payment email: fresh deadline + new pay link (app/mail-retry.php)
    $res = resend_payment_mail($conn, $r);
    if (!$res['ok']) $reply(409, ['error' => $res['error']]);
    $reply(200, ['id' => $id, 'status' => 'approved', 'action' => $action, 'mailed' => $res['mailed'], 'due' => $res['due']]);
}

$due = null;
if ($action === 'approve' && (float)$r['total_amount'] <= 0) {
    $status = 'paid'; // free booking: nothing to pay, confirm right away
} elseif ($action === 'approve') {
    $due = payment_deadline($r);
}
if ($action === 'deny_cancel' && $r['paid_at']) $status = 'paid'; // back to where it was before the request

// Only moves from the status we just read, so a parallel action wins cleanly
// A status change clears any audit, so the auditor reviews the reservation again in its new state
$q = $conn->prepare("UPDATE reservations SET status = ?, payment_due_at = COALESCE(?, payment_due_at),
    paid_at = IF(? = 'paid', COALESCE(paid_at, NOW()), paid_at), cancel_reason = COALESCE(?, cancel_reason), " . AUDIT_RESET_SQL . " WHERE id = ? AND status = ?");
$q->bind_param('ssssis', $status, $due, $status, $reason, $id, $r['status']);
$q->execute();
if ($q->affected_rows !== 1) $reply(409, ['error' => 'This reservation was already reviewed. Reload to see its status.']);

// Email the guest about everything but a rejection.
// shortcut: rejections send no email yet, add one here if the client wants it
$mailed = null;
if ($status !== 'rejected') {
    $r = $load();
    $mailed = match (true) {
        $status === 'approved' && $action === 'approve' => send_reservation_mail($r, 'payment', null, new_pay_link($conn, $id, $r['reference'])),
        $status === 'paid' && $action !== 'deny_cancel' => send_reservation_mail($r, 'confirmed'),
        default => send_reservation_mail($r, ['cancel' => 'cancelled', 'approve_cancel' => 'cancel_approved', 'deny_cancel' => 'cancel_denied'][$action]),
    };
}
$reply(200, ['id' => $id, 'status' => $status, 'action' => $action, 'mailed' => $mailed]);
