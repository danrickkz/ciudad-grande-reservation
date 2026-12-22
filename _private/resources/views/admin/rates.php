<?php
// Hourly rates and one-time reservation fees per amenity (the rates table). Leaving a row blank removes its rates, which makes that amenity "Coming soon".
// New rates apply to new bookings only; saved reservations keep the total they were booked at.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_full_admin();
require ROOT . '/app/db.php';
require ROOT . '/app/rates.php';

const RATE_COLS = ['day_homeowner' => 'Day · Homeowner', 'day_non_member' => 'Day · Non-member', 'night_homeowner' => 'Night · Homeowner', 'night_non_member' => 'Night · Non-member',
    'fee_day_homeowner' => 'Fee day · Homeowner', 'fee_day_non_member' => 'Fee day · Non-member', 'fee_night_homeowner' => 'Fee night · Homeowner', 'fee_night_non_member' => 'Fee night · Non-member'];
$errors = [];
$posted = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) {
        $_SESSION['flash'] = ['ok' => false, 'text' => 'Your session expired. Reload the page and try again.'];
        header('Location: ' . url('/admin/rates'), true, 303);
        exit;
    }
    $posted = is_array($_POST['rates'] ?? null) ? $_POST['rates'] : [];
    $rows = [];
    foreach (AMENITY_LABELS as $key => $name) {
        $vals = array_map(fn($c) => trim((string)($posted[$key][$c] ?? '')), array_keys(RATE_COLS));
        if (implode('', $vals) === '') continue; // blank row = not offered
        foreach ($vals as $v) {
            if (!preg_match('/^\d{1,6}$/', $v)) { $errors[$key] = "$name: enter a whole peso amount (0 for free) in every column, or leave the whole row blank."; continue 2; }
        }
        $rows[$key] = array_map('intval', $vals);
    }
    if (!$errors) {
        $conn->begin_transaction();
        $conn->query('DELETE FROM rates');
        $ins = $conn->prepare('INSERT INTO rates (amenity, ' . implode(', ', array_keys(RATE_COLS)) . ') VALUES (?' . str_repeat(', ?', count(RATE_COLS)) . ')');
        foreach ($rows as $key => $vals) {
            $ins->bind_param('s' . str_repeat('i', count($vals)), $key, ...$vals);
            $ins->execute();
        }
        $conn->commit();
        $_SESSION['flash'] = ['ok' => true, 'text' => 'Rates saved. They apply to new reservations.'];
        header('Location: ' . url('/admin/rates'), true, 303);
        exit;
    }
}

// What each input shows: what was just posted (after an error), else the saved rate
$saved = array_column($conn->query('SELECT * FROM rates')->fetch_all(MYSQLI_ASSOC), null, 'amenity');
$value = fn(string $key, string $col) => (string)($posted !== null ? ($posted[$key][$col] ?? '') : ($saved[$key][$col] ?? ''));

if ($errors) $flash = ['ok' => false, 'text' => "Rates not saved.\n" . implode("\n", $errors)];

$title = 'Rates';
require __DIR__ . '/_head.php';
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">
    <ui-page-header>
      <span slot="heading">Rates <?= $info('How rates work', '<ul><li>Rates are pesos per hour. Day is 8:00 AM – 6:00 PM, night is after 6:00 PM.</li><li>The reservation fee is charged once per booking, by the period the booking starts in, and is waived for same-day bookings.</li><li>Enter 0 for free. Leave a whole row blank to show that amenity as “Coming soon”.</li><li>Changes apply to new reservations only.</li></ul>') ?></span>
      Pesos per hour and the reservation fee, per amenity.
    </ui-page-header>

    <form method="post" action="<?= url('/admin/rates') ?>" class="space-y-4">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <?php foreach (AMENITY_LABELS as $key => $name): ?>
      <ui-card<?= isset($errors[$key]) ? ' tone="danger"' : '' ?>>
        <span slot="heading"><?= e($name) ?></span>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <?php foreach (RATE_COLS as $col => $label): ?>
          <ui-input type="number" inputmode="numeric" name="rates[<?= e($key) ?>][<?= $col ?>]" label="<?= e($label) ?>" value="<?= e($value($key, $col)) ?>"<?= isset($errors[$key]) ? ' status="error"' : '' ?>></ui-input>
          <?php endforeach ?>
        </div>
        <?php if (isset($errors[$key])): ?><p class="mt-3 text-sm text-destructive"><?= e($errors[$key]) ?></p><?php endif ?>
      </ui-card>
      <?php endforeach ?>
      <div class="flex justify-end">
        <ui-button type="submit">Save rates</ui-button>
      </div>
    </form>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
