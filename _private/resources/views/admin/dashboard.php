<?php
// Admin dashboard: KPIs (ui-stat), 14-day revenue (ui-chart), weekly bookings (ui-bar-chart), recent reservations (ui-table) and today's schedule.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_staff(); // auditors go to /admin/audit
require ROOT . '/app/db.php';

function one(mysqli $conn, string $sql, string $types = '', array $args = []): array
{
    $q = $conn->prepare($sql);
    if ($types) $q->bind_param($types, ...$args);
    $q->execute();
    return $q->get_result()->fetch_all(MYSQLI_ASSOC);
}
$hourText = fn(int $h) => date('g:i A', mktime($h, 0));
$pesoText = fn(float $n) => $n > 0 ? '₱' . number_format($n) : 'Free';

$now = new DateTimeImmutable();
$today = $now->format('Y-m-d');
$nowHour = (int)$now->format('G');
$weekStart = $now->modify('monday this week');
$lastWeekStart = $weekStart->modify('-7 days');

// ---------- KPIs ----------
$pending = one($conn, "SELECT COUNT(*) AS n, COALESCE(SUM(DATE(created_at) = ?), 0) AS fresh FROM reservations WHERE status IN ('pending', 'cancel_requested') AND reservation_date >= ?", 'ss', [$today, $today])[0];
$todayRows = one($conn,
    "SELECT amenity, full_name, HOUR(start_time) AS start, duration_hours AS hours, purpose, status
       FROM reservations WHERE reservation_date = ? AND status IN ('pending', 'approved', 'paid', 'cancel_requested') ORDER BY start_time",
    's', [$today]);
$inUse = count(array_filter($todayRows, fn($r) => in_array($r['status'], ['approved', 'paid'], true) && $r['start'] <= $nowHour && $nowHour < $r['start'] + $r['hours']));
$revenue = fn(DateTimeImmutable $from) => (float)one($conn,
    "SELECT COALESCE(SUM(total_amount), 0) AS t FROM reservations WHERE status IN ('approved', 'paid') AND reservation_date BETWEEN ? AND ?",
    'ss', [$from->format('Y-m-d'), $from->modify('+6 days')->format('Y-m-d')])[0]['t'];
$thisWeek = $revenue($weekStart);
$lastWeek = $revenue($lastWeekStart);
$decided = one($conn,
    "SELECT COALESCE(SUM(status <> 'rejected'), 0) AS ok, COUNT(*) AS n FROM reservations
      WHERE status IN ('approved', 'paid', 'late', 'rejected') AND created_at >= NOW() - INTERVAL 30 DAY")[0];

$kpis = [
    ['Pending review', (string)$pending['n'], $pending['fresh'] . ' new today'],
    ["Today's bookings", (string)count($todayRows), $inUse . ' ' . ($inUse === 1 ? 'court' : 'courts') . ' in use now'],
    ['Revenue this week', '₱' . number_format($thisWeek),
        $lastWeek > 0 ? sprintf('%+d%% vs last week', round(($thisWeek - $lastWeek) / $lastWeek * 100)) : 'Approved, Mon – Sun'],
    ['Approval rate', $decided['n'] ? round($decided['ok'] / $decided['n'] * 100) . '%' : '–',
        $decided['n'] ? "Last 30 days, {$decided['n']} reviewed" : 'No decisions yet'],
];

// ---------- Chart 1: bookings per day this week (bar chart) ----------
$count = fn(DateTimeImmutable $from) => (int)one($conn,
    "SELECT COUNT(*) AS n FROM reservations WHERE status IN ('pending', 'approved', 'paid', 'cancel_requested') AND reservation_date BETWEEN ? AND ?",
    'ss', [$from->format('Y-m-d'), $from->modify('+6 days')->format('Y-m-d')])[0]['n'];
$perDay = array_column(one($conn,
    "SELECT reservation_date AS d, COUNT(*) AS n FROM reservations
      WHERE status IN ('pending', 'approved', 'paid', 'cancel_requested') AND reservation_date BETWEEN ? AND ? GROUP BY reservation_date",
    'ss', [$weekStart->format('Y-m-d'), $weekStart->modify('+6 days')->format('Y-m-d')]), 'n', 'd');
$week = [];
for ($i = 0; $i < 7; $i++) {
    $d = $weekStart->modify("+$i days");
    $week[] = [$d->format('D'), (int)($perDay[$d->format('Y-m-d')] ?? 0), $d->format('Y-m-d') === $today];
}
$weekMax = max(1, ...array_column($week, 1));
$weekTotal = array_sum(array_column($week, 1));
$lastWeekCount = $count($lastWeekStart);
$weekDelta = $lastWeekCount > 0 ? sprintf('%+d%% vs last week', round(($weekTotal - $lastWeekCount) / $lastWeekCount * 100)) : 'This week';

// ---------- Chart 2: approved revenue, last 14 days (line chart) ----------
$from = $now->modify('-13 days');
$perRev = array_column(one($conn,
    "SELECT reservation_date AS d, COALESCE(SUM(total_amount), 0) AS t FROM reservations
      WHERE status IN ('approved', 'paid') AND reservation_date BETWEEN ? AND ? GROUP BY reservation_date",
    'ss', [$from->format('Y-m-d'), $today]), 't', 'd');
$rev = [];
for ($i = 0; $i < 14; $i++) {
    $d = $from->modify("+$i days");
    $rev[] = ['l' => $d->format('M j'), 'v' => (float)($perRev[$d->format('Y-m-d')] ?? 0)];
}
$revTotal = array_sum(array_column($rev, 'v'));

// ---------- Today's schedule, per amenity ----------
$schedule = [];
foreach (AMENITY_NAMES as $key => $name) {
    $slots = [];
    foreach ($todayRows as $r) {
        if (!in_array($r['amenity'], explode(',', AMENITY_CONFLICTS[$key]), true)) continue;
        $who = $r['full_name'] . ($r['purpose'] ? ' · ' . $r['purpose'] : '');
        $slots[] = [$hourText((int)$r['start']), $hourText($r['start'] + $r['hours']), $who, $r['status']];
    }
    $schedule[] = [$name, $slots];
}

// ---------- Latest reservations ----------
$reservations = array_map(fn($r) => [
    $r['reference'],
    $r['full_name'],
    AMENITY_LABELS[$r['amenity']] ?? $r['amenity'],
    date('D, M j', strtotime($r['reservation_date'])) . ' · ' . $hourText((int)$r['start']) . ' – ' . $hourText($r['start'] + $r['duration_hours']),
    $r['resident_status'] === 'homeowner' ? 'Homeowner' : 'Non-member',
    $pesoText((float)$r['total_amount']),
    $r['status'],
    $r['reservation_date'],
    (int)$r['id'],
], one($conn,
    'SELECT id, reference, full_name, amenity, reservation_date, HOUR(start_time) AS start, duration_hours, resident_status, total_amount, status
       FROM reservations ORDER BY created_at DESC, id DESC LIMIT 10'));

$title = 'Dashboard';
require __DIR__ . '/_head.php';
$tableRows = array_map(fn($r) => [
    'id' => $r[8], 'reference' => $r[0], 'view' => url('/admin/reservations/view') . '?id=' . $r[8],
    'guest' => $r[1], 'resident' => $r[4], 'amenity' => $r[2], 'when' => $r[3], 'rate' => $r[5],
    'status' => ucfirst(str_replace('_', ' ', $r[6])),
], $reservations);
$statusTones = array_combine(array_map(fn($s) => ucfirst(str_replace('_', ' ', $s)), array_keys($tone)), $tone);
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">

    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight text-white">Dashboard</h1>
        <p class="mt-1 text-neutral-400">Here is what is happening with the amenities.</p>
      </div>
      <a href="<?= url('/admin/reservations') ?>" class="inline-flex h-10 items-center rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-neutral-200 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Open schedule</a>
    </div>

    <section class="grid grid-cols-2 gap-3.5 lg:grid-cols-4" aria-label="Key numbers">
      <?php foreach ($kpis as [$label, $value, $note]): ?>
      <ui-card><ui-stat label="<?= e($label) ?>" value="<?= e($value) ?>" caption="<?= e($note) ?>" size="lg"></ui-stat></ui-card>
      <?php endforeach ?>
    </section>

    <section class="grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]" aria-label="Charts">
      <ui-card>
        <span slot="heading">Approved revenue · 14 days</span>
        <ui-stat value="₱<?= number_format($revTotal) ?>" size="lg"></ui-stat>
        <ui-chart class="mt-4" style="height:14rem" type="area" label="Approved revenue per day over the last 14 days" locale="en-PH"
          labels="<?= e(json_encode(array_column($rev, 'l'))) ?>"
          series="<?= e(json_encode([['label' => 'Revenue (₱)', 'values' => array_column($rev, 'v')]])) ?>"></ui-chart>
        <?php if (!$revTotal): ?><p>No approved revenue in this period yet.</p><?php endif ?>
      </ui-card>
      <ui-card>
        <span slot="heading">Bookings this week</span>
        <ui-stat value="<?= $weekTotal ?>" caption="<?= e($weekDelta) ?>" size="lg"></ui-stat>
        <ui-bar-chart class="mt-4" style="height:12rem" label="Bookings Monday to Sunday"
          highlight="<?= (int)array_search(true, array_column($week, 2), true) ?>"
          data="<?= e(json_encode(array_map(fn($d) => ['label' => substr($d[0], 0, 1), 'value' => $d[1]], $week))) ?>"></ui-bar-chart>
      </ui-card>
    </section>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
      <ui-table label="Recent reservations" responsive
        columns="<?= e(json_encode([
            ['key' => 'reference', 'label' => 'Reference', 'type' => 'link', 'href' => 'view'],
            ['key' => 'guest', 'label' => 'Guest', 'sub' => 'resident'],
            ['key' => 'amenity', 'label' => 'Amenity'],
            ['key' => 'when', 'label' => 'When'],
            ['key' => 'rate', 'label' => 'Rate', 'align' => 'end'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'pill' => true, 'tones' => $statusTones],
        ])) ?>"
        rows="<?= e(json_encode($tableRows)) ?>">
        <span slot="heading">Recent reservations</span>
        <a slot="actions" href="<?= url('/admin/reservations/all') ?>" class="text-sm font-semibold text-[var(--ui-primary)] hover:underline">View all</a>
        <span slot="empty">No reservations yet.</span>
      </ui-table>

      <ui-card>
        <span slot="heading">Today's schedule</span>
        <div class="space-y-5">
          <?php foreach ($schedule as [$amenity, $slots]): ?>
          <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500"><?= e($amenity) ?></p>
            <div class="mt-2 space-y-2">
              <?php foreach ($slots as [$from, $to, $who, $status]): ?>
              <ui-list-item variant="detail" icon-tone="none" description="<?= e($who) ?>">
                <?= e("$from – $to") ?>
                <ui-badge slot="end" tone="<?= $tone[$status] ?>" pill><?= e(ucfirst(str_replace('_', ' ', $status))) ?></ui-badge>
              </ui-list-item>
              <?php endforeach ?>
              <?php if (!$slots): ?><p class="text-sm text-neutral-500">Free all day</p><?php endif ?>
            </div>
          </div>
          <?php endforeach ?>
        </div>
      </ui-card>
    </div>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
