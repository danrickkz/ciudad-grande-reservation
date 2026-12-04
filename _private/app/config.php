<?php
// Settings shared by the public API and the admin pages.
declare(strict_types=1);
if (defined('APP_TIMEZONE')) return; // already loaded this request (auth.php and db.php load it too, so no page can miss the timezone)

// ONE place to change the timezone for the whole site (PHP dates, MySQL NOW(), and the browser JS on the booking page).
// Use any PHP timezone name, e.g. 'Asia/Manila', 'Asia/Singapore', 'America/New_York'.
const APP_TIMEZONE = 'Asia/Manila';
date_default_timezone_set(APP_TIMEZONE);

/** Current UTC offset of APP_TIMEZONE as '+08:00', used to align the MySQL session clock. */
if (!function_exists('app_utc_offset')) {
    function app_utc_offset(): string
    {
        $s = (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->getOffset();
        return sprintf('%s%02d:%02d', $s < 0 ? '-' : '+', intdiv(abs($s), 3600), intdiv(abs($s) % 3600, 60));
    }
}

// Outside the web root so uploaded IDs and selfies can't be fetched by URL
const UPLOAD_DIR = __DIR__ . '/../uploads';

const AMENITY_NAMES = ['pickleball' => 'Pickleball Court 1', 'pickleball_2' => 'Pickleball Court 2', 'basketball' => 'Basketball Court'];
// Booking both pickleball courts is one reservation that blocks Court 1 and Court 2 (and costs both)
const AMENITY_LABELS = AMENITY_NAMES + ['pickleball_both' => 'Pickleball Courts 1 & 2'];
// Bookings that clash with a booking of the key amenity (comma list for FIND_IN_SET)
const AMENITY_CONFLICTS = [
    'pickleball' => 'pickleball,pickleball_both', 'pickleball_2' => 'pickleball_2,pickleball_both',
    'pickleball_both' => 'pickleball,pickleball_2,pickleball_both', 'basketball' => 'basketball',
];
// Site address used in email links, e.g. 'https://reserve.ciudadgrande.ph'. Leave '' only for local testing (see app/reservation-mail.php).
define('APP_URL', (require __DIR__ . '/../secrets.php')['app_url']);
// What the Approvals page (and its report) lists: new bookings, cancel requests and payments waiting to be verified
const APPROVAL_QUEUE_SQL = "(status IN ('pending', 'cancel_requested') OR (status = 'approved' AND payment_submitted_at IS NOT NULL))";
const FIRST_START = 8, LAST_START = 21;
const CLOSE_HOUR = 22;   // open 8:00 AM to 10:00 PM, keep in sync with resources/views/reserve.php

// Admin user roles (admins.role). admin: everything. staff: everything except Users and Rates.
// auditor: the Audit page; reviews approved and paid reservations, marks them verified or flagged, and (like admins) can edit a reservation.
const ROLES = ['admin' => 'Admin', 'staff' => 'Staff', 'auditor' => 'Auditor'];

// Ways a guest can pay. Each QR shows on the pay page and in the "please pay" email. qr = path inside the public folder.
const PAYMENT_OPTIONS = [
    'gotyme'   => ['label' => 'GoTyme Bank',  'qr' => 'assets/qr/qr.jpg'],
    'instapay' => ['label' => 'InstaPay QR',  'qr' => 'assets/qr/qr-instapay.png'],
];
// Extra methods only an admin can record when adding proof of payment by hand (admin/view.php)
const MANUAL_PAYMENT_METHODS = ['cash' => 'Cash', 'other' => 'Other'];
define('PAYMENT_METHOD_LABELS', array_map(fn($o) => $o['label'], PAYMENT_OPTIONS) + MANUAL_PAYMENT_METHODS); // key => label, every method

// Audit statuses the auditor can record, and the SQL that clears an audit when a reservation's status or payment changes
const AUDIT_RESULTS = ['verified' => 'Verified', 'flagged' => 'Flagged'];
const AUDIT_SCOPE_SQL = "status IN ('approved', 'paid')";
const AUDIT_RESET_SQL = 'audit_result = NULL, audit_note = NULL, audited_by = NULL, audited_at = NULL';

