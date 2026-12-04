<?php
// Users (the admins table): add a user, edit name / email / password, turn Active on or off and set the role (admin | staff | auditor). Admins only.
// Nobody can change their own access here, so an admin can't lock themselves (or the last admin) out.
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_full_admin();
require ROOT . '/app/db.php';

$errors = [];
$old = ['full_name' => '', 'email' => '', 'role' => 'staff'];
$back = function (string $text, bool $ok = true) {
    $_SESSION['flash'] = ['ok' => $ok, 'text' => $text];
    header('Location: ' . url('/admin/users'), true, 303);
    exit;
};

// Editing: ?edit=ID shows the user in the form below; a failed save keeps it open.
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$editId = $isPost ? (($_POST['action'] ?? '') === 'edit' ? (int)($_POST['id'] ?? 0) : 0) : (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId) {
    $q = $conn->prepare('SELECT id, full_name, email FROM admins WHERE id = ?');
    $q->bind_param('i', $editId);
    $q->execute();
    $editing = $q->get_result()->fetch_assoc() ?: $back('That user no longer exists.', false);
    if (!$isPost) $old = ['full_name' => $editing['full_name'], 'email' => $editing['email'], 'role' => 'staff'];
}

if ($isPost) {
    if (!csrf_ok($_POST['csrf'] ?? null)) {
        $_SESSION['flash'] = ['ok' => false, 'text' => 'Your session expired. Reload the page and try again.'];
        header('Location: ' . url('/admin/users'), true, 303);
        exit;
    }
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add' || ($action === 'edit' && $editing)) {
        $old = ['full_name' => trim((string)($_POST['full_name'] ?? '')), 'email' => strtolower(trim((string)($_POST['email'] ?? ''))), 'role' => isset(ROLES[$_POST['role'] ?? '']) ? $_POST['role'] : 'staff'];
        $pass = (string)($_POST['password'] ?? '');
        if ($old['full_name'] === '' || mb_strlen($old['full_name']) > 150) $errors['full_name'] = 'Enter a name (up to 150 characters).';
        if (mb_strlen($old['email']) > 254 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email.';
        if ($editing && $pass === '') {} // blank on edit = keep the current password
        elseif (strlen($pass) < 12) $errors['password'] = 'Use at least 12 characters.';
        elseif (strlen($pass) > 72) $errors['password'] = 'Use 72 characters or fewer.'; // bcrypt ignores the rest
        if (!$errors) {
            $hash = $pass === '' ? null : password_hash($pass, PASSWORD_DEFAULT);
            $role = $old['role'];
            $isAdmin = (int)($role === 'admin'); // old is_admin column kept in step with role
            if ($editing) {
                $q = $conn->prepare('UPDATE admins SET full_name = ?, email = ?, password_hash = COALESCE(?, password_hash) WHERE id = ?');
                $q->bind_param('sssi', $old['full_name'], $old['email'], $hash, $editing['id']);
            } else {
                $q = $conn->prepare('INSERT INTO admins (email, full_name, password_hash, role, is_admin) VALUES (?, ?, ?, ?, ?)');
                $q->bind_param('ssssi', $old['email'], $old['full_name'], $hash, $role, $isAdmin);
            }
            try {
                $q->execute();
                $back($editing
                    ? $old['full_name'] . "'s details were saved." . ($hash ? ' Share the new password with them privately.' : '')
                    : $old['full_name'] . ' was added as ' . strtolower(ROLES[$role]) . '. Share the password with them privately.');
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== 1062) throw $e;
                $errors['email'] = 'A user with this email already exists.';
            }
        }
    } elseif (in_array($action, ['toggle_active', 'set_role'], true)) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $admin['id']) {
            $_SESSION['flash'] = ['ok' => false, 'text' => "You can't change your own access. Ask another admin."];
            header('Location: ' . url('/admin/users'), true, 303);
            exit;
        }
        if ($action === 'toggle_active') {
            $q = $conn->prepare('UPDATE admins SET is_active = 1 - is_active WHERE id = ?');
            $q->bind_param('i', $id);
        } else {
            $role = isset(ROLES[$_POST['role'] ?? '']) ? $_POST['role'] : $back('Unknown role.', false);
            $q = $conn->prepare("UPDATE admins SET role = ?, is_admin = (? = 'admin') WHERE id = ?");
            $q->bind_param('ssi', $role, $role, $id);
        }
        $q->execute();
        $q = $conn->prepare('SELECT full_name, is_active, role FROM admins WHERE id = ?');
        $q->bind_param('i', $id);
        $q->execute();
        $u = $q->get_result()->fetch_assoc();
        if (!$u) $back('That user no longer exists.');
        $back($action === 'toggle_active'
            ? $u['full_name'] . ($u['is_active'] ? ' can sign in again.' : ' is disabled and was signed out.')
            : $u['full_name'] . ' is now ' . match ($u['role']) {
                'admin' => 'an admin.', 'auditor' => 'an auditor (Audit page, can edit reservations).', default => 'staff (no Users, Rates or Audit).' });
    }
}

$users = $conn->query('SELECT id, full_name, email, is_active, role, last_login_at, created_at FROM admins ORDER BY is_active DESC, full_name')->fetch_all(MYSQLI_ASSOC);
if ($errors) $flash = ['ok' => false, 'text' => ($editing ? "Changes not saved.\n" : "User not added.\n") . implode("\n", $errors)];

$title = 'Users';
require __DIR__ . '/_head.php';
$input = 'h-10 w-full rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white placeholder:text-neutral-500 focus-visible:outline-2 focus-visible:outline-blue-400 aria-invalid:border-red-400';
$toggle = fn(int $id, string $action, bool $on, string $label, bool $self) => '
  <form method="post" action="' . url('/admin/users') . '"' . ($action === 'toggle_active' && $on ? ' data-confirm="They will be signed out and can\'t sign in until enabled again." data-confirm-title="Disable this user?" data-confirm-label="Disable"' : '') . '>
    <input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . $id . '">
    <button type="submit" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . e($label) . '"' . ($self ? ' disabled title="You can\'t change your own access"' : '') . '
      class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors ' . ($on ? 'bg-blue-600' : 'bg-white/15') . ' disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
      <span class="inline-block size-5 rounded-full bg-[#f7f5ef] shadow transition-transform ' . ($on ? 'translate-x-5.5' : 'translate-x-0.5') . '"></span>
    </button>
  </form>';
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">
    <div>
      <h1 class="text-3xl font-semibold tracking-tight text-white">Users</h1>
      <p class="mt-2 max-w-2xl text-neutral-400">Who can sign in to the admin. <strong class="text-neutral-200">Admins</strong> can do everything, including Users, Rates and reading the Audit page. <strong class="text-neutral-200">Staff</strong> can do the daily work: approvals, schedule, reservations, payments and reports. <strong class="text-neutral-200">Auditors</strong> work from the Audit page: they check approved and paid reservations, mark them verified or flagged, and can edit a reservation's details and status (every edit is logged with a reason). Admins can edit reservations too. Disabled users can't sign in, and anyone signed in is signed out at once.</p>
    </div>

    <section class="overflow-hidden rounded-2xl border border-white/10 bg-[#262626]" aria-label="Users">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[48rem] text-left text-sm">
          <thead class="border-b border-white/10 text-xs font-semibold text-neutral-400">
            <tr><th class="px-5 py-3">Name</th><th class="px-3 py-3">Email</th><th class="px-3 py-3">Last sign-in</th><th class="px-3 py-3">Active</th><th class="px-3 py-3">Role</th><th class="px-5 py-3"><span class="sr-only">Edit</span></th></tr>
          </thead>
          <tbody class="divide-y divide-white/10">
            <?php foreach ($users as $u): $self = (int)$u['id'] === $admin['id']; ?>
            <tr class="<?= $u['is_active'] ? '' : 'opacity-60' ?>">
              <th scope="row" class="px-5 py-3 font-semibold text-white"><?= e($u['full_name']) ?><?= $self ? ' <span class="ml-1 rounded-full bg-white/10 px-2 py-0.5 text-xs font-medium text-neutral-400">You</span>' : '' ?></th>
              <td class="px-3 py-3 text-neutral-300"><?= e($u['email']) ?></td>
              <td class="px-3 py-3 text-neutral-400"><?= $u['last_login_at'] ? e(date('M j, Y g:i A', strtotime($u['last_login_at']))) : 'Never' ?></td>
              <td class="px-3 py-3"><?= $toggle((int)$u['id'], 'toggle_active', (bool)$u['is_active'], 'Active: ' . $u['full_name'], $self) ?></td>
              <td class="px-3 py-3">
                <form method="post" action="<?= url('/admin/users') ?>">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="set_role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <select name="role" aria-label="Role: <?= e($u['full_name']) ?>" onchange="this.form.requestSubmit()" <?= $self ? 'disabled title="You can\'t change your own access"' : '' ?>
                    class="h-8 rounded-lg border border-white/10 bg-white/5 px-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-blue-400">
                    <?php foreach (ROLES as $key => $label): ?><option value="<?= $key ?>" <?= ($u['role'] ?? 'staff') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?>
                  </select>
                  <noscript><button class="ml-1 text-xs font-semibold text-blue-300 underline">Save</button></noscript>
                </form>
              </td>
              <td class="px-5 py-3 text-right"><a href="<?= url('/admin/users') ?>?edit=<?= (int)$u['id'] ?>#user-form" aria-label="Edit <?= e($u['full_name']) ?>" class="rounded-lg border border-white/10 px-3 py-1.5 text-xs font-semibold text-neutral-200 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-blue-400">Edit</a></td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    </section>

    <form id="user-form" method="post" action="<?= url('/admin/users') ?>" class="scroll-mt-6 space-y-4 rounded-2xl border border-white/10 bg-[#262626] p-5 sm:p-6" novalidate>
      <h2 class="text-lg font-semibold text-white"><?= $editing ? 'Edit ' . e($editing['full_name']) : 'Add user' ?></h2>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif ?>
      <div class="grid gap-4 sm:grid-cols-3">
        <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400">Full name
          <input name="full_name" value="<?= e($old['full_name']) ?>" maxlength="150" required autocomplete="off" <?= $editing ? 'autofocus' : '' ?> class="<?= $input ?>" <?= isset($errors['full_name']) ? 'aria-invalid="true"' : '' ?>>
        </label>
        <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400">Email
          <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="254" required autocomplete="off" class="<?= $input ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
        </label>
        <label class="flex flex-col gap-1 text-xs font-medium text-neutral-400"><?= $editing ? 'New password (leave blank to keep)' : 'Password (12+ characters)' ?>
          <input type="password" name="password" minlength="12" maxlength="72" <?= $editing ? '' : 'required' ?> autocomplete="new-password" class="<?= $input ?>" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
        </label>
      </div>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <?php if ($editing): ?>
        <a href="<?= url('/admin/users') ?>" class="text-sm font-semibold text-neutral-300 underline underline-offset-4 hover:text-white">Cancel</a>
        <?php else: ?>
        <label class="flex items-center gap-2 text-sm text-neutral-300">Role
          <select name="role" class="h-10 rounded-xl border border-white/10 bg-white/5 px-3 text-sm text-white focus-visible:outline-2 focus-visible:outline-blue-400">
            <?php foreach (['staff' => 'Staff', 'admin' => 'Admin (manages users and rates)', 'auditor' => 'Auditor (Audit page, edits reservations)'] as $key => $label): ?>
            <option value="<?= $key ?>" <?= $old['role'] === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
          </select>
        </label>
        <?php endif ?>
        <button type="submit" class="h-10 rounded-xl bg-linear-to-br from-blue-600 to-blue-400 px-5 text-sm font-semibold active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400"><?= $editing ? 'Save changes' : 'Add user' ?></button>
      </div>
    </form>
  </main>

  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
