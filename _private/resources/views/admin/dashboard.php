<?php
// Admin dashboard: KPIs, weekly bookings bar chart, 14-day revenue line chart, recent reservations and today's schedule.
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
    ['Pending review', (string)$pending['n'], $pending['fresh'] . ' new today', 'bg-amber-500/15 text-amber-300'],
    ["Today's bookings", (string)count($todayRows), $inUse . ' ' . ($inUse === 1 ? 'court' : 'courts') . ' in use now', 'bg-blue-500/15 text-blue-300'],
    ['Revenue this week', '₱' . number_format($thisWeek),
        $lastWeek > 0 ? sprintf('%+d%% vs last week', round(($thisWeek - $lastWeek) / $lastWeek * 100)) : 'Approved, Mon – Sun', 'bg-green-500/15 text-green-400'],
    ['Approval rate', $decided['n'] ? round($decided['ok'] / $decided['n'] * 100) . '%' : '–',
        $decided['n'] ? "Last 30 days, {$decided['n']} reviewed" : 'No decisions yet', 'bg-white/10 text-neutral-300'],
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

$pill = [
    'pending'   => 'bg-amber-500/15 text-amber-300',
    'approved'  => 'bg-sky-500/15 text-sky-300',      // waiting for payment
    'paid'      => 'bg-green-500/15 text-green-400',
    'late'      => 'bg-orange-500/15 text-orange-300',
    'rejected'  => 'bg-red-500/15 text-red-400',
    'cancelled' => 'bg-white/10 text-neutral-400',
    'cancel_requested' => 'bg-red-500/15 text-red-300',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex" />
  <title>Dashboard · Ciudad Grande Admin</title>
  <link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>">
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.11"></script>

  <!-- Theme: white = forest text, blue = terracotta -->
  <style type="text/tailwindcss">
    @theme {
      --color-white: #26372A;
      --color-neutral-200: #26372A;
      --color-neutral-300: #4F5C4C;
      --color-neutral-400: #806A59;
      --color-neutral-500: #8F7B6A;
      --color-blue-300: #A85F40;
      --color-blue-400: #D18B68;
      --color-blue-500: #A85F40;
      --color-blue-600: #C47A55;
      --color-amber-300: #A66A1F;
      --color-red-400: #B4443C;
      --color-green-400: #4E7A55;
    }
  </style>
  <style>
    :root{--off:#F7F5EF;--pale:#EEF1E9;--light:#DCE4D5;--sage:#9CAF88;--sand:#E9E3D6;--forest:#26372A;--terra:#C47A55;--ease:cubic-bezier(.22,1,.36,1);--bounce:cubic-bezier(.34,1.56,.64,1)}
    html{scroll-behavior:smooth}
    body{background:linear-gradient(180deg,var(--off),var(--pale) 60%,var(--light))!important;background-attachment:fixed!important;color:#4F5C4C!important}
    [class*="bg-[#262626]"]{background:#fff!important;border-color:var(--sand)!important;box-shadow:0 1px 2px rgba(38,55,42,.06),0 8px 24px rgba(38,55,42,.06)}
    body>header{background:rgba(247,245,239,.8);backdrop-filter:blur(10px);border-color:var(--sand)!important;position:sticky;top:0;z-index:30}
    main h1{font-size:clamp(2.5rem,6vw,4.25rem)!important;line-height:1.02!important;letter-spacing:-.04em!important}
    main h1{font-weight:600!important}
    body>header>a{font-weight:600!important;font-size:1.125rem}
    main h1+p{font-size:clamp(1.05rem,1.5vw,1.25rem);margin-top:.75rem!important}
    main{padding-top:clamp(2rem,5vw,3.5rem)!important}
    .kpi p:nth-of-type(2){font-size:2.5rem!important;line-height:1.1}
    .lb{font:600 10.5px/1 ui-monospace,"SF Mono",Menlo,Consolas,monospace;letter-spacing:.12em;text-transform:uppercase;color:#806A59}

    /* ---- Bar chart ---- */
    .plot{height:170px;display:grid;grid-template-columns:repeat(7,1fr);align-items:end;gap:10px;border-bottom:1px solid var(--sand)}
    .plot i{position:relative;display:block;height:var(--h);min-height:4px;border-radius:8px 8px 3px 3px;background:var(--light);
      transform-origin:bottom;animation:rs-grow .9s var(--bounce) both;animation-delay:calc(.6s + var(--i) * 80ms);transition:background .3s,filter .3s}
    .plot i:hover{background:var(--sage)}
    .plot i.hi{background:linear-gradient(135deg,#B26A47,#D18B68)}
    .plot i.hi:hover{filter:brightness(1.08)}
    .plot i::after{content:attr(data-n);position:absolute;bottom:100%;left:50%;translate:-50% -6px;font:600 11px/1 ui-monospace,Menlo,monospace;color:var(--forest);opacity:0;transition:opacity .25s}
    .plot i:hover::after,.plot i.hi::after{opacity:1}
    .ax{display:grid;grid-template-columns:repeat(7,1fr);gap:10px;margin-top:10px;text-align:center;font:500 10.5px/1 ui-monospace,Menlo,monospace;color:#806A59}
    .ax .now{color:var(--terra);font-weight:700}

    /* ---- Line chart ---- */
    #rev-wrap{position:relative}
    #rev-svg{width:100%;height:auto;display:block;overflow:visible;touch-action:pan-y}
    #rev-svg .gl path{stroke:var(--sand);stroke-dasharray:3 4;fill:none}
    #rev-svg .ar{fill:url(#rg);opacity:0;animation:rs-fade .9s ease 1.3s forwards}
    #rev-svg .ln{fill:none;stroke:var(--terra);stroke-width:2.8;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:1;stroke-dashoffset:1;animation:rs-draw 1.7s var(--ease) .5s forwards}
    #rev-svg .dt{fill:var(--terra);stroke:#fff;stroke-width:2;transform-box:fill-box;transform-origin:center;transform:scale(0);animation:rs-dot .5s var(--bounce) 2s forwards}
    #rev-svg .pu{fill:var(--terra);opacity:0;transform-box:fill-box;transform-origin:center;animation:rs-pulse 3s ease-out 2.2s infinite}
    #rev-svg .gd{stroke:var(--terra);stroke-opacity:.35;stroke-dasharray:3 3;opacity:0;transition:opacity .2s}
    #rev-svg .hv{fill:#fff;stroke:var(--terra);stroke-width:2.4;opacity:0;transition:opacity .2s}
    #rev-wrap.show .gd,#rev-wrap.show .hv{opacity:1}
    #tip{position:absolute;pointer-events:none;opacity:0;translate:-50% calc(-100% - 12px);padding:6px 10px;border-radius:10px;background:var(--forest);color:#fff;font:600 12px/1.3 system-ui,sans-serif;white-space:nowrap;transition:opacity .2s}
    #tip small{display:block;font-weight:500;opacity:.75}
    #rev-wrap.show #tip{opacity:1}
    #rev-ax{display:flex;justify-content:space-between;margin-top:8px;font:500 10.5px/1 ui-monospace,Menlo,monospace;color:#806A59}

    /* ---- Entrance + interactions ---- */
    @keyframes rs-rise{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
    @keyframes rs-slide{from{opacity:0;transform:translateX(-12px)}to{opacity:1;transform:none}}
    @keyframes rs-grow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
    @keyframes rs-draw{to{stroke-dashoffset:0}}
    @keyframes rs-fade{to{opacity:1}}
    @keyframes rs-dot{to{transform:scale(1)}}
    @keyframes rs-pulse{0%{opacity:.45;transform:scale(1)}60%,100%{opacity:0;transform:scale(3.4)}}
    body>header{animation:rs-rise .8s var(--ease) both}
    main>div:first-child{animation:rs-rise .9s .1s var(--ease) both}
    .kpi{animation:rs-rise .8s var(--ease) both;transition:transform .5s var(--ease),box-shadow .5s var(--ease)}
    .kpi:nth-child(1){animation-delay:.25s}.kpi:nth-child(2){animation-delay:.33s}.kpi:nth-child(3){animation-delay:.41s}.kpi:nth-child(4){animation-delay:.49s}
    .kpi:hover{transform:translateY(-3px);box-shadow:0 14px 32px rgba(38,55,42,.1)}
    .chart{animation:rs-rise .9s var(--ease) both}
    #c-rev{animation-delay:.5s}#c-bar{animation-delay:.6s}
    #reservations{animation:rs-rise .9s .7s var(--ease) both}
    #schedule{animation:rs-rise .9s .8s var(--ease) both}
    #reservations tbody tr{animation:rs-slide .5s var(--ease) both}
    #reservations tbody tr:nth-child(1){animation-delay:.9s}#reservations tbody tr:nth-child(2){animation-delay:.95s}
    #reservations tbody tr:nth-child(3){animation-delay:1s}#reservations tbody tr:nth-child(n+4){animation-delay:1.05s}
    #schedule li{animation:rs-rise .5s var(--ease) both;animation-delay:1s}
    a,button,#reservations tbody tr,#schedule li{transition:background-color .3s var(--ease),border-color .3s var(--ease),color .3s var(--ease),transform .35s var(--ease),box-shadow .35s var(--ease)}
    #schedule li:hover{transform:translateX(3px);border-color:var(--terra)}
    main>div:first-child a:hover{transform:translateY(-2px)}
    @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}}
  </style>
</head>
<body class="min-h-screen bg-[#141414] text-neutral-300">

  <header class="flex h-16 items-center gap-3 border-b border-white/10 px-6 pr-36">
    <a href="<?= url('/admin') ?>" class="flex items-center gap-2.5 font-semibold text-white">
      <img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" class="size-8 object-contain">
      Ciudad Grande
      <span class="rounded-full bg-blue-500/15 px-2 py-0.5 text-xs font-semibold text-blue-300">Admin</span>
    </a>
  </header>

  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">

    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight text-white">Dashboard</h1>
        <p class="mt-1 text-neutral-400">Here is what is happening with the amenities.</p>
      </div>
      <a href="<?= url('/admin/reservations') ?>" class="inline-flex h-10 items-center rounded-xl border border-white/10 bg-[#262626] px-4 text-sm font-semibold text-neutral-200 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Open reservations</a>
    </div>

    <!-- KPI cards -->
    <section class="grid grid-cols-2 gap-3.5 lg:grid-cols-4" aria-label="Key numbers">
      <?php foreach ($kpis as [$label, $value, $note, $tone]): ?>
      <div class="kpi flex flex-col items-start gap-2 rounded-2xl border border-white/10 bg-[#262626] p-4">
        <p class="text-xs font-medium text-neutral-400"><?= e($label) ?></p>
        <p class="text-3xl font-semibold tabular-nums tracking-tight text-white"><?= e($value) ?></p>
        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $tone ?>"><?= e($note) ?></span>
      </div>
      <?php endforeach ?>
    </section>

    <!-- Charts -->
    <section class="grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]" aria-label="Charts">

      <!-- Line chart: revenue, last 14 days -->
      <div id="c-rev" class="chart rounded-2xl border border-white/10 bg-[#262626] p-5">
        <div class="flex items-baseline justify-between gap-3">
          <span class="lb">Approved revenue · 14 days</span>
          <b class="text-2xl font-semibold tracking-tight text-white tabular-nums">₱<?= number_format($revTotal) ?></b>
        </div>
        <div id="rev-wrap" class="mt-4">
          <svg id="rev-svg" viewBox="0 0 520 170" role="img" aria-label="Approved revenue per day over the last 14 days, total ₱<?= number_format($revTotal) ?>"></svg>
          <div id="tip"></div>
        </div>
        <div id="rev-ax"><span><?= e($rev[0]['l']) ?></span><span><?= e($rev[7]['l']) ?></span><span><?= e($rev[13]['l']) ?></span></div>
        <?php if (!$revTotal): ?><p class="mt-3 text-sm text-neutral-500">No approved revenue in this period yet.</p><?php endif ?>
      </div>

      <!-- Bar chart: bookings per day this week -->
      <div id="c-bar" class="chart rounded-2xl border border-white/10 bg-[#262626] p-5">
        <div class="flex items-center justify-between gap-3">
          <span class="lb">Bookings this week</span>
          <b class="rounded-full bg-blue-500/15 px-2.5 py-1 text-xs font-semibold text-blue-300"><?= e($weekDelta) ?></b>
        </div>
        <p class="mt-3 text-2xl font-semibold tracking-tight text-white tabular-nums"><?= $weekTotal ?> <span class="text-sm font-medium text-neutral-400">bookings</span></p>
        <div class="plot mt-8" role="img" aria-label="Bookings Monday to Sunday: <?= e(implode(', ', array_column($week, 1))) ?>">
          <?php foreach ($week as $i => [$day, $n]): ?>
          <i data-n="<?= $n ?>" title="<?= e("$day: $n") ?>" class="<?= $n === $weekMax && $n > 0 ? 'hi' : '' ?>" style="--h:<?= $n ? max(6, round($n / $weekMax * 92)) : 2 ?>%;--i:<?= $i ?>"></i>
          <?php endforeach ?>
        </div>
        <div class="ax"><?php foreach ($week as [$day, $n, $isToday]): ?><span class="<?= $isToday ? 'now' : '' ?>"><?= e(substr($day, 0, 1)) ?></span><?php endforeach ?></div>
      </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">

      <!-- Reservations -->
      <section id="reservations" class="scroll-mt-6 overflow-hidden rounded-2xl border border-white/10 bg-[#262626]">
        <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
          <h2 class="font-semibold text-white">Recent reservations</h2>
          <a href="<?= url('/admin/reservations/all') ?>" class="text-xs font-semibold text-blue-300 hover:underline">View all</a>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[44rem] text-left text-sm">
            <thead class="text-xs text-neutral-500">
              <tr><th class="px-5 py-3 font-medium">Reference</th><th class="px-3 py-3 font-medium">Guest</th><th class="px-3 py-3 font-medium">Amenity</th><th class="px-3 py-3 font-medium">When</th><th class="px-3 py-3 font-medium text-right">Rate</th><th class="px-5 py-3 font-medium">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-white/5">
              <?php foreach ($reservations as [$ref, $name, $amenity, $when, $who, $rate, $status, $date, $id]): ?>
              <tr class="hover:bg-white/[.03]">
                <td class="px-5 py-3 font-mono text-[13px]"><a href="<?= url('/admin/reservations/view') ?>?id=<?= $id ?>" class="text-neutral-400 hover:text-blue-300 hover:underline"><?= e($ref) ?></a></td>
                <td class="px-3 py-3"><span class="block font-semibold text-white"><?= e($name) ?></span><span class="text-xs text-neutral-500"><?= e($who) ?></span></td>
                <td class="px-3 py-3"><?= e($amenity) ?></td>
                <td class="px-3 py-3 whitespace-nowrap"><?= e($when) ?></td>
                <td class="px-3 py-3 text-right tabular-nums text-white"><?= e($rate) ?></td>
                <td class="px-5 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize <?= $pill[$status] ?>"><?= e(str_replace('_', ' ', $status)) ?></span></td>
              </tr>
              <?php endforeach ?>
              <?php if (!$reservations): ?>
              <tr><td colspan="6" class="px-5 py-8 text-center text-neutral-500">No reservations yet.</td></tr>
              <?php endif ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Today's schedule -->
      <section id="schedule" class="scroll-mt-6 rounded-2xl border border-white/10 bg-[#262626] p-5">
        <h2 class="font-semibold text-white">Today's schedule</h2>
        <div class="mt-4 space-y-5">
          <?php foreach ($schedule as [$amenity, $slots]): ?>
          <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500"><?= e($amenity) ?></p>
            <ul class="mt-2 space-y-2">
              <?php foreach ($slots as [$from, $to, $who, $status]): ?>
              <li class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/5 px-3 py-2.5">
                <span class="w-1 self-stretch rounded-full <?= in_array($status, ['approved', 'paid'], true) ? 'bg-green-500' : 'bg-amber-400' ?>"></span>
                <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-white"><?= e("$from – $to") ?></span><span class="block truncate text-xs text-neutral-400"><?= e($who) ?></span></span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold capitalize <?= $pill[$status] ?>"><?= e(str_replace('_', ' ', $status)) ?></span>
              </li>
              <?php endforeach ?>
              <?php if (!$slots): ?>
              <li class="rounded-xl border border-dashed border-white/10 px-3 py-2.5 text-sm text-neutral-500">Free all day</li>
              <?php endif ?>
            </ul>
          </div>
          <?php endforeach ?>
        </div>
      </section>
    </div>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>

  <script>
  // ---------- KPI count-up ----------
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!calm) document.querySelectorAll('.kpi p:nth-of-type(2)').forEach((el, i) => {
    const m = el.textContent.trim().match(/^(\D*?)([\d,]+)(\D*)$/);
    if (!m || !+m[2].replace(/,/g, '')) return;
    const [, pre, num, post] = m, end = +num.replace(/,/g, ''), t0 = performance.now() + 250 + i * 80;
    el.textContent = pre + '0' + post;
    (function tick(t) {
      const p = Math.min(Math.max((t - t0) / 1000, 0), 1);
      el.textContent = pre + Math.round(end * (1 - Math.pow(1 - p, 3))).toLocaleString('en-US') + post;
      if (p < 1) requestAnimationFrame(tick);
    })(performance.now());
  });

  // ---------- Revenue line chart ----------
  (() => {
    const data = <?= json_encode($rev, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const svg = document.getElementById('rev-svg'), wrap = document.getElementById('rev-wrap'), tip = document.getElementById('tip');
    const W = 520, H = 170, P = 10, top = 18, base = 150, n = data.length, last = n - 1;
    const max = Math.max(...data.map(p => p.v), 1);
    const f = v => +v.toFixed(1);
    const x = i => f(P + i * (W - 2 * P) / last), y = v => f(base - v / max * (base - top));

    let d = `M${x(0)} ${y(data[0].v)}`;
    for (let i = 1; i < n; i++) { const mx = f((x(i - 1) + x(i)) / 2); d += ` C${mx} ${y(data[i - 1].v)} ${mx} ${y(data[i].v)} ${x(i)} ${y(data[i].v)}`; }

    svg.innerHTML = `
      <defs><linearGradient id="rg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#C47A55" stop-opacity=".3"/><stop offset="1" stop-color="#C47A55" stop-opacity="0"/></linearGradient></defs>
      <g class="gl"><path d="M0 ${top}H${W}M0 ${(top + base) / 2}H${W}M0 ${base}H${W}"/></g>
      <path class="ar" d="${d} L${x(last)} ${base} L${x(0)} ${base} Z"/>
      <path class="ln" pathLength="1" d="${d}"/>
      <line class="gd" y1="${top}" y2="${base}"/>
      <circle class="pu" cx="${x(last)}" cy="${y(data[last].v)}" r="4.5"/>
      <circle class="dt" cx="${x(last)}" cy="${y(data[last].v)}" r="4.5"/>
      <circle class="hv" r="5"/>`;

    const guide = svg.querySelector('.gd'), dot = svg.querySelector('.hv');
    const peso = v => '₱' + Math.round(v).toLocaleString('en-PH');
    function show(e) {
      const r = svg.getBoundingClientRect();
      const i = Math.min(last, Math.max(0, Math.round(((e.clientX - r.left) / r.width * W - P) / ((W - 2 * P) / last))));
      guide.setAttribute('x1', x(i)); guide.setAttribute('x2', x(i));
      dot.setAttribute('cx', x(i)); dot.setAttribute('cy', y(data[i].v));
      tip.innerHTML = `${peso(data[i].v)}<small>${data[i].l}</small>`;
      tip.style.left = x(i) / W * r.width + 'px';
      tip.style.top = y(data[i].v) / H * r.height + 'px';
      wrap.classList.add('show');
    }
    svg.addEventListener('pointermove', show);
    svg.addEventListener('pointerdown', show);
    svg.addEventListener('pointerleave', () => wrap.classList.remove('show'));
  })();
  </script>
</body>
</html>