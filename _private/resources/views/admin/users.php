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
// ui-input error state for a field
$err = fn(string $k) => isset($errors[$k]) ? ' status="error" message="' . e($errors[$k]) . '"' : '';
$columns = [
    ['key' => 'name', 'label' => 'Name', 'type' => 'slot'],
    ['key' => 'email', 'label' => 'Email'],
    ['key' => 'login', 'label' => 'Last sign-in', 'muted' => true],
    ['key' => 'active', 'label' => 'Active', 'type' => 'slot'],
    ['key' => 'role', 'label' => 'Role', 'type' => 'slot'],
    ['key' => 'edit', 'label' => 'Edit', 'type' => 'slot', 'align' => 'end'],
];
$tableRows = array_map(fn($u) => ['id' => (int)$u['id'], 'email' => $u['email'],
    'login' => $u['last_login_at'] ? date('M j, Y g:i A', strtotime($u['last_login_at'])) : 'Never'], $users);
$hidden = fn(string $action, int $id) => '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . $id . '">';
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">
    <div>
      <h1 class="text-3xl font-semibold tracking-tight text-white">Users</h1>
      <p class="mt-2 max-w-2xl text-neutral-400">Who can sign in to the admin. <strong class="text-neutral-200">Admins</strong> can do everything, including Users, Rates and reading the Audit page. <strong class="text-neutral-200">Staff</strong> can do the daily work: approvals, schedule, reservations, payments and reports. <strong class="text-neutral-200">Auditors</strong> work from the Audit page: they check approved and paid reservations, mark them verified or flagged, and can edit a reservation's details and status (every edit is logged with a reason). Admins can edit reservations too. Disabled users can't sign in, and anyone signed in is signed out at once.</p>
    </div>

    <ui-table label="Users" responsive columns="<?= e(json_encode($columns)) ?>" rows="<?= e(json_encode($tableRows)) ?>">
      <?php foreach ($users as $u): $id = (int)$u['id']; $self = $id === $admin['id']; $lock = $self ? ' disabled title="You can\'t change your own access"' : ''; ?>
      <span slot="<?= $id ?>.name" class="flex items-center gap-2 font-semibold <?= $u['is_active'] ? '' : 'opacity-60' ?>">
        <ui-avatar size="sm" name="<?= e($u['full_name']) ?>"></ui-avatar><?= e($u['full_name']) ?><?= $self ? ' <ui-badge pill>You</ui-badge>' : '' ?>
      </span>
      <form slot="<?= $id ?>.active" method="post" action="<?= url('/admin/users') ?>"<?= $u['is_active'] ? ' data-confirm="They will be signed out and can\'t sign in until enabled again." data-confirm-title="Disable this user?" data-confirm-label="Disable"' : '' ?>>
        <?= $hidden('toggle_active', $id) ?>
        <ui-switch data-submit <?= $u['is_active'] ? 'checked' : '' ?> label="<?= $u['is_active'] ? 'Active' : 'Disabled' ?>"<?= $lock ?>></ui-switch>
      </form>
      <form slot="<?= $id ?>.role" method="post" action="<?= url('/admin/users') ?>">
        <?= $hidden('set_role', $id) ?>
        <ui-select data-submit class="row-role" name="role" label="Role"<?= $lock ?>>
          <?php foreach (ROLES as $key => $label): ?><option value="<?= $key ?>" <?= ($u['role'] ?? 'staff') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?>
        </ui-select>
      </form>
      <a slot="<?= $id ?>.edit" href="<?= url('/admin/users') ?>?edit=<?= $id ?>#user-form" aria-label="Edit <?= e($u['full_name']) ?>" class="inline-flex h-8 items-center rounded-lg border border-[var(--ui-border)] px-3 text-xs font-semibold text-[var(--ui-text)] hover:bg-[var(--off)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ui-primary)]">Edit</a>
      <?php endforeach ?>
    </ui-table>

    <ui-card id="user-form" class="block scroll-mt-24">
      <span slot="heading"><?= $editing ? 'Edit ' . e($editing['full_name']) : 'Add user' ?></span>
      <form method="post" action="<?= url('/admin/users') ?>" class="space-y-4" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif ?>
        <div class="grid gap-4 sm:grid-cols-3">
          <ui-input name="full_name" label="Full name" value="<?= e($old['full_name']) ?>" maxlength="150" required autocomplete="off" <?= $editing ? 'autofocus' : '' ?><?= $err('full_name') ?>></ui-input>
          <ui-input type="email" name="email" label="Email" value="<?= e($old['email']) ?>" maxlength="254" required autocomplete="off"<?= $err('email') ?>></ui-input>
          <ui-input type="password" name="password" label="<?= $editing ? 'New password' : 'Password' ?>" description="<?= $editing ? 'Leave blank to keep' : '12+ characters' ?>" maxlength="72" <?= $editing ? '' : 'required' ?> autocomplete="new-password" revealable<?= $err('password') ?>></ui-input>
        </div>
        <div class="flex flex-wrap items-end justify-between gap-3">
          <?php if ($editing): ?>
          <a href="<?= url('/admin/users') ?>" class="text-sm font-semibold text-[var(--ui-text)] underline underline-offset-4">Cancel</a>
          <?php else: ?>
          <ui-select name="role" label="Role">
            <?php foreach (['staff' => 'Staff', 'admin' => 'Admin (manages users and rates)', 'auditor' => 'Auditor (Audit page, edits reservations)'] as $key => $label): ?>
            <option value="<?= $key ?>" <?= $old['role'] === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
          </ui-select>
          <?php endif ?>
          <ui-button type="submit"><?= $editing ? 'Save changes' : 'Add user' ?></ui-button>
        </div>
      </form>
    </ui-card>
  </main>

  <style>.row-role::part(label){position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)} /* label kept for screen readers */</style>
  <script>
    // Active switch and role select save at once. The switch flips back until the page reloads with the saved state,
    // so cancelling the "Disable this user?" question leaves it as it was.
    document.addEventListener('change', async e => {
      const el = e.target.closest?.('[data-submit]');
      if (!el) return;
      if (el.localName === 'ui-switch') el.checked = !el.checked;
      await el.updateComplete; // ui-* elements write their form value after rendering
      el.closest('form').requestSubmit();
    });
  </script>
  <?php require __DIR__ . '/_menu.php'; ?>
</body>
</html>
