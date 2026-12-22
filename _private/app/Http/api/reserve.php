<?php
// POST multipart/form-data from resources/views/reserve.php.
// Rules: docs/amenity-reservation-spec.md. The client is never trusted:
// everything is re-validated, the total is re-computed and overlaps are rejected here.

declare(strict_types=1);
require __DIR__ . '/../../config.php';
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../db.php';
require __DIR__ . '/../../rates.php';
define('RATES', load_rates($conn));

const MAX_FILE = 5 * 1024 * 1024;
const MAX_HOURS = CLOSE_HOUR - FIRST_START; // no separate cap: a booking can run until closing (keep in sync with resources/views/reserve.php)
const MAX_DAYS_AHEAD = '+3 months'; // matches the form's calendar
const PURPOSES = ['Basketball', 'Volleyball', 'School Activities', 'Others'];
const FILE_TYPES = [
    'validId' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
    'selfie'  => ['image/jpeg' => 'jpg', 'image/png' => 'png'],
];

function respond(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body);
    exit;
}

function computeTotal(string $amenity, string $status, int $startHour, int $hours): int
{
    $total = 0;
    for ($h = $startHour; $h < $startHour + $hours; $h++) {
        $total += RATES[$amenity][$h >= 8 && $h < 18 ? 'day' : 'night'][$status];
    }
    return $total;
}

// One-time, non-refundable fee to secure an advance booking, by the start hour's period; same-day bookings pay none
function reservationFee(string $amenity, string $status, int $startHour, bool $sameDay): int
{
    return $sameDay ? 0 : RATES[$amenity]['fee'][$startHour >= 8 && $startHour < 18 ? 'day' : 'night'][$status];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Method not allowed.']);
}
// PHP drops the whole body when it exceeds post_max_size
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    respond(413, ['error' => 'The upload is too large. Each file must be under 5 MB.']);
}

// ---------- Fields ----------
$in = fn(string $k): string => trim((string)($_POST[$k] ?? ''));
$errors = [];

$amenity = $in('amenity');
if (!isset(RATES[$amenity])) $errors['amenity'] = 'Please choose an amenity.';

$fullName = $in('fullName');
if ($fullName === '' || mb_strlen($fullName) > 150) $errors['fullName'] = 'Please enter your full name.';

$email = $in('email');
if (mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email.';

$address = $in('address');
if ($address === '' || mb_strlen($address) > 255) $errors['address'] = 'Please enter your address.';

$contactNo = preg_replace('/[\s-]/', '', $in('contactNo'));
if (!preg_match('/^(09\d{9}|\+639\d{9})$/', $contactNo)) $errors['contactNo'] = 'Use a PH mobile number like 09XXXXXXXXX or +639XXXXXXXXX.';

$status = $in('residentStatus');
if (!in_array($status, ['homeowner', 'non_member'], true)) $errors['residentStatus'] = 'Please choose your resident status.';

$now = new DateTimeImmutable();
$today = $now->setTime(0, 0);
$date = DateTimeImmutable::createFromFormat('!Y-m-d', $in('reservationDate'));
if (!$date || $date->format('Y-m-d') !== $in('reservationDate')) $errors['reservationDate'] = 'Please pick a date.';
elseif ($date < $today) $errors['reservationDate'] = 'The date cannot be in the past.';
elseif ($date > $today->modify(MAX_DAYS_AHEAD)) $errors['reservationDate'] = 'Reservations open up to 3 months ahead.';

$startHour = preg_match('/^(\d{2}):00$/', $in('startTime'), $m) ? (int)$m[1] : -1;
if ($startHour < FIRST_START || $startHour > LAST_START) $errors['startTime'] = 'Please choose a start time.';
elseif ($date && $date == $today && $startHour <= (int)$now->format('G')) $errors['startTime'] = 'That start time has already passed.';

$hours = filter_var($in('durationHours'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAX_HOURS]]);
if ($hours === false) $errors['durationHours'] = 'Please choose an end time.';
elseif ($startHour >= 0 && $startHour + $hours > CLOSE_HOUR) $errors['durationHours'] = 'This runs past closing time (10:00 PM).';

$purpose = $purposeOther = null;
if ($amenity === 'basketball') {
    $purpose = $in('purpose');
    if (!in_array($purpose, PURPOSES, true)) $errors['purpose'] = 'Please choose a purpose.';
    if ($purpose === 'Others') {
        $purposeOther = $in('purposeOther');
        if ($purposeOther === '' || mb_strlen($purposeOther) > 120) $errors['purposeOther'] = 'Please specify the purpose.';
    }
}

// ---------- Files: real type from content, not from the name ----------
$finfo = new finfo(FILEINFO_MIME_TYPE);
$uploads = [];
foreach (FILE_TYPES as $field => $types) {
    $f = $_FILES[$field] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) { $errors[$field] = 'Please attach a file.'; continue; }
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_FILE) { $errors[$field] = 'File is larger than 5 MB.'; continue; }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { $errors[$field] = 'The upload failed. Please try again.'; continue; }
    $mime = $finfo->file($f['tmp_name']);
    if (!isset($types[$mime]) || (str_starts_with($mime, 'image/') && @getimagesize($f['tmp_name']) === false)) {
        $errors[$field] = $field === 'selfie' ? 'Only JPG or PNG files are accepted.' : 'Only JPG, PNG or PDF files are accepted.';
        continue;
    }
    $uploads[$field] = ['tmp' => $f['tmp_name'], 'ext' => $types[$mime]];
}

if ($errors) respond(422, ['error' => reset($errors), 'fields' => $errors]);

// ---------- Save ----------
$fee = reservationFee($amenity, $status, $startHour, $date == $today);
$total = computeTotal($amenity, $status, $startHour, $hours) + $fee;
$dateStr = $date->format('Y-m-d');
$startTime = sprintf('%02d:00:00', $startHour);

// Move files first; they are removed again if the reservation isn't saved
$subdir = $now->format('Y/m');
if (!is_dir(UPLOAD_DIR . "/$subdir") && !mkdir(UPLOAD_DIR . "/$subdir", 0750, true)) {
    error_log('reserve: cannot create upload dir ' . UPLOAD_DIR . "/$subdir");
    respond(500, ['error' => 'We could not save your files. Please try again later.']);
}
$saved = [];
$cleanup = function () use (&$saved) { foreach ($saved as $p) @unlink(UPLOAD_DIR . "/$p"); };
foreach ($uploads as $field => $u) {
    $rel = "$subdir/" . bin2hex(random_bytes(16)) . ".{$u['ext']}";
    if (!move_uploaded_file($u['tmp'], UPLOAD_DIR . "/$rel")) {
        $cleanup();
        error_log("reserve: move_uploaded_file failed for $field");
        respond(500, ['error' => 'We could not save your files. Please try again later.']);
    }
    $saved[$field] = $rel;
}

// One booking at a time per amenity + date, so two people can't take the same slot at once.
// All pickleball bookings share one lock because "both courts" clashes with either court.
$lockName = 'reserve:' . (str_starts_with($amenity, 'pickleball') ? 'pickleball' : $amenity) . ":$dateStr";
$lock = $conn->prepare('SELECT GET_LOCK(?, 10)');
$lock->bind_param('s', $lockName);
$lock->execute();
$release = fn() => $conn->query("DO RELEASE_LOCK('" . $conn->real_escape_string($lockName) . "')");
if ((int)$lock->get_result()->fetch_row()[0] !== 1) {
    $cleanup();
    respond(503, ['error' => 'The system is busy. Please try again in a moment.']);
}

try {
    // Overlap: existing start < new end AND existing end > new start (pending and approved hold the slot)
    $q = $conn->prepare(
        "SELECT 1 FROM reservations
          WHERE FIND_IN_SET(amenity, ?) AND reservation_date = ? AND status IN ('pending', 'approved', 'paid', 'cancel_requested')
            AND HOUR(start_time) < ? AND HOUR(start_time) + duration_hours > ?
          LIMIT 1"
    );
    $endHour = $startHour + $hours;
    $conflicts = AMENITY_CONFLICTS[$amenity];
    $q->bind_param('ssii', $conflicts, $dateStr, $endHour, $startHour);
    $q->execute();
    if ($q->get_result()->num_rows) {
        $cleanup();
        $release(); // respond() exits, which skips finally
        respond(409, ['error' => 'Part of that time is already booked. Please choose another time.', 'fields' => ['startTime' => 'Already booked.']]);
    }

    $ins = $conn->prepare(
        'INSERT INTO reservations
           (reference, amenity, full_name, email, contact_no, address, resident_status, reservation_date, start_time,
            duration_hours, purpose, purpose_other, total_amount, reservation_fee, valid_id_path, selfie_path)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    for ($try = 0; ; $try++) {
        $reference = 'CG-' . $now->format('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $ins->bind_param('sssssssssissddss', $reference, $amenity, $fullName, $email, $contactNo, $address, $status, $dateStr, $startTime,
            $hours, $purpose, $purposeOther, $total, $fee, $saved['validId'], $saved['selfie']);
        try {
            $ins->execute();
            $id = $ins->insert_id; // read now: RELEASE_LOCK below resets the connection's insert_id to 0
            break;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062 || $try >= 4) throw $e; // 1062: duplicate reference, pick another
        }
    }
} catch (Throwable $e) {
    $cleanup();
    $release();
    error_log('reserve: ' . $e->getMessage());
    respond(500, ['error' => 'We could not save your reservation. Please try again later.']);
}
$release();

// "Received" email with the guest's private cancel link (no account needed). A failed email never fails the booking.
// shortcut: no admin notice for new bookings yet (spec section 8, step 5); they show up in Approvals
// The booking is already saved: nothing below may turn it into an error, or the guest retries and hits their own slot (409).
$cancelUrl = null;
try {
    require __DIR__ . '/../../mailer.php';
    require __DIR__ . '/../../reservation-mail.php';
    $cancelUrl = new_cancel_link($conn, $id, $reference);
} catch (Throwable $e) {
    error_log("reserve: $reference saved, cancel link failed: " . $e->getMessage());
}

// Answer the guest first, then send the email, so a slow SMTP server can't hit the time limit before the reply
http_response_code(201);
echo json_encode(['reference' => $reference, 'totalAmount' => $total, 'reservationFee' => $fee, 'status' => 'pending', 'cancelUrl' => $cancelUrl]);
ignore_user_abort(true);
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
// shortcut: without PHP-FPM the email still runs before the reply is sent; move it to a queue if timeouts show up
if ($cancelUrl) {
    try {
        $q = $conn->prepare('SELECT * FROM reservations WHERE id = ?');
        $q->bind_param('i', $id);
        $q->execute();
        send_reservation_mail($q->get_result()->fetch_assoc(), 'received', $cancelUrl);
    } catch (Throwable $e) {
        error_log("reserve: $reference saved, received email failed: " . $e->getMessage());
    }
}
