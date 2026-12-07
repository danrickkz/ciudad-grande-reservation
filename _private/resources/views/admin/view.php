<?php
// One reservation in full: details, payment, valid ID + selfie (via /admin/file); approve / reject while pending, mark paid once approved.  ?id=N
// Admins and staff can also add the proof of payment by hand (/admin/reservations/payment), and upload the official receipt once paid (/admin/reservations/receipt). Auditors see it read-only plus the Audit panel.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_admin();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$r = null;
if ($id) {
    require ROOT . '/app/db.php';
    $st = $conn->prepare('SELECT r.*, pa.full_name AS payment_added_by_name, au.full_name AS audited_by_name, ra.full_name AS receipt_added_by_name FROM reservations r
        LEFT JOIN admins pa ON pa.id = r.payment_added_by LEFT JOIN admins au ON au.id = r.audited_by LEFT JOIN admins ra ON ra.id = r.receipt_added_by WHERE r.id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
}
if (!$r) {
    http_response_code(404);
    require ROOT . '/resources/views/errors/404.php';
    exit;
}

$title = $r['reference'];
require __DIR__ . '/_head.php';

$start = (int)substr($r['start_time'], 0, 2);
$hours = (int)$r['duration_hours'];
$purpose = $r['purpose'] === 'Others' && $r['purpose_other'] ? 'Others: ' . $r['purpose_other'] : $r['purpose'];
$details = [
    ['Amenity', e(AMENITY_LABELS[$r['amenity']] ?? $r['amenity'])],
    ['Date', e(date('l, F j, Y', strtotime($r['reservation_date'])))],
    ['Time', e($hourText($start) . ' – ' . $hourText($start + $hours) . " ($hours " . ($hours === 1 ? 'hour' : 'hours') . ')')],
    ['Resident status', $r['resident_status'] === 'homeowner' ? 'Homeowner (HOA)' : 'Non-member (guest)'],
    ...($purpose ? [['Purpose', e($purpose)]] : []),
    ...((float)$r['reservation_fee'] > 0 ? [
        ['Court rate', e($pesoText((float)$r['total_amount'] - (float)$r['reservation_fee']))],
        ['Reservation fee', e($pesoText((float)$r['reservation_fee'])) . ' <span class="text-xs font-normal text-neutral-400">non-refundable</span>'],
        ['Total', e($pesoText((float)$r['total_amount']))],
    ] : [['Rate', e($pesoText((float)$r['total_amount']))]]),
    ['Email', '<a class="text-blue-300 hover:underline" href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a>'],
    ['Contact no.', '<a class="text-blue-300 hover:underline" href="tel:' . e($r['contact_no']) . '">' . e($r['contact_no']) . '</a>'],
    ['Address', e($r['address'] ?? '—')],
    ['Submitted', e(date('M j, Y g:i A', strtotime($r['created_at'])))],
    ...($r['status'] === 'cancel_requested' || $r['cancel_reason'] ? [['Cancel reason', e($r['cancel_reason'] ?: '—')]] : []),
];
$review = in_array($r['status'], ['pending', 'cancel_requested'], true) || ($r['status'] === 'approved' && $r['payment_submitted_at']);
$auditor = $admin['is_auditor'];
// Resend payment email: approved or late, still unpaid with no proof, not free, and not started yet
$canResend = !$auditor && in_array($r['status'], ['approved', 'late'], true) && !$r['payment_submitted_at'] && (float)$r['total_amount'] > 0
    && strtotime($r['reservation_date'] . ' ' . $r['start_time']) > time();
$backTo = $auditor ? ['/admin/audit', 'audit'] : ($review ? ['/admin/approvals', 'approvals'] : ['/admin/reservations/all', 'all reservations']);
$when = fn(?string $t) => $t ? e(date('M j, Y g:i A', strtotime($t))) : '—';
$payment = [
    ['Amount', e($pesoText((float)$r['total_amount']))],
    ['Pay by', $when($r['payment_due_at'])],
    ['Method', e(PAYMENT_METHOD_LABELS[$r['payment_method'] ?? ''] ?? '—')],
    ['Account name', e($r['payment_account_name'] ?? '—')],
    ['Reference no.', $r['payment_reference'] ? '<span class="font-mono">' . e($r['payment_reference']) . '</span>' : '—'],
    ['Submitted', $when($r['payment_submitted_at'])],
    ...($r['payment_proof_path'] ? [['Proof uploaded by', $r['payment_added_by'] ? 'Admin: ' . e($r['payment_added_by_name'] ?? 'removed user') : 'Guest']] : []),
    ...($r['paid_at'] ? [['Marked paid', $when($r['paid_at'])]] : []),
];
// Manual proof of payment: approved or paid, still no proof, not free, and not an auditor
$canAddProof = !$auditor && in_array($r['status'], ['approved', 'paid'], true) && !$r['payment_proof_path'] && (float)$r['total_amount'] > 0;
// Official receipt (OR): uploaded by admins and staff once paid; shown afterwards even if the status changes
$canAddReceipt = !$auditor && $r['status'] === 'paid';
$showReceipt = $canAddReceipt || $r['receipt_path'];
// Audit panel: shown for approved / paid reservations, or when there is audit history
$audits = $conn->prepare('SELECT a.*, ad.full_name AS auditor_name FROM reservation_audits a LEFT JOIN admins ad ON ad.id = a.auditor_id
    WHERE a.reservation_id = ? ORDER BY a.created_at DESC, a.id DESC');
$audits->bind_param('i', $r['id']);
$audits->execute();
$audits = $audits->get_result()->fetch_all(MYSQLI_ASSOC);
$inAudit = in_array($r['status'], ['approved', 'paid'], true);
$showAudit = $inAudit || $audits; // everyone signed in sees it (so staff see flags); only auditors get the form
$showPayment = $r['payment_due_at'] || $r['payment_submitted_at'] || $r['paid_at'];
// Edits by admins and auditors (resources/views/admin/edit.php); everyone signed in sees the history
$canEdit = $admin['is_admin'] || $auditor;
$edits = $conn->prepare('SELECT e.*, ad.full_name AS editor_name FROM reservation_edits e LEFT JOIN admins ad ON ad.id = e.admin_id
    WHERE e.reservation_id = ? ORDER BY e.created_at DESC, e.id DESC');
$edits->bind_param('i', $r['id']);
$edits->execute();
$edits = $edits->get_result()->fetch_all(MYSQLI_ASSOC);
$editValue = function (string $k, $x) use ($hourText, $pesoText): string {
    if ($x === null || $x === '') return '—';
    return match ($k) {
        'amenity' => AMENITY_LABELS[$x] ?? $x,
        'status' => ucfirst(str_replace('_', ' ', $x)),
        'resident_status' => $x === 'homeowner' ? 'Homeowner' : 'Non-member',
        'reservation_date' => date('M j, Y', strtotime($x)),
        'start_time' => $hourText((int)substr($x, 0, 2)),
        'total_amount', 'reservation_fee' => $pesoText((float)$x),
        'payment_due_at', 'paid_at' => date('M j, Y g:i A', strtotime($x)),
        'payment_method' => PAYMENT_METHOD_LABELS[$x] ?? $x,
        'payment_proof_path', 'receipt_path' => 'file …' . substr(pathinfo((string)$x, PATHINFO_FILENAME), -6) . '.' . pathinfo((string)$x, PATHINFO_EXTENSION),
        default => (string)$x,
    };
};
const EDIT_FIELD_LABELS = ['full_name' => 'Name', 'email' => 'Email', 'contact_no' => 'Contact no.', 'address' => 'Address', 'resident_status' => 'Resident status',
    'amenity' => 'Amenity', 'reservation_date' => 'Date', 'start_time' => 'Start', 'duration_hours' => 'Hours', 'purpose' => 'Purpose', 'purpose_other' => 'Purpose (other)',
    'total_amount' => 'Total', 'reservation_fee' => 'Reservation fee', 'status' => 'Status', 'payment_due_at' => 'Pay by', 'payment_method' => 'Payment method',
    'payment_account_name' => 'Account name', 'payment_reference' => 'Payment reference', 'paid_at' => 'Paid on', 'payment_proof_path' => 'Proof of payment',
    'receipt_number' => 'OR number', 'receipt_path' => 'Official receipt', 'cancel_reason' => 'Cancel reason'];
$files = [['validId', 'Valid ID', $r['valid_id_path']], ['selfie', 'Selfie', $r['selfie_path']]];
?>
  <main class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-7">
    <div class="flex items-center justify-between gap-3">
      <a href="<?= url($backTo[0]) ?>" class="text-sm font-semibold text-blue-300 hover:underline">← Back to <?= $backTo[1] ?></a>
      <?php if ($canEdit): ?>
      <a href="<?= url('/admin/reservations/edit') . '?id=' . (int)$r['id'] ?>" class="inline-flex h-9 items-center gap-2 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-200 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        Edit
      </a>
      <?php endif ?>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight text-white"><?= e($r['full_name']) ?></h1>
        <p class="mt-2 flex items-center gap-3"><span class="font-mono text-sm text-neutral-400"><?= e($r['reference']) ?></span>
          <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize <?= $pill[$r['status']] ?>"><?= e(str_replace('_', ' ', $r['status'])) ?></span></p>
      </div>
      <?php if ($auditor): // auditors review only, no booking actions ?>
      <?php elseif ($r['status'] === 'pending'): ?>
      <div class="flex gap-2">
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Reject this reservation?" data-confirm="The time slot will open up for others." data-confirm-label="Reject">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="back" value="view">
          <button class="h-10 rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-neutral-300 hover:bg-red-500/15 hover:text-red-300 active:scale-95">Reject</button>
        </form>
        <form method="post" action="<?= url('/admin/reservations/action') ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="back" value="view">
          <button class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold shadow-lg shadow-blue-600/25 active:scale-95">Approve</button>
        </form>
      </div>
      <?php elseif ($r['status'] === 'cancel_requested'): ?>
      <div class="flex gap-2">
        <form method="post" action="<?= url('/admin/reservations/action') ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="deny_cancel"><input type="hidden" name="back" value="view">
          <button class="h-10 rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 active:scale-95">Keep booking</button>
        </form>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Approve this cancellation?" data-confirm="The time slot will open up for others and the guest will be emailed." data-confirm-label="Approve cancellation">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve_cancel"><input type="hidden" name="back" value="view">
          <button class="h-10 rounded-xl bg-red-500/15 px-5 text-sm font-semibold text-red-300 hover:bg-red-500/25 active:scale-95">Approve cancellation</button>
        </form>
      </div>
      <?php elseif ($r['status'] === 'approved' || $r['status'] === 'paid'): ?>
      <div class="flex gap-2">
      <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Cancel this approved reservation?" data-confirm="The time slot will open up for others and the guest will be emailed with your reason." data-confirm-label="Cancel reservation" data-confirm-input="Reason for cancelling">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="back" value="view">
        <button class="h-10 rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-neutral-300 hover:bg-red-500/15 hover:text-red-300 active:scale-95">Cancel reservation</button>
      </form>
      <?php if ($canResend): ?>
      <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Send the payment email again?"
            data-confirm="The guest gets a new pay link and a fresh deadline (24 hours for advance bookings, 1 hour for same-day, never past the start time). The old link stops working." data-confirm-label="Send payment email">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="resend_payment"><input type="hidden" name="back" value="view">
        <button class="h-10 rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 active:scale-95">Resend payment email</button>
      </form>
      <?php endif ?>
      <?php if ($r['status'] === 'approved'): ?>
      <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Mark this reservation as paid?"
            data-confirm="<?= $r['payment_submitted_at'] ? 'Check that the amount, account name and reference number match your records. The guest will get the confirmation email.' : 'The guest has not uploaded proof of payment. Only continue if you received the payment another way. The guest will get the confirmation email.' ?>" data-confirm-label="Mark as paid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="back" value="view">
        <button class="h-10 rounded-xl bg-linear-to-br from-green-600 to-green-500 px-5 text-sm font-semibold shadow-lg shadow-green-600/25 active:scale-95">Mark as paid</button>
      </form>
      <?php endif ?>
      </div>
      <?php elseif ($canResend): // late: deadline passed without payment ?>
      <div class="flex gap-2">
      <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Bring back this reservation and resend the payment email?"
            data-confirm="Only works if nobody has booked that time since. It goes back to Approved with a fresh deadline, and the guest gets a new pay link." data-confirm-label="Send payment email">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="resend_payment"><input type="hidden" name="back" value="view">
        <button class="h-10 rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 active:scale-95">Resend payment email</button>
      </form>
      </div>
      <?php endif ?>
    </div>

    <section class="rounded-2xl border border-white/10 bg-[#262626] px-5 py-2" aria-label="Details">
      <dl class="text-sm">
        <?php foreach ($details as [$k, $v]): ?>
        <div class="flex justify-between gap-4 border-b border-white/10 py-3 last:border-b-0"><dt class="text-neutral-400"><?= $k ?></dt><dd class="text-right font-semibold text-white"><?= $v ?></dd></div>
        <?php endforeach ?>
      </dl>
    </section>

    <?php if ($showPayment): ?>
    <section aria-label="Payment">
      <h2 class="font-semibold text-white">Payment</h2>
      <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <dl class="rounded-2xl border border-white/10 bg-[#262626] px-5 py-2 text-sm">
          <?php foreach ($payment as [$k, $v]): ?>
          <div class="flex justify-between gap-4 border-b border-white/10 py-3 last:border-b-0"><dt class="text-neutral-400"><?= $k ?></dt><dd class="text-right font-semibold text-white"><?= $v ?></dd></div>
          <?php endforeach ?>
        </dl>
        <figure class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]">
          <?php $src = url('/admin/file') . '?id=' . (int)$r['id'] . '&kind=payment';
          if (!$r['payment_proof_path']): ?>
          <p class="grid h-72 place-items-center px-6 text-center text-sm text-neutral-500"><?= $r['status'] === 'late' ? 'No proof was uploaded before the deadline.' : 'Waiting for the guest to upload proof of payment.' ?></p>
          <?php elseif (str_ends_with($r['payment_proof_path'], '.pdf')): ?>
          <a href="<?= e($src) ?>" target="_blank" rel="noopener" class="grid h-72 place-items-center text-sm font-semibold text-blue-300 hover:underline">Open PDF</a>
          <?php else: ?>
          <a href="<?= e($src) ?>" target="_blank" rel="noopener" class="block bg-[#1f1f1f]"><img src="<?= e($src) ?>" alt="<?= e("Proof of payment from {$r['full_name']}") ?>" class="h-72 w-full object-contain" loading="lazy"></a>
          <?php endif ?>
          <figcaption class="border-t border-white/10 px-4 py-2.5 text-xs text-neutral-400">Proof of payment</figcaption>
        </figure>
      </div>
    </section>
    <?php endif ?>

    <?php if ($canAddProof): ?>
    <section aria-labelledby="add-proof-h">
      <form method="post" action="<?= url('/admin/reservations/payment') ?>" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:p-6"
            data-confirm-title="Add this proof of payment?" data-confirm="<?= $r['status'] === 'approved' ? 'If “Mark as paid” is ticked, the guest gets the confirmation email right away.' : 'It will be saved under your name.' ?>" data-confirm-label="Add proof">
        <div>
          <h2 id="add-proof-h" class="font-semibold text-white">Add proof of payment</h2>
          <p class="mt-1 text-sm text-neutral-400">For a guest who paid but couldn't upload it (cash, receipt sent by Viber or email). It is saved as added by you, and the auditor sees that.</p>
        </div>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <div class="grid gap-4 sm:grid-cols-3">
          <label class="flex flex-col justify-end gap-1 text-xs font-medium text-neutral-400">Payment method
            <select name="method" required class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
              <?php foreach (PAYMENT_METHOD_LABELS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach ?>
            </select>
          </label>
          <label class="flex flex-col justify-end gap-1 text-xs font-medium text-neutral-400">Account name <span class="font-normal text-neutral-500">(optional for cash)</span>
            <input name="account" maxlength="150" autocomplete="off" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
          </label>
          <label class="flex flex-col justify-end gap-1 text-xs font-medium text-neutral-400">Reference no. <span class="font-normal text-neutral-500">(optional for cash)</span>
            <input name="number" maxlength="60" pattern="[A-Za-z0-9 \-]{4,60}" autocomplete="off" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 font-mono text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
          </label>
        </div>
        <?php $proofRequired = true; require __DIR__ . '/_proof-dropzone.php'; ?>
        <div class="flex flex-wrap items-center justify-between gap-3">
          <?php if ($r['status'] === 'approved'): ?>
          <label class="flex items-center gap-2 text-sm text-neutral-300"><input type="checkbox" name="mark_paid" value="1" checked class="size-4 accent-[#C47A55]"> Also mark as paid and email the confirmation</label>
          <?php else: ?><span></span><?php endif ?>
          <button class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Add proof of payment</button>
        </div>
      </form>
    </section>
    <?php endif ?>

    <?php if ($showReceipt): $src = url('/admin/file') . '?id=' . (int)$r['id'] . '&kind=receipt'; ?>
    <section aria-labelledby="receipt-h" class="space-y-3">
      <h2 id="receipt-h" class="font-semibold text-white">Official receipt</h2>
      <?php if ($r['receipt_path']): ?>
      <div class="grid gap-4 sm:grid-cols-2">
        <dl class="rounded-2xl border border-white/10 bg-[#262626] px-5 py-2 text-sm">
          <?php foreach ([['OR number', '<span class="font-mono">' . e($r['receipt_number']) . '</span>'], ['Uploaded by', e($r['receipt_added_by_name'] ?? 'Removed user')], ['Uploaded', $when($r['receipt_added_at'])]] as [$k, $v]): ?>
          <div class="flex justify-between gap-4 border-b border-white/10 py-3 last:border-b-0"><dt class="text-neutral-400"><?= $k ?></dt><dd class="text-right font-semibold text-white"><?= $v ?></dd></div>
          <?php endforeach ?>
        </dl>
        <figure class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]">
          <?php if (str_ends_with($r['receipt_path'], '.pdf')): ?>
          <a href="<?= e($src) ?>" target="_blank" rel="noopener" class="grid h-72 place-items-center text-sm font-semibold text-blue-300 hover:underline">Open PDF</a>
          <?php else: ?>
          <a href="<?= e($src) ?>" target="_blank" rel="noopener" class="block bg-[#1f1f1f]"><img src="<?= e($src) ?>" alt="<?= e("Official receipt for {$r['full_name']}") ?>" class="h-72 w-full object-contain" loading="lazy"></a>
          <?php endif ?>
          <figcaption class="border-t border-white/10 px-4 py-2.5 text-xs text-neutral-400">Official receipt</figcaption>
        </figure>
      </div>
      <?php endif ?>
      <?php if ($canAddReceipt): ?>
      <form method="post" action="<?= url('/admin/reservations/receipt') ?>" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:p-6"
            data-confirm-title="<?= $r['receipt_path'] ? 'Replace the official receipt?' : 'Upload this official receipt?' ?>" data-confirm="It will be saved under your name and shown in the edit history." data-confirm-label="<?= $r['receipt_path'] ? 'Replace' : 'Upload' ?>">
        <p class="text-sm text-neutral-400"><?= $r['receipt_path'] ? 'Uploaded the wrong file? Upload the correct one. The current file is kept on the server.' : 'The payment is confirmed. Upload the official receipt (OR) issued for this reservation.' ?></p>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <label class="flex max-w-xs flex-col gap-1 text-xs font-medium text-neutral-400">OR number
          <input name="or_number" required maxlength="60" pattern="[A-Za-z0-9 \-]{1,60}" autocomplete="off" value="<?= e($r['receipt_number'] ?? '') ?>" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 font-mono text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
        </label>
        <?php $proofRequired = true; $proofName = 'receipt'; $proofLabel = 'Official receipt'; require __DIR__ . '/_proof-dropzone.php'; ?>
        <div class="flex justify-end">
          <button class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400"><?= $r['receipt_path'] ? 'Replace receipt' : 'Upload receipt' ?></button>
        </div>
      </form>
      <?php endif ?>
    </section>
    <?php endif ?>

    <?php if ($showAudit): $auditPill = ['verified' => 'bg-green-500/15 text-green-400', 'flagged' => 'bg-red-500/15 text-red-400', 'clear' => 'bg-white/10 text-neutral-400']; ?>
    <section aria-labelledby="audit-h" class="space-y-3">
      <h2 id="audit-h" class="font-semibold text-white">Audit</h2>
      <div class="rounded-2xl border border-white/10 bg-[#262626] p-5 sm:p-6">
        <p class="flex flex-wrap items-center gap-2 text-sm">
          <?php if ($r['audit_result']): ?>
          <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $auditPill[$r['audit_result']] ?>"><?= e(AUDIT_RESULTS[$r['audit_result']]) ?></span>
          <span class="text-neutral-400">by <?= e($r['audited_by_name'] ?? 'a removed user') ?> on <?= $when($r['audited_at']) ?></span>
          <?php elseif ($inAudit): ?>
          <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300">Not audited</span>
          <span class="text-neutral-400"><?= $audits ? 'Its last audit was cleared because the reservation or its payment changed.' : 'No one has audited this reservation yet.' ?></span>
          <?php else: ?>
          <span class="text-neutral-400">This reservation is <?= e(str_replace('_', ' ', $r['status'])) ?>, so it is no longer in the audit list.</span>
          <?php endif ?>
        </p>
        <?php if ($r['audit_note']): ?><p class="mt-3 rounded-xl bg-[#1f1f1f] px-4 py-3 text-sm text-neutral-200"><?= nl2br(e($r['audit_note'])) ?></p><?php endif ?>

        <?php if ($auditor && $inAudit): ?>
        <form method="post" action="<?= url('/admin/audit/action') ?>" class="mt-5 space-y-3 border-t border-white/10 pt-5">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="view">
          <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400">Note <span class="font-normal text-neutral-500">(required to flag: say what doesn't match)</span>
            <textarea name="note" maxlength="255" rows="2" class="rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400"><?= e($r['audit_note'] ?? '') ?></textarea>
          </label>
          <div class="flex flex-wrap justify-end gap-2">
            <?php if ($r['audit_result']): ?>
            <button name="result" value="clear" class="h-10 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 active:scale-95">Clear audit</button>
            <?php endif ?>
            <button name="result" value="flagged" class="h-10 rounded-xl bg-red-500/15 px-4 text-sm font-semibold text-red-300 hover:bg-red-500/25 active:scale-95">Flag</button>
            <button name="result" value="verified" class="h-10 rounded-xl bg-linear-to-br from-green-600 to-green-500 px-5 text-sm font-semibold text-white shadow-lg shadow-green-600/25 active:scale-95">Verify</button>
          </div>
        </form>
        <?php endif ?>

        <?php if ($audits): ?>
        <details class="mt-5 border-t border-white/10 pt-4 text-sm" <?= $auditor ? '' : 'open' ?>>
          <summary class="cursor-pointer font-semibold text-neutral-300">Audit history (<?= count($audits) ?>)</summary>
          <ol class="mt-3 space-y-2">
            <?php foreach ($audits as $a): ?>
            <li class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
              <span class="rounded-full px-2 py-0.5 text-xs font-semibold <?= $auditPill[$a['result']] ?? '' ?>"><?= e(AUDIT_RESULTS[$a['result']] ?? 'Cleared') ?></span>
              <span class="text-neutral-400"><?= $when($a['created_at']) ?> · <?= e($a['auditor_name'] ?? 'Removed user') ?> · while <?= e($a['reservation_status']) ?>, <?= e($pesoText((float)$a['total_amount'])) ?></span>
              <?php if ($a['note']): ?><span class="basis-full text-neutral-200"><?= e($a['note']) ?></span><?php endif ?>
            </li>
            <?php endforeach ?>
          </ol>
        </details>
        <?php endif ?>
      </div>
    </section>
    <?php endif ?>

    <?php if ($edits): ?>
    <section aria-labelledby="edits-h" class="space-y-3">
      <h2 id="edits-h" class="font-semibold text-white">Edit history</h2>
      <ol class="space-y-3">
        <?php foreach ($edits as $ed): ?>
        <li class="rounded-2xl border border-white/10 bg-[#262626] p-4 text-sm">
          <p class="text-neutral-400"><span class="font-semibold text-neutral-200"><?= e($ed['editor_name'] ?? 'Removed user') ?></span> · <?= $when($ed['created_at']) ?></p>
          <p class="mt-1 text-neutral-200"><?= e($ed['reason']) ?></p>
          <ul class="mt-2 space-y-0.5 text-xs text-neutral-400">
            <?php foreach (json_decode($ed['changes'], true) ?: [] as $k => [$old, $new]): ?>
            <li><span class="text-neutral-500"><?= e(EDIT_FIELD_LABELS[$k] ?? $k) ?>:</span> <span class="line-through decoration-neutral-600"><?= e($editValue($k, $old)) ?></span> → <span class="text-neutral-200"><?= e($editValue($k, $new)) ?></span></li>
            <?php endforeach ?>
          </ul>
        </li>
        <?php endforeach ?>
      </ol>
    </section>
    <?php endif ?>

    <section aria-label="Verification">
      <h2 class="font-semibold text-white">Verification</h2>
      <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <?php foreach ($files as [$kind, $label, $path]): $src = url('/admin/file') . '?id=' . (int)$r['id'] . '&kind=' . $kind; ?>
        <figure class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]">
          <?php if (str_ends_with($path, '.pdf')): ?>
          <a href="<?= e($src) ?>" target="_blank" rel="noopener" class="grid h-72 place-items-center text-sm font-semibold text-blue-300 hover:underline">Open PDF</a>
          <?php else: ?>
          <a href="<?= e($src) ?>" target="_blank" rel="noopener" class="block bg-[#1f1f1f]"><img src="<?= e($src) ?>" alt="<?= e("$label of {$r['full_name']}") ?>" class="h-72 w-full object-contain" loading="lazy"></a>
          <?php endif ?>
          <figcaption class="border-t border-white/10 px-4 py-2.5 text-xs text-neutral-400"><?= $label ?></figcaption>
        </figure>
        <?php endforeach ?>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
