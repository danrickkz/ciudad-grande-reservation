<?php
// Reservations by day (layout from resources/templates/Dashboard/AdminDashboard.html), with approve / reject.
// Data: /admin/reservations/data, changes: /admin/reservations/action, ID and selfie: /admin/file (see routes/web.php).
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_staff(); // auditors go to /admin/audit
$initials = implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $admin['name']), 0, 2)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex" />
  <title>Reservations · Ciudad Grande Admin</title>
  <link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>">
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.11"></script>

<!-- ============================================================
  Replace the old enhance block in the reservations page (the PHP file)
  with this one, just before </head>. Your PHP, HTML and JS stay untouched.
  Adds: sage/terracotta theme, page title, bolder header, animated
  "Bookings by hour" bar chart, smooth animations.
============================================================ -->

<!-- 1. Remap Tailwind's colours (white = forest text, blue = terracotta) -->
<style type="text/tailwindcss">
  @theme {
    --color-white: #26372A;
    --color-neutral-300: #4F5C4C;
    --color-neutral-400: #806A59;
    --color-neutral-500: #8F7B6A;
    --color-blue-300: #A85F40;
    --color-blue-400: #D18B68;
    --color-blue-500: #A85F40;
    --color-blue-600: #C47A55;
    --color-amber-200: #8A5A14;
    --color-amber-300: #A66A1F;
    --color-red-300: #B4443C;
    --color-red-400: #B4443C;
    --color-green-400: #4E7A55;
  }
</style>

<!-- 2. Surfaces, title, chart and motion -->
<style>
  :root{--off:#F7F5EF;--pale:#EEF1E9;--light:#DCE4D5;--sage:#9CAF88;--sand:#E9E3D6;--forest:#26372A;--terra:#C47A55;--ease:cubic-bezier(.22,1,.36,1);--bounce:cubic-bezier(.34,1.56,.64,1)}
  html{scroll-behavior:smooth}

  body{background:linear-gradient(180deg,var(--off),var(--pale) 60%,var(--light))!important;background-attachment:fixed!important;color:#4F5C4C!important}
  [class*="bg-[#262626]"]{background:#fff!important;border-color:var(--sand)!important}
  main [class*="bg-[#262626]"]{box-shadow:0 1px 2px rgba(38,55,42,.06),0 8px 24px rgba(38,55,42,.06)}
  [class*="bg-[#1f1f1f]"]{background:var(--off)!important}
  dialog{box-shadow:0 24px 64px rgba(38,55,42,.25)!important}
  dialog::backdrop{background:rgba(38,55,42,.45)!important;backdrop-filter:blur(3px)}
  #rows [style*="linear-gradient"]{background-image:linear-gradient(90deg,rgba(38,55,42,.08) 1px,transparent 1px)!important}
  [class*="from-blue-600"],[class*="bg-blue-600"],header a span.grid{color:#fff!important}

  /* Bolder header + page title */
  body>header>a:first-child{font-weight:600!important;font-size:1.125rem}
  /* New reservation button keeps the default size and weight */
  .rs-title h1{margin:0;font-size:clamp(2.5rem,6vw,4.25rem);line-height:1.02;font-weight:600;letter-spacing:-.04em;color:var(--forest)}
  .rs-title p{margin:.75rem 0 0;font-size:clamp(1.05rem,1.5vw,1.25rem);color:#806A59}
  main{padding-top:clamp(1.5rem,4vw,3rem)!important}
  #k-pending,#k-count,#k-occ,#k-rev{font-size:2.5rem!important;line-height:1.1}

  /* Bookings-by-hour bar chart */
  .lb{font:600 10.5px/1 ui-monospace,"SF Mono",Menlo,Consolas,monospace;letter-spacing:.12em;text-transform:uppercase;color:#806A59}
  .hplot,.hax{display:grid;grid-template-columns:repeat(var(--n,15),minmax(0,1fr));gap:6px}
  .hplot{height:130px;align-items:end;border-bottom:1px solid var(--sand)}
  .hplot i{position:relative;display:block;height:var(--h);min-height:3px;border-radius:7px 7px 3px 3px;background:var(--light);
    transform-origin:bottom;animation:rs-grow .8s var(--bounce) both;animation-delay:calc(var(--i) * 40ms);transition:background .3s,filter .3s}
  .hplot i:hover{background:var(--sage)}
  .hplot i.hi{background:linear-gradient(135deg,#B26A47,#D18B68)}
  .hplot i.hi:hover{filter:brightness(1.08)}
  .hplot i::after{content:attr(data-n);position:absolute;bottom:100%;left:50%;translate:-50% -5px;font:600 11px/1 ui-monospace,Menlo,monospace;color:var(--forest);opacity:0;transition:opacity .25s}
  .hplot i:hover::after,.hplot i.hi::after{opacity:1}
  .hax{margin-top:10px;text-align:center;font:500 10px/1 ui-monospace,Menlo,monospace;color:#806A59}
  .hax span{white-space:nowrap;overflow:visible}
  .hax .now{color:var(--terra);font-weight:700}

  /* Entrance animations */
  @keyframes rs-rise{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
  @keyframes rs-bar{from{opacity:0;transform:scaleX(.2)}to{opacity:1;transform:none}}
  @keyframes rs-grow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
  @keyframes rs-pop{50%{transform:scale(1.08)}}
  @keyframes rs-fade{from{opacity:0}to{opacity:1}}
  @keyframes rs-dialog{from{opacity:0;transform:translateY(16px) scale(.97)}to{opacity:1;transform:none}}
  body>header{animation:rs-rise .8s var(--ease) both}
  .rs-title{animation:rs-rise .9s .1s var(--ease) both}
  main section[aria-label="Key numbers"]>div{animation:rs-rise .8s var(--ease) both}
  main section[aria-label="Key numbers"]>div:nth-child(1){animation-delay:.2s}
  main section[aria-label="Key numbers"]>div:nth-child(2){animation-delay:.28s}
  main section[aria-label="Key numbers"]>div:nth-child(3){animation-delay:.36s}
  main section[aria-label="Key numbers"]>div:nth-child(4){animation-delay:.44s}
  #c-hours{animation:rs-rise .9s .5s var(--ease) both}
  main section[aria-label="Amenity schedule"]{animation:rs-rise .9s .6s var(--ease) both}
  main aside{animation:rs-rise .9s .7s var(--ease) both}

  #rows[data-enter] button{transform-origin:left center;animation:rs-bar .6s var(--ease) both}
  #rows[data-enter]>div:nth-child(2) button{animation-delay:.08s}
  #rows[data-enter]>div:nth-child(3) button{animation-delay:.16s}
  #rows[data-enter]>div:nth-child(4) button{animation-delay:.24s}
  #rows[data-enter]>div:nth-child(n+5) button{animation-delay:.32s}
  #pending[data-enter]>div{animation:rs-rise .5s var(--ease) both}
  #pending[data-enter]>div:nth-child(2){animation-delay:.06s}
  #pending[data-enter]>div:nth-child(3){animation-delay:.12s}
  #pending[data-enter]>div:nth-child(n+4){animation-delay:.18s}
  .rs-bump{display:inline-block;animation:rs-pop .45s var(--ease)}

  dialog[open]{animation:rs-dialog .4s var(--ease)}
  dialog[open]::backdrop{animation:rs-fade .4s ease}
  #d-rows>div,#d-files>figure{animation:rs-rise .45s var(--ease) both}
  #d-files>figure:nth-child(2){animation-delay:.08s}

  button,a{transition:background-color .3s var(--ease),border-color .3s var(--ease),color .3s var(--ease),transform .35s var(--ease),box-shadow .35s var(--ease)}
  main section[aria-label="Key numbers"]>div{transition:transform .5s var(--ease),box-shadow .5s var(--ease)}
  main section[aria-label="Key numbers"]>div:hover{transform:translateY(-3px);box-shadow:0 14px 32px rgba(38,55,42,.1)}
  #rows button:hover{transform:translateY(-1px)}
  header [class*="from-blue-600"]:hover{transform:translateY(-2px)}

  @media(prefers-reduced-motion:reduce){
    html{scroll-behavior:auto}
    *,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
  }
</style>

<!-- 3. Title, chart and motion hooks (run after your own script has built the page) -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  const $ = s => document.querySelector(s);
  const kpis = $('main section[aria-label="Key numbers"]');

  // Page title above the KPI cards
  const title = document.createElement('div');
  title.className = 'rs-title';
  title.innerHTML = '<h1>Reservations</h1><p>Review, approve and manage bookings by day.</p>';
  kpis.before(title);

  // Bookings-by-hour chart, drawn from the same data the timeline uses
  const card = document.createElement('section');
  card.id = 'c-hours';
  card.className = 'rounded-2xl border border-white/10 bg-[#262626] p-5';
  card.setAttribute('aria-label', 'Bookings by hour');
  card.innerHTML = `
    <div class="flex items-center justify-between gap-3">
      <span class="lb">Bookings by hour</span>
      <b id="h-chip" class="rounded-full bg-blue-500/15 px-2.5 py-1 text-xs font-semibold text-blue-300"></b>
    </div>
    <div id="hplot" class="hplot mt-8" role="img"></div>
    <div id="hax" class="hax" aria-hidden="true"></div>`;
  kpis.after(card);

  function drawHours() {
    if (typeof view === 'undefined' || !view) return;      // data not loaded yet
    const hrs = Array.from({ length: COLS }, (_, c) => FIRST + c);
    const counts = hrs.map(h => view.day.filter(b => b.start <= h && h < b.start + b.hours).length);
    const peak = Math.max(...counts), max = Math.max(peak, 1);
    $('#hplot').style.setProperty('--n', COLS);
    $('#hax').style.setProperty('--n', COLS);
    $('#hplot').setAttribute('aria-label', 'Bookings per hour: ' + counts.join(', '));
    $('#hplot').innerHTML = counts.map((n, i) =>
      `<i data-n="${n}" title="${hourLabel(hrs[i])}: ${n} ${n === 1 ? 'booking' : 'bookings'}" class="${n && n === peak ? 'hi' : ''}" style="--h:${n ? Math.max(8, n / max * 92) : 2}%;--i:${i}"></i>`).join('');
    $('#hax').innerHTML = hrs.map((h, i) =>
      `<span class="${view.date === view.today && h === view.now ? 'now' : ''}">${i % 2 === 0 ? hourLabel(h, true) : ''}</span>`).join('');
    $('#h-chip').textContent = peak ? `Peak ${hourLabel(hrs[counts.indexOf(peak)])}` : 'No bookings';
  }
  // render() rewrites #k-count on every load, so redraw the chart whenever it changes
  new MutationObserver(drawHours).observe($('#k-count'), { childList: true, characterData: true, subtree: true });

  // Replay bar/list entrances on first load and on every day change
  const replay = (el, ms) => { el.dataset.enter = ''; clearTimeout(el._t); el._t = setTimeout(() => el.removeAttribute('data-enter'), ms); };
  replay($('#rows'), 2000); replay($('#pending'), 2000);
  ['#prev', '#next', '#today'].forEach(id => $(id).addEventListener('click', () => replay($('#rows'), 1500)));

  // Little pop whenever a KPI number changes
  const bump = el => { el.classList.remove('rs-bump'); void el.offsetWidth; el.classList.add('rs-bump'); };
  ['#k-pending', '#k-count', '#k-occ', '#k-rev'].forEach(id => {
    const el = $(id);
    let last = el.textContent;
    new MutationObserver(() => { if (el.textContent !== last && last !== '–') bump(el); last = el.textContent; })
      .observe(el, { childList: true, characterData: true, subtree: true });
  });
});
</script>
  
</head>
<body class="min-h-screen bg-[#141414] text-neutral-300">

  <!-- Top bar -->
  <header class="flex h-16 items-center gap-3 border-b border-white/10 bg-[#262626] pl-4 pr-32 sm:pl-7">
    <a href="<?= url('/admin') ?>" class="flex items-center gap-2.5 font-semibold text-white">
      <img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="Ciudad Grande" class="size-8 object-contain">
      <span class="hidden md:inline">Reservations</span>
    </a>

    <div class="ml-auto flex items-center gap-1.5">
      <button id="prev" type="button" aria-label="Previous day" class="grid size-8 place-items-center rounded-[10px] bg-white/5 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-blue-400"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></button>
      <b id="range" class="min-w-36 text-center text-sm font-semibold text-white sm:min-w-48" aria-live="polite"></b>
      <button id="next" type="button" aria-label="Next day" class="grid size-8 place-items-center rounded-[10px] bg-white/5 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-blue-400"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></button>
      <button id="today" type="button" class="ml-1 hidden h-8 rounded-full border border-blue-400/40 bg-blue-500/15 px-3.5 text-xs font-semibold text-blue-300 hover:bg-blue-500/25 sm:block">Today</button>
    </div>

    <a href="<?= url('/reserve') ?>" class="inline-flex h-10 items-center gap-2 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-3.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400 sm:px-4">
      <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
      <span class="hidden sm:inline">New reservation</span>
    </a>
    <span class="hidden size-8 place-items-center rounded-full bg-blue-500/20 text-xs font-semibold text-blue-300 sm:grid" title="<?= e($admin['name']) ?>"><?= e(mb_strtoupper($initials)) ?></span>
  </header>

  <main class="mx-auto max-w-7xl space-y-3.5 px-4 py-5 sm:px-7">

    <!-- KPI cards -->
    <section class="grid grid-cols-2 gap-3.5 lg:grid-cols-4" aria-label="Key numbers">
      <div class="flex flex-col items-start gap-2 rounded-2xl border border-white/10 bg-[#262626] p-4">
        <p class="text-xs font-medium text-neutral-400">Pending review</p>
        <p id="k-pending" class="text-3xl font-semibold tabular-nums tracking-tight text-white">–</p>
        <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300">Upcoming, all days</span>
      </div>
      <div class="flex flex-col items-start gap-2 rounded-2xl border border-white/10 bg-[#262626] p-4">
        <p id="k-count-l" class="text-xs font-medium text-neutral-400">Bookings</p>
        <p id="k-count" class="text-3xl font-semibold tabular-nums tracking-tight text-white">–</p>
        <span id="k-count-c" class="rounded-full bg-blue-500/15 px-2.5 py-0.5 text-xs font-semibold text-blue-300"></span>
      </div>
      <div class="flex flex-col items-start gap-2 rounded-2xl border border-white/10 bg-[#262626] p-4">
        <p class="text-xs font-medium text-neutral-400">Courts booked</p>
        <p id="k-occ" class="text-3xl font-semibold tabular-nums tracking-tight text-white">–</p>
        <span id="k-occ-c" class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-neutral-400"></span>
      </div>
      <div class="flex flex-col items-start gap-2 rounded-2xl border border-white/10 bg-[#262626] p-4">
        <p class="text-xs font-medium text-neutral-400">Approved revenue</p>
        <p id="k-rev" class="text-3xl font-semibold tabular-nums tracking-tight text-white">–</p>
        <span id="k-rev-c" class="rounded-full bg-green-500/15 px-2.5 py-0.5 text-xs font-semibold text-green-400"></span>
      </div>
    </section>

    <div class="grid gap-3.5 lg:grid-cols-[minmax(0,1fr)_20rem]">

      <!-- Timeline: amenities x hours -->
      <section class="min-w-0 rounded-2xl border border-white/10 bg-[#262626] px-3.5 pb-3.5 pt-2.5" aria-label="Amenity schedule">
        <div class="overflow-x-auto" tabindex="0">
          <div class="min-w-[46rem]">
            <div class="grid h-11 grid-cols-[8rem_1fr] items-center">
              <span></span>
              <div id="hours" class="grid" style="grid-template-columns:repeat(var(--cols),minmax(0,1fr))"></div>
            </div>
            <div class="relative">
              <div id="shade" class="pointer-events-none absolute inset-y-0 left-32 right-0"></div>
              <div id="rows" class="relative"></div>
            </div>
          </div>
        </div>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 px-1 text-xs text-neutral-400">
          <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-sm bg-amber-500/30 ring-1 ring-amber-400/60"></i>Pending</span>
          <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-sm bg-blue-500/30 ring-1 ring-blue-400/60"></i>Approved</span>
          <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-sm bg-blue-600"></i>In use now</span>
          <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-sm bg-white/10"></i>Finished</span>
        </div>
        <p id="empty" hidden class="px-1 pt-3 text-sm text-neutral-500">No bookings on this day.</p>
      </section>

      <!-- Pending review -->
      <aside class="flex max-h-[40rem] flex-col rounded-2xl border border-white/10 bg-[#262626] p-4">
        <div class="flex items-center justify-between">
          <h2 class="font-semibold text-white">Pending review</h2>
          <span id="p-count" class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300"></span>
        </div>
        <div id="pending" class="mt-1 -mr-2 overflow-y-auto pr-2"></div>
      </aside>
    </div>
  </main>

  <!-- Reservation details -->
  <dialog id="detail" class="m-auto w-[min(40rem,calc(100%-2rem))] rounded-2xl border border-white/10 bg-[#262626] p-0 text-neutral-300 shadow-2xl shadow-black/60 backdrop:bg-black/60">
    <div class="flex items-start justify-between gap-4 border-b border-white/10 px-5 py-4">
      <div>
        <h2 id="d-name" class="text-lg font-semibold text-white"></h2>
        <p id="d-ref" class="font-mono text-[13px] text-neutral-400"></p>
      </div>
      <button type="button" id="d-close" aria-label="Close" class="grid size-8 place-items-center rounded-lg bg-white/5 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-blue-400"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <div class="max-h-[70vh] overflow-y-auto px-5 py-4">
      <dl id="d-rows" class="rounded-xl border border-white/10 bg-white/5 px-4 py-1 text-sm"></dl>
      <p class="mt-5 text-sm font-semibold text-white">Verification</p>
      <div id="d-files" class="mt-2 grid gap-3 sm:grid-cols-2"></div>
    </div>
    <div id="d-actions" class="flex justify-end gap-2 border-t border-white/10 px-5 py-4"></div>
  </dialog>

  <?php require __DIR__ . '/_menu.php'; ?>

  <script>
    const $ = s => document.querySelector(s);
    const CSRF = <?= json_encode(csrf_token()) ?>;
    const AMENITIES = <?= json_encode(AMENITY_NAMES) ?>, LABELS = <?= json_encode(AMENITY_LABELS) ?>, CONFLICTS = <?= json_encode(AMENITY_CONFLICTS) ?>;
    const FIRST = <?= FIRST_START ?>, CLOSE = <?= CLOSE_HOUR ?>, COLS = CLOSE - FIRST;

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const hourLabel = (h, short) => new Date(2000, 0, 1, h).toLocaleTimeString('en-US', short ? { hour: 'numeric' } : { hour: 'numeric', minute: '2-digit' });
    const asDate = s => new Date(s + 'T00:00');
    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const peso = n => n ? '₱' + Number(n).toLocaleString('en-PH') : 'Free';
    const shortDate = s => asDate(s).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
    const initials = n => n.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();

    let view = null;   // last data from /admin/reservations/data
    let date = null;   // day on screen, YYYY-MM-DD

    const barStyle = {
      pending: 'bg-amber-500/15 text-amber-200 ring-1 ring-amber-400/50 hover:bg-amber-500/25',
      upcoming: 'bg-blue-500/15 text-blue-300 ring-1 ring-blue-400/40 hover:bg-blue-500/25',
      live: 'bg-blue-600 text-white shadow-md shadow-blue-600/25 hover:bg-blue-500',
      done: 'bg-white/5 text-neutral-500 ring-1 ring-white/10 hover:bg-white/10',
    };
    function state(b) {
      if (b.status === 'pending' || b.status === 'cancel_requested') return 'pending'; // needs review
      if (view.date < view.today || (view.date === view.today && b.start + b.hours <= view.now)) return 'done';
      if (view.date === view.today && b.start <= view.now) return 'live';
      return 'upcoming';
    }

    async function load(d) {
      try {
        const res = await fetch('<?= url('/admin/reservations/data') ?>?date=' + encodeURIComponent(d ?? ''), { headers: { Accept: 'application/json' } });
        if (res.status === 401) return location.assign('<?= url('/admin/login') ?>');
        if (!res.ok) throw new Error();
        view = await res.json();
        date = view.date;
        render();
      } catch {
        say('Could not load reservations. Check your connection.', true);
      }
    }

    function render() {
      const day = asDate(date), isToday = date === view.today;
      $('#range').textContent = day.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
      $('#today').disabled = isToday;
      $('#today').classList.toggle('opacity-40', isToday);

      // Hour headers + "now" shading
      const hoursEl = $('#hours');
      hoursEl.style.setProperty('--cols', COLS);
      hoursEl.innerHTML = Array.from({ length: COLS }, (_, c) => {
        const h = FIRST + c, now = isToday && h === view.now;
        return `<span class="text-center text-[11px] font-semibold ${now ? 'text-blue-300' : 'text-neutral-500'}">${hourLabel(h, true)}</span>`;
      }).join('');
      const nowCol = view.now - FIRST;
      $('#shade').innerHTML = isToday && nowCol >= 0 && nowCol < COLS
        ? `<i class="absolute inset-y-0 bg-blue-500/10" style="left:${nowCol / COLS * 100}%;width:${100 / COLS}%"></i>` : '';

      // Amenity rows with booking bars
      $('#rows').innerHTML = Object.entries(AMENITIES).map(([key, name]) => {
        const list = view.day.filter(b => CONFLICTS[key].split(',').includes(b.amenity)); // both-courts bookings show on each court
        const used = list.reduce((t, b) => t + b.hours, 0);
        const bars = list.map(b => `
          <button type="button" data-open="${b.id}" title="${esc(b.name)}, ${hourLabel(b.start)} – ${hourLabel(b.start + b.hours)} (${b.status})"
            class="absolute inset-y-1.5 flex items-center gap-1.5 overflow-hidden whitespace-nowrap rounded-lg px-2.5 text-left text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-400 ${barStyle[state(b)]}"
            style="left:calc(${(b.start - FIRST) / COLS * 100}% + 2px);width:calc(${b.hours / COLS * 100}% - 4px)">
            <span class="truncate">${esc(b.name)}</span><small class="font-medium opacity-80">${b.hours}h</small></button>`).join('');
        return `<div class="grid h-16 grid-cols-[8rem_1fr] border-t border-white/10">
          <div class="flex flex-col justify-center"><b class="text-[13px] font-semibold text-white">${esc(name)}</b><small class="text-xs text-neutral-500">${used} of ${COLS} hours</small></div>
          <div class="relative" style="background-image:linear-gradient(90deg,rgba(255,255,255,.07) 1px,transparent 1px);background-size:calc(100%/${COLS}) 100%">${bars}</div></div>`;
      }).join('');
      $('#empty').hidden = view.day.length > 0;

      // KPIs
      const k = view.kpis;
      $('#k-pending').textContent = k.pending;
      $('#k-count-l').textContent = isToday ? "Today's bookings" : 'Bookings this day';
      $('#k-count').textContent = k.count;
      $('#k-count-c').textContent = `${view.day.filter(b => b.status === 'pending').length} pending`;
      $('#k-occ').textContent = Math.round(k.hours / k.capacity * 100) + '%';
      $('#k-occ-c').textContent = `${k.hours} of ${k.capacity} court-hours`;
      $('#k-rev').textContent = '₱' + Number(k.revenue).toLocaleString('en-PH');
      $('#k-rev-c').textContent = `${shortDate(k.week[0])} – ${shortDate(k.week[1])}`;

      // Pending review list
      $('#p-count').textContent = `${view.pending.length}${view.pending.length === 50 ? '+' : ''} waiting`;
      $('#pending').innerHTML = view.pending.length ? view.pending.map((b, i) => `
        <div class="flex items-center gap-2.5 border-b border-white/10 py-3 last:border-b-0">
          <span class="grid size-8 shrink-0 place-items-center rounded-full text-[11px] font-semibold ${['bg-amber-500/20 text-amber-300', 'bg-blue-500/20 text-blue-300', 'bg-white/10 text-neutral-300'][i % 3]}">${esc(initials(b.name))}</span>
          <button type="button" data-open="${b.id}" class="min-w-0 flex-1 rounded text-left focus-visible:outline-2 focus-visible:outline-blue-400">
            <b class="block truncate text-sm font-semibold text-white hover:underline">${esc(b.name)}</b>
            <small class="block truncate text-xs text-neutral-500">${esc(LABELS[b.amenity] ?? b.amenity)} · ${shortDate(b.date)} · ${hourLabel(b.start, true)} – ${hourLabel(b.start + b.hours, true)}</small>
          </button>
          <div class="flex shrink-0 flex-col gap-1">${b.status === 'cancel_requested' ? `
            <span class="text-center text-[10px] font-semibold uppercase tracking-wide text-red-300">Wants to cancel</span>
            <button type="button" data-act="approve_cancel" data-id="${b.id}" class="h-7 w-[4.5rem] rounded-lg border border-red-400/40 bg-red-500/15 text-xs font-semibold text-red-300 transition hover:bg-red-500/25 active:scale-95">Cancel it</button>
            <button type="button" data-act="deny_cancel" data-id="${b.id}" class="h-7 w-[4.5rem] rounded-lg border border-white/10 text-xs font-semibold text-neutral-400 transition hover:bg-white/5 active:scale-95">Keep</button>` : `
            <button type="button" data-act="approve" data-id="${b.id}" class="h-7 w-[4.5rem] rounded-lg border border-blue-400/40 bg-blue-500/15 text-xs font-semibold text-blue-300 transition hover:bg-blue-500/25 active:scale-95">Approve</button>
            <button type="button" data-act="reject" data-id="${b.id}" class="h-7 w-[4.5rem] rounded-lg border border-white/10 text-xs font-semibold text-neutral-400 transition hover:bg-red-500/15 hover:text-red-300 active:scale-95">Reject</button>`}
          </div>
        </div>`).join('') : '<p class="py-6 text-center text-sm text-neutral-500">Nothing waiting for review.</p>';
    }

    // ---------- Details ----------
    const dialog = $('#detail');
    let openId = null;

    async function openDetail(id) {
      try {
        const res = await fetch('<?= url('/admin/reservations/data') ?>?id=' + id, { headers: { Accept: 'application/json' } });
        if (res.status === 401) return location.assign('<?= url('/admin/login') ?>');
        const r = await res.json();
        if (!res.ok) throw new Error(r.error);
        openId = r.id;
        const pill = { pending: 'bg-amber-500/15 text-amber-300', approved: 'bg-sky-500/15 text-sky-300', paid: 'bg-green-500/15 text-green-400', late: 'bg-orange-500/15 text-orange-300', rejected: 'bg-red-500/15 text-red-400', cancelled: 'bg-white/10 text-neutral-400', cancel_requested: 'bg-red-500/15 text-red-300' };
        $('#d-name').textContent = r.name;
        $('#d-ref').textContent = r.reference;
        const rows = [
          ['Status', `<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize ${pill[r.status]}">${esc(r.status.replace('_', ' '))}</span>`],
          ['Amenity', esc(r.amenity)],
          ['When', `${esc(asDate(r.date).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }))}<br>${hourLabel(r.start)} – ${hourLabel(r.start + r.hours)} (${r.hours} ${r.hours === 1 ? 'hour' : 'hours'})`],
          ['Resident status', r.resident === 'homeowner' ? 'Homeowner (HOA)' : 'Non-member (guest)'],
          ...(r.purpose ? [['Purpose', esc(r.purpose === 'Others' && r.purposeOther ? `Others: ${r.purposeOther}` : r.purpose)]] : []),
          ...(r.fee > 0 ? [['Court rate', peso(r.total - r.fee)], ['Reservation fee', `${peso(r.fee)} <span class="text-xs font-normal text-neutral-400">non-refundable</span>`], ['Total', peso(r.total)]] : [['Rate', peso(r.total)]]),
          ['Email', `<a class="text-blue-300 hover:underline" href="mailto:${esc(r.email)}">${esc(r.email)}</a>`],
          ['Contact no.', `<a class="text-blue-300 hover:underline" href="tel:${esc(r.contact)}">${esc(r.contact)}</a>`],
          ['Address', esc(r.address ?? '—')],
          ...(r.status === 'cancel_requested' || r.cancelReason ? [['Cancel reason', esc(r.cancelReason || '—')]] : []),
          ['Submitted', esc(new Date(r.createdAt.replace(' ', 'T')).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' }))],
        ];
        $('#d-rows').innerHTML = rows.map(([k, v]) => `<div class="flex justify-between gap-4 border-b border-white/10 py-2.5 last:border-b-0"><dt class="text-neutral-400">${k}</dt><dd class="text-right font-semibold text-white">${v}</dd></div>`).join('');
        $('#d-files').innerHTML = [['validId', 'Valid ID'], ['selfie', 'Selfie']].map(([kind, label]) => {
          const url = `<?= url('/admin/file') ?>?id=${r.id}&kind=${kind}`;
          return `<figure class="overflow-hidden rounded-xl border border-white/10 bg-[#1f1f1f]">
            ${r.files[kind] === 'pdf'
              ? `<a href="${url}" target="_blank" rel="noopener" class="grid h-48 place-items-center text-sm font-semibold text-blue-300 hover:underline">Open PDF</a>`
              : `<a href="${url}" target="_blank" rel="noopener"><img src="${url}" alt="${label} of ${esc(r.name)}" class="h-48 w-full object-contain" loading="lazy"></a>`}
            <figcaption class="border-t border-white/10 px-3 py-2 text-xs text-neutral-400">${label}</figcaption></figure>`;
        }).join('');
        $('#d-actions').innerHTML = r.status === 'pending'
          ? `<button type="button" data-act="reject" data-id="${r.id}" class="h-10 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 transition hover:bg-red-500/15 hover:text-red-300 active:scale-95">Reject</button>
             <button type="button" data-act="approve" data-id="${r.id}" class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition active:scale-95">Approve</button>`
          : r.status === 'cancel_requested'
          ? `<button type="button" data-act="deny_cancel" data-id="${r.id}" class="h-10 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 transition hover:bg-white/5 active:scale-95">Keep booking</button>
             <button type="button" data-act="approve_cancel" data-id="${r.id}" class="h-10 rounded-xl bg-red-500/15 px-5 text-sm font-semibold text-red-300 transition hover:bg-red-500/25 active:scale-95">Approve cancellation</button>`
          : (['approved', 'paid'].includes(r.status) ? `<a href="<?= url('/admin/reservations/view') ?>?id=${r.id}" class="inline-flex h-10 items-center rounded-xl border border-white/10 px-4 text-sm font-semibold text-blue-300 hover:bg-white/5">${r.status === 'approved' ? 'Payment details' : 'Open details'}</a><button type="button" data-act="cancel" data-id="${r.id}" class="h-10 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 transition hover:bg-red-500/15 hover:text-red-300 active:scale-95">Cancel reservation</button>` : '')
            + `<button type="button" data-close class="h-10 rounded-xl border border-white/10 px-4 text-sm font-semibold text-neutral-300 hover:bg-white/5">Close</button>`;
        if (!dialog.open) dialog.showModal();
      } catch (err) {
        say(err.message || 'Could not open this reservation.', true);
      }
    }

    // ---------- Approve / reject ----------
    async function act(id, action, btn) {
      if (action === 'reject' && !await modal('The time slot will open up for others.', { type: 'danger', title: 'Reject this reservation?', confirm: 'Reject' })) return;
      if (action === 'approve_cancel' && !await modal('The time slot will open up for others and the guest will be emailed.', { type: 'danger', title: 'Approve this cancellation?', confirm: 'Approve cancellation' })) return;
      const reason = action === 'cancel' ? await modal('The time slot will open up for others and the guest will be emailed with your reason.', { type: 'danger', title: 'Cancel this approved reservation?', confirm: 'Cancel reservation', input: 'Reason for cancelling' }) : '';
      if (reason === null) return;
      btn.disabled = true;
      try {
        const body = new FormData();
        body.append('csrf', CSRF); body.append('id', id); body.append('action', action);
        if (reason) body.append('reason', reason);
        const res = await fetch('<?= url('/admin/reservations/action') ?>', { method: 'POST', body, headers: { Accept: 'application/json' } });
        if (res.status === 401) return location.assign('<?= url('/admin/login') ?>');
        const r = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(r.error || 'Could not update the reservation.');
        if (r.mailed === false) say(({ approve: 'Approved, but the email to the guest could not be sent.', deny_cancel: 'Kept the reservation, but the email to the guest could not be sent.' }[action]
          ?? 'Cancelled, but the email to the guest could not be sent.') + ' Contact the guest directly.', true);
        else say({ approve: r.status === 'paid' ? 'Approved. It is free, so it is confirmed and the guest was emailed.' : 'Reservation approved. Payment instructions sent to the guest.', reject: 'Reservation rejected', cancel: 'Reservation cancelled. The guest was emailed.',
          approve_cancel: 'Cancellation approved. The guest was emailed.', deny_cancel: 'Reservation kept. The guest was emailed.' }[action]);
        await load(date);
        if (dialog.open && openId === id) openDetail(id);
      } catch (err) {
        say(err.message, true);
        btn.disabled = false;
      }
    }

    document.addEventListener('click', e => {
      const open = e.target.closest('[data-open]');
      if (open) return openDetail(+open.dataset.open);
      const a = e.target.closest('[data-act]');
      if (a) return act(+a.dataset.id, a.dataset.act, a);
      if (e.target.closest('[data-close]') || e.target.closest('#d-close') || e.target === dialog) dialog.close();
    });

    const say = (msg, bad) => modal(msg, { type: bad ? 'danger' : 'success' });

    const move = n => { const d = asDate(date); d.setDate(d.getDate() + n); load(iso(d)); };
    $('#prev').addEventListener('click', () => move(-1));
    $('#next').addEventListener('click', () => move(1));
    $('#today').addEventListener('click', () => load(view.today));

    load(new URLSearchParams(location.search).get('date'));
  </script>
</body>
</html>
