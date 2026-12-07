<?php
// /admin/reservations/edit?id=N: admins and auditors correct a reservation: guest details, amenity / date / time, amounts,
// payment details and status (any status, so a late or cancelled reservation can be brought back).
// Every save needs a reason and is kept in reservation_edits (shown on the reservation page). A save also clears the audit.
// Setting the status to Cancelled also needs a cancel reason, which the guest sees in the cancellation email.
// Moving to a status that holds the slot (pending, approved, paid, cancel requested) checks that nobody else has that time.
// The Payment section also takes a proof-of-payment file (adds one, or replaces the current one; the old file stays on the server).
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_admin();
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$viewUrl = url('/admin/reservations/view') . '?id=' . $id;
if (!$admin['is_admin'] && !$admin['is_auditor']) {
    $_SESSION['flash'] = ['ok' => false, 'text' => 'Only admins and auditors can edit reservations.'];
    header('Location: ' . $viewUrl, true, 303);
    exit;
}
require ROOT . '/app/db.php';
require ROOT . '/app/rates.php';
require ROOT . '/app/mailer.php';
require ROOT . '/app/reservation-mail.php';
require ROOT . '/app/mail-retry.php';
require ROOT . '/app/payment-proof.php';

$r = $id ? load_reservation($conn, $id) : null;
if (!$r) {
    http_response_code(404);
    require ROOT . '/resources/views/errors/404.php';
    exit;
}

const EDIT_STATUSES = ['pending' => 'Pending', 'approved' => 'Approved (waiting for payment)', 'paid' => 'Paid', 'late' => 'Late (deadline passed)',
    'cancel_requested' => 'Cancellation requested', 'cancelled' => 'Cancelled', 'rejected' => 'Rejected'];
const HOLDS_SLOT = ['pending', 'approved', 'paid', 'cancel_requested'];
const EDIT_PURPOSES = ['Basketball', 'Volleyball', 'School Activities', 'Others'];
// Field => label, for the change log
const EDIT_LABELS = ['full_name' => 'Name', 'email' => 'Email', 'contact_no' => 'Contact no.', 'address' => 'Address', 'resident_status' => 'Resident status',
    'amenity' => 'Amenity', 'reservation_date' => 'Date', 'start_time' => 'Start time', 'duration_hours' => 'Hours', 'purpose' => 'Purpose', 'purpose_other' => 'Purpose (other)',
    'total_amount' => 'Total', 'reservation_fee' => 'Reservation fee', 'status' => 'Status', 'payment_due_at' => 'Pay by', 'payment_method' => 'Payment method',
    'payment_account_name' => 'Account name', 'payment_reference' => 'Payment reference', 'paid_at' => 'Paid on', 'payment_proof_path' => 'Proof of payment', 'cancel_reason' => 'Cancel reason'];

$dtLocal = fn(?string $dt) => $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
$v = [ // form values: from the reservation, then from the posted form
    'full_name' => $r['full_name'], 'email' => $r['email'], 'contact_no' => $r['contact_no'], 'address' => (string)$r['address'],
    'resident_status' => $r['resident_status'], 'amenity' => $r['amenity'], 'reservation_date' => $r['reservation_date'],
    'start' => (int)substr($r['start_time'], 0, 2), 'hours' => (int)$r['duration_hours'], 'purpose' => (string)$r['purpose'], 'purpose_other' => (string)$r['purpose_other'],
    'court' => number_format((float)$r['total_amount'] - (float)$r['reservation_fee'], 2, '.', ''), 'fee' => number_format((float)$r['reservation_fee'], 2, '.', ''),
    'status' => $r['status'], 'payment_due_at' => $dtLocal($r['payment_due_at']), 'payment_method' => (string)$r['payment_method'],
    'payment_account_name' => (string)$r['payment_account_name'], 'payment_reference' => (string)$r['payment_reference'], 'paid_at' => $dtLocal($r['paid_at']),
    'cancel_reason' => (string)$r['cancel_reason'], 'reason' => '', 'notify' => false,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = fn(string $k) => trim((string)($_POST[$k] ?? ''));
    foreach (array_keys($v) as $k) if ($k !== 'notify') $v[$k] = $in($k);
    $v['start'] = (int)$v['start'];
    $v['hours'] = (int)$v['hours'];
    $v['contact_no'] = preg_replace('/[\s-]/', '', $v['contact_no']);
    $v['notify'] = !empty($_POST['notify']);

    if (!csrf_ok($_POST['csrf'] ?? null)) $errors['form'] = 'Your session expired. Reload the page and try again.';
    if ($v['full_name'] === '' || mb_strlen($v['full_name']) > 150) $errors['full_name'] = 'Enter the guest\'s full name.';
    if (mb_strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email.';
    if (!preg_match('/^(09\d{9}|\+639\d{9})$/', $v['contact_no'])) $errors['contact_no'] = 'Use a PH mobile number like 09XXXXXXXXX or +639XXXXXXXXX.';
    if (mb_strlen($v['address']) > 255) $errors['address'] = 'Address is too long.';
    if (!in_array($v['resident_status'], ['homeowner', 'non_member'], true)) $errors['resident_status'] = 'Choose the resident status.';
    if (!isset(AMENITY_LABELS[$v['amenity']])) $errors['amenity'] = 'Choose an amenity.';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $v['reservation_date']);
    if (!$date || $date->format('Y-m-d') !== $v['reservation_date']) $errors['reservation_date'] = 'Pick a date.';
    if ($v['start'] < FIRST_START || $v['start'] > LAST_START) $errors['start'] = 'Choose a start time.';
    if ($v['hours'] < 1 || $v['start'] + $v['hours'] > CLOSE_HOUR) $errors['hours'] = 'Choose an end time no later than closing (10:00 PM).';
    if ($v['amenity'] === 'basketball') {
        if (!in_array($v['purpose'], EDIT_PURPOSES, true)) $errors['purpose'] = 'Choose a purpose.';
        elseif ($v['purpose'] === 'Others' && ($v['purpose_other'] === '' || mb_strlen($v['purpose_other']) > 120)) $errors['purpose_other'] = 'Say what the purpose is.';
    }
    foreach (['court', 'fee'] as $k) {
        if (!is_numeric($v[$k]) || (float)$v[$k] < 0 || (float)$v[$k] > 1000000) $errors[$k] = 'Enter an amount in pesos (0 or more).';
    }
    if (!isset(EDIT_STATUSES[$v['status']])) $errors['status'] = 'Choose a status.';
    if (mb_strlen($v['cancel_reason']) > 255) $errors['cancel_reason'] = 'Keep the reason under 255 characters.';
    elseif ($v['status'] === 'cancelled' && $r['status'] !== 'cancelled' && $v['cancel_reason'] === '') $errors['cancel_reason'] = 'Say why it is cancelled (the guest sees this).';
    $dt = function (string $k) use (&$v, &$errors): ?string {
        if ($v[$k] === '') return null;
        $d = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $v[$k]);
        if (!$d) { $errors[$k] = 'Enter a valid date and time.'; return null; }
        return $d->format('Y-m-d H:i:00');
    };
    $due = $dt('payment_due_at');
    $paidAt = $dt('paid_at');
    if ($v['payment_method'] !== '' && !isset(PAYMENT_METHOD_LABELS[$v['payment_method']])) $errors['payment_method'] = 'Choose a payment method.';
    if (mb_strlen($v['payment_account_name']) > 150) $errors['payment_account_name'] = 'Account name is too long.';
    if ($v['payment_reference'] !== '' && !preg_match('/^[A-Za-z0-9 -]{4,60}$/', $v['payment_reference'])) $errors['payment_reference'] = '4 to 60 letters, numbers, spaces or dashes.';
    if ($v['reason'] === '' || mb_strlen($v['reason']) > 255) $errors['reason'] = 'Say why you are making this change (it is kept in the edit history).';
    // Optional proof file: checked now, saved only once everything else is valid
    $proofFile = $_FILES['proof'] ?? null;
    $hasProof = $proofFile && !is_array($proofFile['error']) && $proofFile['error'] !== UPLOAD_ERR_NO_FILE;
    if ($hasProof) {
        store_payment_proof($proofFile, $proofError, true);
        if ($proofError) $errors['proof'] = $proofError;
    }

    if (!$errors) {
        $total = round((float)$v['court'] + (float)$v['fee'], 2);
        $status = $v['status'];
        $notes = [];
        // Paid keeps (or gets) a paid time; any other status has none
        $paidAt = $status === 'paid' ? ($paidAt ?? $r['paid_at'] ?? date('Y-m-d H:i:s')) : null;
        // Approved and still unpaid needs a deadline in the future, or the site marks it late again straight away
        $new = ['reservation_date' => $v['reservation_date'], 'start_time' => sprintf('%02d:00:00', $v['start'])];
        if ($status === 'approved' && !$r['payment_submitted_at'] && $total > 0 && (!$due || strtotime($due) <= time())) {
            $due = payment_deadline($new);
            if (strtotime($due) <= time()) $errors['status'] = 'This reservation has already started, so it cannot wait for a payment. Mark it as paid, or change the date or time.';
            else $notes[] = 'The pay-by time was in the past, so it was set to ' . date('M j, g:i A', strtotime($due)) . '.';
        }
    }

    if (!$errors) {
        $data = [
            'full_name' => $v['full_name'], 'email' => $v['email'], 'contact_no' => $v['contact_no'], 'address' => $v['address'] === '' ? null : $v['address'],
            'resident_status' => $v['resident_status'], 'amenity' => $v['amenity'], 'reservation_date' => $v['reservation_date'],
            'start_time' => sprintf('%02d:00:00', $v['start']), 'duration_hours' => $v['hours'],
            'purpose' => $v['amenity'] === 'basketball' ? $v['purpose'] : null,
            'purpose_other' => $v['amenity'] === 'basketball' && $v['purpose'] === 'Others' ? $v['purpose_other'] : null,
            'total_amount' => number_format($total, 2, '.', ''), 'reservation_fee' => number_format((float)$v['fee'], 2, '.', ''),
            'status' => $status, 'payment_due_at' => $due, 'payment_method' => $v['payment_method'] === '' ? null : $v['payment_method'],
            'payment_account_name' => $v['payment_account_name'] === '' ? null : $v['payment_account_name'],
            'payment_reference' => $v['payment_reference'] === '' ? null : $v['payment_reference'], 'paid_at' => $paidAt,
        ];
        if ($status === 'cancelled' && $v['cancel_reason'] !== (string)$r['cancel_reason']) $data['cancel_reason'] = $v['cancel_reason'];
        // Only what actually changed (compared as text, so 120 and 120.00 or 09:00 and 09:00:00 count as the same)
        $norm = fn($k, $x) => $x === null ? null : (in_array($k, ['total_amount', 'reservation_fee'], true) ? number_format((float)$x, 2, '.', '')
            : (in_array($k, ['payment_due_at', 'paid_at'], true) ? date('Y-m-d H:i', strtotime((string)$x)) : (string)$x));
        $changes = [];
        foreach ($data as $k => $x) {
            if ($norm($k, $r[$k]) !== $norm($k, $x)) $changes[$k] = [$r[$k], $x];
        }
        if ($hasProof) $changes['payment_proof_path'] = [$r['payment_proof_path'], 'new file']; // real path filled in when saved
        if (!$changes) $errors['form'] = 'Nothing was changed.';
    }

    if (!$errors) {
        $slotMoved = (bool)array_intersect_key($changes, array_flip(['amenity', 'reservation_date', 'start_time', 'duration_hours']));
        $holds = in_array($status, HOLDS_SLOT, true);
        $lockName = null;
        if ($holds && ($slotMoved || !in_array($r['status'], HOLDS_SLOT, true))) {
            // Same lock as new bookings, then make sure nobody else holds that time
            $lockName = 'reserve:' . (str_starts_with($data['amenity'], 'pickleball') ? 'pickleball' : $data['amenity']) . ':' . $data['reservation_date'];
            $lock = $conn->prepare('SELECT GET_LOCK(?, 10)');
            $lock->bind_param('s', $lockName);
            $lock->execute();
            if ((int)$lock->get_result()->fetch_row()[0] !== 1) $errors['form'] = 'The system is busy. Please try again in a moment.';
            else {
                $q = $conn->prepare("SELECT reference FROM reservations WHERE id <> ? AND FIND_IN_SET(amenity, ?) AND reservation_date = ?
                    AND status IN ('pending', 'approved', 'paid', 'cancel_requested') AND HOUR(start_time) < ? AND HOUR(start_time) + duration_hours > ? LIMIT 1");
                $conflicts = AMENITY_CONFLICTS[$data['amenity']] ?? $data['amenity'];
                $end = $v['start'] + $v['hours'];
                $q->bind_param('issii', $id, $conflicts, $data['reservation_date'], $end, $v['start']);
                $q->execute();
                if ($clash = $q->get_result()->fetch_row()) $errors['form'] = "That time is already taken by {$clash[0]}. Choose another time, or change that reservation first.";
            }
        }

        if (!$errors) {
            // Save only if nobody changed the reservation since this page was opened
            // Only the changed fields are written (column names come from the fixed list above, never from the form)
            $write = array_intersect_key($data, $changes);
            $newProof = null;
            if ($hasProof) {
                $newProof = store_payment_proof($proofFile, $proofError);
                if (!$newProof) $errors['proof'] = $proofError;
                else {
                    // Saved as added by this admin; counts as submitted now if the guest never submitted
                    $changes['payment_proof_path'] = [$r['payment_proof_path'], $newProof];
                    $write += ['payment_proof_path' => $newProof, 'payment_added_by' => (string)$admin['id'],
                        'payment_submitted_at' => $r['payment_submitted_at'] ?? date('Y-m-d H:i:s')];
                }
            }
        }
        if (!$errors) {
            $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($write)));
            $q = $conn->prepare("UPDATE reservations SET $set, " . AUDIT_RESET_SQL . " WHERE id = ? AND status = ? AND reservation_date = ? AND start_time = ?");
            $vals = [...array_values($write), $id, $r['status'], $r['reservation_date'], $r['start_time']];
            $q->bind_param(str_repeat('s', count($write)) . 'isss', ...$vals);
            $q->execute();
            $saved = $q->affected_rows === 1;
            if ($saved) {
                $json = json_encode($changes, JSON_UNESCAPED_UNICODE);
                $log = $conn->prepare('INSERT INTO reservation_edits (reservation_id, admin_id, reason, changes) VALUES (?, ?, ?, ?)');
                $log->bind_param('iiss', $id, $admin['id'], $v['reason'], $json);
                $log->execute();
            } else {
                if ($newProof) @unlink(UPLOAD_DIR . "/$newProof");
                $errors['form'] = 'This reservation changed while you were editing it. Reload and try again.';
            }
        }
        if ($lockName) $conn->query("DO RELEASE_LOCK('" . $conn->real_escape_string($lockName) . "')");
    }

    if (!$errors) {
        // Optional email to the guest, picked from what changed
        $text = 'Reservation updated.';
        if ($v['notify']) {
            $r2 = load_reservation($conn, $id);
            $statusChanged = isset($changes['status']);
            $mailed = match (true) {
                $status === 'approved' && !$r2['payment_submitted_at'] && (float)$r2['total_amount'] > 0
                    => send_reservation_mail($r2, 'payment', null, new_pay_link($conn, $id, $r2['reference'])),
                $statusChanged && $status === 'paid' => send_reservation_mail($r2, 'confirmed'),
                $statusChanged && $status === 'cancelled' => send_reservation_mail($r2, 'cancelled'),
                in_array($status, HOLDS_SLOT, true) => send_reservation_mail($r2, 'updated'),
                default => null,
            };
            $text .= match ($mailed) { true => ' The guest was emailed.', false => ' The email to the guest could not be sent (see Failed emails).', null => ' No email fits this status, so none was sent.' };
        }
        $_SESSION['flash'] = ['ok' => true, 'text' => trim($text . ' ' . implode(' ', $notes))];
        header('Location: ' . $viewUrl, true, 303);
        exit;
    }
}

// Rates for the "Use current rates" button; the reservation fee applies only to advance bookings (date after the booking day)
$rates = load_rates($conn);
$bookedOn = date('Y-m-d', strtotime($r['created_at']));
$title = 'Edit ' . $r['reference'];
require __DIR__ . '/_head.php';
// Error state of a ui-input / ui-select: status and message attributes
$err = fn(string $k) => isset($errors[$k]) ? ' status="error" message="' . e($errors[$k]) . '"' : '';
$sel = fn(string $a, string $b) => $a === $b ? 'selected' : '';
?>
  <main class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-7">
    <ui-breadcrumbs>
      <ui-breadcrumb-item href="<?= url('/admin/reservations/all') ?>">All reservations</ui-breadcrumb-item>
      <ui-breadcrumb-item href="<?= $viewUrl ?>"><?= e($r['reference']) ?></ui-breadcrumb-item>
      <ui-breadcrumb-item>Edit</ui-breadcrumb-item>
    </ui-breadcrumbs>
    <div>
      <h1 class="text-3xl font-semibold tracking-tight text-white">Edit reservation</h1>
      <p class="mt-2 text-neutral-400"><span class="font-mono"><?= e($r['reference']) ?></span> · booked <?= e(date('M j, Y g:i A', strtotime($r['created_at']))) ?>.
        Saving clears its audit, and the change and your reason are kept in the edit history.</p>
    </div>
    <?php if (isset($errors['form'])): ?><p class="rounded-xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-300" role="alert"><?= e($errors['form']) ?></p><?php endif ?>

    <form method="post" action="<?= url('/admin/reservations/edit') ?>" enctype="multipart/form-data" class="space-y-6" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>">

      <ui-card>
        <span slot="heading">Status</span>
        <div class="grid gap-4 sm:grid-cols-2">
          <ui-select name="status" id="status" label="Status"<?= $err('status') ?>><?php foreach (EDIT_STATUSES as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['status'], $k) ?>><?= e($t) ?></option><?php endforeach ?></ui-select>
          <p class="self-end text-xs leading-5 text-[var(--ui-muted)]">Late or cancelled can be set back to Approved or Paid if the time is still free. Approved and unpaid gets a fresh pay-by time if the old one has passed.</p>
          <ui-input class="sm:col-span-2" data-cancelled name="cancel_reason" label="Reason for cancelling" description="Required, shown to the guest in the cancellation email" maxlength="255" value="<?= e($v['cancel_reason']) ?>"<?= $err('cancel_reason') ?>></ui-input>
        </div>
      </ui-card>

      <ui-card>
        <span slot="heading">Guest</span>
        <div class="grid gap-4 sm:grid-cols-2">
          <ui-input name="full_name" label="Full name" maxlength="150" value="<?= e($v['full_name']) ?>"<?= $err('full_name') ?>></ui-input>
          <ui-input type="email" name="email" label="Email" maxlength="254" value="<?= e($v['email']) ?>"<?= $err('email') ?>></ui-input>
          <ui-input name="contact_no" label="Contact no." maxlength="16" inputmode="tel" value="<?= e($v['contact_no']) ?>"<?= $err('contact_no') ?>></ui-input>
          <ui-select name="resident_status" label="Resident status"<?= $err('resident_status') ?>>
            <option value="homeowner" <?= $sel($v['resident_status'], 'homeowner') ?>>Homeowner (HOA)</option><option value="non_member" <?= $sel($v['resident_status'], 'non_member') ?>>Non-member (guest)</option>
          </ui-select>
          <ui-input class="sm:col-span-2" name="address" label="Address" maxlength="255" value="<?= e($v['address']) ?>"<?= $err('address') ?>></ui-input>
        </div>
      </ui-card>

      <ui-card>
        <span slot="heading">Booking</span>
        <div class="grid gap-4 sm:grid-cols-2">
          <ui-select name="amenity" id="amenity" label="Amenity"<?= $err('amenity') ?>><?php foreach (AMENITY_LABELS as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['amenity'], $k) ?>><?= e($t) ?></option><?php endforeach ?></ui-select>
          <ui-date-picker name="reservation_date" id="date" label="Date" value="<?= e($v['reservation_date']) ?>"<?= $err('reservation_date') ?>></ui-date-picker>
          <ui-select name="start" id="start" label="Start"<?= $err('start') ?>><?php for ($h = FIRST_START; $h <= LAST_START; $h++): ?><option value="<?= $h ?>" <?= $v['start'] === $h ? 'selected' : '' ?>><?= e($hourText($h)) ?></option><?php endfor ?></ui-select>
          <ui-select name="hours" id="hours" label="Hours"<?= $err('hours') ?>><?php for ($h = 1; $h <= CLOSE_HOUR - FIRST_START; $h++): ?><option value="<?= $h ?>" <?= $v['hours'] === $h ? 'selected' : '' ?>><?= $h ?> hour<?= $h > 1 ? 's' : '' ?></option><?php endfor ?></ui-select>
          <ui-select data-basketball name="purpose" label="Purpose (basketball court)"<?= $err('purpose') ?>><option value="">—</option><?php foreach (EDIT_PURPOSES as $p): ?><option value="<?= e($p) ?>" <?= $sel($v['purpose'], $p) ?>><?= e($p) ?></option><?php endforeach ?></ui-select>
          <ui-input data-basketball name="purpose_other" label="If Others, what for" maxlength="120" value="<?= e($v['purpose_other']) ?>"<?= $err('purpose_other') ?>></ui-input>
        </div>
      </ui-card>

      <ui-card>
        <span slot="heading">Amount</span>
        <div class="grid gap-4 sm:grid-cols-3">
          <ui-input name="court" id="court" label="Court rate (₱)" inputmode="decimal" value="<?= e($v['court']) ?>"<?= $err('court') ?>></ui-input>
          <ui-input name="fee" id="fee" label="Reservation fee (₱)" inputmode="decimal" value="<?= e($v['fee']) ?>"<?= $err('fee') ?>></ui-input>
          <ui-stat id="total" label="Total" value="₱0.00"></ui-stat>
          <div class="flex flex-wrap items-center gap-3 sm:col-span-3">
            <ui-button id="recalc" variant="secondary" outline size="sm">Use current rates</ui-button>
            <span id="recalc-note" class="text-xs text-[var(--ui-muted)]">Fills the amounts from Rates for the amenity, time, hours and resident status above. The fee is only for advance bookings (date after <?= e(date('M j', strtotime($bookedOn))) ?>, the day it was booked).</span>
          </div>
        </div>
      </ui-card>

      <ui-card>
        <span slot="heading">Payment</span>
        <div class="grid gap-4 sm:grid-cols-2">
          <ui-input type="datetime-local" name="payment_due_at" label="Pay by" value="<?= e($v['payment_due_at']) ?>"<?= $err('payment_due_at') ?>></ui-input>
          <ui-input type="datetime-local" name="paid_at" label="Paid on" description="Only kept when status is Paid; empty = now" value="<?= e($v['paid_at']) ?>"<?= $err('paid_at') ?>></ui-input>
          <ui-select name="payment_method" label="Payment method"<?= $err('payment_method') ?>><option value="">—</option><?php foreach (PAYMENT_METHOD_LABELS as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['payment_method'], $k) ?>><?= e($t) ?></option><?php endforeach ?></ui-select>
          <ui-input name="payment_account_name" label="Account name" maxlength="150" value="<?= e($v['payment_account_name']) ?>"<?= $err('payment_account_name') ?>></ui-input>
          <ui-input name="payment_reference" label="Reference no." maxlength="60" value="<?= e($v['payment_reference']) ?>"<?= $err('payment_reference') ?>></ui-input>
          <div class="flex flex-col justify-end gap-1 text-xs text-[var(--ui-muted)]">Current proof
            <?php if ($r['payment_proof_path']): ?>
            <a href="<?= url('/admin/file') . '?id=' . $id . '&kind=payment' ?>" target="_blank" rel="noopener" class="flex h-10 items-center gap-2 text-sm font-semibold text-[var(--ui-primary)] hover:underline">
              View file<span class="font-normal text-[var(--ui-muted)]">· uploaded by <?= $r['payment_added_by'] ? 'an admin' : 'the guest' ?></span></a>
            <?php else: ?><span class="flex h-10 items-center text-sm">None yet</span><?php endif ?>
          </div>
          <div class="sm:col-span-2">
            <?php if (isset($errors['proof'])): ?><p class="mb-1 text-xs text-[var(--ui-danger)]"><?= e($errors['proof']) ?></p><?php endif ?>
            <?php if ($errors && !isset($errors['proof']) && !empty($hasProof)): ?><p class="mb-1 text-xs text-[var(--ui-warning)]">Choose the file again: browsers drop it when the form is sent back with an error.</p><?php endif ?>
            <?php $proofRequired = false; $proofLabel = $r['payment_proof_path'] ? 'Replace proof of payment (optional)' : 'Upload proof of payment (optional)';
                  require __DIR__ . '/_proof-dropzone.php'; ?>
            <p class="mt-1 text-xs text-[var(--ui-muted)]">Saved as uploaded by you<?= $r['payment_proof_path'] ? '. The current file is kept on the server and the replacement is shown in the edit history' : '' ?>. Set the status to Paid above if this payment is confirmed.</p>
          </div>
        </div>
      </ui-card>

      <ui-card>
        <span slot="heading">Save</span>
        <div class="space-y-4">
          <ui-input name="reason" label="Reason for the change" description="Required, kept in the edit history" maxlength="255" value="<?= e($v['reason']) ?>" placeholder="e.g. Guest paid at the office; moved to 3 PM at the guest's request"<?= $err('reason') ?>></ui-input>
          <ui-checkbox name="notify" value="1" <?= $v['notify'] ? 'checked' : '' ?> label="Email the guest about this change"
            description="Approved and unpaid: payment email with a new pay link. Set to Paid: confirmation. Set to Cancelled: cancellation. Otherwise: &quot;Reservation updated&quot; with the current details."></ui-checkbox>
          <div class="flex justify-end gap-2">
            <a href="<?= $viewUrl ?>" class="inline-flex h-10 items-center rounded-xl border border-[var(--ui-border)] px-4 text-sm font-semibold text-[var(--ui-text)] hover:bg-[var(--off)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ui-primary)]">Cancel</a>
            <ui-button type="submit">Save changes</ui-button>
          </div>
        </div>
      </ui-card>
    </form>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
  <script type="module"> // module: runs after ui.js has defined the ui-* tags
    (() => {
      const RATES = <?= json_encode($rates) ?>, BOOKED_ON = <?= json_encode($bookedOn) ?>;
      const $ = (id) => document.getElementById(id), peso = (n) => '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const total = () => { $('total').value = peso((parseFloat($('court').value) || 0) + (parseFloat($('fee').value) || 0)); };
      const purpose = () => document.querySelectorAll('[data-basketball]').forEach(el => el.hidden = $('amenity').value !== 'basketball');
      $('court').addEventListener('input', total); $('fee').addEventListener('input', total); // ui-input fires input on the host
      const cancelled = () => document.querySelectorAll('[data-cancelled]').forEach(el => el.hidden = $('status').value !== 'cancelled');
      $('amenity').addEventListener('change', purpose);
      $('status').addEventListener('change', cancelled);
      $('recalc').addEventListener('click', () => {
        const rate = RATES[$('amenity').value], who = document.querySelector('[name=resident_status]').value;
        const start = +$('start').value, hours = +$('hours').value, period = (h) => (h >= 8 && h < 18 ? 'day' : 'night');
        if (!rate) { $('recalc-note').textContent = 'There are no rates for this amenity yet (see Rates). Enter the amounts by hand.'; return; }
        let court = 0;
        for (let h = start; h < start + hours; h++) court += rate[period(h)][who];
        const fee = $('date').value > BOOKED_ON ? rate.fee[period(start)][who] : 0;
        $('court').value = court.toFixed(2); $('fee').value = fee.toFixed(2); total();
      });
      total(); purpose(); cancelled();
    })();
  </script>
</body>
</html>
