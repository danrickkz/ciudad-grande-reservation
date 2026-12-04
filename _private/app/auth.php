<?php
// Admin session helpers, included by every page in resources/views/admin/.
declare(strict_types=1);
require_once __DIR__ . '/config.php'; // timezone (Asia/Manila) for every admin page, including login.php

const SESSION_IDLE = 2 * 60 * 60; // sign out after 2 hours without activity

session_name('cg_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => ($_SERVER['HTTPS'] ?? '') === 'on',
]);
session_start();

if (isset($_SESSION['admin']) && time() - ($_SESSION['seen'] ?? 0) > SESSION_IDLE) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['seen'] = time();

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_ok(mixed $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** The signed-in user, re-read from the admins table once per request so disabling a user or removing admin works at once. */
function current_admin(): ?array
{
    static $checked = false, $admin = null;
    if ($checked) return $admin;
    $checked = true;
    if (!isset($_SESSION['admin']['id'])) return null;

    global $conn;
    require __DIR__ . '/db.php';
    $q = $conn->prepare('SELECT * FROM admins WHERE id = ? AND is_active = 1');
    $id = (int)$_SESSION['admin']['id'];
    $q->bind_param('i', $id);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();
    if (!$row) { // disabled or deleted: end the session
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    // role column (admin | staff | auditor); before it exists, fall back to the old is_admin flag
    $role = isset(ROLES[$row['role'] ?? '']) ? $row['role'] : (($row['is_admin'] ?? 1) ? 'admin' : 'staff');
    return $admin = $_SESSION['admin'] = ['id' => (int)$row['id'], 'name' => $row['full_name'], 'email' => $row['email'],
        'role' => $role, 'is_admin' => $role === 'admin', 'is_auditor' => $role === 'auditor'];
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        header('Location: ' . url('/admin/login'));
        exit;
    }
    return $admin;
}

/** Pages for admins and staff (dashboard, approvals, schedule, reservations). Auditors are sent to the Audit page. */
function require_staff(): array
{
    $admin = require_admin();
    if ($admin['is_auditor']) {
        header('Location: ' . url('/admin/audit'), true, 303);
        exit;
    }
    return $admin;
}

/** Pages only admins may open (users, rates). Staff are sent to the dashboard with a message. */
function require_full_admin(): array
{
    $admin = require_staff();
    if (!$admin['is_admin']) {
        $_SESSION['flash'] = ['ok' => false, 'text' => 'Only admins can open that page.'];
        header('Location: ' . url('/admin'), true, 303);
        exit;
    }
    return $admin;
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** How many emails are waiting in Failed emails (0 for auditors, or before the mail_failures table exists). Counted once per request. */
function failed_mail_count(): int
{
    static $count = null;
    $conn = $GLOBALS['conn'] ?? null;
    if ($count !== null) return $count;
    if (!($admin = current_admin()) || $admin['is_auditor'] || !$conn instanceof mysqli) return 0;
    try { return $count = (int)$conn->query("SELECT COUNT(*) FROM mail_failures WHERE status = 'failed'")->fetch_row()[0]; } catch (Throwable) { return $count = 0; }
}
