<?php
// Booked hours for one amenity and date (counting "both courts" pickleball bookings on each court), for the form's time picker.  ?amenity=basketball&date=YYYY-MM-DD
// Pending and approved reservations both hold their slot (reserve.php rejects overlaps with either).
// Returns hours only, never who booked them.
declare(strict_types=1);
require __DIR__ . '/../../config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$amenity = (string)($_GET['amenity'] ?? '');
$date = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($_GET['date'] ?? ''));
if (!isset(AMENITY_CONFLICTS[$amenity]) || !$date || $date->format('Y-m-d') !== $_GET['date']) {
    http_response_code(422);
    exit(json_encode(['error' => 'Unknown amenity or date.']));
}

require __DIR__ . '/../../db.php';
$d = $date->format('Y-m-d');
$q = $conn->prepare(
    "SELECT HOUR(start_time) AS start, duration_hours AS hours FROM reservations
      WHERE FIND_IN_SET(amenity, ?) AND reservation_date = ? AND status IN ('pending', 'approved', 'paid', 'cancel_requested') ORDER BY start_time"
);
$conflicts = AMENITY_CONFLICTS[$amenity];
$q->bind_param('ss', $conflicts, $d);
$q->execute();
$booked = array_map(fn($r) => ['start' => (int)$r['start'], 'hours' => (int)$r['hours']], $q->get_result()->fetch_all(MYSQLI_ASSOC));

echo json_encode(['amenity' => $amenity, 'date' => $d, 'booked' => $booked]);
