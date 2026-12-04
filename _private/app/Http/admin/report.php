<?php
// GET /admin/reports?set=approved: .xlsx of every approved reservation (approved = awaiting payment, paid = confirmed),
//   the same set the dashboard counts as revenue.
// GET /admin/reports?set=pending: .xlsx of the Approvals queue (APPROVAL_QUEUE_SQL in app/config.php).
// Both sorted by reservation date, soonest first. Auditors may only download the approved set (it carries the audit columns).
declare(strict_types=1);
require ROOT . '/app/config.php';
require ROOT . '/app/auth.php';
$admin = require_admin();
require ROOT . '/app/db.php';
require ROOT . '/app/xlsx.php';

$pending = ($_GET['set'] ?? 'approved') === 'pending' && !$admin['is_auditor'];
$where = $pending ? APPROVAL_QUEUE_SQL : AUDIT_SCOPE_SQL; // fixed SQL, never user input
$rows = $conn->query("SELECT r.*, pa.full_name AS payment_added_by_name, au.full_name AS audited_by_name FROM reservations r
    LEFT JOIN admins pa ON pa.id = r.payment_added_by LEFT JOIN admins au ON au.id = r.audited_by
    WHERE $where ORDER BY reservation_date, start_time")->fetch_all(MYSQLI_ASSOC);
$statusText = fn(array $r) => match ($r['status']) {
    'pending'          => 'Pending review',
    'cancel_requested' => 'Cancel requested',
    'approved'         => $r['payment_submitted_at'] ? 'Payment to verify' : 'Approved, awaiting payment',
    'paid'             => 'Paid',
    default            => ucfirst($r['status']),
};

$date = fn(?string $v) => $v ? new DateTimeImmutable($v) : null;
$hour = fn(int $h) => date('g:i A', mktime($h, 0));
$data = array_map(function (array $r) use ($date, $hour, $statusText) {
    $start = (int)substr($r['start_time'], 0, 2);
    $fee = (float)$r['reservation_fee'];
    return [
        $r['reference'],
        AMENITY_LABELS[$r['amenity']] ?? $r['amenity'],
        $date($r['reservation_date']),
        $hour($start),
        $hour($start + (int)$r['duration_hours']),
        (int)$r['duration_hours'],
        $r['full_name'],
        $r['email'],
        $r['contact_no'],
        $r['address'],
        $r['resident_status'] === 'homeowner' ? 'Homeowner' : 'Non-member',
        $r['purpose'] === 'Others' && $r['purpose_other'] ? 'Others: ' . $r['purpose_other'] : $r['purpose'],
        (float)$r['total_amount'] - $fee,
        $fee,
        (float)$r['total_amount'],
        $statusText($r),
        PAYMENT_METHOD_LABELS[$r['payment_method'] ?? ''] ?? '',
        $r['payment_account_name'],
        $r['payment_reference'],
        $r['payment_proof_path'] ? ($r['payment_added_by'] ? 'Admin: ' . ($r['payment_added_by_name'] ?? 'removed user') : 'Guest') : '',
        $date($r['paid_at']),
        $date($r['created_at']),
        AUDIT_RESULTS[$r['audit_result'] ?? ''] ?? 'Not audited',
        $r['audited_by_name'],
        $date($r['audited_at']),
        $r['audit_note'],
    ];
}, $rows);

$header = ['Reference', 'Amenity', 'Date', 'Start', 'End', 'Hours', 'Full name', 'Email', 'Contact no.', 'Address', 'Resident status',
    'Purpose', 'Court rate', 'Reservation fee', 'Total', 'Status', 'Payment method', 'Account name', 'Payment reference', 'Proof uploaded by',
    'Paid on', 'Submitted on', 'Audit', 'Audited by', 'Audited on', 'Audit note'];
$widths = [18, 24, 12, 10, 10, 7, 24, 28, 14, 32, 15, 18, 12, 15, 12, 26, 16, 22, 18, 20, 12, 13, 12, 20, 12, 36];
$file = xlsx_build($pending ? 'Pending approvals' : 'Approved reservations', $header, $data, $widths, [12 => true, 13 => true, 14 => true]);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . ($pending ? 'pending-approvals-' : 'approved-reservations-') . date('Y-m-d') . '.xlsx"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: no-store');
readfile($file);
unlink($file);
