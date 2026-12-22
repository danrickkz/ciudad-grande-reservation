<?php
require ROOT . '/app/config.php';
require ROOT . '/app/db.php';
require ROOT . '/app/rates.php';
$rates = load_rates($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Reserve an amenity · Ciudad Grande</title>
  <link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.11"></script>
  <style type="text/tailwindcss">
    @theme {
      /* Success screen (resources/templates/States/Success/SuccessState.html) */
      --animate-draw: draw 650ms cubic-bezier(.32, .72, 0, 1) 240ms both;
      @keyframes draw { from { stroke-dashoffset: 1; } to { stroke-dashoffset: 0; } }
      --animate-ring: ring 900ms cubic-bezier(.32, .72, 0, 1) 200ms both;
      @keyframes ring { from { transform: scale(1); opacity: .9; } to { transform: scale(1.7); opacity: 0; } }
      --animate-rise: rise 520ms cubic-bezier(.22, 1, .36, 1) both;
      @keyframes rise { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    }
  </style>

<!-- ============================================================
  Paste this whole block just before </head> in your reservation form.
  It leaves your HTML and JavaScript untouched and layers on:
  sage/terracotta theme, a large hero heading, smooth animations.
============================================================ -->

<!-- 1. Remap Tailwind's colours to the sage palette (white = forest text, blue = terracotta) -->
<style type="text/tailwindcss">
  @theme {
    --color-white: #26372A;
    --color-neutral-100: #26372A;
    --color-neutral-200: #26372A;
    --color-neutral-300: #4F5C4C;
    --color-neutral-400: #806A59;
    --color-neutral-500: #8F7B6A;
    --color-neutral-600: #B9BFB2;
    --color-blue-300: #A85F40;
    --color-blue-400: #D18B68;
    --color-blue-500: #A85F40;
    --color-blue-600: #C47A55;
    --color-red-400: #B4443C;
    --color-red-500: #B4443C;
    --color-green-400: #4E7A55;
    --color-green-500: #5E8A62;
    --color-green-600: #4E7A55;
    --color-amber-300: #A66A1F;
  }
</style>

<!-- 2. Surfaces, hero and motion -->
<style>
  :root{--sage:#9CAF88;--off:#F7F5EF;--pale:#EEF1E9;--light:#DCE4D5;--sand:#E9E3D6;--forest:#26372A;--terra:#C47A55;--ease:cubic-bezier(.22,1,.36,1)}
  html{scroll-behavior:smooth}

  /* Surfaces: replace the hard-coded dark greys */
  body{background:linear-gradient(180deg,var(--off),var(--pale) 60%,var(--light))!important;background-attachment:fixed!important;color:#4F5C4C!important}
  [class*="bg-[#262626]"]{background:#fff!important;border-color:var(--sand)!important;box-shadow:0 18px 48px rgba(38,55,42,.12)!important}
  [class*="bg-[#212121]"]{background:var(--pale)!important}
  [class*="bg-[#1f1f1f]"],.field{background:#fff!important}
  .field{border-color:#D9DFD2!important}
  .zone:not([data-active=true]){background:var(--off)!important;border-color:#C9D2C0!important}
  .zone{transition:transform .4s var(--ease),border-color .3s,background .3s!important}
  .zone:hover{transform:translateY(-2px)}
  /* Anything that sits on terracotta or a selected state keeps white text */
  [aria-pressed=true],#submit,#bar-submit,.pick,header span.grid{color:#fff!important}
  /* Phone total bar: slides away while the real Submit button is on screen and after submitting */
  #mobile-bar{transition:transform .35s var(--ease);box-shadow:0 -8px 24px rgba(38,55,42,.12)!important}
  #mobile-bar[data-off]{transform:translateY(110%)}
  body:has(#reserve[hidden]) #mobile-bar{display:none}
  [data-added=true]{color:#fff!important}

  /* Larger hero heading (injected by the script below) */
  .rs-hero{max-width:72rem;margin:0 auto;padding:clamp(2.5rem,7vw,5.5rem) .5rem clamp(2rem,5vw,3.5rem)}
  .rs-hero small{display:inline-block;font-size:.85rem;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--terra)}
  .rs-hero h1{margin:.75rem 0 0;font-size:clamp(2.75rem,7vw,5.75rem);line-height:1;font-weight:600;letter-spacing:-.045em;color:var(--forest)}
  .rs-hero p{margin:1.25rem 0 0;max-width:36rem;font-size:clamp(1.05rem,1.5vw,1.25rem);line-height:1.7;color:#4F5C4C}
  main:has(#reserve[hidden]) .rs-hero{display:none}

  /* Entrance animations */
  @keyframes rs-rise{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
  @keyframes rs-pop{50%{transform:scale(1.06)}}
  header,.rs-hero small,.rs-hero h1,.rs-hero p{animation:rs-rise .9s var(--ease) both}
  .rs-hero small{animation-delay:.1s}.rs-hero h1{animation-delay:.2s}.rs-hero p{animation-delay:.3s}
  #reserve{animation:rs-rise 1s .4s var(--ease) both}
  #reserve>div>fieldset{animation:rs-rise .8s var(--ease) both}
  #reserve>div>fieldset:nth-child(1){animation-delay:.55s}
  #reserve>div>fieldset:nth-child(2){animation-delay:.65s}
  #reserve>div>fieldset:nth-child(3){animation-delay:.75s}
  #reserve>div>fieldset:nth-child(4){animation-delay:.85s}
  #reserve>div>fieldset:nth-child(n+5){animation-delay:.95s}
  #reserve>aside{animation:rs-rise .9s .7s var(--ease) both}

  /* Interactions */
  button,.choice,.field,a{transition:background-color .3s var(--ease),border-color .3s var(--ease),color .3s var(--ease),transform .35s var(--ease),box-shadow .35s var(--ease)}
  .choice:hover{transform:translateY(-2px)}
  #days button:enabled:hover{transform:scale(1.1)}
  #days button[aria-pressed=true]{transform:scale(1.08)}
  #slots button:enabled:hover{transform:translateY(-2px)}
  /* Slot status: green = available, red = already reserved */
  #slots button:enabled:not([aria-pressed=true]):not([data-range]){background:#E3EEDF;border-color:#5E8A62;color:#3F6B45}
  #slots button:enabled:not([aria-pressed=true]):not([data-range]):hover{background:#D2E4CC}
  #slots button[data-taken]{background:#F6E1DE;border-color:#D9A39D;color:#B4443C;text-decoration:line-through}
  #submit:enabled:hover,.pick:hover{transform:translateY(-2px)}
  #submit:enabled:hover{box-shadow:0 12px 28px rgba(196,122,85,.4)}
  .field:focus{box-shadow:0 0 0 4px rgba(196,122,85,.15)}

  /* Re-played only when the date or month changes (script toggles these) */
  #slots[data-enter] button{animation:rs-rise .5s var(--ease) both}
  #slots[data-enter] button:nth-child(3n+2){animation-delay:60ms}
  #slots[data-enter] button:nth-child(3n){animation-delay:120ms}
  #days[data-enter] button{animation:rs-rise .45s var(--ease) both}
  #total.rs-bump{display:inline-block;animation:rs-pop .45s var(--ease)}
  .err:not(:empty){animation:rs-rise .35s var(--ease)}

  @media(prefers-reduced-motion:reduce){
    html{scroll-behavior:auto}
    *,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}
  }
</style>

<!-- 3. Hero + small motion hooks (runs after your own script has built the form) -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  const $ = s => document.querySelector(s);

  // Hero heading above the form
  const hero = document.createElement('section');
  hero.className = 'rs-hero';
  hero.innerHTML = '<h1>Reserve your CGEV court</h1><p>Choose your court, select your preferred date and time, and submit your reservation for approval.</p>';
  $('main').prepend(hero);

  // Replay the slot / day entrance only when the date or month changes
  const replay = (el, ms = 700) => { el.dataset.enter = ''; clearTimeout(el._t); el._t = setTimeout(() => el.removeAttribute('data-enter'), ms); };
  $('#days').addEventListener('click', e => { if (e.target.closest('[data-d]')) replay($('#slots')); });
  ['#prev', '#next'].forEach(id => $(id).addEventListener('click', () => replay($('#days'))));

  // Little pop whenever the rate changes
  const total = $('#total');
  new MutationObserver(() => {
    total.classList.remove('rs-bump'); void total.offsetWidth; total.classList.add('rs-bump');
  }).observe(total, { childList: true, characterData: true, subtree: true });
});
</script>

</head>
<body class="min-h-screen bg-[#141414] px-4 py-8 text-neutral-300">

  <!-- Header -->
  <header class="mx-auto mb-6 flex max-w-6xl items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" class="size-10 object-contain" />
      <div class="leading-tight"><b class="block text-lg font-semibold tracking-tight text-white">Ciudad Grande</b><span class="text-sm text-neutral-400">Court reservation</span></div>
    </div>
    <a href="<?= url('/') ?>" class="text-sm text-neutral-400 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Back to home</a>
  </header>

  <main class="mx-auto max-w-6xl">
    <form id="reserve" novalidate class="grid overflow-hidden rounded-2xl border border-white/10 bg-[#262626] shadow-2xl shadow-black/40 md:grid-cols-[minmax(0,1fr)_20rem]">

      <div class="space-y-8 p-5 sm:p-8">

        <!-- Amenity -->
        <fieldset>
          <legend class="text-sm font-semibold text-white">Amenity</legend>
          <div id="amenities" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3"></div>
          <div id="court-group" class="mt-4" role="radiogroup" aria-labelledby="court-label">
            <p id="court-label" class="text-sm font-medium">Court <span class="text-red-400">*</span></p>
            <div class="mt-2 grid grid-cols-3 gap-2">
              <label class="choice justify-center"><input type="radio" name="court" value="pickleball" class="sr-only" checked /><span>Court 1</span></label>
              <label class="choice justify-center"><input type="radio" name="court" value="pickleball_2" class="sr-only" /><span>Court 2</span></label>
              <label class="choice justify-center text-center"><input type="radio" name="court" value="pickleball_both" class="sr-only" /><span>Both courts</span></label>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2">
              <?php foreach ([1, 2, 3] as $n): $src = url("/assets/pickleballCourt/pickleball-court-$n.jfif"); ?>
                <a href="<?= $src ?>" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-white/10 focus-visible:outline-2 focus-visible:outline-blue-400">
                  <img src="<?= $src ?>" alt="Pickleball court photo <?= $n ?>" loading="lazy" class="aspect-[4/3] w-full object-cover transition hover:scale-105" />
                </a>
              <?php endforeach; ?>
            </div>
          </div>
          <div id="basketball-photos" hidden class="mt-4 grid grid-cols-3 gap-2">
            <?php foreach ([1, 2, 3] as $n): $src = url("/assets/basketballCourt/BASKETBALL-COURT-$n.jfif"); ?>
              <a href="<?= $src ?>" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-white/10 focus-visible:outline-2 focus-visible:outline-blue-400">
                <img src="<?= $src ?>" alt="Basketball court photo <?= $n ?>" loading="lazy" class="aspect-[4/3] w-full object-cover transition hover:scale-105" />
              </a>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <!-- Personal details -->
        <fieldset class="grid gap-5 sm:grid-cols-2">
          <legend class="mb-3 text-sm font-semibold text-white">Your details</legend>
          <div class="sm:col-span-2">
            <label for="fullName" class="mb-1.5 block text-sm font-medium">Full name <span class="text-red-400">*</span></label>
            <input id="fullName" name="fullName" type="text" autocomplete="name" required class="field" />
            <p class="err" data-for="fullName"></p>
          </div>
          <div>
            <label for="email" class="mb-1.5 block text-sm font-medium">Email <span class="text-red-400">*</span></label>
            <input id="email" name="email" type="email" autocomplete="email" required placeholder="you@email.com" class="field" />
            <p class="err" data-for="email"></p>
          </div>
          <div>
            <label for="contactNo" class="mb-1.5 block text-sm font-medium">Contact no. <span class="text-red-400">*</span></label>
            <input id="contactNo" name="contactNo" type="tel" autocomplete="tel" inputmode="tel" required placeholder="09XXXXXXXXX" class="field" />
            <p class="err" data-for="contactNo"></p>
          </div>
          <div class="sm:col-span-2">
            <label for="address" class="mb-1.5 block text-sm font-medium">Address <span class="text-red-400">*</span></label>
            <input id="address" name="address" type="text" autocomplete="street-address" required maxlength="255" placeholder="House no., street, barangay, city" class="field" />
            <p class="err" data-for="address"></p>
          </div>
        </fieldset>

        <!-- Resident status -->
        <fieldset>
          <legend class="text-sm font-semibold text-white">Resident status <span class="text-red-400">*</span></legend>
          <div class="mt-3 grid gap-2 sm:grid-cols-2">
            <label class="choice"><input type="radio" name="residentStatus" value="homeowner" class="sr-only" /><span>Ciudad Grande Homeowner (HOA)</span></label>
            <label class="choice"><input type="radio" name="residentStatus" value="non_member" class="sr-only" /><span>Non-Member (Outside Guest)</span></label>
          </div>
          <p class="err" data-for="residentStatus"></p>
        </fieldset>

        <!-- Schedule -->
        <fieldset>
          <legend class="mb-3 text-sm font-semibold text-white">Reservation date <span class="text-red-400">*</span></legend>
          <input type="hidden" id="reservationDate" name="reservationDate" />
          <input type="hidden" id="startTime" name="startTime" />
          <input type="hidden" id="durationHours" name="durationHours" />

          <div class="grid overflow-hidden rounded-xl border border-white/10 bg-[#212121] sm:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
            <!-- Calendar -->
            <div class="p-4 sm:p-5">
              <div class="flex items-center justify-between">
                <p id="month" class="text-base font-semibold tracking-tight text-white"></p>
                <div class="flex gap-1.5">
                  <button id="prev" type="button" aria-label="Previous month" class="grid size-8 place-items-center rounded-lg bg-white/5 text-neutral-300 hover:bg-white/10 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-blue-400"><svg class="size-4 rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                  <button id="next" type="button" aria-label="Next month" class="grid size-8 place-items-center rounded-lg bg-white/5 text-neutral-300 hover:bg-white/10 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-blue-400"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                </div>
              </div>
              <div class="mt-4 grid grid-cols-7 gap-1 text-center text-[11px] font-semibold tracking-wide text-neutral-500" aria-hidden="true">
                <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
              </div>
              <div id="days" class="mt-2 grid grid-cols-7 gap-1" role="group" aria-label="Choose a date"></div>
              <p class="err" data-for="reservationDate"></p>
            </div>

            <!-- Start time slots -->
            <div class="flex flex-col border-t border-white/10 p-4 sm:border-l sm:border-t-0 sm:p-5">
              <p id="slot-date" class="text-sm font-semibold text-white"></p>
              <p id="slot-hint" class="mt-0.5 text-xs text-neutral-400" aria-live="polite"></p>
              <div id="slots" class="mt-3 grid grid-cols-3 gap-2" role="group" aria-label="Choose a start time, then an end time"></div>
              <p class="mt-2 flex gap-4 text-xs text-neutral-400"><span class="flex items-center gap-1.5"><i class="size-3 rounded border border-[#5E8A62] bg-[#E3EEDF]"></i>Available</span><span class="flex items-center gap-1.5"><i class="size-3 rounded border border-[#D9A39D] bg-[#F6E1DE]"></i>Reserved</span></p>
              <p class="err" data-for="startTime"></p>
              <p class="err" data-for="durationHours"></p>
            </div>
          </div>
        </fieldset>

        <!-- Purpose (basketball only) -->
        <fieldset id="purpose-group" hidden class="grid gap-5 sm:grid-cols-2">
          <legend class="mb-3 text-sm font-semibold text-white">Purpose</legend>
          <div>
            <label for="purpose" class="mb-1.5 block text-sm font-medium">Purpose <span class="text-red-400">*</span></label>
            <select id="purpose" name="purpose" class="field">
              <option value="">Select a purpose</option>
              <option>Basketball</option>
              <option>Volleyball</option>
              <option>School Activities</option>
              <option>Others</option>
            </select>
            <p class="err" data-for="purpose"></p>
          </div>
          <div id="purpose-other-wrap" hidden>
            <label for="purposeOther" class="mb-1.5 block text-sm font-medium">Please specify <span class="text-red-400">*</span></label>
            <input id="purposeOther" name="purposeOther" type="text" maxlength="120" class="field" />
            <p class="err" data-for="purposeOther"></p>
          </div>
        </fieldset>

        <!-- Attachments -->
        <fieldset class="grid gap-5 sm:grid-cols-2">
          <legend class="mb-3 text-sm font-semibold text-white">Verification</legend>
          <!-- Each card: heading + instructions on top, drop zone pushed to the bottom so both zones line up -->
          <div class="upload flex flex-col">
            <label for="validId" class="block text-base font-semibold text-white">Valid ID <span class="text-red-400">*</span></label>
            <div id="validId-help" class="mb-5 mt-2 space-y-2 text-sm text-neutral-400">
              <p data-status="homeowner" hidden class="rounded-lg bg-[#212121] px-3 py-2"><span class="block font-semibold text-neutral-200">CGEV Homeowner / Resident</span>Upload a valid ID showing your current address within Ciudad Grande Executive Village (CGEV), or another acceptable document that can verify your CGEV residency.</p>
              <p data-status="non_member" hidden class="rounded-lg bg-[#212121] px-3 py-2"><span class="block font-semibold text-neutral-200">Non-Homeowner / Guest</span>Upload a valid government-issued ID for identity verification. A CGEV address is not required.</p>
            </div>
            <div class="zone mt-auto">
              <svg class="mx-auto size-10 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 18a4.5 4.5 0 0 1-.9-8.91A6 6 0 0 1 17.7 8.5 4 4 0 0 1 17 18"/><path d="M12 21V12M8.5 15.5L12 12l3.5 3.5"/></svg>
              <p class="hint mt-3 text-sm text-neutral-400">Drag'n'drop your ID here. We accept <i>.jpg</i>, <i>.png</i> or <i>.pdf</i> files under 5 MB.</p>
              <div class="preview mt-3 hidden"></div>
              <input id="validId" name="validId" type="file" aria-describedby="validId-help" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="sr-only" />
              <button type="button" class="pick">Select file</button>
            </div>
            <div class="mt-9 flex items-start justify-between gap-3">
              <p class="err !mt-0" data-for="validId"></p>
              <button type="button" class="remove ml-auto hidden text-xs text-neutral-400 underline hover:text-white">Remove</button>
            </div>
          </div>
          <div class="upload flex flex-col">
            <label for="selfie" class="block text-base font-semibold text-white">Selfie <span class="text-red-400">*</span></label>
            <p id="selfie-help" class="mb-5 mt-2 text-sm text-neutral-400">Upload a recent photo of yourself for identity verification and reservation records.</p>
            <div class="zone mt-auto">
              <svg class="mx-auto size-10 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 18a4.5 4.5 0 0 1-.9-8.91A6 6 0 0 1 17.7 8.5 4 4 0 0 1 17 18"/><path d="M12 21V12M8.5 15.5L12 12l3.5 3.5"/></svg>
              <p class="hint mt-3 text-sm text-neutral-400">Drag'n'drop a photo of yourself here, or take one. We accept <i>.jpg</i> or <i>.png</i> files under 5 MB.</p>
              <div class="preview mt-3 hidden"></div>
              <input id="selfie" name="selfie" type="file" aria-describedby="selfie-help" accept=".jpg,.jpeg,.png,image/jpeg,image/png" capture="user" class="sr-only" />
              <button type="button" class="pick">Take or select photo</button>
            </div>
            <div class="mt-9 flex items-start justify-between gap-3">
              <p class="err !mt-0" data-for="selfie"></p>
              <button type="button" class="remove ml-auto hidden text-xs text-neutral-400 underline hover:text-white">Remove</button>
            </div>
          </div>
          <p class="rounded-lg border border-white/10 px-3 py-2 text-xs text-neutral-500 sm:col-span-2"><span class="font-semibold text-neutral-400">Privacy / Purpose Note:</span> Your submitted ID and selfie will be used by the CGEV Administrator to verify resident status, validate reservations, and resolve reservation-related concerns when necessary.</p>
        </fieldset>
      </div>

      <!-- Rate summary -->
      <aside class="flex flex-col border-t border-white/10 bg-[#212121] p-5 sm:p-8 md:border-l md:border-t-0">
        <p class="text-sm font-semibold text-white">Rate</p>
        <p class="mt-2 text-4xl font-semibold tracking-tight text-white tabular-nums" aria-live="polite"><span id="total">—</span></p>
        <ul id="breakdown" class="mt-4 space-y-2 text-sm text-neutral-400"></ul>
        <p class="mt-4 text-xs text-neutral-500">Daytime 8:00 AM to 6:00 PM, nighttime 6:00 PM to 10:00 PM. Court rates are charged per hour.</p>

        <!-- Hourly rate reference for the chosen amenity (filled by syncRate) -->
        <table class="mt-4 w-full text-left text-xs tabular-nums">
          <caption id="rate-table-title" class="mb-2 text-left text-sm font-semibold text-white"></caption>
          <thead class="text-neutral-500"><tr><th class="py-1 font-medium">Per hour</th><th class="whitespace-nowrap py-1 pl-3 text-right font-medium">Homeowner</th><th class="whitespace-nowrap py-1 pl-3 text-right font-medium">Non-member</th></tr></thead>
          <tbody id="rate-table" class="text-neutral-300"></tbody>
        </table>

        <div class="mt-5 space-y-2 text-xs text-neutral-400">
          <p><span class="font-semibold text-neutral-200">Reservation Fee:</span> Non-refundable. Required to secure advance reservations.</p>
          <p class="font-semibold text-neutral-200">Important Notes</p>
          <ol class="list-decimal space-y-1 pl-4">
            <li>Homeowners may use the court for free when it is not exclusively reserved. Reservations made to secure exclusive use of the court are subject to the applicable rental fee.</li>
            <li>Reservation fees apply to advance bookings and are non-refundable.</li>
            <li>Same-day reservations do not require a reservation fee.</li>
          </ol>
        </div>

        <div class="mt-8 md:mt-auto">
          <button id="submit" type="submit" class="h-12 w-full rounded-xl bg-linear-to-br from-blue-600 to-blue-400 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition active:scale-95 disabled:cursor-wait disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Submit reservation</button>
          <p class="mt-3 text-xs text-neutral-500">Reservations stay pending until the admin approves them.</p>
        </div>
      </aside>
    </form>

    <!-- Success (resources/templates/States/Success/SuccessState.html); data-play flips to true to run the animations -->
    <section id="done" hidden data-play="false" aria-live="polite"
      class="group mx-auto w-full max-w-xl rounded-2xl border border-white/10 bg-[#262626] px-5 pb-6 pt-8 shadow-2xl shadow-black/40 sm:px-9 sm:pb-8 sm:pt-10">
      <div class="flex flex-col items-center text-center">

        <!-- Check -->
        <div class="relative mb-5 grid size-[76px] place-items-center rounded-full bg-green-500/15 text-green-500">
          <span class="absolute inset-0 rounded-full opacity-0 ring-2 ring-green-500/40 motion-safe:group-data-[play=true]:animate-ring"></span>
          <svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path pathLength="1" d="M20 6 9 17l-5-5" class="[stroke-dasharray:1] motion-safe:group-data-[play=true]:animate-draw" />
          </svg>
        </div>

        <h1 class="text-3xl font-semibold tracking-tight text-white motion-safe:group-data-[play=true]:animate-rise [animation-delay:300ms]">Reservation submitted</h1>
        <p class="mt-2 max-w-sm text-neutral-400 motion-safe:group-data-[play=true]:animate-rise [animation-delay:360ms]">It is pending review. We emailed you the details and a private link to cancel if your plans change. Keep your reference number.</p>

        <!-- Summary (filled by script) -->
        <dl id="done-summary" class="mt-7 w-full rounded-xl border border-white/10 bg-white/5 px-5 py-1 text-left"></dl>

        <a id="again" href="<?= url('/reserve') ?>" class="mt-6 text-sm font-semibold text-blue-400 hover:underline motion-safe:group-data-[play=true]:animate-rise [animation-delay:820ms]">Make another reservation</a>
        <a id="cancel-link" href="<?= url('/cancel') ?>" class="mt-2 text-sm text-neutral-400 hover:underline motion-safe:group-data-[play=true]:animate-rise [animation-delay:860ms]">Need to cancel? Request cancellation</a>
      </div>
    </section>
  </main>

  <!-- Phone-only total + submit, always in reach while scrolling the form -->
  <div id="mobile-bar" class="fixed inset-x-0 bottom-0 z-40 flex items-center justify-between gap-3 border-t border-white/10 bg-[#262626] px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] md:hidden">
    <div class="min-w-0">
      <p class="text-xs text-neutral-400">Total</p>
      <p id="bar-total" class="text-xl font-semibold tracking-tight text-white tabular-nums" aria-hidden="true">—</p>
    </div>
    <button id="bar-submit" type="submit" form="reserve" class="h-11 shrink-0 rounded-xl bg-blue-600 px-5 text-sm font-semibold text-white disabled:cursor-wait disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Submit reservation</button>
  </div>

  <!-- Terms acknowledgement before submit (styled by partials/modal.php) -->
  <!-- Policy acceptance, required before every submit (acceptTerms below). Fee/rate tables copy the CGEV sheet; update them if /admin/rates changes. -->
  <dialog id="terms" class="cg-modal" data-type="success" aria-labelledby="terms-title" aria-describedby="terms-text">
    <h2 id="terms-title">CGEV Court Reservation &amp; Payment Policy</h2>
    <p id="terms-text">Please read and accept the policy before submitting your reservation.</p>
    <div class="terms-body" tabindex="0" role="region" aria-label="Policy text">
      <h3>1. Homeowner Court Use</h3>
      <ul><li>Homeowners may use the court free of charge when the court is available and has not been reserved.</li><li>No reservation is required for regular use when the court is available.</li><li>If a homeowner makes an advance reservation to secure exclusive use of the court, the applicable reservation fee and court rental fee will be charged.</li><li>Same-day bookings are not subject to a reservation fee.</li></ul>
      <h3>2. Advance Reservations</h3>
      <p>Advance reservations are made to secure exclusive use of the selected court, date, and time.</p>
      <p>Both homeowners and non-homeowners are required to pay the applicable reservation fee for advance bookings.</p>
      <h4>Reservation Fees</h4>
      <div class="terms-table"><table><thead><tr><th>Facility</th><th>Time</th><th>Homeowner</th><th>Non-Homeowner</th></tr></thead><tbody><tr><td>Pickleball Court</td><td>Daytime: 8:00 AM–6:00 PM</td><td>₱20</td><td>₱40</td></tr><tr><td>Pickleball Court</td><td>Nighttime: 6:00 PM–10:00 PM</td><td>₱50</td><td>₱60</td></tr><tr><td>Basketball Court</td><td>Daytime: 8:00 AM–6:00 PM</td><td>₱40</td><td>₱60</td></tr><tr><td>Basketball Court</td><td>Nighttime: 6:00 PM–10:00 PM</td><td>₱50</td><td>₱70</td></tr></tbody></table></div>
      <ul><li>The reservation fee is non-refundable.</li><li>The reservation fee is a separate booking fee and will not be deducted from the court rental fee.</li><li>The applicable court rental fee must also be paid to confirm and secure the reservation.</li></ul>
      <h3>3. Court Rental Rates</h3>
      <div class="terms-table"><table><thead><tr><th>Facility</th><th>Time</th><th>Homeowner Rate</th><th>Non-Homeowner Rate</th></tr></thead><tbody><tr><td>Pickleball Court</td><td>Daytime: 8:00 AM–6:00 PM</td><td>₱100/hour</td><td>₱200/hour</td></tr><tr><td>Pickleball Court</td><td>Nighttime: 6:00 PM–10:00 PM</td><td>₱250/hour</td><td>₱300/hour</td></tr><tr><td>Basketball Court</td><td>Daytime: 8:00 AM–6:00 PM</td><td>₱200/hour</td><td>₱300/hour</td></tr><tr><td>Basketball Court</td><td>Nighttime: 6:00 PM–10:00 PM</td><td>₱250/hour</td><td>₱350/hour</td></tr></tbody></table></div>
      <h3>4. Same-Day Booking</h3>
      <ul><li>No reservation fee is required for any same-day booking, whether the user is a homeowner or non-homeowner.</li><li>The applicable court rental fee must still be paid.</li><li>Payment should be made as soon as possible and before the scheduled reservation time.</li><li>Users are encouraged to complete payment immediately upon approval of the same-day reservation.</li><li>A same-day reservation is considered officially confirmed only after the required payment has been completed and verified by the CGEV Administrator.</li></ul>
      <h3>5. Payment to Confirm an Advance Reservation</h3>
      <ul><li>For advance bookings, the applicable reservation fee and court rental fee must be paid to confirm and secure the requested reservation date and time.</li><li>Submission of the reservation form does not automatically confirm or guarantee the requested schedule.</li><li>A reservation is officially confirmed only after the required payment has been completed and verified by the CGEV Administrator.</li><li>An unpaid reservation may be released and made available to other users.</li></ul>
      <h3>6. Cancellation &amp; Refunds</h3>
      <ul><li>If a confirmed reservation is cancelled, the court rental fee may be refunded, subject to the applicable cancellation conditions and approval by the CGEV Administrator.</li><li>The reservation fee is strictly non-refundable and will not be included in any rental refund.</li><li>For advance bookings, the reservation fee remains non-refundable even when the user cancels the reservation.</li><li>No-shows are not eligible for a refund of the court rental fee or reservation fee.</li><li>Cancellations made less than 24 hours before the scheduled reservation may be subject to additional cancellation restrictions.</li></ul>
      <h3>7. Court Closure / Cancellation by CGEV</h3>
      <p>If CGEV cancels a reservation due to severe weather, maintenance, safety concerns, community activities, emergencies, or other circumstances beyond the user's control, the CGEV Administrator may arrange an appropriate refund, credit, or rescheduling, as applicable.</p>
      <h3>8. Payment Verification</h3>
      <ul><li>After completing payment, the user must submit or reply with a clear copy or screenshot of the payment receipt.</li><li>The payment reference number, transaction date, and amount paid must be clearly visible.</li><li>The CGEV Administrator will verify the payment before marking the reservation as confirmed.</li></ul>
      <h3>9. Reservation Records &amp; Verification</h3>
      <p>CGEV may maintain reservation, payment, and verification records for administrative purposes, including:</p>
      <ul><li>Confirming the identity or resident status of the user;</li><li>Validating court reservations and payments;</li><li>Resolving reservation conflicts or disputes;</li><li>Verifying cancellations, refunds, and no-shows; and</li><li>Addressing future concerns related to the use or reservation of CGEV facilities.</li></ul>
      <h3>10. Reservation Priority</h3>
      <p>A court schedule shall be considered secured only upon administrator approval and completion of the required payment.</p>
      <p>A submitted reservation request without the required payment does not guarantee exclusive use of the court.</p>
      <p>CGEV reserves the right to modify, cancel, or reschedule reservations, when necessary, due to maintenance, safety concerns, community activities, emergencies, or other legitimate operational requirements.</p>
    </div>
    <label class="terms-accept">
      <input id="terms-ok" type="checkbox" /> I have read and accept the CGEV Court Reservation &amp; Payment Policy
    </label>
    <div class="cg-modal-actions">
      <button type="button" class="cg-btn cg-btn-ghost" data-v="cancel">Cancel</button>
      <button type="button" class="cg-btn cg-btn-main" data-v="ok" disabled>Accept &amp; submit</button>
    </div>
  </dialog>
  <style>
    #terms{width:min(44rem,calc(100% - 2rem));padding:1.75rem 1.5rem 1.25rem;text-align:left}
    #terms-text{margin-top:.35rem}
    #terms .terms-body{margin-top:1rem;max-height:min(55vh,32rem);overflow-y:auto;padding:0 1rem 1rem;border:1px solid #D9DFD2;border-radius:.75rem;background:#F7F5EF;font-size:.875rem;line-height:1.55}
    #terms .terms-body:focus-visible{outline:none;border-color:#718568;box-shadow:0 0 0 3px rgba(113,133,104,.25)}
    #terms h3{margin:1.1rem 0 .35rem;font-size:.95rem;font-weight:600;color:#26372A}
    #terms h4{margin:.75rem 0 .35rem;font-size:.85rem;font-weight:600;color:#26372A}
    #terms .terms-body p{margin:.35rem 0 0;font-size:.875rem;white-space:normal}
    #terms ul{margin:.35rem 0 0;padding-left:1.1rem;list-style:disc}
    #terms li+li{margin-top:.25rem}
    #terms .terms-table{margin-top:.5rem;overflow-x:auto}
    #terms table{width:100%;min-width:30rem;border-collapse:collapse;font-size:.8rem;background:#fff}
    #terms th,#terms td{padding:.4rem .55rem;border:1px solid #D9DFD2;text-align:left;vertical-align:top}
    #terms th{background:#EEF1E9;color:#26372A;font-weight:600}
    #terms .terms-accept{margin-top:1rem;display:flex;align-items:flex-start;gap:.6rem;font-weight:600;color:#26372A;cursor:pointer;line-height:1.4}
    #terms .terms-accept input{flex:none;margin-top:.15rem;width:1.1rem;height:1.1rem;accent-color:#C47A55}
  </style>

  <style type="text/tailwindcss">
    .field { @apply h-11 w-full rounded-lg border border-white/10 bg-[#1f1f1f] px-3 text-sm text-white placeholder:text-neutral-500 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 aria-invalid:border-red-500 disabled:opacity-50; }
    .err { @apply mt-1.5 min-h-4 text-xs text-red-400 empty:hidden; }
    .choice { @apply flex cursor-pointer items-center rounded-lg border border-white/10 bg-white/5 px-4 py-3 text-sm font-medium text-neutral-200 transition hover:border-blue-400/50 has-[input:checked]:border-blue-500 has-[input:checked]:bg-blue-500/15 has-[input:checked]:text-blue-300 has-[input:focus-visible]:outline-2 has-[input:focus-visible]:outline-offset-2 has-[input:focus-visible]:outline-blue-400 has-[input:disabled]:cursor-not-allowed has-[input:disabled]:opacity-40 has-[input:disabled]:hover:border-white/10; }
    /* Dropzone (resources/templates/Forms/Dropzone.html): button sits on the bottom edge */
    .zone { @apply relative rounded-xl border border-dashed border-white/20 bg-[#2e2e2e] px-6 pb-12 pt-6 text-center transition data-[active=true]:border-blue-500 data-[active=true]:bg-blue-500/10; }
    .pick { @apply absolute bottom-0 left-1/2 h-11 w-56 max-w-[calc(100%-2rem)] -translate-x-1/2 translate-y-1/2 rounded-full bg-blue-600 text-sm font-semibold text-white hover:bg-blue-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400; }
    .upload:has([aria-invalid=true]) .zone { @apply border-red-500; }
  </style>

  <script>
  // ---------- Rules from docs/amenity-reservation-spec.md ----------
  const RATES = <?= json_encode($rates, JSON_FORCE_OBJECT) ?>;   // from the rates table, edited at /admin/rates
  const NAMES = <?= json_encode(AMENITY_LABELS) ?>;
  const AMENITIES = [
    ['pickleball', 'Pickleball'],   // the court (1, 2 or both) is picked below the tiles
    ['basketball', 'Basketball Court'],
  ];
  const FIRST_START = 8, LAST_START = 21;  // open 8:00 AM, last start 9:00 PM
  const CLOSE_HOUR = 22;                   // closes 10:00 PM; keep in sync with app/config.php
  const MAX_HOURS = CLOSE_HOUR - FIRST_START; // no separate cap: a booking can run until closing
  const MAX_FILE = 5 * 1024 * 1024;
  const PH_MOBILE = /^(09\d{9}|\+639\d{9})$/;
  const ENDPOINT = '<?= url('/api/reserve') ?>';
  const AVAILABILITY = '<?= url('/api/availability') ?>';

  // Hour h (0-23) is "day" if 8 <= h < 18, otherwise "night"
  const isDay = h => h >= 8 && h < 18;

  function computeTotal(amenity, status, startHour, durationHours) {
    let total = 0;
    for (let i = 0; i < durationHours; i++) {
      const h = startHour + i;
      total += RATES[amenity][isDay(h) ? 'day' : 'night'][status];
    }
    return total;
  }
  // One-time, non-refundable fee to secure an advance booking, by the start hour's period; same-day bookings pay none
  const reservationFee = (amenity, status, startHour, sameDay) => sameDay ? 0 : RATES[amenity].fee[isDay(startHour) ? 'day' : 'night'][status];
  // CGEV rates sheet: basketball, non-member, 5 PM, 3 hours = 300 + 350 + 350, plus the 60 day fee (none same-day); skipped once an admin changes them
  if (RATES.basketball?.night.non_member === 350 && RATES.basketball.day.non_member === 300 && RATES.basketball.fee.day.non_member === 60)
    console.assert(computeTotal('basketball', 'non_member', 17, 3) + reservationFee('basketball', 'non_member', 17, false) === 1060
      && reservationFee('basketball', 'non_member', 17, true) === 0, 'rate example from the CGEV rates sheet');

  // ---------- UI ----------
  const $ = s => document.querySelector(s);
  const form = $('#reserve');
  const peso = n => n === 0 ? 'Free' : '₱' + n.toLocaleString('en-PH');
  const hourLabel = h => new Date(2000, 0, 1, h).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
  const localDate = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

  // A tile is bookable once any of its amenities has rates (pickleball -> pickleball_2, ...)
  const offered = id => Object.keys(RATES).some(k => k.startsWith(id));
  const opt = (key, label) => `<option value="${key}" ${offered(key) ? '' : 'disabled'}>${label}</option>`;
  // Amenity choices; ?amenity=basketball preselects one
  const wanted = new URLSearchParams(location.search).get('amenity')?.replace(/^pickleball.*/, 'pickleball');
  $('#amenities').innerHTML = AMENITIES.map(([id, label]) => {
    const ready = offered(id);
    return `<label class="choice flex-col gap-0.5 ${ready ? 'justify-center text-center' : '!items-start'}">
      <input type="radio" name="amenity" value="${id}" class="sr-only" ${ready ? '' : 'disabled'} ${id === (wanted === 'basketball' && offered(wanted) ? wanted : 'pickleball') ? 'checked' : ''} />
      <span>${label}</span>${ready ? '' : '<small class="text-xs font-normal text-neutral-500">Coming soon</small>'}
    </label>`;
  }).join('');

  form.querySelectorAll('[name=court]').forEach(r => { r.disabled = !(r.value in RATES); });

  const durIn = $('#durationHours'), dateIn = $('#reservationDate'), startIn = $('#startTime');
  const daysEl = $('#days'), slotsEl = $('#slots');

  const val = name => form.elements[name]?.value ?? '';
  // What gets booked: the pickleball tile plus its court choice, or the tile itself
  const amenity = () => ({ pickleball: val('court') })[val('amenity')] ?? val('amenity');
  const startHour = () => val('startTime') ? parseInt(val('startTime'), 10) : null;

  // ---------- Calendar + start-time slots (resources/templates/Forms/BookASession.html) ----------
  const SLOT_HOURS = Array.from({ length: CLOSE_HOUR - FIRST_START + 1 }, (_, i) => FIRST_START + i); // 8 AM to 10 PM (last one is end-only)
  const today = new Date(); today.setHours(0, 0, 0, 0);
  const lastDay = new Date(today.getFullYear(), today.getMonth() + 3, today.getDate()); // book up to 3 months ahead
  let view = new Date(today.getFullYear(), today.getMonth(), 1);                       // month on screen
  const pickedDate = () => val('reservationDate') ? new Date(val('reservationDate') + 'T00:00') : null;
  const bookable = d => d >= today && d <= lastDay;
  const longDate = d => d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });

  const dayBase = 'relative aspect-square rounded-full text-sm font-medium tabular-nums transition duration-200 motion-reduce:transition-none ' +
    'enabled:text-neutral-100 enabled:hover:bg-blue-500/15 disabled:cursor-default disabled:text-neutral-600 ' +
    'aria-pressed:bg-blue-600 aria-pressed:text-white aria-pressed:shadow-lg aria-pressed:shadow-blue-600/30 aria-pressed:hover:bg-blue-600 ' +
    'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-400';

  function drawCalendar() {
    const y = view.getFullYear(), m = view.getMonth(), picked = pickedDate();
    $('#month').textContent = view.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
    const lead = (new Date(y, m, 1).getDay() + 6) % 7;             // Monday-first offset
    const count = new Date(y, m + 1, 0).getDate();
    let html = '<span></span>'.repeat(lead);
    for (let n = 1; n <= count; n++) {
      const d = new Date(y, m, n), ok = bookable(d), sel = picked && +picked === +d;
      html += `<button type="button" data-d="${n}" ${ok ? '' : 'disabled'} aria-pressed="${!!sel}" aria-label="${longDate(d)}"
        class="${dayBase} ${+d === +today ? 'ring-1 ring-inset ring-blue-400/50' : ''}">${n}${ok && !sel ? '<i class="absolute bottom-1.5 left-1/2 size-1 -translate-x-1/2 rounded-full bg-blue-400"></i>' : ''}</button>`;
    }
    daysEl.innerHTML = html;
    $('#prev').disabled = view <= new Date(today.getFullYear(), today.getMonth(), 1);
    $('#next').disabled = view >= new Date(lastDay.getFullYear(), lastDay.getMonth(), 1);
  }

  const slotClass = 'h-10 rounded-xl border border-white/10 bg-white/5 text-[13px] font-semibold tabular-nums text-neutral-200 transition ' +
    'hover:border-blue-400/50 hover:text-blue-300 disabled:border-transparent disabled:bg-white/[.03] disabled:text-neutral-600 disabled:line-through disabled:hover:text-neutral-600 ' +
    'data-range:border-blue-500/30 data-range:bg-blue-500/10 data-range:text-blue-300 ' +
    'aria-pressed:border-blue-500 aria-pressed:bg-blue-600 aria-pressed:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400';

  // Two-step pick: 1st click = start time, 2nd click = end time (up to MAX_HOURS later, no later than closing).
  // Clicking an earlier time while choosing the end starts over from that time.
  // shortcut: already-booked slots aren't greyed out yet, needs an availability endpoint (spec section 6 "Conflicts")
  // Hours already taken (pending or approved) for the chosen amenity + date, from availability.php
  let takenHours = new Set(), bookedKey = '', bookedLoading = false;

  async function loadBooked() {
    const key = `${amenity()}|${val('reservationDate')}`;
    if (!val('reservationDate') || !(amenity() in RATES) || key === bookedKey) return;
    bookedKey = key;
    bookedLoading = true;
    drawSlots();
    try {
      const res = await fetch(`${AVAILABILITY}?amenity=${encodeURIComponent(amenity())}&date=${encodeURIComponent(val('reservationDate'))}`);
      const body = await res.json();
      if (key !== bookedKey) return; // a newer request took over
      takenHours = new Set(body.booked.flatMap(b => Array.from({ length: b.hours }, (_, i) => b.start + i)));
    } catch {
      if (key !== bookedKey) return;
      takenHours = new Set();      // the server still rejects overlaps on submit
      bookedKey = '';          // try again next time
    }
    bookedLoading = false;
    drawSlots();
    refresh();
  }

  function drawSlots() {
    const picked = pickedDate();
    if (!picked) {
      $('#slot-date').textContent = 'Pick a date first';
      $('#slot-hint').textContent = '';
      slotsEl.innerHTML = '';
      return;
    }
    const isToday = +picked === +today, nowHour = new Date().getHours();
    const canStart = h => h <= LAST_START && !(isToday && h <= nowHour) && !takenHours.has(h);
    // An end time is fine only if every hour from the start up to it is free
    const canEnd = (s, h) => h > s && h - s <= MAX_HOURS && Array.from({ length: h - s }, (_, i) => s + i).every(x => !takenHours.has(x));
    if (startHour() !== null && !canStart(startHour())) { startIn.value = ''; durIn.value = ''; }
    if (startHour() !== null && val('durationHours') && !canEnd(startHour(), startHour() + +val('durationHours'))) durIn.value = '';

    const s = startHour(), d = +val('durationHours'), end = d ? s + d : null;
    const choosingEnd = s !== null && !d;
    $('#slot-date').textContent = longDate(picked);
    $('#slot-hint').textContent = bookedLoading ? 'Checking available times…'
      : s === null ? 'Select a start time'
      : choosingEnd ? `Start ${hourLabel(s)}. Now select an end time`
      : `${hourLabel(s)} to ${hourLabel(end)}, ${d} ${d === 1 ? 'hour' : 'hours'}`;

    slotsEl.innerHTML = SLOT_HOURS.map(h => {
      const ok = !bookedLoading && (choosingEnd && h > s ? canEnd(s, h) : canStart(h));
      const role = h === s ? 'Start' : h === end ? 'End' : '';
      const taken = takenHours.has(h);
      return `<button type="button" data-h="${h}" ${ok ? '' : 'disabled'} aria-pressed="${!!role}" ${end && h > s && h < end ? 'data-range' : ''} ${taken ? 'data-taken' : ''}
        aria-label="${role ? role + ' ' : ''}${hourLabel(h)}${taken ? ', booked' : ''}" title="${taken ? 'Already booked' : ''}" class="${slotClass}">${hourLabel(h)}</button>`;
    }).join('');
  }

  daysEl.addEventListener('click', e => {
    const b = e.target.closest('[data-d]');
    if (!b || b.disabled) return;
    dateIn.value = localDate(new Date(view.getFullYear(), view.getMonth(), +b.dataset.d));
    drawCalendar(); drawSlots(); refresh(); loadBooked();
    daysEl.querySelector(`[data-d="${b.dataset.d}"]`).focus();
  });

  // Arrow keys move between available dates
  daysEl.addEventListener('keydown', e => {
    const b = e.target.closest('[data-d]');
    const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
    if (!b || !step) return;
    e.preventDefault();
    let n = +b.dataset.d + step, t;
    while ((t = daysEl.querySelector(`[data-d="${n}"]`)) && t.disabled) n += step;
    t?.focus();
  });

  slotsEl.addEventListener('click', e => {
    const b = e.target.closest('[data-h]');
    if (!b || b.disabled) return;
    const h = +b.dataset.h, s = startHour();
    if (s !== null && !val('durationHours') && h > s) durIn.value = h - s;   // 2nd click: end time
    else { startIn.value = `${String(h).padStart(2, '0')}:00`; durIn.value = ''; } // 1st click: start time
    drawSlots(); refresh();
    slotsEl.querySelector(`[data-h="${h}"]`).focus();
  });

  $('#prev').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() - 1, 1); drawCalendar(); });
  $('#next').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() + 1, 1); drawCalendar(); });

  function syncPurpose() {
    const basketball = val('amenity') === 'basketball';
    $('#court-group').hidden = val('amenity') !== 'pickleball';
    $('#basketball-photos').hidden = !basketball;
    $('#purpose-group').hidden = !basketball;
    $('#purpose-other-wrap').hidden = !(basketball && val('purpose') === 'Others');
    // Valid ID instructions follow Resident status; none show until one is picked
    document.querySelectorAll('#validId-help [data-status]').forEach(p => { p.hidden = p.dataset.status !== val('residentStatus'); });
  }

  function syncRate() {
    const a = amenity(), status = val('residentStatus'), s = startHour(), d = +val('durationHours');
    const list = $('#breakdown');
    const ref = RATES[a];
    $('#rate-table-title').textContent = ref ? `${NAMES[a]} rates` : '';
    $('#rate-table').innerHTML = ref ? [['Day', ref.day], ['Night', ref.night], ['Reservation fee, day', ref.fee.day], ['Reservation fee, night', ref.fee.night]].map(([k, r]) =>
      `<tr class="border-t border-white/10"><td class="py-1.5">${k}</td><td class="py-1.5 text-right">${peso(r.homeowner)}</td><td class="py-1.5 text-right">${peso(r.non_member)}</td></tr>`).join('') : '';
    if (!(a in RATES) || !status || s === null || !d) {
      $('#total').textContent = '—';
      list.innerHTML = '<li>Choose your status, start time and duration to see the rate.</li>';
      return;
    }
    let day = 0;
    for (let i = 0; i < d; i++) if (isDay(s + i)) day++;
    const night = d - day, r = RATES[a];
    const sameDay = val('reservationDate') === localDate(new Date());
    const fee = reservationFee(a, status, s, sameDay);
    $('#total').textContent = peso(computeTotal(a, status, s, d) + fee);
    list.innerHTML =
      (day ? `<li class="flex justify-between gap-2"><span>${day} day ${day === 1 ? 'hour' : 'hours'} × ${peso(r.day[status])}</span><span class="text-neutral-200">${peso(day * r.day[status])}</span></li>` : '') +
      (night ? `<li class="flex justify-between gap-2"><span>${night} night ${night === 1 ? 'hour' : 'hours'} × ${peso(r.night[status])}</span><span class="text-neutral-200">${peso(night * r.night[status])}</span></li>` : '') +
      `<li class="flex justify-between gap-2"><span>Reservation fee${sameDay ? ' (same-day)' : ', non-refundable'}</span><span class="text-neutral-200">${sameDay ? 'None' : peso(fee)}</span></li>`;
  }

  // ---------- Files: type, size, preview, remove ----------
  const FILE_RULES = {
    validId: { types: ['image/jpeg', 'image/png', 'application/pdf'], ext: /\.(jpe?g|png|pdf)$/i, label: 'JPG, PNG or PDF' },
    selfie:  { types: ['image/jpeg', 'image/png'], ext: /\.(jpe?g|png)$/i, label: 'JPG or PNG' },
  };

  function fileError(name) {
    const f = form.elements[name].files[0], rule = FILE_RULES[name];
    if (!f) return 'Please attach a file.';
    if (!rule.types.includes(f.type) || !rule.ext.test(f.name)) return `Only ${rule.label} files are accepted.`;
    if (f.size > MAX_FILE) return 'File is larger than 5 MB.';
    return '';
  }

  document.querySelectorAll('.upload').forEach(box => {
    const zone = box.querySelector('.zone'), input = box.querySelector('input'), preview = box.querySelector('.preview'),
          hint = box.querySelector('.hint'), remove = box.querySelector('.remove');
    let url = null;
    function show() {
      if (url) { URL.revokeObjectURL(url); url = null; }
      const f = input.files[0];
      preview.replaceChildren();
      preview.classList.toggle('hidden', !f);
      hint.classList.toggle('hidden', !!f);
      remove.classList.toggle('hidden', !f);
      if (f) {
        if (f.type.startsWith('image/')) {
          url = URL.createObjectURL(f);
          const img = Object.assign(document.createElement('img'), { src: url, alt: '' });
          img.className = 'mx-auto max-h-28 rounded-lg object-contain';
          preview.append(img);
        }
        const name = document.createElement('p');
        name.className = 'mt-2 truncate text-sm text-green-400';
        name.textContent = `${f.name} (${(f.size / 1024 / 1024).toFixed(1)} MB)`;
        preview.append(name);
      }
      if (touched) check(input.name);
    }
    box.querySelector('.pick').addEventListener('click', () => input.click());
    input.addEventListener('change', show);
    remove.addEventListener('click', () => { input.value = ''; show(); box.querySelector('.pick').focus(); });

    // Drag and drop: one file per box, the first one dropped is kept
    ['dragenter', 'dragover'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); zone.dataset.active = 'true'; }));
    ['dragleave', 'drop'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); zone.dataset.active = 'false'; }));
    zone.addEventListener('drop', e => {
      const f = e.dataTransfer.files[0];
      if (!f) return;
      const dt = new DataTransfer();
      dt.items.add(f);
      input.files = dt.files;
      show();
    });
  });

  // ---------- Validation ----------
  const CHECKS = {
    fullName: () => val('fullName').trim() ? '' : 'Please enter your full name.',
    email: () => !val('email').trim() ? 'Please enter your email.'
      : form.elements.email.validity.typeMismatch ? 'Please enter a valid email.' : '',
    contactNo: () => !val('contactNo').trim() ? 'Please enter your contact number.'
      : PH_MOBILE.test(val('contactNo').replace(/[\s-]/g, '')) ? '' : 'Use a PH mobile number like 09XXXXXXXXX or +639XXXXXXXXX.',
    address: () => val('address').trim() ? '' : 'Please enter your address.',
    residentStatus: () => val('residentStatus') ? '' : 'Please choose your resident status.',
    reservationDate: () => !val('reservationDate') ? 'Please pick a date.'
      : val('reservationDate') < localDate(new Date()) ? 'The date cannot be in the past.' : '',
    startTime: () => val('startTime') ? '' : 'Please choose a start time.',
    durationHours: () => !val('durationHours') ? (val('startTime') ? 'Please choose an end time.' : '')
      : startHour() + +val('durationHours') > CLOSE_HOUR ? 'This runs past closing time (10:00 PM).' : '',
    purpose: () => val('amenity') !== 'basketball' || val('purpose') ? '' : 'Please choose a purpose.',
    purposeOther: () => val('amenity') !== 'basketball' || val('purpose') !== 'Others' || val('purposeOther').trim() ? '' : 'Please specify the purpose.',
    validId: () => fileError('validId'),
    selfie: () => fileError('selfie'),
  };

  let touched = false; // show errors live only after the first submit attempt

  function check(name) {
    const msg = CHECKS[name]();
    document.querySelector(`.err[data-for="${name}"]`).textContent = msg;
    const el = form.elements[name];
    (el instanceof RadioNodeList ? [...el] : [el]).forEach(e => e.setAttribute('aria-invalid', !!msg));
    return !msg;
  }

  function refresh() {
    syncPurpose();
    syncRate();
    if (touched) Object.keys(CHECKS).forEach(check);
  }
  form.addEventListener('input', refresh);
  form.addEventListener('change', e => { if (e.target.name === 'amenity' || e.target.name === 'court') loadBooked(); });

  // Hidden date/time inputs can't take focus: send it to the calendar or slots instead
  const focusTarget = {
    reservationDate: () => daysEl.querySelector('button:enabled'),
    startTime: () => slotsEl.querySelector('button:enabled') || daysEl.querySelector('[aria-pressed=true]'),
    durationHours: () => slotsEl.querySelector('button:enabled:not([aria-pressed=true])'),
    validId: () => $('#validId').closest('.upload').querySelector('.pick'),
    selfie: () => $('#selfie').closest('.upload').querySelector('.pick'),
  };

  form.addEventListener('submit', async e => {
    e.preventDefault();
    touched = true;
    drawSlots();
    const bad = Object.keys(CHECKS).filter(n => !check(n));
    if (bad.length) {
      await modal(bad.length === 1 ? document.querySelector(`.err[data-for="${bad[0]}"]`).textContent : 'Please fix the highlighted fields.', { type: 'danger', title: 'Check your details' });
      const el = form.elements[bad[0]];
      (focusTarget[bad[0]]?.() || (el instanceof RadioNodeList ? el[0] : el))?.focus();
      return;
    }
    if (!await acceptTerms()) return;

    // Server re-validates, re-computes the total and checks availability (spec section 8)
    const data = new FormData(form);
    data.set('contactNo', val('contactNo').replace(/[\s-]/g, ''));
    data.set('amenity', amenity());
    data.delete('court');
    if (val('amenity') !== 'basketball') { data.delete('purpose'); data.delete('purposeOther'); }
    else if (val('purpose') !== 'Others') data.delete('purposeOther');

    const btns = [$('#submit'), $('#bar-submit')];
    btns.forEach(b => b.disabled = true);
    try {
      const res = await fetch(ENDPOINT, { method: 'POST', body: data });
      const body = await res.json().catch(() => ({}));
      if (res.status === 409) { bookedKey = ''; loadBooked(); } // someone took the slot meanwhile: show it as booked
      if (!res.ok) throw new Error(body.error || 'We could not submit your reservation. Please try again.');
      // A 200 that isn't our JSON (host error or security page) saved nothing: never show it as submitted
      if (!body.reference) throw new Error('We could not confirm your reservation. Please reload the page and try again.');
      showDone(body.reference, body.cancelUrl);
    } catch (err) {
      modal(err instanceof TypeError ? 'Network error. Please check your connection and try again.' : err.message, { type: 'danger', title: 'Reservation not submitted' });
    } finally {
      btns.forEach(b => b.disabled = false);
    }
  });

  // Resolves true only when "I Understand" is ticked and Submit is pressed
  const terms = $('#terms'), termsOk = $('#terms-ok'), termsSubmit = terms.querySelector('[data-v=ok]');
  terms.querySelectorAll('.cg-btn').forEach(b => b.addEventListener('click', () => terms.close(b.dataset.v)));
  terms.addEventListener('click', e => { if (e.target === terms) terms.close('cancel'); });
  termsOk.addEventListener('change', () => { termsSubmit.disabled = !termsOk.checked; termsSubmit.style.opacity = termsOk.checked ? 1 : .5; });
  const acceptTerms = () => new Promise(resolve => {
    termsOk.checked = false; termsSubmit.disabled = true; termsSubmit.style.opacity = .5;
    terms.returnValue = 'cancel';
    terms.addEventListener('close', () => resolve(terms.returnValue === 'ok' && termsOk.checked), { once: true });
    terms.showModal();
  });

  // ---------- Phone total bar: mirrors the summary total, hides while the real Submit button is visible ----------
  const barTotal = $('#bar-total'), mobileBar = $('#mobile-bar');
  new MutationObserver(() => { barTotal.textContent = $('#total').textContent; })
    .observe($('#total'), { childList: true, characterData: true, subtree: true });
  new IntersectionObserver(([e]) => {
    mobileBar.toggleAttribute('data-off', e.isIntersecting);
    mobileBar.inert = e.isIntersecting;
  }).observe($('#submit'));

  // ---------- Success screen ----------
  function showDone(reference, cancelUrl) {
    if (cancelUrl) $('#cancel-link').href = cancelUrl;
    const s = startHour(), d = +val('durationHours');
    const date = new Date(val('reservationDate') + 'T00:00');
    const booked = { reference, amenity: NAMES[amenity()], date, s, d,
      when: `${date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })}, ${hourLabel(s)} – ${hourLabel(s + d)}` };
    const rows = [
      ['Reference', reference || '—'],
      ['Amenity', booked.amenity],
      ['When', booked.when],
      ['Duration', `${d} ${d === 1 ? 'hour' : 'hours'}`],
      ['Rate', $('#total').textContent],
      ['Status', 'Pending review'],
    ];
    const list = $('#done-summary');
    list.innerHTML = rows.map(([k], i) => `
      <div class="flex items-center justify-between gap-4 border-b border-white/10 py-3 last:border-b-0 motion-safe:group-data-[play=true]:animate-rise" style="animation-delay:${420 + i * 50}ms">
        <dt class="text-sm text-neutral-400">${k}</dt>
        <dd class="text-right text-sm font-semibold ${k === 'Reference' ? 'font-mono text-[13px] text-white' : k === 'Status' ? 'text-amber-300' : 'text-white'}"></dd>
      </div>`).join('');
    list.querySelectorAll('dd').forEach((dd, i) => dd.textContent = rows[i][1]);

    form.hidden = true;
    const done = $('#done');
    done.hidden = false;
    done.dataset.play = 'false';
    void done.offsetWidth; // restart the animations
    done.dataset.play = 'true';
    done.scrollIntoView({ block: 'start' });
    $('#again').focus({ preventScroll: true });
  }

  drawCalendar();
  drawSlots();
  refresh();
  </script>
<?php require ROOT . '/resources/views/partials/modal.php'; ?>
</body>
</html>
