<?php
// Admin navigation links as [route, label], shared by the navbar (_head.php) and the full-screen menu (_menu.php).
// Auditors only get the Audit page; admins get everything; staff get everything but Audit, Rates and Users.
// "Failed emails" shows how many are waiting. Needs $admin from require_admin().
if (!isset($admin)) { http_response_code(404); exit; } // not a page of its own
$failedMail = failed_mail_count();
return $admin['is_auditor'] ? [['/admin/audit', 'Audit'], ['/', 'Public site']] : [
    ['/admin', 'Dashboard'], ['/admin/approvals', 'Approvals'], ['/admin/reservations', 'Schedule'], ['/admin/reservations/all', 'All reservations'],
    ['/admin/emails', 'Failed emails' . ($failedMail ? " ($failedMail)" : '')],
    ...($admin['is_admin'] ? [['/admin/audit', 'Audit'], ['/admin/rates', 'Rates'], ['/admin/users', 'Users']] : []), ['/reserve', 'New reservation'], ['/', 'Public site']];
