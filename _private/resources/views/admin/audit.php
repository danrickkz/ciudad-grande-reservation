<?php
// /admin/audit: approved and paid reservations for the auditor to check against the payment records.
// Tabs: To audit (no audit yet, or cleared by a later change), Verified, Flagged, All. Auditors record audits
// (verify here, verify or flag with a note on the reservation page). Admins can open this page read-only; staff can't.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_admin();
if (!$admin['is_auditor'] && !$admin['is_admin']) {
    $_SESSION['flash'] = ['ok' => false, 'text' => 'Only auditors and admins can open the Audit page.'];
    header('Location: ' . url('/admin'), true, 303);
    exit;
}
require ROOT . '/app/db.php';

const AUDIT_PER_PAGE = 25;
$tabs = [
    'todo'     => ['To audit', 'r.audit_result IS NULL', 'r.reservation_date, r.start_time'],
    'verified' => ['Verified', "r.audit_result = 'verified'", 'r.audited_at DESC'],
    'flagged'  => ['Flagged', "r.audit_result = 'flagged'", 'r.audited_at DESC'],
    'all'      => ['All', '1 = 1', 'r.reservation_date DESC, r.start_time DESC'],
];
$tab = isset($tabs[$_GET['show'] ?? '']) ? $_GET['show'] : 'todo';
$q = trim((string)($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['approved', 'paid'], true) ? $_GET['status'] : '';
$amenity = isset(AMENITY_LABELS[$_GET['amenity'] ?? '']) ? $_GET['amenity'] : '';
$page = max(1, (int)($_GET['page'] ?? 1));

// Filters shared by the tab counts and the list (the tab's own condition is added separately)
$where = ['r.' . AUDIT_SCOPE_SQL];
$types = '';
$args = [];
if ($status !== '') { $where[] = 'r.status = ?'; $types .= 's'; $args[] = $status; }
if ($amenity !== '') { $where[] = 'r.amenity = ?'; $types .= 's'; $args[] = $amenity; }
if ($q !== '') {
    $where[] = '(r.full_name LIKE ? OR r.reference LIKE ? OR r.email LIKE ? OR r.payment_reference LIKE ? OR r.payment_account_name LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $types .= 'sssss';
    array_push($args, $like, $like, $like, $like, $like);
}
$sqlWhere = implode(' AND ', $where);

$run = function (string $sql, string $types, array $args) use ($conn): array {
    $st = $conn->prepare($sql);
    if ($types) $st->bind_param($types, ...$args);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
};
// One query for all four tab counts
$counts = $run("SELECT COALESCE(SUM(r.audit_result IS NULL), 0) AS todo, COALESCE(SUM(r.audit_result = 'verified'), 0) AS verified,
    COALESCE(SUM(r.audit_result = 'flagged'), 0) AS flagged, COUNT(*) AS `all` FROM reservations r WHERE $sqlWhere", $types, $args)[0];
$total = (int)$counts[$tab];
$pages = max(1, (int)ceil($total / AUDIT_PER_PAGE));
$page = min($page, $pages);
[, $tabSql, $order] = $tabs[$tab]; // fixed SQL from the list above, never user input
$rows = $run(
    "SELECT r.id, r.reference, r.full_name, r.amenity, r.reservation_date, HOUR(r.start_time) AS start, r.duration_hours, r.total_amount, r.status,
            r.payment_method, r.payment_reference, r.payment_account_name, r.payment_proof_path, r.payment_added_by, r.payment_submitted_at, r.paid_at,
            r.audit_result, r.audit_note, r.audited_at, pa.full_name AS payment_added_by_name, au.full_name AS audited_by_name
       FROM reservations r LEFT JOIN admins pa ON pa.id = r.payment_added_by LEFT JOIN admins au ON au.id = r.audited_by
      WHERE $sqlWhere AND $tabSql ORDER BY $order LIMIT ? OFFSET ?",
    $types . 'ii', [...$args, AUDIT_PER_PAGE, ($page - 1) * AUDIT_PER_PAGE]);

$self = url('/admin/audit');
$link = fn(array $over) => $self . '?' . http_build_query(array_filter(array_merge(['show' => $tab, 'q' => $q, 'status' => $status, 'amenity' => $amenity], $over), fn($v) => $v !== '' && $v !== null));
$auditPill = ['verified' => 'bg-green-500/15 text-green-400', 'flagged' => 'bg-red-500/15 text-red-400'];

$title = 'Audit';
require __DIR__ . '/_head.php';
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">
    <div>
      <h1 class="text-3xl font-semibold tracking-tight text-white">Audit</h1>
      <p class="mt-2 max-w-3xl text-neutral-400">Approved and paid reservations. Check each amount, payment method, account name and reference number against the bank or e-wallet records, then mark it
        <strong class="text-neutral-200">verified</strong>, or <strong class="text-neutral-200">flag</strong> it with a note from the reservation page.
        If a reservation's status or payment changes later, its audit is cleared and it comes back to <em>To audit</em>.<?= $admin['is_auditor'] ? '' : ' You are viewing this page as an admin, so it is read-only.' ?></p>
    </div>

    <nav class="flex flex-wrap gap-2" aria-label="Audit status">
      <?php foreach ($tabs as $key => [$label]): $on = $key === $tab; ?>
      <a href="<?= e($link(['show' => $key, 'page' => null])) ?>" <?= $on ? 'aria-current="page"' : '' ?>
         class="inline-flex h-9 items-center gap-2 rounded-full border px-4 text-sm font-semibold <?= $on ? 'border-transparent bg-linear-to-br from-blue-600 to-blue-400' : 'border-white/10 text-neutral-300 hover:bg-white/5' ?>">
        <?= e($label) ?> <span class="rounded-full <?= $on ? 'bg-white/25' : 'bg-white/10' ?> px-2 text-xs tabular-nums"><?= (int)$counts[$key] ?></span>
      </a>
      <?php endforeach ?>
    </nav>

    <form method="get" action="<?= $self ?>" class="flex flex-wrap items-end gap-3 rounded-2xl border border-white/10 bg-[#262626] p-4">
      <input type="hidden" name="show" value="<?= e($tab) ?>">
      <label class="flex min-w-56 flex-1 flex-col gap-1 text-xs font-medium text-neutral-400">Search
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, reference, email, payment ref. or account name" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white placeholder:text-neutral-500 focus-visible:outline-2 focus-visible:outline-blue-400">
      </label>
      <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400">Status
        <select name="status" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
          <option value="">Approved and paid</option>
          <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved (awaiting payment)</option>
          <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Paid</option>
        </select>
      </label>
      <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400">Amenity
        <select name="amenity" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
          <option value="">All amenities</option>
          <?php foreach (AMENITY_LABELS as $key => $name): ?><option value="<?= e($key) ?>" <?= $key === $amenity ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
        </select>
      </label>
      <button class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Filter</button>
      <?php if ($q !== '' || $status !== '' || $amenity !== ''): ?>
      <a href="<?= e($link(['q' => null, 'status' => null, 'amenity' => null, 'page' => null])) ?>" class="inline-flex h-10 items-center rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5">Clear</a>
      <?php endif ?>
      <a href="<?= url('/admin/reports') ?>?set=approved" download class="ml-auto inline-flex h-10 items-center gap-2 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        Download audit report (.xlsx)
      </a>
    </form>

    <section class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]" aria-label="Reservations to audit">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[64rem] text-left text-sm">
          <thead class="text-xs text-neutral-500">
            <tr>
              <th class="px-5 py-3 font-medium">Reference</th><th class="px-3 py-3 font-medium">Guest</th><th class="px-3 py-3 font-medium">When</th>
              <th class="px-3 py-3 text-right font-medium">Amount</th><th class="px-3 py-3 font-medium">Status</th><th class="px-3 py-3 font-medium">Payment</th>
              <th class="px-3 py-3 font-medium">Audit</th><th class="px-5 py-3 text-right font-medium"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <?php foreach ($rows as $r):
              $view = url('/admin/reservations/view') . '?id=' . (int)$r['id'];
              $start = (int)$r['start'];
              $proofBy = !$r['payment_proof_path'] ? 'No proof yet' : ($r['payment_added_by'] ? 'Proof added by ' . ($r['payment_added_by_name'] ?? 'a removed user') : 'Proof from guest'); ?>
            <tr class="align-top hover:bg-white/[.03]">
              <td class="px-5 py-3 font-mono text-[13px]"><a href="<?= $view ?>" class="text-neutral-400 hover:text-blue-300 hover:underline"><?= e($r['reference']) ?></a></td>
              <td class="px-3 py-3"><span class="block font-semibold text-white"><?= e($r['full_name']) ?></span><span class="text-xs text-neutral-500"><?= e(AMENITY_LABELS[$r['amenity']] ?? $r['amenity']) ?></span></td>
              <td class="whitespace-nowrap px-3 py-3"><?= e(date('D, M j, Y', strtotime($r['reservation_date']))) ?><span class="block text-xs text-neutral-500"><?= e($hourText($start) . ' – ' . $hourText($start + (int)$r['duration_hours'])) ?></span></td>
              <td class="px-3 py-3 text-right tabular-nums font-semibold text-white"><?= e($pesoText((float)$r['total_amount'])) ?></td>
              <td class="px-3 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize <?= $pill[$r['status']] ?>"><?= e($r['status']) ?></span>
                <span class="mt-1 block text-xs text-neutral-500"><?= $r['status'] === 'paid' ? e('Paid ' . date('M j, g:i A', strtotime((string)$r['paid_at']))) : ($r['payment_submitted_at'] ? 'Payment to check' : 'Awaiting payment') ?></span></td>
              <td class="px-3 py-3 text-xs leading-5">
                <span class="block font-semibold text-neutral-200"><?= e(PAYMENT_METHOD_LABELS[$r['payment_method'] ?? ''] ?? '—') ?></span>
                <?php if ($r['payment_reference']): ?><span class="block font-mono text-neutral-300"><?= e($r['payment_reference']) ?></span><?php endif ?>
                <?php if ($r['payment_account_name']): ?><span class="block text-neutral-400"><?= e($r['payment_account_name']) ?></span><?php endif ?>
                <span class="block text-neutral-500"><?= e($proofBy) ?></span>
              </td>
              <td class="px-3 py-3 text-xs leading-5">
                <?php if ($r['audit_result']): ?>
                <span class="rounded-full px-2.5 py-0.5 font-semibold <?= $auditPill[$r['audit_result']] ?>"><?= e(AUDIT_RESULTS[$r['audit_result']]) ?></span>
                <span class="mt-1 block text-neutral-500"><?= e(($r['audited_by_name'] ?? 'Removed user') . ' · ' . date('M j, g:i A', strtotime((string)$r['audited_at']))) ?></span>
                <?php if ($r['audit_note']): ?><span class="block max-w-56 text-neutral-300"><?= e($r['audit_note']) ?></span><?php endif ?>
                <?php else: ?>
                <span class="text-neutral-500">Not audited</span>
                <?php endif ?>
              </td>
              <td class="px-5 py-3">
                <div class="flex justify-end gap-1.5">
                  <a href="<?= $view ?>" class="inline-flex h-8 items-center rounded-lg border border-white/10 px-3 text-xs font-semibold text-neutral-300 hover:bg-white/5"><?= $admin['is_auditor'] ? 'Review' : 'View' ?></a>
                  <?php if ($admin['is_auditor'] && $r['audit_result'] !== 'verified'): ?>
                  <form method="post" action="<?= url('/admin/audit/action') ?>" data-confirm-title="Mark <?= e($r['reference']) ?> as verified?"
                        data-confirm="Only if the amount, method, account name and reference number match the payment records." data-confirm-label="Verify">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="result" value="verified"><input type="hidden" name="back" value="audit">
                    <button class="h-8 rounded-lg border border-green-400/40 bg-green-500/15 px-3 text-xs font-semibold text-green-400 hover:bg-green-500/25 active:scale-95">Verify</button>
                  </form>
                  <?php endif ?>
                </div>
              </td>
            </tr>
            <?php endforeach ?>
            <?php if (!$rows): ?>
            <tr><td colspan="8" class="px-5 py-10 text-center text-neutral-500"><?= $tab === 'todo' ? 'Nothing left to audit.' : 'No reservations found.' ?></td></tr>
            <?php endif ?>
          </tbody>
        </table>
      </div>
      <?php if ($pages > 1): ?>
      <nav class="flex items-center justify-between border-t border-white/10 px-5 py-3 text-sm" aria-label="Pages">
        <span class="text-neutral-500">Page <?= $page ?> of <?= $pages ?></span>
        <span class="flex gap-2">
          <?php if ($page > 1): ?><a href="<?= e($link(['page' => $page - 1])) ?>" class="rounded-lg border border-white/10 px-3 py-1.5 font-semibold hover:bg-white/5">Previous</a><?php endif ?>
          <?php if ($page < $pages): ?><a href="<?= e($link(['page' => $page + 1])) ?>" class="rounded-lg border border-white/10 px-3 py-1.5 font-semibold hover:bg-white/5">Next</a><?php endif ?>
        </span>
      </nav>
      <?php endif ?>
    </section>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
