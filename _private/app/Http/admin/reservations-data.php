<?php
// JSON for reservations.php.
//   ?date=YYYY-MM-DD  the day's bookings, KPIs and the pending-review list
//   ?id=N             one reservation in full
declare(strict_types=1);
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!current_admin() || current_admin()['is_auditor']) {
    http_response_code(401);
    exit(json_encode(['error' => 'Please sign in again.']));
}
require __DIR__ . '/../../db.php';

function rows(mysqli $conn, string $sql, string $types = '', array $args = []): array
{
    $q = $conn->prepare($sql);
    if ($types) $q->bind_param($types, ...$args);
    $q->execute();
    return $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- One reservation ----------
if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    $r = $id ? rows($conn, 'SELECT * FROM reservations WHERE id = ?', 'i', [$id])[0] ?? null : null;
    if (!$r) {
        http_response_code(404);
        exit(json_encode(['error' => 'Reservation not found.']));
    }
    $kind = fn(string $path) => str_ends_with($path, '.pdf') ? 'pdf' : 'image';
    exit(json_encode([
        'id'           => (int)$r['id'],
        'reference'    => $r['reference'],
        'amenity'      => AMENITY_LABELS[$r['amenity']] ?? $r['amenity'],
        'name'         => $r['full_name'],
        'email'        => $r['email'],
        'contact'      => $r['contact_no'],
        'address'      => $r['address'],
        'resident'     => $r['resident_status'],
        'date'         => $r['reservation_date'],
        'start'        => (int)substr($r['start_time'], 0, 2),
        'hours'        => (int)$r['duration_hours'],
        'purpose'      => $r['purpose'],
        'purposeOther' => $r['purpose_other'],
        'cancelReason' => $r['cancel_reason'],
        'total'        => (float)$r['total_amount'],
        'fee'          => (float)$r['reservation_fee'],
        'status'       => $r['status'],
        'createdAt'    => $r['created_at'],
        'files'        => ['validId' => $kind($r['valid_id_path']), 'selfie' => $kind($r['selfie_path'])],
    ]));
}

// ---------- One day ----------
$date = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($_GET['date'] ?? ''));
if (!$date) $date = new DateTimeImmutable('today');
$d = $date->format('Y-m-d');
$weekStart = $date->modify('monday this week')->format('Y-m-d');
$weekEnd = $date->modify('sunday this week')->format('Y-m-d');
$today = (new DateTimeImmutable('today'))->format('Y-m-d');

$day = rows($conn,
    "SELECT id, reference, amenity, full_name, HOUR(start_time) AS start, duration_hours AS hours, status, total_amount AS total, resident_status AS resident
       FROM reservations WHERE reservation_date = ? AND status IN ('pending', 'approved', 'paid', 'cancel_requested') ORDER BY start_time",
    's', [$d]);
$pending = rows($conn,
    "SELECT id, reference, amenity, full_name, reservation_date AS date, HOUR(start_time) AS start, duration_hours AS hours, total_amount AS total, status
       FROM reservations WHERE status IN ('pending', 'cancel_requested') AND reservation_date >= ? ORDER BY reservation_date, start_time LIMIT 50",
    's', [$today]);
$pendingCount = (int)rows($conn, "SELECT COUNT(*) AS n FROM reservations WHERE status IN ('pending', 'cancel_requested') AND reservation_date >= ?", 's', [$today])[0]['n'];
$revenue = (float)rows($conn,
    "SELECT COALESCE(SUM(total_amount), 0) AS t FROM reservations WHERE status IN ('approved', 'paid') AND reservation_date BETWEEN ? AND ?",
    'ss', [$weekStart, $weekEnd])[0]['t'];

$fix = fn(array $r) => ['id' => (int)$r['id'], 'reference' => $r['reference'], 'amenity' => $r['amenity'], 'name' => $r['full_name'],
    'start' => (int)$r['start'], 'hours' => (int)$r['hours'], 'total' => (float)$r['total']] + array_intersect_key($r, ['status' => 1, 'resident' => 1, 'date' => 1]);

echo json_encode([
    'date'    => $d,
    'today'   => $today,
    'now'     => (int)date('G'),
    'kpis'    => [
        'pending'  => $pendingCount,
        'count'    => count($day),
        'hours'    => array_sum(array_map(fn($r) => $r['hours'] * ($r['amenity'] === 'pickleball_both' ? 2 : 1), $day)),
        'capacity' => count(AMENITY_NAMES) * (CLOSE_HOUR - FIRST_START),
        'revenue'  => $revenue,
        'week'     => [$weekStart, $weekEnd],
    ],
    'day'     => array_map($fix, $day),
    'pending' => array_map($fix, $pending),
]);
