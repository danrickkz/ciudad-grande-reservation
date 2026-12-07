<?php
// All reservations (search + filters + pages). approvals.php reuses this file with $approvals = true:
// pending only, soonest first, with approve / reject buttons that post to /admin/reservations/action.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_staff(); // auditors go to /admin/audit
require ROOT . '/app/db.php';

$approvals ??= false;
const PER_PAGE = 25;
$statuses = ['pending', 'approved', 'paid', 'late', 'rejected', 'cancelled', 'cancel_requested'];

$q = trim((string)($_GET['q'] ?? ''));
$status = $approvals ? 'pending' : (in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '');
$amenity = isset(AMENITY_LABELS[$_GET['amenity'] ?? '']) ? $_GET['amenity'] : '';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = [];
$types = '';
$args = [];
if ($approvals) $where[] = APPROVAL_QUEUE_SQL;
elseif ($status !== '') { $where[] = 'status = ?'; $types .= 's'; $args[] = $status; }
if ($amenity !== '') { $where[] = 'amenity = ?'; $types .= 's'; $args[] = $amenity; }
if ($q !== '') {
    $where[] = '(full_name LIKE ? OR reference LIKE ? OR email LIKE ? OR contact_no LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $types .= 'ssss';
    array_push($args, $like, $like, $like, $like);
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$run = function (string $sql, string $types, array $args) use ($conn): array {
    $st = $conn->prepare($sql);
    if ($types) $st->bind_param($types, ...$args);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
};
$total = (int)$run("SELECT COUNT(*) AS n FROM reservations $sqlWhere", $types, $args)[0]['n'];
$pages = max(1, (int)ceil($total / PER_PAGE));
$page = min($page, $pages);
$order = $approvals ? 'reservation_date, start_time' : 'created_at DESC, id DESC';
$rows = $run(
    "SELECT id, reference, full_name, email, amenity, reservation_date, HOUR(start_time) AS start, duration_hours, resident_status, total_amount, status, payment_submitted_at, created_at
       FROM reservations $sqlWhere ORDER BY $order LIMIT ? OFFSET ?",
    $types . 'ii', [...$args, PER_PAGE, ($page - 1) * PER_PAGE]);

$today = date('Y-m-d');
$self = url($approvals ? '/admin/approvals' : '/admin/reservations/all');

$title = $approvals ? 'Approvals' : 'All reservations';
require __DIR__ . '/_head.php';
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">
    <div>
      <h1 class="text-3xl font-semibold tracking-tight text-white"><?= e($title) ?></h1>
      <p class="mt-2 text-neutral-400"><?= $approvals
          ? e($total . ' ' . ($total === 1 ? 'reservation is' : 'reservations are') . ' waiting for review, soonest first.')
          : e($total . ' ' . ($total === 1 ? 'reservation' : 'reservations') . ($q !== '' || $status !== '' || $amenity !== '' ? ' match your filters.' : ' in total, newest first.')) ?></p>
    </div>

    <form method="get" action="<?= $self ?>" class="flex flex-wrap items-end gap-3 rounded-2xl border border-white/10 bg-[#262626] p-4">
      <ui-input class="min-w-56 flex-1" type="search" name="q" label="Search" value="<?= e($q) ?>" placeholder="Name, reference, email or phone"></ui-input>
      <?php if (!$approvals): ?>
      <ui-select name="status" label="Status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $s === $status ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option><?php endforeach ?>
      </ui-select>
      <?php endif ?>
      <ui-select name="amenity" label="Amenity">
        <option value="">All amenities</option>
        <?php foreach (AMENITY_LABELS as $key => $name): ?><option value="<?= e($key) ?>" <?= $key === $amenity ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
      </ui-select>
      <ui-button type="submit">Filter</ui-button>
      <?php if ($q !== '' || $status !== '' || $amenity !== ''): ?>
      <a href="<?= $self ?>" class="inline-flex h-10 items-center rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Clear</a>
      <?php endif ?>
    </form>

    <?php
    $columns = [
        ['key' => 'reference', 'label' => 'Reference', 'type' => 'link', 'href' => 'view'],
        ['key' => 'guest', 'label' => 'Guest', 'sub' => 'resident'],
        ['key' => 'amenity', 'label' => 'Amenity'],
        ['key' => 'date', 'label' => 'When', 'sub' => 'time'],
        ['key' => 'rate', 'label' => 'Rate', 'align' => 'end'],
        ['key' => 'submitted', 'label' => 'Submitted', 'muted' => true],
        ['key' => 'status', 'label' => 'Status', 'type' => 'slot'],
        ['key' => 'actions', 'label' => 'Actions', 'type' => 'slot', 'align' => 'end'],
    ];
    $tableRows = array_map(function ($r) use ($hourText, $pesoText, $today) {
        $start = (int)$r['start'];
        return [
            'id' => (int)$r['id'],
            'reference' => $r['reference'],
            'view' => url('/admin/reservations/view') . '?id=' . (int)$r['id'],
            'guest' => $r['full_name'],
            'resident' => $r['resident_status'] === 'homeowner' ? 'Homeowner' : 'Non-member',
            'amenity' => AMENITY_LABELS[$r['amenity']] ?? $r['amenity'],
            'date' => date('D, M j, Y', strtotime($r['reservation_date'])),
            'time' => $hourText($start) . ' – ' . $hourText($start + (int)$r['duration_hours'])
                . ($r['reservation_date'] < $today && $r['status'] === 'pending' ? ' · date passed' : ''),
            'rate' => $pesoText((float)$r['total_amount']),
            'submitted' => date('M j, g:i A', strtotime($r['created_at'])),
        ];
    }, $rows);
    ?>
    <ui-table label="<?= e($title) ?>" responsive columns="<?= e(json_encode($columns)) ?>" rows="<?= e(json_encode($tableRows)) ?>">
      <?php if ($approvals): ?>
      <a slot="actions" href="<?= url('/admin/reports') ?>?set=pending" download class="inline-flex h-9 items-center gap-2 rounded-xl border border-[var(--ui-border)] px-3 text-sm font-semibold text-[var(--ui-text)] hover:bg-[var(--off)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ui-primary)]">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        Download pending (.xlsx)
      </a>
      <?php endif ?>
      <a slot="actions" href="<?= url('/admin/reports') ?>?set=approved" download class="inline-flex h-9 items-center gap-2 rounded-xl border border-[var(--ui-border)] px-3 text-sm font-semibold text-[var(--ui-text)] hover:bg-[var(--off)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ui-primary)]">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        Download approved (.xlsx)
      </a>
      <span slot="empty"><?= $approvals ? 'Nothing waiting for review.' : 'No reservations found.' ?></span>
      <?php foreach ($rows as $r): $id = (int)$r['id']; ?>
      <span slot="<?= $id ?>.status">
        <ui-badge tone="<?= $tone[$r['status']] ?>" pill><?= e(ucfirst(str_replace('_', ' ', $r['status']))) ?></ui-badge>
        <?php if ($r['status'] === 'approved' && $r['payment_submitted_at']): ?><span class="mt-1 block text-xs text-[var(--ui-info)]">Payment to check</span><?php endif ?>
      </span>
      <div slot="<?= $id ?>.actions" class="flex flex-wrap justify-end gap-1.5">
        <a href="<?= url('/admin/reservations/view') . '?id=' . $id ?>" class="inline-flex h-8 items-center rounded-lg border border-[var(--ui-border)] px-3 text-xs font-semibold text-[var(--ui-text)] hover:bg-[var(--off)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ui-primary)]">View</a>
        <?php if ($approvals && $r['status'] === 'cancel_requested'): ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="deny_cancel"><input type="hidden" name="back" value="approvals">
          <ui-button type="submit" size="sm" variant="secondary" outline>Keep booking</ui-button>
        </form>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Approve this cancellation?" data-confirm="The time slot will open up for others and the guest will be emailed." data-confirm-label="Approve cancellation">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="approve_cancel"><input type="hidden" name="back" value="approvals">
          <ui-button type="submit" size="sm" variant="danger">Approve cancellation</ui-button>
        </form>
        <?php elseif ($approvals && $r['status'] === 'pending'): ?>
        <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Reject this reservation?" data-confirm="The time slot will open up for others." data-confirm-label="Reject">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="back" value="approvals">
          <ui-button type="submit" size="sm" variant="danger" outline>Reject</ui-button>
        </form>
        <form method="post" action="<?= url('/admin/reservations/action') ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="back" value="approvals">
          <ui-button type="submit" size="sm">Approve</ui-button>
        </form>
        <?php endif ?>
      </div>
      <?php endforeach ?>
    </ui-table>

    <?php if ($pages > 1): ?>
    <div class="flex items-center justify-between text-sm">
      <span class="text-neutral-500">Page <?= $page ?> of <?= $pages ?></span>
      <ui-pagination label="Pages" page="<?= $page ?>" pages="<?= $pages ?>"></ui-pagination>
    </div>
    <script>
      // Pages come from the server: reload with ?page=N, keeping the filters
      document.querySelector('ui-pagination').addEventListener('page-change', e => {
        const u = new URL(location.href);
        u.searchParams.set('page', e.detail.page);
        location.href = u;
      });
    </script>
    <?php endif ?>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
