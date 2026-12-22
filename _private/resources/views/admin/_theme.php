<?php
// <head> assets shared by every admin page and the sign-in page: Geist, the shadcn-style theme (css/admin-theme.css),
// the component library, Tailwind with shadcn's colour names, and light / dark mode before first paint.
if (!defined('ROOT')) { http_response_code(404); exit; } // not a page of its own
?>
  <link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@400..700&family=Geist+Mono:wght@400..600&display=swap">
  <link rel="stylesheet" href="<?= url('/css/admin-theme.css') ?>?v=<?= @filemtime(dirname(ROOT) . '/css/admin-theme.css') ?: 1 ?>"><!-- ?v: a new file after each deploy, never a cached old one -->
  <script>
    // Saved choice (theme toggle in _head.php), else the device setting
    (() => {
      let t = null;
      try { t = localStorage.getItem('admin-theme'); } catch {}
      document.documentElement.dataset.theme = t === 'light' || t === 'dark' ? t : matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    })();
  </script>
  <script type="module" src="<?= url('/assets/vendor/ui/ui.js') ?>"></script>
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.11"></script>
  <!-- `inline`: classes read the raw tokens, so text slotted into ui-* tags can't pick up the library's own --color-* values -->
  <style type="text/tailwindcss">
    @custom-variant dark (&:where([data-theme=dark], [data-theme=dark] *));
    @theme inline {
      --font-sans: Geist, ui-sans-serif, system-ui, sans-serif;
      --font-mono: "Geist Mono", ui-monospace, monospace;
      --color-background: var(--background);
      --color-foreground: var(--foreground);
      --color-card: var(--card);
      --color-muted: var(--muted);
      --color-muted-foreground: var(--muted-foreground);
      --color-accent: var(--accent);
      --color-border: var(--border);
      --color-primary: var(--primary);
      --color-primary-foreground: var(--primary-foreground);
      --color-destructive: var(--destructive);
      --color-success: var(--success);
      --color-warning: var(--warning);
      --color-info: var(--info);
      --color-ring: var(--ring);
      --radius-sm: calc(var(--radius) - 4px);
      --radius-md: calc(var(--radius) - 2px);
      --radius-lg: var(--radius);
      --radius-xl: calc(var(--radius) + 4px);
    }
    @layer components {
      /* shadcn <Button> looks for plain links and native buttons (ui-button covers form submits) */
      .btn { @apply inline-flex h-9 shrink-0 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium whitespace-nowrap transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50 [&_svg]:size-4 [&_svg]:shrink-0; }
      .btn-sm { @apply h-8 gap-1.5 px-3; }
      .btn-icon { @apply size-9 px-0; }
      .btn-primary { @apply bg-primary text-primary-foreground hover:bg-primary/90; }
      .btn-outline { @apply border border-border bg-background shadow-xs hover:bg-accent dark:bg-muted/30 dark:hover:bg-muted/60; }
      .btn-ghost { @apply hover:bg-accent; }
      .btn-destructive { @apply bg-destructive text-white hover:bg-destructive/90; }
      .link { @apply font-medium underline-offset-4 hover:underline; }
      /* shadcn <Card> for plain markup */
      .card { @apply rounded-xl border border-border bg-card text-foreground shadow-xs; }
    }
  </style>
