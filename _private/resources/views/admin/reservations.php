<?php
// Schedule: bookings by day per amenity (timeline), KPIs, bookings by hour and the pending review list, with approve / reject.
// Data: /admin/reservations/data, changes: /admin/reservations/action, ID and selfie: /admin/file (see routes/web.php).
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_staff(); // auditors go to /admin/audit
$title = 'Schedule';
require __DIR__ . '/_head.php';
?>
  <style>
    #rows [style*="linear-gradient"]{background-image:linear-gradient(90deg,rgba(38,55,42,.08) 1px,transparent 1px)!important}
    [class*="bg-blue-600"]{color:#fff!important}
  </style>

  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">

    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight text-white">Schedule</h1>
        <p class="mt-2 text-neutral-400">Review, approve and manage bookings by day.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <ui-button id="prev" variant="secondary" outline size="sm" aria-label="Previous day"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></ui-button>
        <b id="range" class="min-w-44 text-center text-sm font-semibold text-white" aria-live="polite"></b>
        <ui-button id="next" variant="secondary" outline size="sm" aria-label="Next day"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></ui-button>
        <ui-button id="today" variant="secondary" outline size="sm">Today</ui-button>
        <a href="<?= url('/reserve') ?>" class="inline-flex h-9 items-center gap-2 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-4 text-sm font-semibold active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
          <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>New reservation
        </a>
      </div>
    </div>

    <section class="grid grid-cols-2 gap-3.5 lg:grid-cols-4" aria-label="Key numbers">
      <ui-card><ui-stat id="k-pending" label="Pending review" value="–" caption="Upcoming, all days" size="lg"></ui-stat></ui-card>
      <ui-card><ui-stat id="k-count" label="Bookings" value="–" size="lg"></ui-stat></ui-card>
      <ui-card><ui-stat id="k-occ" label="Courts booked" value="–" size="lg"></ui-stat></ui-card>
      <ui-card><ui-stat id="k-rev" label="Approved revenue" value="–" size="lg"></ui-stat></ui-card>
    </section>

    <ui-card>
      <span slot="heading">Bookings by hour <ui-badge id="h-chip" tone="primary" pill></ui-badge></span>
      <ui-bar-chart id="hours-chart" style="height:9rem" label="Bookings per hour"></ui-bar-chart>
    </ui-card>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">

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
      <ui-card>
        <span slot="heading" class="flex items-center justify-between gap-2">Pending review <ui-badge id="p-count" tone="warning" pill></ui-badge></span>
        <div id="pending" class="-mr-2 max-h-[34rem] space-y-1 overflow-y-auto pr-2"></div>
      </ui-card>
    </div>
  </main>

  <!-- Reservation details -->
  <ui-modal id="detail" size="lg" closable divided actions="end">
    <dl id="d-rows" class="rounded-xl border border-[var(--ui-border)] px-4 py-1 text-sm"></dl>
    <p class="mt-5 text-sm font-semibold text-[var(--ui-text)]">Verification</p>
    <div id="d-files" class="mt-2 grid gap-3 sm:grid-cols-2"></div>
    <div slot="footer" id="d-actions" class="flex flex-wrap justify-end gap-2"></div>
  </ui-modal>

  <?php require __DIR__ . '/_menu.php'; ?>

  <script type="module"> // module: runs after ui.js has defined the ui-* tags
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
      $('#k-pending').value = String(k.pending);
      Object.assign($('#k-count'), { label: isToday ? "Today's bookings" : 'Bookings this day', value: String(k.count), caption: `${view.day.filter(b => b.status === 'pending').length} pending` });
      Object.assign($('#k-occ'), { value: Math.round(k.hours / k.capacity * 100) + '%', caption: `${k.hours} of ${k.capacity} court-hours` });
      Object.assign($('#k-rev'), { value: '₱' + Number(k.revenue).toLocaleString('en-PH'), caption: `${shortDate(k.week[0])} – ${shortDate(k.week[1])}` });

      // Bookings by hour
      const hrs = Array.from({ length: COLS }, (_, c) => FIRST + c);
      const counts = hrs.map(h => view.day.filter(b => b.start <= h && h < b.start + b.hours).length);
      const peak = Math.max(...counts);
      $('#hours-chart').data = hrs.map((h, i) => ({ label: hourLabel(h, true), value: counts[i] }));
      $('#hours-chart').highlight = peak ? counts.indexOf(peak) : -1;
      $('#h-chip').textContent = peak ? `Peak ${hourLabel(hrs[counts.indexOf(peak)])}` : 'No bookings';

      // Pending review list
      $('#p-count').textContent = `${view.pending.length}${view.pending.length === 50 ? '+' : ''} waiting`;
      $('#pending').innerHTML = view.pending.length ? view.pending.map(b => `
        <ui-list-item icon-tone="none" description="${esc(LABELS[b.amenity] ?? b.amenity)} · ${shortDate(b.date)} · ${hourLabel(b.start, true)} – ${hourLabel(b.start + b.hours, true)}${b.status === 'cancel_requested' ? ' · wants to cancel' : ''}">
          <ui-avatar slot="icon" size="sm" name="${esc(b.name)}"></ui-avatar>
          <button type="button" data-open="${b.id}" class="max-w-full truncate rounded text-left font-semibold hover:underline focus-visible:outline-2 focus-visible:outline-[var(--ui-primary)]">${esc(b.name)}</button>
          <span slot="end" class="flex flex-col gap-1">${b.status === 'cancel_requested' ? `
            <ui-button size="sm" variant="danger" data-act="approve_cancel" data-id="${b.id}">Cancel it</ui-button>
            <ui-button size="sm" variant="secondary" outline data-act="deny_cancel" data-id="${b.id}">Keep</ui-button>` : `
            <ui-button size="sm" data-act="approve" data-id="${b.id}">Approve</ui-button>
            <ui-button size="sm" variant="danger" outline data-act="reject" data-id="${b.id}">Reject</ui-button>`}
          </span>
        </ui-list-item>`).join('') : '<p class="py-6 text-center text-sm text-[var(--ui-muted)]">Nothing waiting for review.</p>';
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
        const TONE = <?= json_encode($tone) ?>;
        dialog.heading = r.name;
        dialog.description = r.reference;
        const rows = [
          ['Status', `<ui-badge tone="${TONE[r.status]}" pill>${esc(r.status[0].toUpperCase() + r.status.slice(1).replace('_', ' '))}</ui-badge>`],
          ['Amenity', esc(r.amenity)],
          ['When', `${esc(asDate(r.date).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }))}<br>${hourLabel(r.start)} – ${hourLabel(r.start + r.hours)} (${r.hours} ${r.hours === 1 ? 'hour' : 'hours'})`],
          ['Resident status', r.resident === 'homeowner' ? 'Homeowner (HOA)' : 'Non-member (guest)'],
          ...(r.purpose ? [['Purpose', esc(r.purpose === 'Others' && r.purposeOther ? `Others: ${r.purposeOther}` : r.purpose)]] : []),
          ...(r.fee > 0 ? [['Court rate', peso(r.total - r.fee)], ['Reservation fee', `${peso(r.fee)} <span class="text-xs font-normal text-[var(--ui-muted)]">non-refundable</span>`], ['Total', peso(r.total)]] : [['Rate', peso(r.total)]]),
          ['Email', `<a class="text-[var(--ui-primary)] hover:underline" href="mailto:${esc(r.email)}">${esc(r.email)}</a>`],
          ['Contact no.', `<a class="text-[var(--ui-primary)] hover:underline" href="tel:${esc(r.contact)}">${esc(r.contact)}</a>`],
          ['Address', esc(r.address ?? '—')],
          ...(r.status === 'cancel_requested' || r.cancelReason ? [['Cancel reason', esc(r.cancelReason || '—')]] : []),
          ['Submitted', esc(new Date(r.createdAt.replace(' ', 'T')).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' }))],
        ];
        $('#d-rows').innerHTML = rows.map(([k, v]) => `<div class="flex justify-between gap-4 border-b border-[var(--ui-border)] py-2.5 last:border-b-0"><dt class="text-[var(--ui-muted)]">${k}</dt><dd class="text-right font-semibold text-[var(--ui-text)]">${v}</dd></div>`).join('');
        $('#d-files').innerHTML = [['validId', 'Valid ID'], ['selfie', 'Selfie']].map(([kind, label]) => {
          const url = `<?= url('/admin/file') ?>?id=${r.id}&kind=${kind}`;
          return `<figure class="overflow-hidden rounded-xl border border-[var(--ui-border)] bg-[var(--off)]">
            ${r.files[kind] === 'pdf'
              ? `<a href="${url}" target="_blank" rel="noopener" class="grid h-48 place-items-center text-sm font-semibold text-[var(--ui-primary)] hover:underline">Open PDF</a>`
              : `<a href="${url}" target="_blank" rel="noopener"><img src="${url}" alt="${label} of ${esc(r.name)}" class="h-48 w-full object-contain" loading="lazy"></a>`}
            <figcaption class="border-t border-[var(--ui-border)] px-3 py-2 text-xs text-[var(--ui-muted)]">${label}</figcaption></figure>`;
        }).join('');
        $('#d-actions').innerHTML = (r.status === 'pending'
          ? `<ui-button variant="danger" outline data-act="reject" data-id="${r.id}">Reject</ui-button>
             <ui-button data-act="approve" data-id="${r.id}">Approve</ui-button>`
          : r.status === 'cancel_requested'
          ? `<ui-button variant="secondary" outline data-act="deny_cancel" data-id="${r.id}">Keep booking</ui-button>
             <ui-button variant="danger" data-act="approve_cancel" data-id="${r.id}">Approve cancellation</ui-button>`
          : ['approved', 'paid'].includes(r.status)
          ? `<a href="<?= url('/admin/reservations/view') ?>?id=${r.id}" class="inline-flex h-10 items-center rounded-xl border border-[var(--ui-border)] px-4 text-sm font-semibold text-[var(--ui-primary)] hover:bg-[var(--off)]">${r.status === 'approved' ? 'Payment details' : 'Open details'}</a>
             <ui-button variant="danger" outline data-act="cancel" data-id="${r.id}">Cancel reservation</ui-button>` : '')
          + `<ui-button variant="secondary" outline data-modal-close>Close</ui-button>`;
        if (!dialog.open) dialog.show();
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
