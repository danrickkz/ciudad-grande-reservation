<?php
// Admin sign-in. Admin accounts are made with: php database/create-admin.php (no public sign-up).
declare(strict_types=1);
require ROOT . '/app/auth.php';

const MAX_FAILS = 5;            // per IP ...
const FAIL_WINDOW_MIN = 15;     // ... per 15 minutes

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $reply = function (int $code, array $body): never { http_response_code($code); echo json_encode($body); exit; };

    if (!csrf_ok($_POST['csrf'] ?? null)) $reply(403, ['error' => 'Your session expired. Reload the page and try again.']);

    require ROOT . '/app/db.php';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    $q = $conn->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL ' . FAIL_WINDOW_MIN . ' MINUTE');
    $q->bind_param('s', $ip);
    $q->execute();
    if ((int)$q->get_result()->fetch_row()[0] >= MAX_FAILS) {
        $reply(429, ['error' => 'Too many attempts. Try again in ' . FAIL_WINDOW_MIN . ' minutes.']);
    }

    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $q = $conn->prepare('SELECT id, full_name, email, password_hash FROM admins WHERE email = ? AND is_active = 1');
    $q->bind_param('s', $email);
    $q->execute();
    $admin = $q->get_result()->fetch_assoc();

    // Unknown email still costs one hash, so timing doesn't reveal which emails exist
    $hash = $admin['password_hash'] ?? password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    if (!password_verify($pass, $hash) || !$admin) {
        $f = $conn->prepare('INSERT INTO login_attempts (ip) VALUES (?)');
        $f->bind_param('s', $ip);
        $f->execute();
        $conn->query('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
        $reply(401, ['error' => 'Wrong email or password.']);
    }

    $q = $conn->prepare('DELETE FROM login_attempts WHERE ip = ?');
    $q->bind_param('s', $ip);
    $q->execute();
    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        $new = password_hash($pass, PASSWORD_DEFAULT);
        $q = $conn->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $q->bind_param('si', $new, $admin['id']);
        $q->execute();
    }
    $q = $conn->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?');
    $q->bind_param('i', $admin['id']);
    $q->execute();

    session_regenerate_id(true); // new session id after login
    $_SESSION['admin'] = ['id' => (int)$admin['id'], 'name' => $admin['full_name'], 'email' => $admin['email']];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $reply(200, ['name' => $admin['full_name'], 'redirect' => url('/admin')]);
}

if (current_admin()) {
    header('Location: ' . url('/admin'));
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Admin sign in · Ciudad Grande</title>
<?php require __DIR__ . '/_theme.php'; ?>
  <style>
    body { margin: 0; }
    ui-auth-layout { --ui-auth-min-height: 100dvh; }
    .brand { display: flex; align-items: center; gap: .5rem; font-weight: 600; font-size: .9375rem; color: var(--foreground); text-decoration: none; }
    .brand img { width: 1.75rem; height: 1.75rem; object-fit: contain; }
    .back { color: var(--muted-foreground); font-size: .875rem; font-weight: 500; text-decoration: none; }
    .back:hover { color: var(--foreground); }
    form { display: flex; flex-direction: column; gap: 1.25rem; }
    h1 { margin: 0; font-size: 1.5rem; line-height: 1.2; font-weight: 600; letter-spacing: -.025em; }
    .lead { margin: .375rem 0 0; color: var(--muted-foreground); font-size: .875rem; }
    .fine { margin: 0; color: var(--muted-foreground); font-size: .8125rem; text-align: center; }
    .promo { display: flex; flex-direction: column; justify-content: flex-end; gap: 1rem; height: 100%; box-sizing: border-box; padding: clamp(2rem, 5vw, 3.5rem);
      background: var(--muted); color: var(--foreground); }
    .promo blockquote { margin: 0; font-size: 1.125rem; line-height: 1.5; font-weight: 500; letter-spacing: -.01em; text-wrap: balance; }
    .promo span { color: var(--muted-foreground); font-size: .875rem; }
  </style>
</head>
<body class="bg-background font-sans text-foreground antialiased">
  <ui-auth-layout aside-position="start">
    <span slot="brand" class="brand"><img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="">Ciudad Grande <ui-badge pill>Admin</ui-badge></span>
    <a slot="header-end" class="back" href="<?= url('/') ?>">Back to site</a>
    <div slot="aside" class="promo"><blockquote>“Reservations, approvals and schedules, all in one place.”</blockquote><span>Ciudad Grande Executive Village</span></div>
    <form novalidate aria-label="Admin sign in">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div>
        <h1>Admin sign in</h1>
        <p class="lead">Review reservations and manage the amenities.</p>
      </div>
      <ui-input id="email" label="Email" name="email" type="email" autocomplete="username" placeholder="admin@ciudadgrande.ph" required></ui-input>
      <ui-input id="password" label="Password" name="password" type="password" autocomplete="current-password" placeholder="Your password" revealable required></ui-input>
      <ui-alert class="formerr" tone="danger"></ui-alert>
      <ui-button id="go" type="submit">Sign in</ui-button>
      <p class="fine">Admins only. Ask the system administrator if you need access.</p>
    </form>
  </ui-auth-layout>
<script>
(() => {
  const form = document.querySelector('form'), go = document.getElementById('go'), formErr = document.querySelector('.formerr');
  const email = document.getElementById('email'), pass = document.getElementById('password');
  const mark = (input, ok, msg) => { Object.assign(input, { status: ok ? 'none' : 'error', message: ok ? '' : msg }); return ok; };
  [email, pass].forEach((el) => el.addEventListener('input', () => { mark(el, true); formErr.textContent = ''; }));

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (go.loading) return;
    const ok = [
      mark(email, /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim()), 'Enter a valid email.'),
      mark(pass, pass.value.length > 0, 'Enter your password.'),
    ].every(Boolean);
    if (!ok) return (email.status === 'error' ? email : pass).focus();

    formErr.textContent = '';
    go.loading = true;
    try {
      const res = await fetch('<?= url('/admin/login') ?>', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
      const body = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(body.error || 'Sign in failed. Please try again.');
      go.textContent = 'Welcome back, ' + String(body.name || '').split(' ')[0];
      location.assign(body.redirect || '<?= url('/admin') ?>');
    } catch (err) {
      go.loading = false;
      formErr.textContent = err instanceof TypeError ? 'Network error. Check your connection and try again.' : err.message;
      pass.focus();
    }
  });
})();
</script>
</body>
</html>
