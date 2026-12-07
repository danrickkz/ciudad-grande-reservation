<?php
// Shared <head>, theme and top bar (ui-navbar, user menu) for every signed-in admin page. Needs $admin and $title.
// Pages end with _menu.php, which adds the flash / confirm modal (partials/modal.php).
if (!isset($admin, $title)) { http_response_code(404); exit; } // not a page of its own
// ui-badge tone per reservation status
$tone = ['pending' => 'warning', 'approved' => 'info', 'paid' => 'success', 'late' => 'warning', 'rejected' => 'danger', 'cancelled' => 'neutral', 'cancel_requested' => 'danger'];
$hourText = fn(int $h) => date('g:i A', mktime($h, 0));
$pesoText = fn(float $n) => $n > 0 ? '₱' . number_format($n) : 'Free';
// Navbar links as [route, label]. Auditors only get Audit; staff get everything but Audit, Rates and Users.
$failedMail = failed_mail_count();
$navLinks = $admin['is_auditor'] ? [['/admin/audit', 'Audit']] : [
    ['/admin', 'Dashboard'], ['/admin/approvals', 'Approvals'], ['/admin/reservations', 'Schedule'], ['/admin/reservations/all', 'All reservations'],
    ['/admin/emails', 'Failed emails' . ($failedMail ? " ($failedMail)" : '')],
    ...($admin['is_admin'] ? [['/admin/audit', 'Audit'], ['/admin/rates', 'Rates'], ['/admin/users', 'Users']] : [])];
// A reservation's own pages sit under All reservations (auditors open them from Audit)
$navCurrent = in_array($path, ['/admin/reservations/view', '/admin/reservations/edit'], true) ? ($admin['is_auditor'] ? '/admin/audit' : '/admin/reservations/all') : $path;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex" />
  <title><?= e($title) ?> · Ciudad Grande Admin</title>
  <link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>">
  <link rel="stylesheet" href="<?= url('/css/admin-theme.css') ?>">
  <script type="module" src="<?= url('/assets/vendor/ui/ui.js') ?>"></script>
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.11"></script>
  <!-- Same theme as dashboard.php: white = forest text, blue = terracotta -->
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
      --color-amber-200: #8A5A14;
      --color-amber-300: #A66A1F;
      --color-red-300: #B4443C;
      --color-red-400: #B4443C;
      --color-green-400: #4E7A55;
    }
  </style>
  <style>
    body{background:linear-gradient(180deg,var(--off),var(--pale) 60%,var(--light))!important;background-attachment:fixed!important;color:#4F5C4C!important}
    [class*="bg-[#262626]"]{background:#fff!important;border-color:var(--sand)!important;box-shadow:0 1px 2px rgba(38,55,42,.06),0 8px 24px rgba(38,55,42,.06)}
    [class*="bg-[#1f1f1f]"]{background:var(--off)!important}
    /* Content slotted into ui-* tags inherits the library's own --color-* values, so the white/neutral/blue
       remaps above do not reach it: style slotted content with var(--ui-*) instead (text-[var(--ui-muted)]). */
    main h1{font-size:clamp(2.25rem,5vw,3.5rem)!important;line-height:1.05!important;letter-spacing:-.04em!important;font-weight:600!important}
    [class*="from-blue-600"]{color:#fff!important}
  </style>
</head>
<body class="min-h-screen bg-[#141414] text-neutral-300">


  <ui-navbar variant="tabs" label="Admin" style="--ui-navbar-max-width:80rem;position:sticky;top:0;z-index:30">
    <a slot="brand" href="<?= url($admin['is_auditor'] ? '/admin/audit' : '/admin') ?>" class="flex items-center gap-2.5 text-lg font-semibold text-[var(--ui-text)]">
      <img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" class="size-8 object-contain">
      Ciudad Grande
    </a>
    <?php if ($failedMail): ?>
    <a slot="actions" href="<?= url('/admin/emails') ?>" class="rounded-full focus-visible:outline-2 focus-visible:outline-[var(--ui-primary)]"><ui-badge tone="danger" pill size="md"><?= $failedMail ?> failed email<?= $failedMail === 1 ? '' : 's' ?></ui-badge></a>
    <?php endif ?>
    <ui-menu slot="actions" align="end" id="user-menu">
      <ui-button slot="trigger" variant="ghost">
        <ui-avatar size="sm" name="<?= e($admin['name'] ?: $admin['email']) ?>"></ui-avatar>
        <span class="hidden flex-col text-left leading-tight sm:flex"><?= e($admin['name'] ?: $admin['email']) ?><small class="font-normal text-[var(--ui-muted)]"><?= e(ROLES[$admin['role']] ?? 'Staff') ?></small></span>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </ui-button>
      <?php if (!$admin['is_auditor']): ?><ui-menu-item value="<?= url('/reserve') ?>">New reservation</ui-menu-item><?php endif ?>
      <ui-menu-item value="<?= url('/') ?>">Public site</ui-menu-item>
      <ui-menu-item value="logout">Log out</ui-menu-item>
    </ui-menu>
    <?php foreach ($navLinks as [$route, $label]): ?>
    <ui-navbar-link href="<?= url($route) ?>"<?= $route === $navCurrent ? ' active' : '' ?>><?= e($label) ?></ui-navbar-link>
    <?php endforeach ?>
  </ui-navbar>
  <form id="logout-form" method="post" action="<?= url('/admin/logout') ?>" hidden><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"></form>
  <script>
    // ui-button submits with requestSubmit(), which leaves out its name/value. Copy them into the form first, as a native
    // submit button would (e.g. Verify / Flag on the audit form). Capture on document runs before ui-button's own handler.
    document.addEventListener('click', e => {
      const b = e.target.closest?.('ui-button[type=submit][name]'), f = b?.closest('form');
      if (!f || b.disabled) return;
      let i = f.querySelector('input[data-submitter]');
      if (!i) { i = Object.assign(document.createElement('input'), { type: 'hidden' }); i.dataset.submitter = ''; f.append(i); }
      i.name = b.getAttribute('name'); i.value = b.getAttribute('value') ?? '';
    }, true);
    // User menu: items carry a URL, or "logout" (a POST, so it goes through the hidden form)
    document.getElementById('user-menu').addEventListener('select', e => {
      if (e.detail.value === 'logout') document.getElementById('logout-form').submit();
      else location.href = e.detail.value;
    });
  </script>
