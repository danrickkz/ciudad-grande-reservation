<?php
// Guest emails about one reservation, the guest's private cancel link, and the admin notice when a guest cancels.
// Needs config.php and mailer.php loaded first.
// Every email that fails is saved in the mail_failures table, and retried from /admin/emails (app/mail-retry.php).
declare(strict_types=1);

/** Absolute link for emails. Uses APP_URL when set (production), else this request's host. */
function app_url(string $path): string
{
    if (APP_URL !== '') return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
    // shortcut: the Host header is client-supplied, so set APP_URL in config.php before going live
    $scheme = ($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

/** A fresh private cancel link for this reservation (replaces any older link). Only the hash is stored. */
function new_cancel_link(mysqli $conn, int $id, string $reference): string
{
    $token = bin2hex(random_bytes(24));
    $hash = hash('sha256', $token);
    $q = $conn->prepare('UPDATE reservations SET cancel_token_hash = ? WHERE id = ?');
    $q->bind_param('si', $hash, $id);
    $q->execute();
    return app_url('/cancel') . '?' . http_build_query(['ref' => $reference, 't' => $token]);
}

/** A fresh private payment link (replaces any older one). Only the hash is stored. */
function new_pay_link(mysqli $conn, int $id, string $reference): string
{
    $token = bin2hex(random_bytes(24));
    $hash = hash('sha256', $token);
    $q = $conn->prepare('UPDATE reservations SET pay_token_hash = ? WHERE id = ?');
    $q->bind_param('si', $hash, $id);
    $q->execute();
    return app_url('/pay') . '?' . http_build_query(['ref' => $reference, 't' => $token]);
}

/** Label => value rows describing a reservation, shared by every email. */
function reservation_rows(array $r): array
{
    $hour = fn(int $h) => date('g:i A', mktime($h, 0));
    $start = (int)substr($r['start_time'], 0, 2);
    $hours = (int)$r['duration_hours'];
    $total = (float)$r['total_amount'];
    $rows = [
        'Reference' => $r['reference'],
        'Amenity'   => AMENITY_LABELS[$r['amenity']] ?? $r['amenity'],
        'Date'      => date('l, F j, Y', strtotime($r['reservation_date'])),
        'Time'      => $hour($start) . ' – ' . $hour($start + $hours) . " ($hours " . ($hours === 1 ? 'hour' : 'hours') . ')',
        'Rate'      => $total > 0 ? 'PHP ' . number_format($total, 2) : 'Free',
    ];
    $fee = (float)($r['reservation_fee'] ?? 0);
    if ($fee > 0) {
        $rows['Rate'] = 'PHP ' . number_format($total - $fee, 2);
        $rows['Reservation fee'] = 'PHP ' . number_format($fee, 2) . ' (non-refundable)';
        $rows['Total'] = 'PHP ' . number_format($total, 2);
    }
    if ($r['purpose']) $rows['Purpose'] = $r['purpose'] === 'Others' && $r['purpose_other'] ? 'Others: ' . $r['purpose_other'] : $r['purpose'];
    return $rows;
}

/**
 * Email the guest. $kind: received | payment | confirmed | cancelled (by admin) | guest_cancelled | cancel_requested | cancel_approved | cancel_denied | link | updated (an admin changed the details).
 * $cancelLink adds a "Request cancellation" button. $payLink (with kind payment) adds the payment QR codes and a "Upload proof of payment" button.
 */
function send_reservation_mail(array $r, string $kind, ?string $cancelLink = null, ?string $payLink = null): bool
{
    $due = $r['payment_due_at'] ? date('l, F j, g:i A', strtotime($r['payment_due_at'])) : '';
    [$heading, $intro, $note, $subject] = match ($kind) {
        'updated'          => ['Your reservation was updated', 'the admin updated your reservation. Here are the current details.',
                               'If something looks wrong, please reply to this email or contact the admin.', 'Reservation updated'],
        'received'         => ['We received your reservation', 'thanks for booking. Your reservation is pending until the admin reviews it. Once it is approved, we will email you the payment instructions.',
                               'Keep this email. You can use the button below if your plans change.', 'Reservation received'],
        'payment'          => ['Approved: please complete your payment', "the admin approved your reservation. To confirm it, scan one of the QR codes below to pay, then upload your proof of payment by <b>$due</b>.",
                               'If we do not receive your payment by then, your reservation is released and the time slot opens to others.', 'Payment needed'],
        'confirmed'        => ['Your reservation is confirmed', 'we received your payment and your reservation is confirmed. See you there!',
                               'Please bring a valid ID. Show your reference number at the venue if asked.', 'Reservation confirmed'],
        'cancelled'        => ['Your reservation was cancelled', 'the admin cancelled your reservation below. The time slot is no longer held for you.',
                               'If you think this is a mistake or want to book another time, please contact the admin.', 'Reservation cancelled'],
        'guest_cancelled'  => ['Your reservation is cancelled', 'as you asked, we cancelled your reservation below. The time slot is now open to others.',
                               'Want another time? You can book again anytime.', 'Reservation cancelled'],
        'cancel_requested' => ['We received your cancellation request', 'we sent your request to the admin. Your reservation stays on hold until they review it, and we will email you the result.',
                               'Changed your mind? Contact the admin before they review it.', 'Cancellation requested'],
        'cancel_approved'  => ['Your cancellation was approved', 'the admin approved your cancellation. The time slot is now open to others.',
                               'Want another time? You can book again anytime.', 'Cancellation approved'],
        'cancel_denied'    => ['Your reservation is still on', 'the admin reviewed your cancellation request and kept your reservation below.',
                               'Please contact the admin if you have questions.', 'Cancellation not approved'],
        'link'             => ['Your cancellation link', 'here is the link you asked for. Use it to request a cancellation of the reservation below.',
                               'Did not ask for this? You can ignore this email. Nothing changes unless you use the button.', 'Your cancellation link'],
    };

    $rows = reservation_rows($r);
    if ($kind === 'payment') $rows += ['Pay by' => $due];
    if ($kind === 'cancelled' && $r['cancel_reason']) $rows += ['Reason' => $r['cancel_reason']];
    $first = explode(' ', trim($r['full_name']))[0];
    $h = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $tableRows = '';
    foreach ($rows as $k => $v) {
        $tableRows .= '<tr><td style="padding:8px 0;color:#666;border-bottom:1px solid #eee">' . $h($k) . '</td>'
            . '<td style="padding:8px 0;font-weight:600;text-align:right;border-bottom:1px solid #eee">' . $h($v) . '</td></tr>';
    }
    $button = $cancelLink
        ? '<p style="margin:24px 0 0"><a href="' . $h($cancelLink) . '" style="display:inline-block;padding:12px 20px;border-radius:10px;background:#26372A;color:#fff;font-weight:600;text-decoration:none">Request cancellation</a></p>'
          . '<p style="margin:8px 0 0;font-size:12px;color:#999">This link is private to you. Do not share it.</p>'
        : '';
    $images = [];
    if ($payLink) {
        // One QR per payment option (PAYMENT_OPTIONS in config.php); the guest picks the one they used on the pay page
        $qrs = '';
        foreach (array_values(PAYMENT_OPTIONS) as $i => $opt) {
            // A missing image file would make PHPMailer drop the whole email, so leave that QR out (the pay page still shows the others)
            $file = dirname(ROOT) . '/' . $opt['qr'];
            if (!is_file($file)) {
                error_log("payment email: QR image not found, left out: $file");
                continue;
            }
            $images["payqr$i"] = $file;
            $qrs .= '<td style="padding:0 6px;text-align:center;vertical-align:top"><img src="cid:payqr' . $i . '" alt="' . $h($opt['label']) . ' QR code" width="220" style="max-width:100%;border-radius:12px">'
                . '<div style="margin-top:6px;font-size:13px;font-weight:600;color:#26372A">Option ' . ($i + 1) . ': ' . $h($opt['label']) . '</div></td>';
        }
        $button = ($qrs ? '<p style="margin:24px 0 8px;font-size:13px;color:#666;text-align:center">Pay with any one of these:</p>'
            . '<table role="presentation" style="width:100%;border-collapse:collapse"><tr>' . $qrs . '</tr></table>' : '')
            . '<p style="margin:24px 0 0"><a href="' . $h($payLink) . '" style="display:inline-block;padding:12px 20px;border-radius:10px;background:#26372A;color:#fff;font-weight:600;text-decoration:none">Upload proof of payment</a></p>'
            . '<p style="margin:8px 0 0;font-size:12px;color:#999">This link is private to you. Do not share it.</p>';
    }
    $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:520px;margin:0 auto;color:#1d1d1f">'
        . '<h2 style="margin:0 0 4px">' . $heading . '</h2>'
        . '<p style="margin:0 0 20px;color:#555">Hi ' . $h($first) . ', ' . $intro . '</p>'
        . '<table style="width:100%;border-collapse:collapse;font-size:14px">' . $tableRows . '</table>'
        . '<p style="margin:20px 0 0;font-size:13px;color:#666">' . $note . '</p>'
        . $button
        . '<p style="margin:16px 0 0;font-size:12px;color:#999">Ciudad Grande Court Reservation</p></div>';
    $text = "$heading\n\nHi $first, " . strip_tags($intro) . "\n\n";
    foreach ($rows as $k => $v) $text .= "$k: $v\n";
    $text .= "\n$note\n" . ($cancelLink ? "\nRequest cancellation (private link): $cancelLink\n" : '')
        . ($payLink ? "\nPay with one of the QR codes in this email (" . implode(' or ', array_column(PAYMENT_OPTIONS, 'label')) . "), then upload your proof of payment (private link): $payLink\n" : '');

    $subject = "$subject: {$rows['Amenity']} on " . date('M j', strtotime($r['reservation_date'])) . " ({$r['reference']})";
    $ok = send_mail($r['email'], $r['full_name'], $subject, $html, $text, $images);
    record_mail_result($ok, (int)$r['id'], $kind, $r['email'], $r['full_name'], $subject);
    return $ok;
}

/**
 * Keeps mail_failures up to date: a failed email is saved (or its open entry gets one more attempt),
 * and a later success for the same reservation, kind and address closes the open entry (e.g. after "Resend payment email").
 * Never throws: email logging must not break the page (e.g. before the table exists).
 */
function record_mail_result(bool $ok, ?int $reservationId, string $kind, string $email, string $name, string $subject): void
{
    $conn = $GLOBALS['conn'] ?? null;
    if (!empty($GLOBALS['MAIL_LOG_OFF']) || !$conn instanceof mysqli) return; // mail-retry.php records its own result
    try {
        if ($ok) {
            $q = $conn->prepare("UPDATE mail_failures SET status = 'sent', resolved_at = NOW() WHERE status = 'failed' AND reservation_id <=> ? AND kind = ? AND to_email = ?");
            $q->bind_param('iss', $reservationId, $kind, $email);
            $q->execute();
            return;
        }
        $error = mb_substr((string)($GLOBALS['MAIL_LAST_ERROR'] ?? 'Unknown error'), 0, 500);
        $q = $conn->prepare("UPDATE mail_failures SET attempts = attempts + 1, error = ?, subject = ?, last_attempt_at = NOW()
            WHERE status = 'failed' AND reservation_id <=> ? AND kind = ? AND to_email = ?");
        $q->bind_param('ssiss', $error, $subject, $reservationId, $kind, $email);
        $q->execute();
        if ($q->affected_rows > 0) return;
        $q = $conn->prepare('INSERT INTO mail_failures (reservation_id, kind, to_email, to_name, subject, error, last_attempt_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $q->bind_param('isssss', $reservationId, $kind, $email, $name, $subject, $error);
        $q->execute();
    } catch (Throwable $e) {
        error_log('mail_failures: ' . $e->getMessage());
    }
}

/** Tell every active admin and staff user (not auditors) that a guest cancelled or asked to cancel. */
function notify_admins(mysqli $conn, array $r, bool $needsReview): void
{
    foreach ($conn->query("SELECT email, full_name FROM admins WHERE is_active = 1 AND role <> 'auditor'")->fetch_all(MYSQLI_ASSOC) as $a) {
        send_admin_notice($r, $needsReview, $a['email'], $a['full_name']);
    }
}

/** One admin's copy of the cancellation notice. Kind admin_cancel_request or admin_cancelled in mail_failures. */
function send_admin_notice(array $r, bool $needsReview, string $email, string $name): bool
{
    $rows = reservation_rows($r) + ['Guest' => $r['full_name'] . ' <' . $r['email'] . '>', 'Reason' => $r['cancel_reason'] ?: '—'];
    $what = $needsReview ? 'asked to cancel an approved reservation. Review it in Approvals.' : 'cancelled a pending reservation. The slot is open again.';
    $h = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:520px;margin:0 auto;color:#1d1d1f"><p>' . $h($r['full_name']) . ' ' . $what . '</p><table style="font-size:14px">';
    $text = "{$r['full_name']} $what\n\n";
    foreach ($rows as $k => $v) {
        $html .= '<tr><td style="padding:4px 12px 4px 0;color:#666">' . $h($k) . '</td><td style="font-weight:600">' . $h($v) . '</td></tr>';
        $text .= "$k: $v\n";
    }
    $link = app_url('/admin/reservations/view') . '?id=' . (int)$r['id'];
    $html .= '</table><p><a href="' . $h($link) . '">Open in admin</a></p></div>';
    $text .= "\nOpen in admin: $link\n";
    $subject = ($needsReview ? 'Cancellation request: ' : 'Guest cancelled: ') . $r['reference'];
    $ok = send_mail($email, $name, $subject, $html, $text);
    record_mail_result($ok, (int)$r['id'], $needsReview ? 'admin_cancel_request' : 'admin_cancelled', $email, $name, $subject);
    return $ok;
}
