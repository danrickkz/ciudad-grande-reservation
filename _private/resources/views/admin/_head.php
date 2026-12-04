<?php
// Shared <head>, theme and top bar for the list/detail admin pages. Needs $admin and $title. (Flash messages open as a modal: partials/modal.php.)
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
$hourText = fn(int $h) => date('g:i A', mktime($h, 0));
$pesoText = fn(float $n) => $n > 0 ? '₱' . number_format($n) : 'Free';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex" />
  <title><?= e($title) ?> · Ciudad Grande Admin</title>
  <link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>">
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
    body>header{background:rgba(247,245,239,.8);backdrop-filter:blur(10px);border-color:var(--sand)!important;position:sticky;top:0;z-index:30}
    body>header>a{font-weight:600!important;font-size:1.125rem}
    main h1{font-size:clamp(2.25rem,5vw,3.5rem)!important;line-height:1.05!important;letter-spacing:-.04em!important;font-weight:600!important}
    [class*="from-blue-600"]{color:#fff!important}
  </style>
</head>
<body class="min-h-screen bg-[#141414] text-neutral-300">

  <header class="flex h-16 items-center gap-3 border-b border-white/10 px-6 pr-36">
    <a href="<?= url(!empty($admin['is_auditor']) ? '/admin/audit' : '/admin') ?>" class="flex items-center gap-2.5 font-semibold text-white">
      <img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" class="size-8 object-contain">
      Ciudad Grande
      <span class="rounded-full bg-blue-500/15 px-2 py-0.5 text-xs font-semibold text-blue-300"><?= e(ROLES[$admin['role'] ?? ''] ?? 'Admin') ?></span>
    </a>
    <?php if ($n = failed_mail_count()): ?>
    <a href="<?= url('/admin/emails') ?>" class="ml-auto rounded-full bg-red-500/15 px-3 py-1 text-xs font-semibold text-red-300 hover:bg-red-500/25"><?= $n ?> failed email<?= $n === 1 ? '' : 's' ?></a>
    <?php endif ?>
  </header>

