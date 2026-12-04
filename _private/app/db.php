<?php
if (isset($conn) && $conn instanceof mysqli) return; // already connected this request (auth.php opens it for the session check)
require_once __DIR__ . '/config.php'; // APP_TIMEZONE (Asia/Manila), so MySQL's clock below always matches PHP's
$__s = require dirname(__DIR__) . '/secrets.php';
$servername = $__s['db_host'];
$username = $__s['db_user'];
$password = $__s['db_pass'];
$dbname = $__s['db_name'];

// Create connection (details go to the server log, never to the browser)
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
} catch (mysqli_sql_exception $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('The system is temporarily unavailable. Please try again in a few minutes.');
}
if ($conn->connect_error) {
    error_log('DB connection failed: ' . $conn->connect_error);
    http_response_code(503);
    exit('The system is temporarily unavailable. Please try again in a few minutes.');
}
$conn->set_charset("utf8mb4");
// Keep MySQL's NOW()/CURRENT_TIMESTAMP in the same timezone as PHP (APP_TIMEZONE in config.php)
$conn->query("SET time_zone = '" . app_utc_offset() . "'");

// Approved but unpaid past the deadline -> late, which frees the slot. Runs on each request instead of a cron job.
$conn->query("UPDATE reservations SET status = 'late' WHERE status = 'approved' AND payment_submitted_at IS NULL AND payment_due_at < NOW()");
