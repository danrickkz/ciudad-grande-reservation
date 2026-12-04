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
<!-- Centered card login, based on BrewedOps Motion Library app-auth-centered -->
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Admin sign in · Ciudad Grande</title>
<link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@100..900&display=swap" rel="stylesheet">
<style>
body { margin: 0; overflow: hidden; background: #fff; }
.frame { width: 100vw; height: 100vh; height: 100dvh; overflow: hidden; }

.d {
  --ml-bg: #FFFFFF;
  --ml-surface: #F4F7FC;
  --ml-line: #E3E9F2;
  --ml-bar-2: #EBF0F7;
  --ml-ink: #1D1D1F;
  --ml-ink-2: #424245;
  --ml-muted: #66666B;
  --ml-accent: #0A6CFF;
  --ml-accent-ink: #0050C8;
  --ml-accent-soft: #E7F0FF;
  --ml-grad: linear-gradient(135deg,#0A6CFF 0%,#4FA3FF 100%);
  --ml-shadow-lg: 0 2px 4px rgba(16,24,40,.06),0 18px 40px rgba(16,24,40,.14);
  --ml-ease: cubic-bezier(.32,.72,0,1);
  --ml-spring: cubic-bezier(.22,1,.36,1);
  --ml-font: "Geist",-apple-system,BlinkMacSystemFont,"SF Pro Text","Segoe UI",system-ui,sans-serif;
  position: relative;
  width: 100%;
  height: 100%;
  overflow: hidden;
  color: var(--ml-ink);
  font: 500 14px/1.45 var(--ml-font);
  -webkit-font-smoothing: antialiased;
  container: scr / inline-size;
  background: var(--ml-surface);
}
.d *, .d *::before, .d *::after { box-sizing: border-box; margin: 0; padding: 0; }
.d button, .d input { font: inherit; color: inherit; }

@supports (transition-timing-function:linear(0,1)) {
  .d { --ml-spring: linear(0, 0.0941 5.6%, 0.2736 11.1%, 0.4548 16.7%, 0.6076 22.2%, 0.7255 27.8%, 0.8119 33.3%, 0.8732 38.9%, 0.9156 44.4%, 0.9444 50.0%, 0.9636 55.6%, 0.9764 61.1%, 0.9848 66.7%, 0.9902 72.2%, 0.9938 77.8%, 0.9960 83.3%, 0.9975 88.9%, 0.9984 94.4%, 1 100%); }
}
@media (prefers-reduced-motion: reduce) {
  .d *, .d *::before, .d *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
}

.d h1 { font-size: 28px; line-height: 1.1; font-weight: 650; letter-spacing: -.035em; }
.d .lead { margin-top: 8px; font-size: 14px; color: var(--ml-muted); }
.d .fl { display: block; margin-top: 14px; font-size: 13px; font-weight: 600; color: var(--ml-ink-2); }
.d .brand { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 650; letter-spacing: -.02em; color: var(--ml-ink); text-decoration: none; }
.d .mark { flex: none; width: 34px; height: 34px; object-fit: contain; }
.d .badge { margin-left: 2px; padding: 2px 8px; border-radius: 99px; background: var(--ml-accent-soft); color: var(--ml-accent-ink); font-size: 11.5px; font-weight: 600; letter-spacing: 0; }

.d .field { position: relative; display: flex; align-items: center; gap: 10px; height: 46px; margin-top: 7px; padding: 0 6px 0 13px; border-radius: 12px; background: var(--ml-surface); box-shadow: inset 0 0 0 1px var(--ml-line); color: var(--ml-muted); transition: box-shadow .25s ease,background-color .25s ease,color .25s ease; }
.d .field input { flex: 1; min-width: 0; height: 100%; border: 0; outline: 0; background: none; font-size: 14.5px; color: var(--ml-ink); }
.d .field input::placeholder { color: #A1A1A6; }
.d .field:focus-within { background: var(--ml-bg); box-shadow: inset 0 0 0 1.5px var(--ml-accent),0 0 0 4px var(--ml-accent-soft); color: var(--ml-accent); }
.d .field.bad { box-shadow: inset 0 0 0 1.5px #FF3B30,0 0 0 4px rgba(255,59,48,.1); color: #FF3B30; animation: au-shake 380ms var(--ml-ease); }
.d .err { display: grid; grid-template-rows: 0fr; font-size: 12.5px; color: #D70015; opacity: 0; transition: grid-template-rows .3s var(--ml-ease),opacity .2s ease; }
.d .err > span { min-height: 0; overflow: hidden; padding-top: 6px; }
.d .field.bad + .err { grid-template-rows: 1fr; opacity: 1; }

.d .eye { position: relative; display: grid; flex: none; place-items: center; width: 34px; height: 34px; border: 0; border-radius: 9px; background: none; color: var(--ml-muted); cursor: pointer; }
.d .eye:hover { background: var(--ml-bar-2); }
.d .eye:focus-visible { outline: 2px solid var(--ml-accent); }
.d .eye svg { position: absolute; transition: opacity .2s ease,transform .3s var(--ml-ease); }
.d .eye svg + svg, .d .eye.on svg:first-child { opacity: 0; transform: scale(.7); }
.d .eye.on svg + svg { opacity: 1; transform: none; }

.d .go { position: relative; display: grid; place-items: center; width: 100%; height: 46px; margin-top: 20px; border: 0; border-radius: 12px; overflow: hidden; color: #fff; background: var(--ml-grad); box-shadow: 0 1px 2px rgba(10,108,255,.3),0 10px 22px rgba(10,108,255,.24); font-size: 14.5px; font-weight: 600; cursor: pointer; transition: transform 90ms ease-out,background-color .3s ease,opacity .2s ease; }
.d .go:active { transform: scale(.97); }
.d .go:focus-visible { outline: 2px solid var(--ml-accent); outline-offset: 3px; }
.d .go > span { grid-area: 1/1; display: inline-flex; align-items: center; gap: 8px; transition: opacity .25s ease,transform .45s var(--ml-spring); }
.d .go .busy, .d .go .done { opacity: 0; transform: translateY(10px); }
.d .go.loading .lbl, .d .go.ok .lbl, .d .go.ok .busy { opacity: 0; transform: translateY(-10px); }
.d .go.loading .busy, .d .go.ok .done { opacity: 1; transform: none; }
.d .go.loading::after { content: ""; position: absolute; inset: 0; background: linear-gradient(100deg,transparent 30%,rgba(255,255,255,.35) 50%,transparent 70%); background-size: 220% 100%; animation: au-sheen 1.1s linear infinite; }
.d .go.ok { background: #1DB954; box-shadow: 0 1px 2px rgba(29,185,84,.3),0 10px 22px rgba(29,185,84,.22); }

.d .formerr { display: none; margin-top: 14px; padding: 10px 12px; border-radius: 10px; background: rgba(255,59,48,.08); color: #D70015; font-size: 13px; }
.d .formerr.on { display: block; animation: au-in 300ms var(--ml-spring) both; }

.d .pnl { display: none; }
.d .pnl.on { display: block; animation: au-in 520ms var(--ml-spring) both; }
.d .okc { display: grid; place-items: center; width: 64px; height: 64px; border-radius: 50%; background: rgba(29,185,84,.12); color: #0F7A35; }
.d .pnl.on .okc path { stroke-dasharray: 1; stroke-dashoffset: 1; animation: au-draw 650ms var(--ml-ease) 220ms forwards; }

@keyframes au-shake { 0%,100% { transform: none; } 25% { transform: translateX(-5px); } 55% { transform: translateX(4px); } 80% { transform: translateX(-2px); } }
@keyframes au-sheen { from { background-position: 120% 0; } to { background-position: -120% 0; } }
@keyframes au-in { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
@keyframes au-draw { to { stroke-dashoffset: 0; } }

.d .wrap { position: relative; display: flex; flex-direction: column; height: 100%; overflow: hidden; background: radial-gradient(70% 60% at 12% 0%,#D8E8FF 0%,rgba(216,232,255,0) 62%),radial-gradient(60% 60% at 100% 100%,#DDEAFF 0%,rgba(221,234,255,0) 65%),var(--ml-surface); }
.d .bg i { position: absolute; display: grid; place-items: center; border-radius: 24px; color: var(--ml-accent); background: linear-gradient(160deg,#fff,var(--ml-accent-soft)); box-shadow: inset 0 0 0 1px rgba(185,212,255,.7),0 14px 30px rgba(10,108,255,.08); animation: cen-drift 9s ease-in-out infinite; }
.d .t1 { left: 7%; top: 15%; width: 120px; height: 120px; --r: -8deg; }
.d .t2 { left: 17%; top: 64%; width: 84px; height: 84px; --r: 7deg; animation-delay: -3s !important; }
.d .t3 { right: 9%; top: 13%; width: 96px; height: 96px; --r: 9deg; animation-delay: -5s !important; }
.d .t4 { right: 7%; top: 56%; width: 140px; height: 140px; --r: -6deg; animation-delay: -1.5s !important; }
.d .t5 { left: 4%; top: 86%; width: 64px; height: 64px; --r: 5deg; animation-delay: -6s !important; }
.d .bar { position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; padding: 22px 30px; }
.d .hint { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--ml-muted); text-decoration: none; }
.d .hint:hover { color: var(--ml-ink); }
.d .stage { position: relative; z-index: 1; display: grid; flex: 1; min-height: 0; place-items: center; padding: 0 24px 36px; overflow-y: auto; }
.d .card { width: 100%; max-width: 420px; padding: 26px 28px 24px; border-radius: 22px; background: var(--ml-bg); box-shadow: inset 0 0 0 1px rgba(227,233,242,.8),var(--ml-shadow-lg); }
.d .form { display: flex; flex-direction: column; }
.d .fine { margin-top: 16px; font-size: 12.5px; text-align: center; color: var(--ml-muted); }
.d .okv { padding: 34px 0 20px; text-align: center; }
.d .okv .okc { margin: 0 auto 18px; }
.d .load { height: 6px; margin: 24px auto 0; max-width: 240px; border-radius: 99px; background: var(--ml-bar-2); overflow: hidden; }
.d .load i { display: block; height: 100%; border-radius: inherit; background: var(--ml-grad); transform-origin: 0 50%; animation: cen-fill 1.4s var(--ml-ease) both; }

@keyframes cen-drift { 0%,100% { transform: translateY(0) rotate(var(--r,0deg)); } 50% { transform: translateY(-12px) rotate(var(--r,0deg)); } }
@keyframes cen-fill { from { transform: scaleX(0); } to { transform: scaleX(1); } }

@container scr (max-width: 760px) {
  .d .bar { padding: 18px 20px; }
  .d .t1, .d .t3, .d .t5 { display: none; }
  .d .stage { place-items: start center; padding: 0 16px 24px; }
  .d .card { padding: 22px 20px; }
  .d .t4 { right: -30px; top: auto; bottom: -20px; }
}
@media (prefers-reduced-motion: reduce) { .d .bg i { animation: none; } }
</style>

<!-- ============================================================
  Paste this block in login.php just before </head>, AFTER the existing
  <style> block, so it overrides it. PHP, markup and JS stay untouched.
  Sage / terracotta theme + the sign-in form as a right-hand drawer.
============================================================ -->
<style>
  /* 1. Theme: the page runs on CSS variables, so mostly new values */
  .d{
    --ml-bg:#fff;
    --ml-surface:#F7F5EF;
    --ml-line:#E9E3D6;
    --ml-bar-2:#EEF1E9;
    --ml-ink:#26372A;
    --ml-ink-2:#4F5C4C;
    --ml-muted:#806A59;
    --ml-accent:#C47A55;
    --ml-accent-ink:#A85F40;
    --ml-accent-soft:#F6E7DE;
    --ml-grad:linear-gradient(135deg,#B26A47 0%,#C47A55 100%);
    --drawer:min(32rem,100%);
  }
  body{background:#F7F5EF}
  .d .wrap{background:
    radial-gradient(70% 60% at 12% 0%,#DCE4D5 0%,rgba(220,228,213,0) 62%),
    radial-gradient(60% 60% at 100% 100%,rgba(156,175,136,.55) 0%,rgba(156,175,136,0) 65%),
    var(--ml-surface)}
  .d .bg i{color:#718568;background:linear-gradient(160deg,#fff,#EEF1E9);
    box-shadow:inset 0 0 0 1px rgba(156,175,136,.5),0 14px 30px rgba(38,55,42,.08)}
  .d .go{box-shadow:0 1px 2px rgba(196,122,85,.3),0 10px 22px rgba(196,122,85,.28)}
  .d .go.ok{background:#718568;box-shadow:0 1px 2px rgba(113,133,104,.3),0 10px 22px rgba(113,133,104,.25)}
  .d .okc{background:rgba(113,133,104,.15);color:#4E7A55}
  .d .field input::placeholder{color:#A9A08F}

  /* 2. Drawer: the old centred card becomes a full-height panel on the right */
  .d .stage{
    position:absolute;top:0;right:0;bottom:0;width:var(--drawer);z-index:2;
    display:flex;padding:0;overflow-y:auto;background:#fff;
    box-shadow:-1px 0 0 #E9E3D6,-28px 0 64px rgba(38,55,42,.14);
    animation:lg-drawer .85s var(--ml-spring) both;
  }
  .d .card{
    width:100%;max-width:none;margin:auto;padding:56px 44px;
    border-radius:0;background:transparent;box-shadow:none;
  }
  /* keep the top bar clear of the drawer */
  .d .bar{padding-right:calc(var(--drawer) + 30px);animation:lg-fade .8s ease both}

  /* Message on the open left side */
  .d .wrap::after{
    content:"Reservations, approvals and schedules, all in one place.";
    position:absolute;z-index:1;top:0;bottom:0;left:0;
    width:calc(100% - var(--drawer));
    display:flex;align-items:center;justify-content:center;
    padding:0 clamp(2rem,7vw,7rem);text-align:center;text-wrap:balance;
    font-size:clamp(2rem,3.4vw,3.25rem);line-height:1.05;font-weight:650;letter-spacing:-.04em;
    color:var(--ml-ink);pointer-events:none;
    animation:lg-rise 1s var(--ml-spring) .35s both;
  }
  @container scr (max-width:1100px){ .d .wrap::after{display:none} }

  /* Larger fields and heading inside the drawer */
  .d h1{font-size:34px}
  .d .lead{font-size:15px;margin-top:10px}
  .d .fl{font-size:14px;margin-top:20px}
  .d .field{height:52px;border-radius:14px}
  .d .field input{font-size:15.5px}
  .d .go{height:52px;border-radius:14px;font-size:15.5px;margin-top:26px}

  /* Small screens: the drawer becomes a sheet rising from the bottom */
  @container scr (max-width:760px){
    .d .stage{top:4.5rem;width:100%;border-radius:24px 24px 0 0;
      box-shadow:0 -20px 50px rgba(38,55,42,.16);animation-name:lg-sheet}
    .d .card{padding:32px 22px 28px}
    .d .bar{padding-right:20px}
    .d h1{font-size:30px}
  }

  /* 3. Motion */
  @keyframes lg-drawer{from{transform:translateX(100%)}to{transform:none}}
  @keyframes lg-sheet{from{transform:translateY(100%)}to{transform:none}}
  @keyframes lg-fade{from{opacity:0}to{opacity:1}}
  @keyframes lg-rise{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
  @keyframes lg-tile{from{opacity:0;scale:.6}to{opacity:1;scale:1}}
  .d .bg i{animation:lg-tile .9s var(--ml-spring) both,cen-drift 9s ease-in-out .9s infinite}
  .d .t1{animation-delay:.15s,.9s!important}.d .t2{animation-delay:.3s,-3s!important}
  .d .t3{animation-delay:.45s,-5s!important}.d .t4{animation-delay:.6s,-1.5s!important}
  .d .t5{animation-delay:.75s,-6s!important}

  .d .go{transition:transform .35s var(--ml-spring),box-shadow .35s ease,background-color .3s ease,opacity .2s ease}
  .d .go:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 1px 2px rgba(196,122,85,.3),0 16px 30px rgba(196,122,85,.36)}
  .d .go:active{transform:scale(.97)}
  .d .field:hover:not(:focus-within):not(.bad){box-shadow:inset 0 0 0 1px #C9D2C0}
  .d .hint svg{transition:transform .35s var(--ml-spring)}
  .d .hint:hover svg{transform:translateX(-3px)}
  .d .brand .mark{transition:transform .5s var(--ml-spring)}
  .d .brand:hover .mark{transform:rotate(-8deg) scale(1.08)}

  @media (prefers-reduced-motion:reduce){
    .d .stage,.d .bar,.d .bg i,.d .wrap::after{animation:none!important}
  }
</style>

</head>
<body>
<div class="frame"><div class="d">
<div class="wrap">
  <div class="bg" aria-hidden="true"><i class="t1"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></i><i class="t2"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg></i><i class="t3"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></i><i class="t4"><svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg></i><i class="t5"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></i></div>
  <div class="bar">
    <span class="brand"><img class="mark" src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="">Ciudad Grande <span class="badge">Admin</span></span>
    <a class="hint" href="<?= url('/') ?>"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>Back to site</a>
  </div>
  <div class="stage">
    <section role="region" class="card" aria-label="Admin sign in">
      <div class="pnl on" data-p="form">
        <form class="form" novalidate>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <h1>Admin sign in</h1>
          <p class="lead">Review reservations and manage the amenities.</p>

          <label class="fl" for="email">Email</label>
          <div class="field"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg><input id="email" name="email" type="email" autocomplete="username" placeholder="admin@ciudadgrande.ph" aria-describedby="email-err" required></div>
          <p class="err" id="email-err" role="alert"><span>Enter a valid email.</span></p>

          <label class="fl" for="password">Password</label>
          <div class="field"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password" aria-describedby="password-err" required><button type="button" class="eye" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="M2 2l20 20"/></svg></button></div>
          <p class="err" id="password-err" role="alert"><span>Enter your password.</span></p>

          <p class="formerr" role="alert"></p>
          <button type="submit" class="go"><span class="lbl">Sign in</span><span class="busy">Signing in</span><span class="done"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Signed in</span></button>
          <p class="fine">Admins only. Ask the system administrator if you need access.</p>
        </form>
      </div>
      <div class="pnl okv" data-p="ok" aria-live="polite">
        <span class="okc"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="M20 6 9 17l-5-5"/></svg></span>
        <h1 class="okt">Welcome back</h1>
        <p class="lead">Opening your dashboard.</p>
        <div class="load"><i></i></div>
      </div>
    </section>
  </div>
</div>
</div></div>
<script>
((root) => {
  const $ = (s) => root.querySelector(s);
  const form = $('.form'), go = $('.go'), email = $('#email'), pass = $('#password'), eye = $('.eye'), formErr = $('.formerr');
  const pForm = $('[data-p="form"]'), pOk = $('[data-p="ok"]');

  const mark = (input, ok) => {
    input.closest('.field').classList.toggle('bad', !ok);
    input.setAttribute('aria-invalid', String(!ok));
    return ok;
  };
  const showError = (msg) => { formErr.textContent = msg; formErr.classList.toggle('on', !!msg); };

  [email, pass].forEach((el) => el.addEventListener('input', () => { el.closest('.field').classList.remove('bad'); showError(''); }));
  eye.addEventListener('click', () => {
    const on = pass.type === 'password';
    pass.type = on ? 'text' : 'password';
    eye.classList.toggle('on', on);
    eye.setAttribute('aria-pressed', String(on));
    eye.setAttribute('aria-label', on ? 'Hide password' : 'Show password');
  });

  let busy = false;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (busy) return;
    const ok = [
      mark(email, /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim())),
      mark(pass, pass.value.length > 0),
    ].every(Boolean);
    if (!ok) return (email.getAttribute('aria-invalid') === 'true' ? email : pass).focus();

    busy = true;
    showError('');
    go.classList.add('loading');
    try {
      const res = await fetch('<?= url('/admin/login') ?>', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
      const body = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(body.error || 'Sign in failed. Please try again.');
      go.classList.replace('loading', 'ok');
      $('.okt').textContent = 'Welcome back, ' + String(body.name || '').split(' ')[0];
      setTimeout(() => pForm.classList.remove('on') || pOk.classList.add('on'), 500);
      setTimeout(() => location.assign(body.redirect || '<?= url('/admin') ?>'), 1700);
    } catch (err) {
      go.classList.remove('loading');
      busy = false;
      showError(err instanceof TypeError ? 'Network error. Check your connection and try again.' : err.message);
      pass.select();
    }
  });
})(document.querySelector('.d'));
</script>
</body>
</html>
