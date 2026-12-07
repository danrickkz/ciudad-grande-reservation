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
        ['Reservation fee', e($pesoText((float)$r['reservation_fee'])) . ' <span class="text-xs font-normal text-[var(--ui-muted)]">non-refundable</span>'],
        ['Total', e($pesoText((float)$r['total_amount']))],
    ] : [['Rate', e($pesoText((float)$r['total_amount']))]]),
    ['Email', '<a class="text-[var(--ui-primary)] hover:underline" href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a>'],
    ['Contact no.', '<a class="text-[var(--ui-primary)] hover:underline" href="tel:' . e($r['contact_no']) . '">' . e($r['contact_no']) . '</a>'],
    ['Address', e($r['address'] ?? '—')],
    ['Submitted', e(date('M j, Y g:i A', strtotime($r['created_at'])))],
    ...($r['status'] === 'cancel_requested' || $r['cancel_reason'] ? [['Cancel reason', e($r['cancel_reason'] ?: '—')]] : []),
];
$review = in_array($r['status'], ['pending', 'cancel_requested'], true) || ($r['status'] === 'approved' && $r['payment_submitted_at']);
$auditor = $admin['is_auditor'];
// Resend payment email: approved or late, still unpaid with no proof, not free, and not started yet
$canResend = !$auditor && in_array($r['status'], ['approved', 'late'], true) && !$r['payment_submitted_at'] && (float)$r['total_amount'] > 0
    && strtotime($r['reservation_date'] . ' ' . $r['start_time']) > time();
$backTo = $auditor ? ['/admin/audit', 'Audit'] : ($review ? ['/admin/approvals', 'Approvals'] : ['/admin/reservations/all', 'All reservations']);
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
// Labelled values (values are HTML, escaped above) as a ui-data-grid
$grid = function (array $rows): string {
    $out = '';
    foreach ($rows as [$k, $v]) $out .= '<ui-data-grid-item label="' . e($k) . '"><span class="font-semibold text-[var(--ui-text)]">' . $v . '</span></ui-data-grid-item>';
    return '<ui-data-grid>' . $out . '</ui-data-grid>';
};
// A file shown as a picture, or a link when it is a PDF
$figure = function (string $src, string $path, string $alt, string $caption): string {
    $body = str_ends_with($path, '.pdf')
        ? '<a href="' . e($src) . '" target="_blank" rel="noopener" class="grid h-72 place-items-center text-sm font-semibold text-[var(--ui-primary)] hover:underline">Open PDF</a>'
        : '<a href="' . e($src) . '" target="_blank" rel="noopener" class="block bg-[var(--off)]"><img src="' . e($src) . '" alt="' . e($alt) . '" class="h-72 w-full object-contain" loading="lazy"></a>';
    return '<figure class="overflow-hidden rounded-2xl border border-[var(--sand)] bg-white">' . $body . '<figcaption class="border-t border-[var(--sand)] px-4 py-2.5 text-xs text-[var(--ui-muted)]">' . e($caption) . '</figcaption></figure>';
};
// Hidden fields of a POST to /admin/reservations/action
$actionFields = fn(string $action) => '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="back" value="view">';
$auditTone = ['verified' => 'success', 'flagged' => 'danger', 'clear' => 'neutral'];
?>
  <main class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-7">
    <div class="flex items-center justify-between gap-3">
      <ui-breadcrumbs>
        <ui-breadcrumb-item href="<?= url($backTo[0]) ?>"><?= $backTo[1] ?></ui-breadcrumb-item>
        <ui-breadcrumb-item><?= e($r['reference']) ?></ui-breadcrumb-item>
      </ui-breadcrumbs>
      <div class="flex items-center gap-2">
      <?php if ($canEdit): ?>
      <a href="<?= url('/admin/reservations/edit') . '?id=' . (int)$r['id'] ?>" class="inline-flex h-9 items-center gap-2 rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-[var(--ui-text)] hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        Edit
      </a>
      <?php endif ?>
      <?php if ($admin['is_admin']): ?>
      <form method="post" action="<?= url('/admin/reservations/delete') ?>" data-confirm-title="Delete this reservation?" data-confirm="It is removed for good, with its payment, audit and edit history and its uploaded files. The guest is not emailed. This cannot be undone." data-confirm-label="Delete">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <ui-button type="submit" variant="danger" outline size="sm">Delete</ui-button>
      </form>
      <?php endif ?>
      </div>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight text-white"><?= e($r['full_name']) ?></h1>
        <p class="mt-2 flex items-center gap-3"><span class="font-mono text-sm text-[var(--ui-muted)]"><?= e($r['reference']) ?></span>
          <ui-badge tone="<?= $tone[$r['status']] ?>" pill><?= e(ucfirst(str_replace('_', ' ', $r['status']))) ?></ui-badge></p>
      </div>
      <div class="flex flex-wrap gap-2">
      <?php if ($auditor): // auditors review only, no booking actions ?>
      <?php elseif ($r['status'] === 'pending'): ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Reject this reservation?" data-confirm="The time slot will open up for others." data-confirm-label="Reject">
          <?= $actionFields('reject') ?><ui-button type="submit" variant="danger" outline>Reject</ui-button>
        </form>
        <form method="post" action="<?= url('/admin/reservations/action') ?>">
          <?= $actionFields('approve') ?><ui-button type="submit">Approve</ui-button>
        </form>
      <?php elseif ($r['status'] === 'cancel_requested'): ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>">
          <?= $actionFields('deny_cancel') ?><ui-button type="submit" variant="secondary" outline>Keep booking</ui-button>
        </form>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Approve this cancellation?" data-confirm="The time slot will open up for others and the guest will be emailed." data-confirm-label="Approve cancellation">
          <?= $actionFields('approve_cancel') ?><ui-button type="submit" variant="danger">Approve cancellation</ui-button>
        </form>
      <?php elseif ($r['status'] === 'approved' || $r['status'] === 'paid'): ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Cancel this approved reservation?" data-confirm="The time slot will open up for others and the guest will be emailed with your reason." data-confirm-label="Cancel reservation" data-confirm-input="Reason for cancelling">
          <?= $actionFields('cancel') ?><ui-button type="submit" variant="danger" outline>Cancel reservation</ui-button>
        </form>
        <?php if ($canResend): ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Send the payment email again?"
              data-confirm="The guest gets a new pay link and a fresh deadline (24 hours for advance bookings, 1 hour for same-day, never past the start time). The old link stops working." data-confirm-label="Send payment email">
          <?= $actionFields('resend_payment') ?><ui-button type="submit" variant="secondary" outline>Resend payment email</ui-button>
        </form>
        <?php endif ?>
        <?php if ($r['status'] === 'approved'): ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Mark this reservation as paid?"
              data-confirm="<?= $r['payment_submitted_at'] ? 'Check that the amount, account name and reference number match your records. The guest will get the confirmation email.' : 'The guest has not uploaded proof of payment. Only continue if you received the payment another way. The guest will get the confirmation email.' ?>" data-confirm-label="Mark as paid">
          <?= $actionFields('mark_paid') ?><ui-button type="submit" variant="success">Mark as paid</ui-button>
        </form>
        <?php endif ?>
      <?php elseif ($canResend): // late: deadline passed without payment ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Bring back this reservation and resend the payment email?"
              data-confirm="Only works if nobody has booked that time since. It goes back to Approved with a fresh deadline, and the guest gets a new pay link." data-confirm-label="Send payment email">
          <?= $actionFields('resend_payment') ?><ui-button type="submit" variant="secondary" outline>Resend payment email</ui-button>
        </form>
      <?php endif ?>
      </div>
    </div>

    <ui-card><span slot="heading">Details</span><?= $grid($details) ?></ui-card>

    <?php if ($showPayment): ?>
    <section aria-label="Payment" class="space-y-3">
      <h2 class="font-semibold text-white">Payment</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <ui-card><?= $grid($payment) ?></ui-card>
        <?php $src = url('/admin/file') . '?id=' . (int)$r['id'] . '&kind=payment'; ?>
        <?= $r['payment_proof_path']
            ? $figure($src, $r['payment_proof_path'], "Proof of payment from {$r['full_name']}", 'Proof of payment')
            : '<ui-card><p class="grid h-60 place-items-center text-center">' . ($r['status'] === 'late' ? 'No proof was uploaded before the deadline.' : 'Waiting for the guest to upload proof of payment.') . '</p></ui-card>' ?>
      </div>
    </section>
    <?php endif ?>

    <?php if ($canAddProof): ?>
    <ui-card>
      <span slot="heading">Add proof of payment</span>
      <form method="post" action="<?= url('/admin/reservations/payment') ?>" enctype="multipart/form-data" class="space-y-4"
            data-confirm-title="Add this proof of payment?" data-confirm="<?= $r['status'] === 'approved' ? 'If “Mark as paid” is ticked, the guest gets the confirmation email right away.' : 'It will be saved under your name.' ?>" data-confirm-label="Add proof">
        <p class="text-sm text-[var(--ui-muted)]">For a guest who paid but couldn't upload it (cash, receipt sent by Viber or email). It is saved as added by you, and the auditor sees that.</p>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <div class="grid gap-4 sm:grid-cols-3">
          <ui-select name="method" label="Payment method" required>
            <?php foreach (PAYMENT_METHOD_LABELS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach ?>
          </ui-select>
          <ui-input name="account" label="Account name" description="Optional for cash" maxlength="150" autocomplete="off"></ui-input>
          <ui-input name="number" label="Reference no." description="Optional for cash" maxlength="60" pattern="[A-Za-z0-9 \-]{4,60}" autocomplete="off"></ui-input>
        </div>
        <?php $proofRequired = true; require __DIR__ . '/_proof-dropzone.php'; ?>
        <div class="flex flex-wrap items-center justify-between gap-3">
          <?php if ($r['status'] === 'approved'): ?>
          <ui-checkbox name="mark_paid" value="1" checked label="Also mark as paid and email the confirmation"></ui-checkbox>
          <?php else: ?><span></span><?php endif ?>
          <ui-button type="submit">Add proof of payment</ui-button>
        </div>
      </form>
    </ui-card>
    <?php endif ?>

    <?php if ($showReceipt): $src = url('/admin/file') . '?id=' . (int)$r['id'] . '&kind=receipt'; ?>
    <section aria-labelledby="receipt-h" class="space-y-3">
      <h2 id="receipt-h" class="font-semibold text-white">Official receipt</h2>
      <?php if ($r['receipt_path']): ?>
      <div class="grid gap-4 sm:grid-cols-2">
        <ui-card><?= $grid([['OR number', '<span class="font-mono">' . e($r['receipt_number']) . '</span>'], ['Uploaded by', e($r['receipt_added_by_name'] ?? 'Removed user')], ['Uploaded', $when($r['receipt_added_at'])]]) ?></ui-card>
        <?= $figure($src, $r['receipt_path'], "Official receipt for {$r['full_name']}", 'Official receipt') ?>
      </div>
      <?php endif ?>
      <?php if ($canAddReceipt): ?>
      <ui-card>
        <form method="post" action="<?= url('/admin/reservations/receipt') ?>" enctype="multipart/form-data" class="space-y-4"
              data-confirm-title="<?= $r['receipt_path'] ? 'Replace the official receipt?' : 'Upload this official receipt?' ?>" data-confirm="It will be saved under your name and shown in the edit history." data-confirm-label="<?= $r['receipt_path'] ? 'Replace' : 'Upload' ?>">
          <p class="text-sm text-[var(--ui-muted)]"><?= $r['receipt_path'] ? 'Uploaded the wrong file? Upload the correct one. The current file is kept on the server.' : 'The payment is confirmed. Upload the official receipt (OR) issued for this reservation.' ?></p>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <ui-input class="block max-w-xs" name="or_number" label="OR number" required maxlength="60" pattern="[A-Za-z0-9 \-]{1,60}" autocomplete="off" value="<?= e($r['receipt_number'] ?? '') ?>"></ui-input>
          <?php $proofRequired = true; $proofName = 'receipt'; $proofLabel = 'Official receipt'; require __DIR__ . '/_proof-dropzone.php'; ?>
          <div class="flex justify-end">
            <ui-button type="submit"><?= $r['receipt_path'] ? 'Replace receipt' : 'Upload receipt' ?></ui-button>
          </div>
        </form>
      </ui-card>
      <?php endif ?>
    </section>
    <?php endif ?>

    <?php if ($showAudit): ?>
    <ui-card>
      <span slot="heading">Audit</span>
      <p class="flex flex-wrap items-center gap-2 text-sm">
        <?php if ($r['audit_result']): ?>
        <ui-badge tone="<?= $auditTone[$r['audit_result']] ?>" pill><?= e(AUDIT_RESULTS[$r['audit_result']]) ?></ui-badge>
        <span class="text-[var(--ui-muted)]">by <?= e($r['audited_by_name'] ?? 'a removed user') ?> on <?= $when($r['audited_at']) ?></span>
        <?php elseif ($inAudit): ?>
        <ui-badge tone="warning" pill>Not audited</ui-badge>
        <span class="text-[var(--ui-muted)]"><?= $audits ? 'Its last audit was cleared because the reservation or its payment changed.' : 'No one has audited this reservation yet.' ?></span>
        <?php else: ?>
        <span class="text-[var(--ui-muted)]">This reservation is <?= e(str_replace('_', ' ', $r['status'])) ?>, so it is no longer in the audit list.</span>
        <?php endif ?>
      </p>
      <?php if ($r['audit_note']): ?><p class="mt-3 rounded-xl bg-[var(--off)] px-4 py-3 text-sm text-[var(--ui-text)]"><?= nl2br(e($r['audit_note'])) ?></p><?php endif ?>

      <?php if ($auditor && $inAudit): ?>
      <form method="post" action="<?= url('/admin/audit/action') ?>" class="mt-5 space-y-3 border-t border-[var(--ui-border)] pt-5">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="view">
        <ui-input name="note" label="Note" description="Required to flag: say what doesn't match" multiline rows="2" maxlength="255" value="<?= e($r['audit_note'] ?? '') ?>"></ui-input>
        <div class="flex flex-wrap justify-end gap-2">
          <?php if ($r['audit_result']): ?>
          <ui-button type="submit" name="result" value="clear" variant="secondary" outline>Clear audit</ui-button>
          <?php endif ?>
          <ui-button type="submit" name="result" value="flagged" variant="danger" outline>Flag</ui-button>
          <ui-button type="submit" name="result" value="verified" variant="success">Verify</ui-button>
        </div>
      </form>
      <?php endif ?>

      <?php if ($audits): ?>
      <details class="mt-5 border-t border-[var(--ui-border)] pt-4 text-sm" <?= $auditor ? '' : 'open' ?>>
        <summary class="cursor-pointer font-semibold text-[var(--ui-text)]">Audit history (<?= count($audits) ?>)</summary>
        <ol class="mt-3 space-y-2">
          <?php foreach ($audits as $a): ?>
          <li class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
            <ui-badge tone="<?= $auditTone[$a['result']] ?? 'neutral' ?>" pill><?= e(AUDIT_RESULTS[$a['result']] ?? 'Cleared') ?></ui-badge>
            <span class="text-[var(--ui-muted)]"><?= $when($a['created_at']) ?> · <?= e($a['auditor_name'] ?? 'Removed user') ?> · while <?= e($a['reservation_status']) ?>, <?= e($pesoText((float)$a['total_amount'])) ?></span>
            <?php if ($a['note']): ?><span class="basis-full text-[var(--ui-text)]"><?= e($a['note']) ?></span><?php endif ?>
          </li>
          <?php endforeach ?>
        </ol>
      </details>
      <?php endif ?>
    </ui-card>
    <?php endif ?>

    <?php if ($edits): ?>
    <section aria-labelledby="edits-h" class="space-y-3">
      <h2 id="edits-h" class="font-semibold text-white">Edit history</h2>
      <?php foreach ($edits as $ed): ?>
      <ui-card>
        <div class="text-sm">
          <p class="text-[var(--ui-muted)]"><span class="font-semibold text-[var(--ui-text)]"><?= e($ed['editor_name'] ?? 'Removed user') ?></span> · <?= $when($ed['created_at']) ?></p>
          <p class="mt-1 text-[var(--ui-text)]"><?= e($ed['reason']) ?></p>
          <ul class="mt-2 space-y-0.5 text-xs text-[var(--ui-muted)]">
            <?php foreach (json_decode($ed['changes'], true) ?: [] as $k => [$old, $new]): ?>
            <li><span class="text-[var(--ui-muted)]"><?= e(EDIT_FIELD_LABELS[$k] ?? $k) ?>:</span> <span class="line-through decoration-[var(--ui-muted)]"><?= e($editValue($k, $old)) ?></span> → <span class="text-[var(--ui-text)]"><?= e($editValue($k, $new)) ?></span></li>
            <?php endforeach ?>
          </ul>
        </div>
      </ui-card>
      <?php endforeach ?>
    </section>
    <?php endif ?>

    <section aria-label="Verification" class="space-y-3">
      <h2 class="font-semibold text-white">Verification</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <?php foreach ($files as [$kind, $label, $path]): ?>
        <?= $figure(url('/admin/file') . '?id=' . (int)$r['id'] . '&kind=' . $kind, $path, "$label of {$r['full_name']}", $label) ?>
        <?php endforeach ?>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
