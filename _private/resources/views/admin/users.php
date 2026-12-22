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
    ['key' => 'name', 'label' => 'User', 'type' => 'slot'],
    ['key' => 'role', 'label' => 'Role', 'type' => 'slot'],
    ['key' => 'active', 'label' => 'Status', 'type' => 'slot', 'align' => 'center'],
    ['key' => 'login', 'label' => 'Last sign-in', 'muted' => true],
    ['key' => 'edit', 'label' => 'Actions', 'type' => 'slot', 'align' => 'end'],
];
// What each role can do, shown as cards above the table with how many active users have it
$roleInfo = [
    'admin'   => 'Everything, including Users, Rates and reading the Audit page. Can edit reservations.',
    'staff'   => 'The daily work: approvals, schedule, reservations, payments and reports.',
    'auditor' => 'Works from the Audit page: checks approved and paid reservations, marks them verified or flagged, and can edit a reservation (every edit is logged with a reason).',
];
$roleCount = array_count_values(array_map(fn($u) => $u['role'] ?? 'staff', array_filter($users, fn($u) => $u['is_active'])));
$tableRows = array_map(fn($u) => ['id' => (int)$u['id'], 'email' => $u['email'],
    'login' => $u['last_login_at'] ? date('M j, Y g:i A', strtotime($u['last_login_at'])) : 'Never'], $users);
$hidden = fn(string $action, int $id) => '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . $id . '">';
?>
  <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-7">
    <ui-page-header>
      <span slot="heading">Users</span>
      Who can sign in to the admin, and what they can do.
      <?php if (!$editing): ?>
      <button slot="actions" type="button" id="add-user" class="btn btn-primary" aria-haspopup="dialog">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>Add user
      </button>
      <?php endif ?>
    </ui-page-header>

    <section class="grid gap-4 md:grid-cols-3" aria-label="Roles">
      <?php foreach (ROLES as $key => $label): ?>
      <div class="card flex flex-col gap-2 p-5">
        <div class="flex items-center justify-between gap-2">
          <h2 class="text-sm font-semibold"><?= e($label) ?></h2>
          <ui-badge pill><?= (int)($roleCount[$key] ?? 0) ?> active</ui-badge>
        </div>
        <p class="text-sm leading-relaxed text-muted-foreground"><?= e($roleInfo[$key] ?? '') ?></p>
      </div>
      <?php endforeach ?>
    </section>

    <ui-table label="Users" plain responsive columns="<?= e(json_encode($columns)) ?>" rows="<?= e(json_encode($tableRows)) ?>">
      <?php foreach ($users as $u): $id = (int)$u['id']; $self = $id === $admin['id']; $lock = $self ? ' disabled title="You can\'t change your own access"' : ''; ?>
      <span slot="<?= $id ?>.name" class="flex items-center gap-3 <?= $u['is_active'] ? '' : 'opacity-60' ?>">
        <ui-avatar size="sm" name="<?= e($u['full_name']) ?>"></ui-avatar>
        <span class="min-w-0">
          <span class="flex items-center gap-1.5 font-medium text-foreground"><?= e($u['full_name']) ?><?= $self ? ' <ui-badge pill>You</ui-badge>' : '' ?></span>
          <span class="block truncate text-xs text-muted-foreground"><?= e($u['email']) ?></span>
        </span>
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
      <a slot="<?= $id ?>.edit" href="<?= url('/admin/users') ?>?edit=<?= $id ?>" aria-label="Edit <?= e($u['full_name']) ?>" class="btn btn-outline btn-sm">Edit</a>
      <?php endforeach ?>
    </ui-table>
    <p class="-mt-3 text-xs text-muted-foreground">Disabled users can't sign in, and anyone signed in is signed out at once.</p>

  </main>

  <!-- Add / edit user. Opens from "Add user", from an Edit link (?edit=N), and again when the form comes back with errors. -->
  <ui-modal id="user-form" size="md" closable heading="<?= $editing ? 'Edit ' . e($editing['full_name']) : 'Add user' ?>"
    description="<?= $editing ? 'Change their name, email or password. Their role and access are set in the table.' : 'They sign in with this email and password. Share the password with them yourself.' ?>"<?= $editing || $errors ? ' open' : '' ?>>
    <form method="post" action="<?= url('/admin/users') ?>" class="space-y-4" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif ?>
      <ui-input name="full_name" label="Full name" value="<?= e($old['full_name']) ?>" maxlength="150" required autocomplete="off"<?= $err('full_name') ?>></ui-input>
      <ui-input type="email" name="email" label="Email" value="<?= e($old['email']) ?>" maxlength="254" required autocomplete="off"<?= $err('email') ?>></ui-input>
      <ui-input type="password" name="password" label="<?= $editing ? 'New password' : 'Password' ?>" description="<?= $editing ? 'Leave blank to keep' : '12+ characters' ?>" maxlength="72" <?= $editing ? '' : 'required' ?> autocomplete="new-password" revealable<?= $err('password') ?>></ui-input>
      <?php if (!$editing): ?>
      <ui-select name="role" label="Role">
        <?php foreach (['staff' => 'Staff', 'admin' => 'Admin (manages users and rates)', 'auditor' => 'Auditor (Audit page, edits reservations)'] as $key => $label): ?>
        <option value="<?= $key ?>" <?= $old['role'] === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach ?>
      </ui-select>
      <?php endif ?>
      <div class="flex justify-end gap-2 pt-2">
        <ui-button variant="secondary" data-modal-close>Cancel</ui-button>
        <ui-button type="submit"><?= $editing ? 'Save changes' : 'Add user' ?></ui-button>
      </div>
    </form>
  </ui-modal>

  <style>.row-role::part(label){position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)} /* label kept for screen readers */</style>
  <script>
    // Active switch and role select save at once. The switch flips back until the page reloads with the saved state,
    // so cancelling the "Disable this user?" question leaves it as it was.
    // User modal: "Add user" opens it; closing an edit goes back to the plain page so a reload doesn't reopen it
    const userForm = document.getElementById('user-form');
    document.getElementById('add-user')?.addEventListener('click', () => userForm.show());
    <?php if ($editing): ?>userForm.addEventListener('close', e => e.target === userForm && location.assign(<?= json_encode(url('/admin/users')) ?>));<?php endif ?>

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
