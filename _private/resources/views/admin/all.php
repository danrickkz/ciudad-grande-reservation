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
$pageLink = fn(int $p) => $self . '?' . http_build_query(array_filter(['q' => $q, 'status' => $approvals ? '' : $status, 'amenity' => $amenity, 'page' => $p], fn($v) => $v !== ''));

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
      <label class="flex min-w-56 flex-1 flex-col gap-1 text-xs font-medium text-neutral-400">Search
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, reference, email or phone" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white placeholder:text-neutral-500 focus-visible:outline-2 focus-visible:outline-blue-400">
      </label>
      <?php if (!$approvals): ?>
      <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400">Status
        <select name="status" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
          <option value="">All statuses</option>
          <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $s === $status ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option><?php endforeach ?>
        </select>
      </label>
      <?php endif ?>
      <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400">Amenity
        <select name="amenity" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
          <option value="">All amenities</option>
          <?php foreach (AMENITY_LABELS as $key => $name): ?><option value="<?= e($key) ?>" <?= $key === $amenity ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
        </select>
      </label>
      <button class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Filter</button>
      <?php if ($q !== '' || $status !== '' || $amenity !== ''): ?>
      <a href="<?= $self ?>" class="inline-flex h-10 items-center rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5">Clear</a>
      <?php endif ?>
      <?php if ($approvals): ?>
      <a href="<?= url('/admin/reports') ?>?set=pending" download class="ml-auto inline-flex h-10 items-center gap-2 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        Download pending (.xlsx)
      </a>
      <?php endif ?>
      <a href="<?= url('/admin/reports') ?>?set=approved" download class="<?= $approvals ? '' : 'ml-auto ' ?>inline-flex h-10 items-center gap-2 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        Download approved (.xlsx)
      </a>
    </form>

    <section class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]" aria-label="<?= e($title) ?>">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[52rem] text-left text-sm">
          <thead class="text-xs text-neutral-500">
            <tr>
              <th class="px-5 py-3 font-medium">Reference</th><th class="px-3 py-3 font-medium">Guest</th><th class="px-3 py-3 font-medium">Amenity</th>
              <th class="px-3 py-3 font-medium">When</th><th class="px-3 py-3 text-right font-medium">Rate</th><th class="px-3 py-3 font-medium">Submitted</th>
              <th class="px-3 py-3 font-medium">Status</th><th class="px-5 py-3 text-right font-medium"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <?php foreach ($rows as $r):
              $view = url('/admin/reservations/view') . '?id=' . (int)$r['id'];
              $start = (int)$r['start'];
              $past = $r['reservation_date'] < $today; ?>
            <tr class="hover:bg-white/[.03]">
              <td class="px-5 py-3 font-mono text-[13px]"><a href="<?= $view ?>" class="text-neutral-400 hover:text-blue-300 hover:underline"><?= e($r['reference']) ?></a></td>
              <td class="px-3 py-3"><span class="block font-semibold text-white"><?= e($r['full_name']) ?></span><span class="text-xs text-neutral-500"><?= $r['resident_status'] === 'homeowner' ? 'Homeowner' : 'Non-member' ?></span></td>
              <td class="px-3 py-3"><?= e(AMENITY_LABELS[$r['amenity']] ?? $r['amenity']) ?></td>
              <td class="whitespace-nowrap px-3 py-3"><?= e(date('D, M j, Y', strtotime($r['reservation_date']))) ?><span class="block text-xs text-neutral-500"><?= e($hourText($start) . ' – ' . $hourText($start + (int)$r['duration_hours'])) ?><?= $past && $r['status'] === 'pending' ? ' · date passed' : '' ?></span></td>
              <td class="px-3 py-3 text-right tabular-nums text-white"><?= e($pesoText((float)$r['total_amount'])) ?></td>
              <td class="whitespace-nowrap px-3 py-3 text-neutral-400"><?= e(date('M j, g:i A', strtotime($r['created_at']))) ?></td>
              <td class="px-3 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize <?= $pill[$r['status']] ?>"><?= e(str_replace('_', ' ', $r['status'])) ?></span><?= $r['status'] === 'approved' && $r['payment_submitted_at'] ? '<span class="mt-1 block text-xs text-sky-300">Payment to check</span>' : '' ?></td>
              <td class="px-5 py-3">
                <div class="flex justify-end gap-1.5">
                  <a href="<?= $view ?>" class="inline-flex h-8 items-center rounded-lg border border-white/10 px-3 text-xs font-semibold text-neutral-300 hover:bg-white/5">View</a>
                  <?php if ($approvals && $r['status'] === 'cancel_requested'): ?>
                  <form method="post" action="<?= url('/admin/reservations/action') ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="deny_cancel"><input type="hidden" name="back" value="approvals">
                    <button class="h-8 rounded-lg border border-white/10 px-3 text-xs font-semibold text-neutral-400 hover:bg-white/5 active:scale-95">Keep booking</button>
                  </form>
                  <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Approve this cancellation?" data-confirm="The time slot will open up for others and the guest will be emailed." data-confirm-label="Approve cancellation">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve_cancel"><input type="hidden" name="back" value="approvals">
                    <button class="h-8 rounded-lg border border-red-400/40 bg-red-500/15 px-3 text-xs font-semibold text-red-300 hover:bg-red-500/25 active:scale-95">Approve cancellation</button>
                  </form>
                  <?php elseif ($approvals && $r['status'] === 'pending'): ?>
                  <form method="post" action="<?= url('/admin/reservations/action') ?>" data-confirm-title="Reject this reservation?" data-confirm="The time slot will open up for others." data-confirm-label="Reject">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="back" value="approvals">
                    <button class="h-8 rounded-lg border border-white/10 px-3 text-xs font-semibold text-neutral-400 hover:bg-red-500/15 hover:text-red-300 active:scale-95">Reject</button>
                  </form>
                  <form method="post" action="<?= url('/admin/reservations/action') ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="back" value="approvals">
                    <button class="h-8 rounded-lg border border-blue-400/40 bg-blue-500/15 px-3 text-xs font-semibold text-blue-300 hover:bg-blue-500/25 active:scale-95">Approve</button>
                  </form>
                  <?php endif ?>
                </div>
              </td>
            </tr>
            <?php endforeach ?>
            <?php if (!$rows): ?>
            <tr><td colspan="8" class="px-5 py-10 text-center text-neutral-500"><?= $approvals ? 'Nothing waiting for review.' : 'No reservations found.' ?></td></tr>
            <?php endif ?>
          </tbody>
        </table>
      </div>
      <?php if ($pages > 1): ?>
      <nav class="flex items-center justify-between border-t border-white/10 px-5 py-3 text-sm" aria-label="Pages">
        <span class="text-neutral-500">Page <?= $page ?> of <?= $pages ?></span>
        <span class="flex gap-2">
          <?php if ($page > 1): ?><a href="<?= e($pageLink($page - 1)) ?>" class="rounded-lg border border-white/10 px-3 py-1.5 font-semibold hover:bg-white/5">Previous</a><?php endif ?>
          <?php if ($page < $pages): ?><a href="<?= e($pageLink($page + 1)) ?>" class="rounded-lg border border-white/10 px-3 py-1.5 font-semibold hover:bg-white/5">Next</a><?php endif ?>
        </span>
      </nav>
      <?php endif ?>
    </section>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
