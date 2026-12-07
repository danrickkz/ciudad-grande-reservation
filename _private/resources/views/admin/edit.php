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
$field = 'h-10 w-full rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400';
$label = 'flex flex-col gap-1 text-xs font-medium text-neutral-400';
$err = fn(string $k) => isset($errors[$k]) ? '<span class="text-xs font-normal text-red-300">' . e($errors[$k]) . '</span>' : '';
$sel = fn(string $a, string $b) => $a === $b ? 'selected' : '';
?>
  <main class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-7">
    <a href="<?= $viewUrl ?>" class="text-sm font-semibold text-blue-300 hover:underline">← Back to <?= e($r['reference']) ?></a>
    <div>
      <h1 class="text-3xl font-semibold tracking-tight text-white">Edit reservation</h1>
      <p class="mt-2 text-neutral-400"><span class="font-mono"><?= e($r['reference']) ?></span> · booked <?= e(date('M j, Y g:i A', strtotime($r['created_at']))) ?>.
        Saving clears its audit, and the change and your reason are kept in the edit history.</p>
    </div>
    <?php if (isset($errors['form'])): ?><p class="rounded-xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert"><?= e($errors['form']) ?></p><?php endif ?>

    <form method="post" action="<?= url('/admin/reservations/edit') ?>" enctype="multipart/form-data" class="space-y-6" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>">

      <fieldset class="grid gap-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:grid-cols-2 sm:p-6">
        <legend class="px-1 font-semibold text-white">Status</legend>
        <label class="<?= $label ?>">Status <?= $err('status') ?>
          <select name="status" id="status" class="<?= $field ?>"><?php foreach (EDIT_STATUSES as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['status'], $k) ?>><?= e($t) ?></option><?php endforeach ?></select>
        </label>
        <p class="self-end text-xs leading-5 text-neutral-500">Late or cancelled can be set back to Approved or Paid if the time is still free. Approved and unpaid gets a fresh pay-by time if the old one has passed.</p>
        <label class="<?= $label ?> sm:col-span-2" data-cancelled>Reason for cancelling <span class="font-normal text-neutral-500">(required, shown to the guest in the cancellation email)</span> <?= $err('cancel_reason') ?>
          <input name="cancel_reason" maxlength="255" value="<?= e($v['cancel_reason']) ?>" class="<?= $field ?>">
        </label>
      </fieldset>

      <fieldset class="grid gap-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:grid-cols-2 sm:p-6">
        <legend class="px-1 font-semibold text-white">Guest</legend>
        <label class="<?= $label ?>">Full name <?= $err('full_name') ?><input name="full_name" maxlength="150" value="<?= e($v['full_name']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Email <?= $err('email') ?><input type="email" name="email" maxlength="254" value="<?= e($v['email']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Contact no. <?= $err('contact_no') ?><input name="contact_no" maxlength="16" value="<?= e($v['contact_no']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Resident status <?= $err('resident_status') ?>
          <select name="resident_status" class="<?= $field ?>"><option value="homeowner" <?= $sel($v['resident_status'], 'homeowner') ?>>Homeowner (HOA)</option><option value="non_member" <?= $sel($v['resident_status'], 'non_member') ?>>Non-member (guest)</option></select>
        </label>
        <label class="<?= $label ?> sm:col-span-2">Address <?= $err('address') ?><input name="address" maxlength="255" value="<?= e($v['address']) ?>" class="<?= $field ?>"></label>
      </fieldset>

      <fieldset class="grid gap-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:grid-cols-2 sm:p-6">
        <legend class="px-1 font-semibold text-white">Booking</legend>
        <label class="<?= $label ?>">Amenity <?= $err('amenity') ?>
          <select name="amenity" id="amenity" class="<?= $field ?>"><?php foreach (AMENITY_LABELS as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['amenity'], $k) ?>><?= e($t) ?></option><?php endforeach ?></select>
        </label>
        <label class="<?= $label ?>">Date <?= $err('reservation_date') ?><input type="date" name="reservation_date" id="date" value="<?= e($v['reservation_date']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Start <?= $err('start') ?>
          <select name="start" id="start" class="<?= $field ?>"><?php for ($h = FIRST_START; $h <= LAST_START; $h++): ?><option value="<?= $h ?>" <?= $v['start'] === $h ? 'selected' : '' ?>><?= e($hourText($h)) ?></option><?php endfor ?></select>
        </label>
        <label class="<?= $label ?>">Hours <?= $err('hours') ?>
          <select name="hours" id="hours" class="<?= $field ?>"><?php for ($h = 1; $h <= CLOSE_HOUR - FIRST_START; $h++): ?><option value="<?= $h ?>" <?= $v['hours'] === $h ? 'selected' : '' ?>><?= $h ?> hour<?= $h > 1 ? 's' : '' ?></option><?php endfor ?></select>
        </label>
        <label class="<?= $label ?>" data-basketball>Purpose (basketball court) <?= $err('purpose') ?>
          <select name="purpose" class="<?= $field ?>"><option value="">—</option><?php foreach (EDIT_PURPOSES as $p): ?><option <?= $sel($v['purpose'], $p) ?>><?= e($p) ?></option><?php endforeach ?></select>
        </label>
        <label class="<?= $label ?>" data-basketball>If Others, what for <?= $err('purpose_other') ?><input name="purpose_other" maxlength="120" value="<?= e($v['purpose_other']) ?>" class="<?= $field ?>"></label>
      </fieldset>

      <fieldset class="grid gap-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:grid-cols-3 sm:p-6">
        <legend class="px-1 font-semibold text-white">Amount</legend>
        <label class="<?= $label ?>">Court rate (₱) <?= $err('court') ?><input name="court" id="court" inputmode="decimal" value="<?= e($v['court']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Reservation fee (₱) <?= $err('fee') ?><input name="fee" id="fee" inputmode="decimal" value="<?= e($v['fee']) ?>" class="<?= $field ?>"></label>
        <div class="flex flex-col justify-end gap-1 text-xs text-neutral-400">Total <span id="total" class="flex h-10 items-center text-lg font-semibold text-white"></span></div>
        <div class="flex flex-wrap items-center gap-3 sm:col-span-3">
          <button type="button" id="recalc" class="h-9 rounded-lg border border-white/10 px-3 text-xs font-semibold text-neutral-300 hover:bg-white/5">Use current rates</button>
          <span id="recalc-note" class="text-xs text-neutral-500">Fills the amounts from Rates for the amenity, time, hours and resident status above. The fee is only for advance bookings (date after <?= e(date('M j', strtotime($bookedOn))) ?>, the day it was booked).</span>
        </div>
      </fieldset>

      <fieldset class="grid gap-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:grid-cols-2 sm:p-6">
        <legend class="px-1 font-semibold text-white">Payment</legend>
        <label class="<?= $label ?>">Pay by <?= $err('payment_due_at') ?><input type="datetime-local" name="payment_due_at" value="<?= e($v['payment_due_at']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Paid on <span class="font-normal text-neutral-500">(only kept when status is Paid; empty = now)</span> <?= $err('paid_at') ?><input type="datetime-local" name="paid_at" value="<?= e($v['paid_at']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Payment method <?= $err('payment_method') ?>
          <select name="payment_method" class="<?= $field ?>"><option value="">—</option><?php foreach (PAYMENT_METHOD_LABELS as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['payment_method'], $k) ?>><?= e($t) ?></option><?php endforeach ?></select>
        </label>
        <label class="<?= $label ?>">Account name <?= $err('payment_account_name') ?><input name="payment_account_name" maxlength="150" value="<?= e($v['payment_account_name']) ?>" class="<?= $field ?>"></label>
        <label class="<?= $label ?>">Reference no. <?= $err('payment_reference') ?><input name="payment_reference" maxlength="60" value="<?= e($v['payment_reference']) ?>" class="<?= $field ?> font-mono"></label>
        <div class="flex flex-col justify-end gap-1 text-xs text-neutral-400">Current proof
          <?php if ($r['payment_proof_path']): ?>
          <a href="<?= url('/admin/file') . '?id=' . $id . '&kind=payment' ?>" target="_blank" rel="noopener" class="flex h-10 items-center gap-2 text-sm font-semibold text-blue-300 hover:underline">
            View file<span class="font-normal text-neutral-500">· uploaded by <?= $r['payment_added_by'] ? 'an admin' : 'the guest' ?></span></a>
          <?php else: ?><span class="flex h-10 items-center text-sm text-neutral-500">None yet</span><?php endif ?>
        </div>
        <div class="sm:col-span-2">
          <?php if (isset($errors['proof'])): ?><p class="mb-1 text-xs text-red-300"><?= e($errors['proof']) ?></p><?php endif ?>
          <?php if ($errors && !isset($errors['proof']) && !empty($hasProof)): ?><p class="mb-1 text-xs text-amber-300">Choose the file again: browsers drop it when the form is sent back with an error.</p><?php endif ?>
          <?php $proofRequired = false; $proofLabel = $r['payment_proof_path'] ? 'Replace proof of payment (optional)' : 'Upload proof of payment (optional)';
                require __DIR__ . '/_proof-dropzone.php'; ?>
          <p class="mt-1 text-xs text-neutral-500">Saved as uploaded by you<?= $r['payment_proof_path'] ? '. The current file is kept on the server and the replacement is shown in the edit history' : '' ?>. Set the status to Paid above if this payment is confirmed.</p>
        </div>
      </fieldset>

      <fieldset class="space-y-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:p-6">
        <legend class="px-1 font-semibold text-white">Save</legend>
        <label class="<?= $label ?>">Reason for the change <span class="font-normal text-neutral-500">(required, kept in the edit history)</span> <?= $err('reason') ?>
          <input name="reason" maxlength="255" value="<?= e($v['reason']) ?>" placeholder="e.g. Guest paid at the office; moved to 3 PM at the guest's request" class="<?= $field ?>">
        </label>
        <label class="flex items-start gap-2 text-sm text-neutral-300"><input type="checkbox" name="notify" value="1" <?= $v['notify'] ? 'checked' : '' ?> class="mt-0.5 size-4 accent-[#C47A55]">
          <span>Email the guest about this change<span class="block text-xs text-neutral-500">Approved and unpaid: payment email with a new pay link. Set to Paid: confirmation. Set to Cancelled: cancellation. Otherwise: "Reservation updated" with the current details.</span></span>
        </label>
        <div class="flex justify-end gap-2">
          <a href="<?= $viewUrl ?>" class="inline-flex h-10 items-center rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5">Cancel</a>
          <button class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold shadow-lg shadow-blue-600/25 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Save changes</button>
        </div>
      </fieldset>
    </form>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
  <script>
    (() => {
      const RATES = <?= json_encode($rates) ?>, BOOKED_ON = <?= json_encode($bookedOn) ?>;
      const $ = (id) => document.getElementById(id), peso = (n) => '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const total = () => { $('total').textContent = peso((parseFloat($('court').value) || 0) + (parseFloat($('fee').value) || 0)); };
      const purpose = () => document.querySelectorAll('[data-basketball]').forEach(el => el.hidden = $('amenity').value !== 'basketball');
      $('court').addEventListener('input', total); $('fee').addEventListener('input', total);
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
