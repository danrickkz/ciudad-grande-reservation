<?php
declare(strict_types=1);
require __DIR__ . '/../../auth.php';

// POST + CSRF token so another site can't sign the admin out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok($_POST['csrf'] ?? null)) {
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}
header('Location: ' . url('/admin/login'));
