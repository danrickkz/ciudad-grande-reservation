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
$auditTone = ['verified' => 'success', 'flagged' => 'danger'];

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
         class="inline-flex h-9 items-center gap-2 rounded-full border px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400 <?= $on ? 'border-transparent bg-linear-to-br from-blue-600 to-blue-400' : 'border-white/10 bg-[#262626] text-neutral-300 hover:bg-white/5' ?>">
        <?= e($label) ?> <ui-badge pill tone="<?= $on ? 'neutral' : 'primary' ?>"><?= (int)$counts[$key] ?></ui-badge>
      </a>
      <?php endforeach ?>
    </nav>

    <form method="get" action="<?= $self ?>" class="flex flex-wrap items-end gap-3 rounded-2xl border border-white/10 bg-[#262626] p-4">
      <input type="hidden" name="show" value="<?= e($tab) ?>">
      <ui-input class="min-w-56 flex-1" type="search" name="q" label="Search" value="<?= e($q) ?>" placeholder="Name, reference, email, payment ref. or account name"></ui-input>
      <ui-select name="status" label="Status">
        <option value="">Approved and paid</option>
        <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved (awaiting payment)</option>
        <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Paid</option>
      </ui-select>
      <ui-select name="amenity" label="Amenity">
        <option value="">All amenities</option>
        <?php foreach (AMENITY_LABELS as $key => $name): ?><option value="<?= e($key) ?>" <?= $key === $amenity ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
      </ui-select>
      <ui-button type="submit">Filter</ui-button>
      <?php if ($q !== '' || $status !== '' || $amenity !== ''): ?>
      <a href="<?= e($link(['q' => null, 'status' => null, 'amenity' => null, 'page' => null])) ?>" class="inline-flex h-10 items-center rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Clear</a>
      <?php endif ?>
    </form>

    <?php
    $columns = [
        ['key' => 'reference', 'label' => 'Reference', 'type' => 'link', 'href' => 'view'],
        ['key' => 'guest', 'label' => 'Guest', 'sub' => 'amenity'],
        ['key' => 'date', 'label' => 'When', 'sub' => 'time'],
        ['key' => 'amount', 'label' => 'Amount', 'align' => 'end'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'slot'],
        ['key' => 'payment', 'label' => 'Payment', 'type' => 'slot'],
        ['key' => 'audit', 'label' => 'Audit', 'type' => 'slot'],
        ['key' => 'actions', 'label' => 'Actions', 'type' => 'slot', 'align' => 'end'],
    ];
    $tableRows = array_map(fn($r) => [
        'id' => (int)$r['id'], 'reference' => $r['reference'], 'view' => url('/admin/reservations/view') . '?id=' . (int)$r['id'],
        'guest' => $r['full_name'], 'amenity' => AMENITY_LABELS[$r['amenity']] ?? $r['amenity'],
        'date' => date('D, M j, Y', strtotime($r['reservation_date'])), 'time' => $hourText((int)$r['start']) . ' – ' . $hourText((int)$r['start'] + (int)$r['duration_hours']),
        'amount' => $pesoText((float)$r['total_amount']),
    ], $rows);
    ?>
    <ui-table label="Reservations to audit" responsive columns="<?= e(json_encode($columns)) ?>" rows="<?= e(json_encode($tableRows)) ?>">
      <a slot="actions" href="<?= url('/admin/reports') ?>?set=approved" download class="inline-flex h-9 items-center gap-2 rounded-xl border border-[var(--ui-border)] px-3 text-sm font-semibold text-[var(--ui-text)] hover:bg-[var(--off)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ui-primary)]">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        Download audit report (.xlsx)
      </a>
      <span slot="empty"><?= $tab === 'todo' ? 'Nothing left to audit.' : 'No reservations found.' ?></span>
      <?php foreach ($rows as $r): $id = (int)$r['id'];
        $proofBy = !$r['payment_proof_path'] ? 'No proof yet' : ($r['payment_added_by'] ? 'Proof added by ' . ($r['payment_added_by_name'] ?? 'a removed user') : 'Proof from guest'); ?>
      <span slot="<?= $id ?>.status">
        <ui-badge tone="<?= $tone[$r['status']] ?>" pill><?= e(ucfirst($r['status'])) ?></ui-badge>
        <span class="mt-1 block text-xs text-[var(--ui-muted)]"><?= $r['status'] === 'paid' ? e('Paid ' . date('M j, g:i A', strtotime((string)$r['paid_at']))) : ($r['payment_submitted_at'] ? 'Payment to check' : 'Awaiting payment') ?></span>
      </span>
      <span slot="<?= $id ?>.payment" class="block text-xs leading-5">
        <span class="block font-semibold"><?= e(PAYMENT_METHOD_LABELS[$r['payment_method'] ?? ''] ?? '—') ?></span>
        <?php if ($r['payment_reference']): ?><span class="block font-mono"><?= e($r['payment_reference']) ?></span><?php endif ?>
        <?php if ($r['payment_account_name']): ?><span class="block text-[var(--ui-muted)]"><?= e($r['payment_account_name']) ?></span><?php endif ?>
        <span class="block text-[var(--ui-muted)]"><?= e($proofBy) ?></span>
      </span>
      <span slot="<?= $id ?>.audit" class="block text-xs leading-5">
        <?php if ($r['audit_result']): ?>
        <ui-badge tone="<?= $auditTone[$r['audit_result']] ?>" pill><?= e(AUDIT_RESULTS[$r['audit_result']]) ?></ui-badge>
        <span class="mt-1 block text-[var(--ui-muted)]"><?= e(($r['audited_by_name'] ?? 'Removed user') . ' · ' . date('M j, g:i A', strtotime((string)$r['audited_at']))) ?></span>
        <?php if ($r['audit_note']): ?><span class="block max-w-56"><?= e($r['audit_note']) ?></span><?php endif ?>
        <?php else: ?>
        <span class="text-[var(--ui-muted)]">Not audited</span>
        <?php endif ?>
      </span>
      <div slot="<?= $id ?>.actions" class="flex flex-wrap justify-end gap-1.5">
        <a href="<?= url('/admin/reservations/view') . '?id=' . $id ?>" class="inline-flex h-8 items-center rounded-lg border border-[var(--ui-border)] px-3 text-xs font-semibold text-[var(--ui-text)] hover:bg-[var(--off)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ui-primary)]"><?= $admin['is_auditor'] ? 'Review' : 'View' ?></a>
        <?php if ($admin['is_auditor'] && $r['audit_result'] !== 'verified'): ?>
        <form method="post" action="<?= url('/admin/audit/action') ?>" data-confirm-title="Mark <?= e($r['reference']) ?> as verified?"
              data-confirm="Only if the amount, method, account name and reference number match the payment records." data-confirm-label="Verify">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="result" value="verified"><input type="hidden" name="back" value="audit">
          <ui-button type="submit" size="sm" variant="success">Verify</ui-button>
        </form>
        <?php endif ?>
      </div>
      <?php endforeach ?>
    </ui-table>

    <?php if ($pages > 1): ?>
    <div class="flex items-center justify-between text-sm">
      <span class="text-neutral-500">Page <?= $page ?> of <?= $pages ?></span>
      <ui-pagination data-server label="Pages" page="<?= $page ?>" pages="<?= $pages ?>"></ui-pagination>
    </div>
    <?php endif ?>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
