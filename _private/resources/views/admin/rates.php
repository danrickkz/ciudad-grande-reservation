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
    <div>
      <h1 class="text-3xl font-semibold tracking-tight text-white">Rates</h1>
      <p class="mt-2 max-w-2xl text-neutral-400">Rates are pesos per hour. The reservation fee is charged once per booking, by the period the booking starts in, and is waived for same-day bookings. Day is 8:00 AM – 6:00 PM, night is after 6:00 PM. Enter 0 for free. Leave a whole row blank to show that amenity as “Coming soon”. Changes apply to new reservations only.</p>
    </div>

    <form method="post" action="<?= url('/admin/rates') ?>" class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[76rem] text-left text-sm">
          <thead class="border-b border-white/10 text-xs font-semibold text-neutral-400">
            <tr>
              <th scope="col" class="px-5 py-3">Amenity</th>
              <?php foreach (RATE_COLS as $label): ?><th scope="col" class="px-3 py-3"><?= e($label) ?></th><?php endforeach ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/10">
            <?php foreach (AMENITY_LABELS as $key => $name): ?>
            <tr class="<?= isset($errors[$key]) ? 'bg-red-500/10' : '' ?>">
              <th scope="row" class="px-5 py-3 font-semibold text-white"><?= e($name) ?></th>
              <?php foreach (RATE_COLS as $col => $label): ?>
              <td class="px-3 py-2">
                <input type="number" min="0" max="999999" step="1" inputmode="numeric" name="rates[<?= e($key) ?>][<?= $col ?>]" value="<?= e($value($key, $col)) ?>"
                  aria-label="<?= e("$name, $label") ?>" <?= isset($errors[$key]) ? 'aria-invalid="true"' : '' ?>
                  class="h-10 w-28 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400 aria-invalid:border-red-400">
              </td>
              <?php endforeach ?>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <div class="flex justify-end border-t border-white/10 px-5 py-4">
        <button type="submit" class="h-10 rounded-xl bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">Save rates</button>
      </div>
    </form>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
