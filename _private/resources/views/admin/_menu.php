<?php
// End of every admin page: toasts (window.toast, also used for the flash message), the confirm modal and paging
// for server-side lists. (Navigation is the ui-navbar in _head.php.)
if (!isset($admin)) { http_response_code(404); exit; } // not a page of its own
$toast = $flash ?? $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$flash = false; // shown as a toast below instead of partials/modal.php's dialog
?>
  </div><!-- #page, opened in _head.php -->
<?php require ROOT . '/resources/views/partials/modal.php'; ?>
<section class="toaster" aria-label="Notifications" aria-live="polite"></section>
<script>
  // Sonner-style toast: toast('Saved.') or toast('Could not save.', { type: 'danger' }). Errors stay until closed.
  window.toast = (text, { type = 'success' } = {}) => {
    const icon = type === 'danger'
      ? '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>'
      : '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>';
    const t = Object.assign(document.createElement('div'), { className: 'toast', role: type === 'danger' ? 'alert' : 'status' });
    t.dataset.type = type;
    t.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icon}</svg><p></p>`
      + '<button type="button" aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>';
    t.querySelector('p').textContent = text;
    const close = () => { t.dataset.leaving = ''; setTimeout(() => t.remove(), 200); };
    t.querySelector('button').addEventListener('click', close);
    document.querySelector('.toaster').append(t);
    if (type !== 'danger') setTimeout(close, 4000);
  };
<?php if ($toast): ?>
  toast(<?= json_encode((string)$toast['text'], JSON_HEX_TAG) ?>, { type: <?= json_encode($toast['ok'] ? 'success' : 'danger') ?> });
<?php endif ?>

  // Info popovers ($info in _head.php): open under their (i) button, kept inside the screen; scrolling closes them
  document.querySelectorAll('.info-pop').forEach(p => p.addEventListener('toggle', e => {
    if (e.newState !== 'open') return;
    const b = document.querySelector(`[popovertarget="${p.id}"]`).getBoundingClientRect();
    p.style.left = Math.max(8, Math.min(b.left, innerWidth - p.offsetWidth - 8)) + 'px';
    p.style.top = Math.min(b.bottom + 8, innerHeight - p.offsetHeight - 8) + 'px';
  }));
  addEventListener('scroll', () => document.querySelectorAll('.info-pop:popover-open').forEach(p => p.hidePopover()), { passive: true, capture: true }); // capture: #page scrolls, not the window
  // <ui-pagination data-server>: pages come from the server, so reload with ?page=N, keeping the filters
  document.querySelectorAll('ui-pagination[data-server]').forEach(p => p.addEventListener('page-change', e => {
    const u = new URL(location.href);
    u.searchParams.set('page', e.detail.page);
    location.href = u;
  }));
</script>
