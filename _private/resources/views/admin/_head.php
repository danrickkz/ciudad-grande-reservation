<?php
// Shared <head>, theme and top bar (ui-navbar, user menu) for every signed-in admin page. Needs $admin and $title.
// Pages end with _menu.php, which adds the flash / confirm modal (partials/modal.php).
if (!isset($admin, $title)) { http_response_code(404); exit; } // not a page of its own
// ui-badge tone per reservation status
$tone = ['pending' => 'warning', 'approved' => 'info', 'paid' => 'success', 'late' => 'warning', 'rejected' => 'danger', 'cancelled' => 'neutral', 'cancel_requested' => 'danger'];
$hourText = fn(int $h) => date('g:i A', mktime($h, 0));
$pesoText = fn(float $n) => $n > 0 ? '₱' . number_format($n) : 'Free';
// Tap-to-open help next to a page title: an (i) button and its popover (placed under the button by _menu.php).
// $html is markup written in the page itself, never user input.
$info = function (string $label, string $html): string {
    static $n = 0;
    $id = 'info-' . ++$n;
    return '<button type="button" class="info-btn" popovertarget="' . $id . '" aria-label="' . e($label) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg></button>'
        . '<span popover id="' . $id . '" class="info-pop" role="note"><b>' . e($label) . '</b>' . $html . '</span>';
};
// Navbar links as [route, label]. Auditors only get Audit; staff get everything but Audit, Rates and Users.
$navLinks = $admin['is_auditor'] ? [['/admin/audit', 'Audit']] : [
    ['/admin', 'Dashboard'], ['/admin/approvals', 'Approvals'], ['/admin/reservations', 'Schedule'], ['/admin/reservations/all', 'All reservations'],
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
<?php require __DIR__ . '/_theme.php'; ?>
</head>
<!-- Fixed frame: the navbar stays put and only #page scrolls (closed in _menu.php), so the scrollbar starts under the
     navbar and its reserved gutter keeps every page the same width, scrollbar or not -->
<body class="flex h-dvh flex-col overflow-hidden bg-background font-sans text-foreground antialiased">


  <ui-navbar inline label="Admin" class="z-30 flex-none border-b border-border" style="--ui-navbar-max-width:80rem">
    <a slot="brand" href="<?= url($admin['is_auditor'] ? '/admin/audit' : '/admin') ?>" class="flex items-center gap-2 text-sm font-semibold text-foreground sm:mr-4" aria-label="Ciudad Grande">
      <img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" class="size-7 object-contain">
      <span class="max-sm:hidden">Ciudad Grande</span>
    </a>
    <button slot="actions" type="button" id="theme-toggle" class="btn btn-ghost btn-icon" aria-label="Switch to dark mode">
      <svg class="dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
      <svg class="hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2m-7.07-14.93 1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
    </button>
    <ui-menu slot="actions" align="end" id="user-menu">
      <ui-button slot="trigger" variant="ghost">
        <ui-avatar size="sm" name="<?= e($admin['name'] ?: $admin['email']) ?>"></ui-avatar>
        <span class="hidden flex-col text-left text-sm leading-tight sm:flex"><?= e($admin['name'] ?: $admin['email']) ?><small class="text-xs font-normal text-muted-foreground"><?= e(ROLES[$admin['role']] ?? 'Staff') ?></small></span>
        <svg width="16" height="16" class="text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </ui-button>
      <?php if (!$admin['is_auditor']): ?><ui-menu-item value="<?= url('/reserve') ?>">New reservation</ui-menu-item><?php endif ?>
      <ui-menu-item value="<?= url('/') ?>">Public site</ui-menu-item>
      <ui-menu-item value="logout">Log out</ui-menu-item>
    </ui-menu>
    <?php foreach ($navLinks as [$route, $label]): ?>
    <ui-navbar-link href="<?= url($route) ?>"<?= $route === $navCurrent ? ' active' : '' ?>><?= e($label) ?></ui-navbar-link>
    <?php endforeach ?>
  </ui-navbar>
  <div id="page" class="min-h-0 flex-1 overflow-y-auto [scrollbar-gutter:stable]">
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
    // Light / dark toggle, saved for every admin page (read before paint in _theme.php)
    const themeBtn = document.getElementById('theme-toggle'), root = document.documentElement;
    const labelTheme = () => themeBtn.setAttribute('aria-label', root.dataset.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
    labelTheme();
    themeBtn.addEventListener('click', () => {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('admin-theme', root.dataset.theme); } catch {}
      labelTheme();
    });
    // User menu: items carry a URL, or "logout" (a POST, so it goes through the hidden form)
    document.getElementById('user-menu').addEventListener('select', e => {
      if (e.detail.value === 'logout') document.getElementById('logout-form').submit();
      else location.href = e.detail.value;
    });
  </script>
