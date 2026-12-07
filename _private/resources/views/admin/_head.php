<?php
// Shared <head>, theme and top bar (ui-navbar) for the list/detail admin pages. Needs $admin and $title. (Flash messages open as a modal: partials/modal.php.)
if (!isset($admin, $title)) { http_response_code(404); exit; } // not a page of its own
$pill = [
    'pending'   => 'bg-amber-500/15 text-amber-300',
    'approved'  => 'bg-sky-500/15 text-sky-300',      // waiting for payment
    'paid'      => 'bg-green-500/15 text-green-400',
    'late'      => 'bg-orange-500/15 text-orange-300',
    'rejected'  => 'bg-red-500/15 text-red-400',
    'cancelled' => 'bg-white/10 text-neutral-400',
    'cancel_requested' => 'bg-red-500/15 text-red-300',
];
// ui-badge tone per status (ui-table / ui-badge)
$tone = ['pending' => 'warning', 'approved' => 'info', 'paid' => 'success', 'late' => 'warning', 'rejected' => 'danger', 'cancelled' => 'neutral', 'cancel_requested' => 'danger'];
$hourText = fn(int $h) => date('g:i A', mktime($h, 0));
$pesoText = fn(float $n) => $n > 0 ? '₱' . number_format($n) : 'Free';
$hasNavbar = true; // _menu.php then skips the full-screen menu
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex" />
  <title><?= e($title) ?> · Ciudad Grande Admin</title>
  <link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>">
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
      --color-amber-300: #A66A1F;
      --color-red-300: #B4443C;
      --color-red-400: #B4443C;
      --color-green-400: #4E7A55;
    }
  </style>
  <style>
    :root{--off:#F7F5EF;--pale:#EEF1E9;--light:#DCE4D5;--sand:#E9E3D6;--forest:#26372A}
    body{background:linear-gradient(180deg,var(--off),var(--pale) 60%,var(--light))!important;background-attachment:fixed!important;color:#4F5C4C!important}
    [class*="bg-[#262626]"]{background:#fff!important;border-color:var(--sand)!important;box-shadow:0 1px 2px rgba(38,55,42,.06),0 8px 24px rgba(38,55,42,.06)}
    [class*="bg-[#1f1f1f]"]{background:var(--off)!important}
    /* component-library theme (assets/vendor/ui, built by _private/tools/build-ui.sh).
       Content slotted into ui-* tags inherits the library's own --color-* values, so the white/neutral/blue
       remaps above do not reach it: style slotted content with var(--ui-*) instead (text-[var(--ui-muted)]). */
    :root{--ui-primary:#C47A55;--ui-primary-hover:#A85F40;--ui-border:var(--sand);--ui-surface:#fff;--ui-text:var(--forest);--ui-muted:#806A59;
      --ui-success:#4E7A55;--ui-warning:#A66A1F;--ui-danger:#B4443C;--ui-info:#3F6E8C;--ui-radius:.75rem}
    ui-navbar,ui-table,ui-pagination,ui-input,ui-select,ui-button,ui-badge{display:block}
    ui-badge,ui-button{display:inline-block}
    :is(ui-navbar,ui-table,ui-pagination,ui-input,ui-select,ui-button,ui-badge):not(:defined){visibility:hidden}
    main h1{font-size:clamp(2.25rem,5vw,3.5rem)!important;line-height:1.05!important;letter-spacing:-.04em!important;font-weight:600!important}
    [class*="from-blue-600"]{color:#fff!important}
  </style>
</head>
<body class="min-h-screen bg-[#141414] text-neutral-300">


  <ui-navbar label="Admin" style="position:sticky;top:0;z-index:30">
    <a slot="brand" href="<?= url(!empty($admin['is_auditor']) ? '/admin/audit' : '/admin') ?>" class="flex items-center gap-2.5 text-lg font-semibold text-[var(--ui-text)]">
      <img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" class="size-8 object-contain">
      Ciudad Grande
      <ui-badge tone="primary" pill><?= e(ROLES[$admin['role'] ?? ''] ?? 'Admin') ?></ui-badge>
    </a>
    <?php if ($n = failed_mail_count()): ?>
    <a slot="actions" href="<?= url('/admin/emails') ?>"><ui-badge tone="danger" pill size="md"><?= $n ?> failed email<?= $n === 1 ? '' : 's' ?></ui-badge></a>
    <?php endif ?>
    <form slot="actions" method="post" action="<?= url('/admin/logout') ?>" class="flex items-center gap-3">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <span class="hidden text-sm text-[var(--ui-muted)] md:inline"><?= e($admin['email']) ?></span>
      <ui-button type="submit" variant="ghost" size="sm">Log out</ui-button>
    </form>
    <?php foreach (require __DIR__ . '/_links.php' as [$route, $label]): ?>
    <ui-navbar-link href="<?= url($route) ?>"<?= $route === $path ? ' active' : '' ?>><?= e($label) ?></ui-navbar-link>
    <?php endforeach ?>
  </ui-navbar>

