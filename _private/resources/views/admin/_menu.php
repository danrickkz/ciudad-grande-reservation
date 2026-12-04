<?php
// Full-screen menu (resources/templates/Navigation/FullScreen.html), included at the end of every admin page.
// Needs $admin from require_admin().
if (!isset($admin)) { http_response_code(404); exit; } // not a page of its own
// Auditors only get the Audit page; admins get everything; staff get everything but Audit, Rates and Users
// "Failed emails" shows how many are waiting
$failedMail = failed_mail_count();
$menu = $admin['is_auditor'] ? [[url('/admin/audit'), 'Audit'], [url('/'), 'Public site']] : [
    [url('/admin'), 'Dashboard'], [url('/admin/approvals'), 'Approvals'], [url('/admin/reservations'), 'Schedule'], [url('/admin/reservations/all'), 'All reservations'],
    [url('/admin/emails'), 'Failed emails' . ($failedMail ? " ($failedMail)" : '')],
    ...($admin['is_admin'] ? [[url('/admin/audit'), 'Audit'], [url('/admin/rates'), 'Rates'], [url('/admin/users'), 'Users']] : []), [url('/reserve'), 'New reservation'], [url('/'), 'Public site']];
$linkSpan = 'flex translate-y-[110%] items-baseline gap-4 text-5xl font-semibold tracking-tighter text-white transition-transform duration-[560ms] ease-[cubic-bezier(.32,.72,0,1)] motion-reduce:transition-none group-data-[open=true]/menu:translate-y-0 group-data-[open=true]/menu:delay-[calc(var(--i)*60ms+160ms)] sm:text-7xl';
?>
  <!-- Menu button: stays above the overlay so it can turn into "Close" -->
  <button id="menu-btn" type="button" aria-expanded="false" aria-controls="menu-overlay"
    class="group fixed right-5 top-3 z-50 flex h-10 items-center gap-2.5 rounded-full bg-white/10 px-4 text-sm font-semibold text-white transition-colors duration-300 hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400 aria-expanded:bg-white/20">
    <span id="menu-label">Menu</span>
    <span class="relative h-2.5 w-4" aria-hidden="true">
      <i class="absolute inset-x-0 top-0.5 h-0.5 rounded-full bg-current transition-transform duration-[600ms] ease-[cubic-bezier(.22,1,.36,1)] motion-reduce:transition-none group-aria-expanded:translate-y-[3px] group-aria-expanded:rotate-45"></i>
      <i class="absolute inset-x-0 top-[7px] h-0.5 rounded-full bg-current transition-transform duration-[600ms] ease-[cubic-bezier(.22,1,.36,1)] motion-reduce:transition-none group-aria-expanded:-translate-y-[3px] group-aria-expanded:-rotate-45"></i>
    </span>
  </button>

  <!-- Overlay: clip-path wipe down, 640ms -->
  <div id="menu-overlay" inert role="dialog" aria-label="Main menu"
    class="group/menu fixed inset-0 z-40 grid content-center gap-1 bg-linear-to-br from-blue-600 to-blue-400 px-8 pb-6 pt-20 [clip-path:inset(0_0_100%_0)] transition-[clip-path] duration-[640ms] ease-[cubic-bezier(.32,.72,0,1)] motion-reduce:transition-none data-[open=true]:[clip-path:inset(0_0_0_0)] sm:px-16">

    <!-- Links: each slides up out of its own mask, 60ms apart, after a 160ms delay -->
    <?php foreach ($menu as $i => [$href, $label]): ?>
    <a href="<?= e($href) ?>" class="block overflow-hidden py-1">
      <span style="--i:<?= $i ?>" class="<?= $linkSpan ?>"><em class="text-sm font-medium not-italic tracking-wider opacity-70"><?= sprintf('%02d', $i + 1) ?></em><?= e($label) ?></span>
    </a>
    <?php endforeach ?>
    <form method="post" action="<?= url('/admin/logout') ?>" class="overflow-hidden py-1">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button type="submit" class="block text-left">
        <span style="--i:<?= count($menu) ?>" class="<?= $linkSpan ?>"><em class="text-sm font-medium not-italic tracking-wider opacity-70"><?= sprintf('%02d', count($menu) + 1) ?></em>Log out</span>
      </button>
    </form>
    <p class="mt-6 text-sm text-white/70">Signed in as <?= e($admin['email']) ?> · <?= e(ROLES[$admin['role']] ?? 'Staff') ?></p>
  </div>

  <script>
    const btn = document.getElementById('menu-btn');
    const label = document.getElementById('menu-label');
    const overlay = document.getElementById('menu-overlay');

    function setOpen(open) {
      overlay.dataset.open = open;
      overlay.inert = !open;                       // links can't be tabbed to while closed
      btn.setAttribute('aria-expanded', open);
      label.textContent = open ? 'Close' : 'Menu';
      document.body.style.overflow = open ? 'hidden' : '';
    }

    btn.addEventListener('click', () => setOpen(overlay.dataset.open !== 'true'));
    overlay.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', e => e.key === 'Escape' && setOpen(false));
  </script>
  <?php require ROOT . '/resources/views/partials/modal.php'; ?>
