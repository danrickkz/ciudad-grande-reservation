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
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight text-white">Failed emails</h1>
        <p class="mt-2 max-w-3xl text-neutral-400">Emails that could not be sent. A retry sends the email as the reservation is <em>now</em>: a payment email gets a new pay link and a fresh deadline,
          and an email that no longer fits (for example a payment email for a reservation that was since cancelled) is skipped instead of sent.</p>
      </div>
      <?php if ($tab === 'failed' && $failedCount): ?>
      <form method="post" action="<?= $self ?>" data-confirm-title="Retry all failed emails?" data-confirm="Sends up to <?= RETRY_BATCH ?> at a time, oldest first. Payment emails get a fresh deadline." data-confirm-label="Retry all">
        <?= $hidden('retry_all') ?>
        <button class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold shadow-lg shadow-blue-600/25 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Retry all (<?= $failedCount ?>)</button>
      </form>
      <?php endif ?>
    </div>

    <nav class="flex gap-2" aria-label="Email status">
      <?php foreach (['failed' => "Failed ($failedCount)", 'done' => 'Sent or skipped'] as $key => $label): $on = $key === $tab; ?>
      <a href="<?= $self . ($key === 'done' ? '?show=done' : '') ?>" <?= $on ? 'aria-current="page"' : '' ?>
         class="inline-flex h-9 items-center rounded-full border px-4 text-sm font-semibold <?= $on ? 'border-transparent bg-linear-to-br from-blue-600 to-blue-400' : 'border-white/10 text-neutral-300 hover:bg-white/5' ?>"><?= e($label) ?></a>
      <?php endforeach ?>
    </nav>

    <section class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]" aria-label="Emails">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[56rem] text-left text-sm">
          <thead class="text-xs text-neutral-500">
            <tr><th class="px-5 py-3 font-medium">First failed</th><th class="px-3 py-3 font-medium">Email</th><th class="px-3 py-3 font-medium">To</th>
              <th class="px-3 py-3 font-medium">Reservation</th><th class="px-3 py-3 font-medium"><?= $tab === 'failed' ? 'Error' : 'Result' ?></th><th class="px-3 py-3 text-right font-medium">Tries</th>
              <th class="px-5 py-3 text-right font-medium"><span class="sr-only">Actions</span></th></tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <?php foreach ($rows as $m): ?>
            <tr class="align-top hover:bg-white/[.03]">
              <td class="whitespace-nowrap px-5 py-3 text-neutral-300"><?= $when($m['created_at']) ?></td>
              <td class="px-3 py-3 font-semibold text-white"><?= e(KIND_LABELS[$m['kind']] ?? $m['kind']) ?></td>
              <td class="px-3 py-3"><span class="block text-neutral-200"><?= e((string)$m['to_name']) ?></span><span class="text-xs text-neutral-500"><?= e($m['to_email']) ?></span></td>
              <td class="px-3 py-3 font-mono text-[13px]"><?php if ($m['reference']): ?><a href="<?= url('/admin/reservations/view') . '?id=' . (int)$m['reservation_id'] ?>" class="text-neutral-400 hover:text-blue-300 hover:underline"><?= e($m['reference']) ?></a><?php else: ?>—<?php endif ?></td>
              <td class="max-w-80 px-3 py-3 text-xs leading-5">
                <?php if ($tab === 'failed'): ?>
                <span class="text-red-300"><?= e((string)$m['error']) ?></span><span class="block text-neutral-500">Last try <?= $when($m['last_attempt_at']) ?></span>
                <?php else: ?>
                <span class="rounded-full px-2 py-0.5 font-semibold <?= $m['status'] === 'sent' ? 'bg-green-500/15 text-green-400' : 'bg-white/10 text-neutral-400' ?>"><?= $m['status'] === 'sent' ? 'Sent' : 'Skipped' ?></span>
                <span class="mt-1 block text-neutral-400"><?= $when($m['resolved_at']) ?><?= $m['resolved_by_name'] ? ' · ' . e($m['resolved_by_name']) : ($m['status'] === 'sent' ? ' · sent again by the site' : '') ?></span>
                <?php if ($m['note']): ?><span class="block text-neutral-300"><?= e($m['note']) ?></span><?php endif ?>
                <?php endif ?>
              </td>
              <td class="px-3 py-3 text-right tabular-nums text-neutral-300"><?= (int)$m['attempts'] ?></td>
              <td class="px-5 py-3">
                <?php if ($tab === 'failed'): ?>
                <div class="flex justify-end gap-1.5">
                  <form method="post" action="<?= $self ?>" data-confirm-title="Dismiss this email?" data-confirm="It will not be sent or retried. Contact the guest another way if needed." data-confirm-label="Dismiss">
                    <?= $hidden('dismiss', (int)$m['id']) ?>
                    <button class="h-8 rounded-lg border border-white/10 px-3 text-xs font-semibold text-neutral-300 hover:bg-white/5 active:scale-95">Dismiss</button>
                  </form>
                  <form method="post" action="<?= $self ?>">
                    <?= $hidden('retry', (int)$m['id']) ?>
                    <button class="h-8 rounded-lg bg-blue-500/15 px-3 text-xs font-semibold text-blue-300 hover:bg-blue-500/25 active:scale-95">Retry</button>
                  </form>
                </div>
                <?php endif ?>
              </td>
            </tr>
            <?php endforeach ?>
            <?php if (!$rows): ?>
            <tr><td colspan="7" class="px-5 py-10 text-center text-neutral-500"><?= $tab === 'failed' ? 'No failed emails. Everything was sent.' : 'Nothing here yet.' ?></td></tr>
            <?php endif ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
