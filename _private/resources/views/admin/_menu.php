<?php
// End of every admin page: the flash / confirm modal, and paging for server-side lists. (Navigation is the ui-navbar in _head.php.)
if (!isset($admin)) { http_response_code(404); exit; } // not a page of its own
require ROOT . '/resources/views/partials/modal.php';
?>
<script>
  // <ui-pagination data-server>: pages come from the server, so reload with ?page=N, keeping the filters
  document.querySelectorAll('ui-pagination[data-server]').forEach(p => p.addEventListener('page-change', e => {
    const u = new URL(location.href);
    u.searchParams.set('page', e.detail.page);
    location.href = u;
  }));
</script>
