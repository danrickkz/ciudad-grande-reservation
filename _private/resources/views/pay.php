<?php
// Guest payment, no account needed: /pay?ref=..&t=..  private link from the "Make payment" email (app/reservation-mail.php).
// Shows the payment QR codes (PAYMENT_OPTIONS in app/config.php) and takes the method used, proof of payment, account name and reference number
// while the reservation is approved and not past its deadline. The admin checks them on /admin/reservations/view and marks the reservation paid.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/db.php'; // also flips overdue unpaid reservations to late
require ROOT . '/app/payment-proof.php';

$e = fn(?string $s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$hourText = fn(int $h) => date('g:i A', mktime($h, 0));
$ref = trim((string)($_REQUEST['ref'] ?? ''));
$token = (string)($_REQUEST['t'] ?? '');

$load = function () use ($conn, $ref): ?array {
    $q = $conn->prepare('SELECT * FROM reservations WHERE reference = ?');
    $q->bind_param('s', $ref);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
};
$r = $ref !== '' && $token !== '' ? $load() : null;
if ($r && (!$r['pay_token_hash'] || !hash_equals($r['pay_token_hash'], hash('sha256', $token)))) $r = null;

$open = fn(array $r) => $r['status'] === 'approved' && !$r['payment_submitted_at'] && strtotime((string)$r['payment_due_at']) > time();
$errors = [];
$old = ['account' => '', 'number' => '', 'method' => array_key_first(PAYMENT_OPTIONS)];

if ($r && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = ['account' => trim((string)($_POST['account'] ?? '')), 'number' => trim((string)($_POST['number'] ?? '')), 'method' => (string)($_POST['method'] ?? '')];
    if (!$open($r)) {
        $errors['form'] = 'This reservation can no longer take a payment online. Please contact the admin.';
    } else {
        if (!isset(PAYMENT_OPTIONS[$old['method']])) $errors['method'] = 'Please choose how you paid.';
        if ($old['account'] === '' || mb_strlen($old['account']) > 150) $errors['account'] = 'Please enter the account name used to pay.';
        if (!preg_match('/^[A-Za-z0-9 -]{4,60}$/', $old['number'])) $errors['number'] = 'Please enter the reference number from your receipt (letters and numbers only).';
        store_payment_proof($_FILES['proof'] ?? null, $proofError, true);
        if ($proofError) $errors['proof'] = $proofError;
    }

    if (!$errors) {
        $rel = store_payment_proof($_FILES['proof'] ?? null, $proofError);
        if (!$rel) {
            error_log("pay: could not save proof for {$r['reference']}");
            $errors['form'] = $proofError;
        } else {
            // Only while still approved, unpaid and on time, so a late or parallel submit can't slip through
            $q = $conn->prepare("UPDATE reservations SET payment_proof_path = ?, payment_method = ?, payment_account_name = ?, payment_reference = ?,
                payment_submitted_at = NOW(), payment_added_by = NULL, " . AUDIT_RESET_SQL . "
                WHERE id = ? AND status = 'approved' AND payment_submitted_at IS NULL AND payment_due_at > NOW()");
            $q->bind_param('ssssi', $rel, $old['method'], $old['account'], $old['number'], $r['id']);
            $q->execute();
            if ($q->affected_rows === 1) {
                // Redirect so a refresh doesn't post again
                header('Location: ' . url('/pay') . '?' . http_build_query(['ref' => $ref, 't' => $token]), true, 303);
                exit;
            }
            @unlink(UPLOAD_DIR . "/$rel");
            $errors['form'] = 'This reservation can no longer take a payment online. Please contact the admin.';
        }
    }
    $r = $load();
}

$state = !$r ? 'bad' : match (true) {
    $r['status'] === 'paid' => 'paid',
    $r['status'] === 'late' => 'late',
    $r['status'] === 'approved' && $r['payment_submitted_at'] => 'submitted',
    $open($r) => 'open',
    default => 'closed',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex" />
<meta name="referrer" content="no-referrer" />
<title>Make a payment · Ciudad Grande</title>
<link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Outfit:wght@500;600&display=swap" rel="stylesheet" />
<?php require ROOT . '/resources/views/partials/guest-style.php'; ?>
<style>
.qr{display:block;width:min(100%,280px);margin:1.5rem auto 0;border-radius:1rem;border:1px solid var(--sand)}
.drop{position:relative;display:grid;place-items:center;gap:.35rem;margin-top:.45rem;padding:1.75rem 1rem;border:2px dashed var(--input);border-radius:1rem;
  background:var(--off);text-align:center;font-weight:400;color:var(--muted);cursor:pointer;transition:border-color .25s,background .25s}
.drop:hover,.drop.over{border-color:var(--terra);background:#fff}
.drop:focus-within{border-color:var(--terra);box-shadow:0 0 0 4px rgba(196,122,85,.15)}
.drop b{color:var(--forest)}
.drop input{position:absolute;inset:0;opacity:0;cursor:pointer;margin:0;padding:0;height:100%}
.drop img{max-height:12rem;max-width:100%;border-radius:.6rem}
.err{margin:.4rem 0 0;font-size:.85rem;color:var(--red)}
.pay-opts{display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:.6rem;margin:.45rem 0 0;padding:0;border:0}
.pay-opt{position:relative;display:flex;align-items:center;gap:.55rem;padding:.8rem 1rem;border:1px solid var(--input);border-radius:.9rem;background:var(--off);
  font-weight:500;color:var(--forest);cursor:pointer;transition:border-color .2s,background .2s}
.pay-opt:has(input:checked){border-color:var(--terra);background:#fff;box-shadow:0 0 0 3px rgba(196,122,85,.15)}
.pay-opt input{flex:none;width:1.1rem;height:1.1rem;min-height:0;padding:0;margin:0;border:0;box-shadow:none;accent-color:var(--terra)}
.pay-qr figcaption{margin-top:.5rem;text-align:center;font-size:.85rem;color:var(--muted)}
.js .pay-qr:not(.on){display:none}
.bad input,.bad .drop{border-color:var(--red)}
</style>
</head>
<body>
<header>
  <a href="<?= url('/') ?>" class="logo"><img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" width="36" height="34" />Ciudad Grande</a>
  <a href="<?= url('/reserve') ?>">Book a court</a>
</header>

<main>
<?php if ($state === 'bad'): ?>
  <h1>Make a payment</h1>
  <p class="note warn">That payment link is invalid or has been replaced by a newer one. Please use the link in your latest email, or contact the admin.</p>
<?php else:
    $start = (int)substr($r['start_time'], 0, 2);
    $hours = (int)$r['duration_hours'];
    $due = $r['payment_due_at'] ? date('D, M j, g:i A', strtotime($r['payment_due_at'])) : '—';
?>
  <h1><?= $state === 'open' ? 'Complete your payment' : 'Your payment' ?></h1>
  <p class="lead">Hi <?= $e(explode(' ', trim($r['full_name']))[0]) ?>. <?= $state === 'open' ? 'Scan the QR code to pay, then upload your proof of payment below.' : 'Here is where your payment stands.' ?></p>

  <section class="card">
    <dl>
      <div><dt>Reference</dt><dd><?= $e($r['reference']) ?></dd></div>
      <div><dt>Court</dt><dd><?= $e(AMENITY_LABELS[$r['amenity']] ?? $r['amenity']) ?></dd></div>
      <div><dt>Date</dt><dd><?= $e(date('D, M j, Y', strtotime($r['reservation_date']))) ?></dd></div>
      <div><dt>Time</dt><dd><?= $e($hourText($start) . ' – ' . $hourText($start + $hours)) ?></dd></div>
      <?php if ((float)$r['reservation_fee'] > 0): ?>
      <div><dt>Court rate</dt><dd>PHP <?= $e(number_format((float)$r['total_amount'] - (float)$r['reservation_fee'], 2)) ?></dd></div>
      <div><dt>Reservation fee (non-refundable)</dt><dd>PHP <?= $e(number_format((float)$r['reservation_fee'], 2)) ?></dd></div>
      <?php endif ?>
      <div><dt>Amount due</dt><dd>PHP <?= $e(number_format((float)$r['total_amount'], 2)) ?></dd></div>
      <?php if ($state === 'open'): ?><div><dt>Pay by</dt><dd><?= $e($due) ?></dd></div><?php endif ?>
    </dl>

    <?php if ($state === 'open'): ?>
    <p class="note warn">Pay the exact amount and upload your proof by <strong><?= $e($due) ?></strong>. If we don't receive it by then, your reservation is released and the time slot opens to others.</p>

    <?php if (isset($errors['form'])): ?><p class="note warn" role="alert"><?= $e($errors['form']) ?></p><?php endif ?>
    <form method="post" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="ref" value="<?= $e($ref) ?>">
      <input type="hidden" name="t" value="<?= $e($token) ?>">

      <div class="<?= isset($errors['method']) ? 'bad' : '' ?>">
        <label id="method-label">Payment option <small>(choose one, scan its QR code and pay)</small></label>
        <div class="pay-opts" role="radiogroup" aria-labelledby="method-label">
          <?php foreach (PAYMENT_OPTIONS as $key => $opt): ?>
          <label class="pay-opt"><input type="radio" name="method" value="<?= $e($key) ?>" required <?= $old['method'] === $key ? 'checked' : '' ?>> <?= $e($opt['label']) ?></label>
          <?php endforeach ?>
        </div>
        <?php foreach (PAYMENT_OPTIONS as $key => $opt): ?>
        <figure class="pay-qr<?= $old['method'] === $key ? ' on' : '' ?>" data-method="<?= $e($key) ?>">
          <img class="qr" src="<?= url($opt['qr']) ?>" alt="<?= $e($opt['label']) ?> QR code" width="280" />
          <figcaption><?= $e($opt['label']) ?></figcaption>
        </figure>
        <?php endforeach ?>
        <?php if (isset($errors['method'])): ?><p class="err"><?= $e($errors['method']) ?></p><?php endif ?>
      </div>

      <div class="<?= isset($errors['proof']) ? 'bad' : '' ?>">
        <label for="proof">Proof of payment <small>(screenshot or receipt, JPG, PNG or PDF, up to 5 MB)</small></label>
        <div class="drop" id="drop">
          <input id="proof" name="proof" type="file" required accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                 <?= isset($errors['proof']) ? 'aria-invalid="true" aria-describedby="proof-err"' : '' ?> />
          <span id="drop-text"><b>Drop your file here</b> or tap to choose</span>
          <img id="drop-preview" alt="" hidden />
        </div>
        <?php if (isset($errors['proof'])): ?><p class="err" id="proof-err"><?= $e($errors['proof']) ?></p><?php endif ?>
      </div>

      <div class="<?= isset($errors['account']) ? 'bad' : '' ?>">
        <label for="account">Account name <small>(the name on the account you paid from)</small></label>
        <input id="account" name="account" required maxlength="150" autocomplete="name" value="<?= $e($old['account']) ?>"
               <?= isset($errors['account']) ? 'aria-invalid="true" aria-describedby="account-err"' : '' ?> />
        <?php if (isset($errors['account'])): ?><p class="err" id="account-err"><?= $e($errors['account']) ?></p><?php endif ?>
      </div>

      <div class="<?= isset($errors['number']) ? 'bad' : '' ?>">
        <label for="number">Reference number <small>(from your payment receipt)</small></label>
        <input id="number" name="number" required maxlength="60" autocomplete="off" inputmode="text" value="<?= $e($old['number']) ?>"
               <?= isset($errors['number']) ? 'aria-invalid="true" aria-describedby="number-err"' : '' ?> />
        <?php if (isset($errors['number'])): ?><p class="err" id="number-err"><?= $e($errors['number']) ?></p><?php endif ?>
      </div>

      <button class="btn" type="submit">Submit payment</button>
    </form>
    <?php elseif ($state === 'submitted'): ?>
    <p class="note">We received your proof of payment<?= isset(PAYMENT_METHOD_LABELS[$r['payment_method'] ?? '']) ? ' (' . $e(PAYMENT_METHOD_LABELS[$r['payment_method']]) . ')' : '' ?> on <?= $e(date('M j, g:i A', strtotime($r['payment_submitted_at']))) ?> (reference no. <?= $e($r['payment_reference']) ?>).
      The admin will check it and email you the confirmation.</p>
    <?php elseif ($state === 'paid'): ?>
    <p class="note">Your payment is confirmed and your reservation is all set. See you there!</p>
    <?php elseif ($state === 'late'): ?>
    <p class="note warn">The payment deadline (<?= $e($due) ?>) has passed, so this reservation was released. Please book again or contact the admin.</p>
    <?php else: ?>
    <p class="note">This reservation is <?= $e(str_replace('_', ' ', $r['status'])) ?>, so there is nothing to pay here.</p>
    <?php endif ?>
  </section>
<?php endif ?>
  <p class="muted">Questions? Email <a href="mailto:ciudadgrandevillage@gmail.com">ciudadgrandevillage@gmail.com</a> or call / Viber 0917 128 7715.</p>
</main>

<script>
  // Payment options: show only the QR of the option picked (without JS every QR shows)
  document.documentElement.classList.add('js');
  document.querySelectorAll('input[name=method]').forEach(radio => radio.addEventListener('change', () =>
    document.querySelectorAll('.pay-qr').forEach(f => f.classList.toggle('on', f.dataset.method === radio.value))));

  // Dropzone: the file input covers the box, so tap, keyboard and drop all go to the real input
  const drop = document.getElementById('drop');
  if (drop) {
    const input = document.getElementById('proof'), text = document.getElementById('drop-text'), preview = document.getElementById('drop-preview');
    const show = () => {
      const f = input.files[0];
      if (preview.src) URL.revokeObjectURL(preview.src);
      preview.hidden = !(f && f.type.startsWith('image/'));
      if (!preview.hidden) preview.src = URL.createObjectURL(f);
      text.innerHTML = f ? `<b></b> · tap to change` : '<b>Drop your file here</b> or tap to choose';
      if (f) text.querySelector('b').textContent = f.name;
    };
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach(t => drop.addEventListener(t, () => drop.classList.add('over')));
    ['dragleave', 'drop'].forEach(t => drop.addEventListener(t, () => drop.classList.remove('over')));
  }
</script>
</body>
</html>
