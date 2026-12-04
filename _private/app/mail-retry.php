<?php
// Resending emails: the "Resend payment email" button (reservation-action.php) and the Failed emails page (/admin/emails).
// A retry rebuilds the email from the reservation as it is NOW, so a guest never gets an out-of-date email
// (e.g. no "please pay" after the reservation was cancelled). Needs config.php, db.php, mailer.php and reservation-mail.php.
declare(strict_types=1);

/** Payment deadline from now: advance bookings get 24 hours, same-day bookings 1 hour; never later than the start time. */
function payment_deadline(array $r): string
{
    $start = strtotime($r['reservation_date'] . ' ' . $r['start_time']);
    return date('Y-m-d H:i:s', min(time() + ($r['reservation_date'] === date('Y-m-d') ? 3600 : 86400), $start));
}

function load_reservation(mysqli $conn, int $id): ?array
{
    $q = $conn->prepare('SELECT * FROM reservations WHERE id = ?');
    $q->bind_param('i', $id);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
}

/**
 * Payment email again, with a new pay link and a fresh deadline (the old one ran while the guest had no instructions).
 * For approved-and-unpaid reservations, and late ones whose slot is still free (those go back to approved).
 * Returns ['ok' => bool, 'error' => ?string, 'mailed' => ?bool, 'due' => ?string]; ok false means nothing was changed or sent.
 */
function resend_payment_mail(mysqli $conn, array $r): array
{
    $fail = fn(string $error) => ['ok' => false, 'error' => $error, 'mailed' => null, 'due' => null];
    if (!in_array($r['status'], ['approved', 'late'], true)) return $fail('This reservation is ' . str_replace('_', ' ', $r['status']) . ', so it is not waiting for a payment.');
    if ((float)$r['total_amount'] <= 0 || $r['payment_submitted_at']) return $fail('This reservation is not waiting for a payment.');
    if (strtotime($r['reservation_date'] . ' ' . $r['start_time']) <= time()) return $fail('This reservation has already started, so it can no longer be paid online.');

    $id = (int)$r['id'];
    $lockName = 'reserve:' . (str_starts_with($r['amenity'], 'pickleball') ? 'pickleball' : $r['amenity']) . ':' . $r['reservation_date']; // same lock as new bookings
    $lock = $conn->prepare('SELECT GET_LOCK(?, 10)');
    $lock->bind_param('s', $lockName);
    $lock->execute();
    if ((int)$lock->get_result()->fetch_row()[0] !== 1) return $fail('The system is busy. Please try again in a moment.');
    $release = fn() => $conn->query("DO RELEASE_LOCK('" . $conn->real_escape_string($lockName) . "')");

    if ($r['status'] === 'late') {
        // The slot was released when the deadline passed: only bring it back if nobody else has booked that time since
        $q = $conn->prepare("SELECT 1 FROM reservations WHERE id <> ? AND FIND_IN_SET(amenity, ?) AND reservation_date = ?
            AND status IN ('pending', 'approved', 'paid', 'cancel_requested') AND HOUR(start_time) < ? AND HOUR(start_time) + duration_hours > ? LIMIT 1");
        $conflicts = AMENITY_CONFLICTS[$r['amenity']] ?? $r['amenity'];
        $startHour = (int)substr($r['start_time'], 0, 2);
        $endHour = $startHour + (int)$r['duration_hours'];
        $q->bind_param('issii', $id, $conflicts, $r['reservation_date'], $endHour, $startHour);
        $q->execute();
        if ($q->get_result()->num_rows) {
            $release();
            return $fail('Someone else has booked that time since the deadline passed, so this reservation cannot be brought back.');
        }
    }

    $due = payment_deadline($r);
    $q = $conn->prepare("UPDATE reservations SET status = 'approved', payment_due_at = ?, " . AUDIT_RESET_SQL . "
        WHERE id = ? AND status = ? AND payment_submitted_at IS NULL");
    $q->bind_param('sis', $due, $id, $r['status']);
    $q->execute();
    // 0 rows can also mean "already exactly like this" (resent within the same second), so check the row itself
    $now = $q->affected_rows === 1 ? null : load_reservation($conn, $id);
    $release();
    if ($now && !($now['status'] === 'approved' && $now['payment_due_at'] === $due && !$now['payment_submitted_at'])) return $fail('This reservation changed. Reload to see its status.');

    $r = load_reservation($conn, $id);
    $mailed = send_reservation_mail($r, 'payment', null, new_pay_link($conn, $id, $r['reference']));
    return ['ok' => true, 'error' => null, 'mailed' => $mailed, 'due' => $due];
}

/**
 * Retries one mail_failures row and updates it: sent, failed again (one more attempt), or skipped (no longer needed, with the reason).
 * Returns ['result' => 'sent' | 'failed' | 'skipped', 'text' => message for the admin].
 */
function retry_mail_failure(mysqli $conn, array $f, int $adminId): array
{
    $r = $f['reservation_id'] ? load_reservation($conn, (int)$f['reservation_id']) : null;
    $upcoming = $r && strtotime($r['reservation_date'] . ' ' . $r['start_time']) > time();
    $s = $r['status'] ?? null;
    $skip = null;
    $send = null; // fn(): bool, sends the up-to-date email

    $GLOBALS['MAIL_LOG_OFF'] = true; // this row is updated below, so send_reservation_mail must not log a second one
    if (!$r) {
        $skip = 'The reservation no longer exists.';
    } elseif ($f['kind'] === 'payment') {
        $res = resend_payment_mail($conn, $r);
        if (!$res['ok']) $skip = $res['error'];
        else $send = fn() => $res['mailed'];
    } elseif (in_array($f['kind'], ['received', 'link'], true)) {
        // The cancel link is the useful part: pending gets the "received" email again, approved / paid get a fresh cancel link
        if (!$upcoming || !in_array($s, ['pending', 'approved', 'paid'], true)) $skip = "The reservation is $s" . ($upcoming ? '' : ' and its date has passed') . ', so this email is no longer needed.';
        elseif ($s === 'pending' && $f['kind'] === 'received') $send = fn() => send_reservation_mail($r, 'received', new_cancel_link($conn, (int)$r['id'], $r['reference']));
        else $send = fn() => send_reservation_mail($r, 'link', new_cancel_link($conn, (int)$r['id'], $r['reference']));
    } elseif (in_array($f['kind'], ['admin_cancel_request', 'admin_cancelled'], true)) {
        $wanted = $f['kind'] === 'admin_cancel_request' ? 'cancel_requested' : 'cancelled';
        if ($s !== $wanted) $skip = 'The reservation is now ' . str_replace('_', ' ', $s) . ', so this notice is no longer needed.';
        else $send = fn() => send_admin_notice($r, $wanted === 'cancel_requested', $f['to_email'], (string)$f['to_name']);
    } else {
        // The email still matches only while the reservation is in the status it was about
        $needs = ['confirmed' => ['paid'], 'cancelled' => ['cancelled'], 'guest_cancelled' => ['cancelled'], 'cancel_approved' => ['cancelled'],
            'cancel_requested' => ['cancel_requested'], 'cancel_denied' => ['approved', 'paid'], 'updated' => ['pending', 'approved', 'paid', 'cancel_requested']][$f['kind']] ?? null;
        if (!$needs) $skip = 'Unknown email type.';
        elseif (!in_array($s, $needs, true)) $skip = 'The reservation is now ' . str_replace('_', ' ', $s) . ', so this email is no longer needed.';
        else $send = fn() => send_reservation_mail($r, $f['kind']);
    }

    $ok = $send ? $send() : false;
    $GLOBALS['MAIL_LOG_OFF'] = false;

    $id = (int)$f['id'];
    if ($skip !== null) {
        $q = $conn->prepare("UPDATE mail_failures SET status = 'skipped', note = ?, resolved_at = NOW(), resolved_by = ? WHERE id = ?");
        $q->bind_param('sii', $skip, $adminId, $id);
        $q->execute();
        return ['result' => 'skipped', 'text' => $skip];
    }
    if ($ok) {
        $q = $conn->prepare("UPDATE mail_failures SET status = 'sent', attempts = attempts + 1, last_attempt_at = NOW(), resolved_at = NOW(), resolved_by = ? WHERE id = ?");
        $q->bind_param('ii', $adminId, $id);
        $q->execute();
        return ['result' => 'sent', 'text' => 'Sent to ' . $f['to_email'] . '.'];
    }
    $error = mb_substr((string)($GLOBALS['MAIL_LAST_ERROR'] ?? 'Unknown error'), 0, 500);
    $q = $conn->prepare('UPDATE mail_failures SET attempts = attempts + 1, error = ?, last_attempt_at = NOW() WHERE id = ?');
    $q->bind_param('si', $error, $id);
    $q->execute();
    return ['result' => 'failed', 'text' => "Still failing: $error"];
}
