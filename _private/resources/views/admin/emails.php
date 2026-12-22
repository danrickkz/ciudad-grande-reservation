<?php
// /admin/emails: emails that could not be sent (table mail_failures, filled by app/reservation-mail.php).
// Retry one, retry all (up to RETRY_BATCH per click, so the page stays under the host's time limit), or dismiss.
// A retry sends the email as the reservation is now, and skips it when it is no longer needed (app/mail-retry.php).
// Admins and staff only.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_staff();
require ROOT . '/app/db.php';

const RETRY_BATCH = 10;
const KIND_LABELS = [
    'received' => 'Reservation received', 'payment' => 'Payment needed', 'confirmed' => 'Reservation confirmed', 'cancelled' => 'Cancelled by admin',
    'guest_cancelled' => 'Guest cancelled', 'cancel_requested' => 'Cancellation requested', 'cancel_approved' => 'Cancellation approved',
    'cancel_denied' => 'Cancellation not approved', 'link' => 'Cancellation link', 'admin_cancel_request' => 'Admin notice: cancel request',
    'admin_cancelled' => 'Admin notice: guest cancelled', 'updated' => 'Reservation updated',
];
$self = url('/admin/emails');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = function (bool $ok, string $text) use ($self): never {
        $_SESSION['flash'] = ['ok' => $ok, 'text' => $text];
        header('Location: ' . $self, true, 303);
        exit;
    };
    if (!csrf_ok($_POST['csrf'] ?? null)) $done(false, 'Your session expired. Reload the page and try again.');
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'dismiss') {
        $q = $conn->prepare("UPDATE mail_failures SET status = 'skipped', note = 'Dismissed by admin', resolved_at = NOW(), resolved_by = ? WHERE id = ? AND status = 'failed'");
        $q->bind_param('ii', $admin['id'], $id);
        $q->execute();
        $done(true, 'Dismissed. It will not be retried.');
    }
    if ($action !== 'retry' && $action !== 'retry_all') $done(false, 'Unknown action.');

    require ROOT . '/app/mailer.php';
    require ROOT . '/app/reservation-mail.php';
    require ROOT . '/app/mail-retry.php';
    @set_time_limit(120);
    if ($action === 'retry') {
        $q = $conn->prepare("SELECT * FROM mail_failures WHERE id = ? AND status = 'failed'");
        $q->bind_param('i', $id);
        $q->execute();
        $f = $q->get_result()->fetch_assoc();
        if (!$f) $done(false, 'That email was already retried or dismissed.');
        $res = retry_mail_failure($conn, $f, $admin['id']);
        $done($res['result'] !== 'failed', ['sent' => 'Sent. ', 'skipped' => 'Not sent: ', 'failed' => ''][$res['result']] . $res['text']);
    }
    // Retry all: oldest first, one batch per click
    $rows = $conn->query("SELECT * FROM mail_failures WHERE status = 'failed' ORDER BY created_at, id LIMIT " . RETRY_BATCH)->fetch_all(MYSQLI_ASSOC);
    $count = ['sent' => 0, 'skipped' => 0, 'failed' => 0];
    foreach ($rows as $f) $count[retry_mail_failure($conn, $f, $admin['id'])['result']]++;
    $left = (int)$conn->query("SELECT COUNT(*) FROM mail_failures WHERE status = 'failed'")->fetch_row()[0];
    $done($count['failed'] === 0, "Sent {$count['sent']}, skipped {$count['skipped']} (no longer needed), still failing {$count['failed']}."
        . ($left > $count['failed'] ? " $left still in the list: click Retry all again." : ''));
}

$tab = ($_GET['show'] ?? '') === 'done' ? 'done' : 'failed';
$failedCount = (int)$conn->query("SELECT COUNT(*) FROM mail_failures WHERE status = 'failed'")->fetch_row()[0];
$rows = $conn->query("SELECT m.*, r.reference, a.full_name AS resolved_by_name FROM mail_failures m
    LEFT JOIN reservations r ON r.id = m.reservation_id LEFT JOIN admins a ON a.id = m.resolved_by
    WHERE " . ($tab === 'failed' ? "m.status = 'failed' ORDER BY m.created_at DESC, m.id DESC" : "m.status <> 'failed' ORDER BY m.resolved_at DESC, m.id DESC LIMIT 100"))->fetch_all(MYSQLI_ASSOC);
$when = fn(?string $dt) => $dt ? e(date('M j, g:i A', strtotime($dt))) : '—';
$hidden = fn(string $action, int $id = 0) => '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="' . $action . '">'
    . ($id ? '<input type="hidden" name="id" value="' . $id . '">' : '');

$title = 'Failed emails';
require __DIR__ . '/_head.php';
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">
    <ui-page-header>
      <span slot="heading">Failed emails <?= $info('How retrying works', '<p>A retry sends the email as the reservation is <em>now</em>:</p><ul><li>A payment email gets a new pay link and a fresh deadline.</li><li>An email that no longer fits (for example a payment email for a reservation that was since cancelled) is skipped instead of sent.</li></ul>') ?></span>
      Emails that could not be sent.
      <?php if ($tab === 'failed' && $failedCount): ?>
      <form slot="actions" method="post" action="<?= $self ?>" data-confirm-title="Retry all failed emails?" data-confirm="Sends up to <?= RETRY_BATCH ?> at a time, oldest first. Payment emails get a fresh deadline." data-confirm-label="Retry all">
        <?= $hidden('retry_all') ?>
        <ui-button type="submit">Retry all (<?= $failedCount ?>)</ui-button>
      </form>
      <?php endif ?>
    </ui-page-header>

    <nav class="inline-flex h-9 w-fit flex-wrap items-center rounded-lg bg-muted p-[3px] text-muted-foreground" aria-label="Email status">
      <?php foreach (['failed' => "Failed ($failedCount)", 'done' => 'Sent or skipped'] as $key => $label): $on = $key === $tab; ?>
      <a href="<?= $self . ($key === 'done' ? '?show=done' : '') ?>" <?= $on ? 'aria-current="page"' : '' ?>
         class="inline-flex h-[calc(100%-1px)] items-center gap-1.5 rounded-md border border-transparent px-3 text-sm font-medium whitespace-nowrap transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 <?= $on ? 'bg-background text-foreground shadow-sm dark:border-border dark:bg-muted' : 'hover:text-foreground' ?>"><?= e($label) ?></a>
      <?php endforeach ?>
    </nav>

    <?php
    $columns = [
        ['key' => 'created', 'label' => 'First failed', 'muted' => true],
        ['key' => 'kind', 'label' => 'Email'],
        ['key' => 'to', 'label' => 'To', 'sub' => 'email'],
        ['key' => 'reference', 'label' => 'Reservation', 'type' => 'link', 'href' => 'view'],
        ['key' => 'result', 'label' => $tab === 'failed' ? 'Error' : 'Result', 'type' => 'slot'],
        ['key' => 'tries', 'label' => 'Tries', 'type' => 'number'],
        ...($tab === 'failed' ? [['key' => 'actions', 'label' => 'Actions', 'type' => 'slot', 'align' => 'end']] : []),
    ];
    $tableRows = array_map(fn($m) => [
        'id' => (int)$m['id'], 'created' => $m['created_at'] ? date('M j, g:i A', strtotime($m['created_at'])) : '—',
        'kind' => KIND_LABELS[$m['kind']] ?? $m['kind'], 'to' => (string)$m['to_name'], 'email' => $m['to_email'],
        'reference' => $m['reference'] ?? '—', 'view' => $m['reference'] ? url('/admin/reservations/view') . '?id=' . (int)$m['reservation_id'] : null,
        'tries' => (int)$m['attempts'],
    ], $rows);
    ?>
    <ui-table label="Emails" plain responsive columns="<?= e(json_encode($columns)) ?>" rows="<?= e(json_encode($tableRows)) ?>">
      <span slot="empty"><?= $tab === 'failed' ? 'No failed emails. Everything was sent.' : 'Nothing here yet.' ?></span>
      <?php foreach ($rows as $m): $id = (int)$m['id']; ?>
      <span slot="<?= $id ?>.result" class="block max-w-80 text-xs leading-5">
        <?php if ($tab === 'failed'): ?>
        <span class="text-destructive"><?= e((string)$m['error']) ?></span><span class="block text-muted-foreground">Last try <?= $when($m['last_attempt_at']) ?></span>
        <?php else: ?>
        <ui-badge tone="<?= $m['status'] === 'sent' ? 'success' : 'neutral' ?>" pill><?= $m['status'] === 'sent' ? 'Sent' : 'Skipped' ?></ui-badge>
        <span class="mt-1 block text-muted-foreground"><?= $when($m['resolved_at']) ?><?= $m['resolved_by_name'] ? ' · ' . e($m['resolved_by_name']) : ($m['status'] === 'sent' ? ' · sent again by the site' : '') ?></span>
        <?php if ($m['note']): ?><span class="block"><?= e($m['note']) ?></span><?php endif ?>
        <?php endif ?>
      </span>
      <?php if ($tab === 'failed'): ?>
      <div slot="<?= $id ?>.actions" class="flex flex-wrap justify-end gap-1.5">
        <form method="post" action="<?= $self ?>" data-confirm-title="Dismiss this email?" data-confirm="It will not be sent or retried. Contact the guest another way if needed." data-confirm-label="Dismiss">
          <?= $hidden('dismiss', $id) ?>
          <ui-button type="submit" size="sm" variant="secondary">Dismiss</ui-button>
        </form>
        <form method="post" action="<?= $self ?>">
          <?= $hidden('retry', $id) ?>
          <ui-button type="submit" size="sm">Retry</ui-button>
        </form>
      </div>
      <?php endif ?>
      <?php endforeach ?>
    </ui-table>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
