<?php
// Guest cancellation without an account (option C):
//   /cancel?ref=..&t=..  private link from the guest's emails. Pending -> cancelled at once; approved -> cancel_requested for the admin.
//   /cancel              "Find my booking": reference + email -> a fresh link is emailed. Nothing about the booking is shown on screen.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/db.php';
require ROOT . '/app/mailer.php';
require ROOT . '/app/reservation-mail.php';

$e = fn(?string $s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$hourText = fn(int $h) => date('g:i A', mktime($h, 0));
$ref = trim((string)($_REQUEST['ref'] ?? ''));
$token = (string)($_REQUEST['t'] ?? '');
$flash = null;

function find_by_ref(mysqli $conn, string $ref): ?array
{
    $q = $conn->prepare('SELECT * FROM reservations WHERE reference = ?');
    $q->bind_param('s', $ref);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
}
// Upcoming = the start time hasn't passed yet
$upcoming = fn(array $r) => strtotime($r['reservation_date'] . ' ' . $r['start_time']) > time();

// ---------- Lost link: reference + email -> new link by email ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'find') {
    // shortcut: no rate limit; someone who knows both the reference and the email can re-send the link to that same inbox
    $r = find_by_ref($conn, $ref);
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if ($r && hash_equals(strtolower($r['email']), $email) && in_array($r['status'], ['pending', 'approved', 'paid'], true) && $upcoming($r)) {
        send_reservation_mail($r, 'link', new_cancel_link($conn, (int)$r['id'], $r['reference']));
    }
    // Same answer either way, so this form can't be used to check who booked what
    $flash = ['ok' => true, 'text' => 'If that reference and email match an upcoming reservation, we sent a cancellation link to that email. Check your inbox (and spam folder).'];
    $ref = $token = '';
}

// ---------- Private link ----------
$r = null;
$badLink = false;
if ($ref !== '' && $token !== '') {
    $r = find_by_ref($conn, $ref);
    if (!$r || !$r['cancel_token_hash'] || !hash_equals($r['cancel_token_hash'], hash('sha256', $token))) {
        $r = null;
        $badLink = true;
    }
}

if ($r && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 255);
    $to = ['pending' => 'cancelled', 'approved' => 'cancel_requested', 'paid' => 'cancel_requested'][$r['status']] ?? null;
    if ($to && $upcoming($r)) {
        // Only moves from the status we just read, so a parallel admin action wins cleanly
        $q = $conn->prepare('UPDATE reservations SET status = ?, cancel_reason = ? WHERE id = ? AND status = ?');
        $q->bind_param('ssis', $to, $reason, $r['id'], $r['status']);
        $q->execute();
        if ($q->affected_rows === 1) {
            $r = find_by_ref($conn, $ref);
            send_reservation_mail($r, $to === 'cancelled' ? 'guest_cancelled' : 'cancel_requested');
            notify_admins($conn, $r, $to === 'cancel_requested');
            // Redirect so a refresh doesn't post again
            header('Location: ' . url('/cancel') . '?' . http_build_query(['ref' => $ref, 't' => $token, 'done' => 1]), true, 303);
            exit;
        }
    }
    $r = find_by_ref($conn, $ref);
    $flash = ['ok' => false, 'text' => 'This reservation can no longer be cancelled online. Please contact the admin.'];
}
if ($r && isset($_GET['done'])) {
    $flash = match ($r['status']) {
        'cancelled'        => ['ok' => true, 'text' => 'Your reservation is cancelled and the time slot is open to others. We sent a confirmation to your email.'],
        'cancel_requested' => ['ok' => true, 'text' => 'Your request was sent to the admin. Your reservation stays on hold until they review it, and we will email you the result.'],
        default            => null,
    };
}

$state = !$r ? null : match (true) {
    $r['status'] === 'cancel_requested' => 'requested',
    in_array($r['status'], ['cancelled', 'rejected', 'late'], true) => 'closed',
    !$upcoming($r) => 'past',
    $r['status'] === 'paid' => 'approved', // same options as approved
    default => $r['status'], // pending | approved
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex" />
<meta name="referrer" content="no-referrer" />
<title>Cancel a reservation · Ciudad Grande</title>
<link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Outfit:wght@500;600&display=swap" rel="stylesheet" />
<?php require ROOT . '/resources/views/partials/guest-style.php'; ?>
</head>
<body>
<header>
  <a href="<?= url('/') ?>" class="logo"><img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" width="36" height="34" />Ciudad Grande</a>
  <a href="<?= url('/reserve') ?>">Book an amenity</a>
</header>

<main>
<?php if ($r):
    $start = (int)substr($r['start_time'], 0, 2);
    $hours = (int)$r['duration_hours'];
    $label = ['pending' => 'Pending review', 'approved' => $r['status'] === 'paid' ? 'Paid' : 'Approved', 'requested' => 'Cancellation requested', 'closed' => $r['status'] === 'late' ? 'Released (payment late)' : ucfirst($r['status']), 'past' => 'Date passed'][$state];
?>
  <h1>Your reservation</h1>
  <p class="lead">Hi <?= $e(explode(' ', trim($r['full_name']))[0]) ?>. Here are your booking details.</p>

  <section class="card">
    <dl>
      <div><dt>Status</dt><dd><span class="pill <?= $state ?>"><?= $e($label) ?></span></dd></div>
      <div><dt>Reference</dt><dd><?= $e($r['reference']) ?></dd></div>
      <div><dt>Amenity</dt><dd><?= $e(AMENITY_LABELS[$r['amenity']] ?? $r['amenity']) ?></dd></div>
      <div><dt>Date</dt><dd><?= $e(date('D, M j, Y', strtotime($r['reservation_date']))) ?></dd></div>
      <div><dt>Time</dt><dd><?= $e($hourText($start) . ' – ' . $hourText($start + $hours)) ?></dd></div>
    </dl>

    <?php if ($state === 'pending' || $state === 'approved'): ?>
    <form method="post" data-confirm="<?= $state === 'pending' ? 'Your time slot will be released right away. This cannot be undone.' : 'The admin will review your request. Your slot stays on hold until then.' ?>"
          data-confirm-title="<?= $state === 'pending' ? 'Cancel this reservation?' : 'Request a cancellation?' ?>"
          data-confirm-label="<?= $state === 'pending' ? 'Yes, cancel it' : 'Send request' ?>">
      <input type="hidden" name="action" value="cancel">
      <input type="hidden" name="ref" value="<?= $e($ref) ?>">
      <input type="hidden" name="t" value="<?= $e($token) ?>">
      <?php if ($state === 'pending'): ?>
      <p class="note">Your reservation hasn't been approved yet, so you can cancel it right away.</p>
      <?php else: ?>
      <p class="note warn">Your reservation is already approved, so the admin needs to review the cancellation. We'll email you once it's done.</p>
      <?php endif ?>
      <label for="reason">Reason <small>(optional)</small></label>
      <textarea id="reason" name="reason" maxlength="255" placeholder="Let the admin know why you're cancelling"></textarea>
      <button class="btn danger" type="submit"><?= $state === 'pending' ? 'Cancel reservation' : 'Request cancellation' ?></button>
    </form>
    <?php elseif ($state === 'requested'): ?>
    <p class="note warn">Your cancellation request is with the admin. We'll email you once they review it.</p>
    <?php elseif ($state === 'past'): ?>
    <p class="note">This reservation's time has already started or passed, so it can't be cancelled online. Please contact the admin.</p>
    <?php else: ?>
    <p class="note">This reservation is <?= $e($r['status']) ?>. There's nothing more to do.</p>
    <?php endif ?>
  </section>
  <p class="muted">Questions? Email <a href="mailto:ciudadgrandevillage@gmail.com">ciudadgrandevillage@gmail.com</a> or call / Viber 0917 128 7715.</p>

<?php else: ?>
  <h1>Cancel a reservation</h1>
  <p class="lead">No account needed. Use the <strong>Request cancellation</strong> button in the email we sent when you booked.
    Lost it? Enter your reference number and email and we'll send you a new link.</p>
  <?php if ($badLink): ?>
  <p class="note warn">That link is invalid or has been replaced by a newer one. Request a new link below.</p>
  <?php endif ?>

  <form class="card" method="post" action="<?= url('/cancel') ?>">
    <input type="hidden" name="action" value="find">
    <label for="ref" style="margin-top:0">Reference number</label>
    <input id="ref" name="ref" required placeholder="CG-251125-ABC123" autocomplete="off" value="<?= $e($ref) ?>">
    <label for="email">Email used for the booking</label>
    <input id="email" name="email" type="email" required autocomplete="email" placeholder="you@email.com">
    <button class="btn" type="submit">Email me a cancellation link</button>
  </form>
  <p class="muted">Questions? Email <a href="mailto:ciudadgrandevillage@gmail.com">ciudadgrandevillage@gmail.com</a> or call / Viber 0917 128 7715.</p>
<?php endif ?>
</main>

<?php require ROOT . '/resources/views/partials/modal.php'; ?>
</body>
</html>
