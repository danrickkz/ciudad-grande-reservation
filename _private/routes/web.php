<?php
// URL => file that handles it (paths relative to the project root). Every request goes through public/index.php.
return [
    '/'                          => 'resources/views/home.php',
    '/reserve'                   => 'resources/views/reserve.php',
    '/cancel'                    => 'resources/views/cancel.php',
    '/pay'                       => 'resources/views/pay.php',

    '/api/reserve'               => 'app/Http/api/reserve.php',
    '/api/availability'          => 'app/Http/api/availability.php',

    '/admin'                     => 'resources/views/admin/dashboard.php',
    '/admin/login'               => 'resources/views/admin/login.php',
    '/admin/logout'              => 'app/Http/admin/logout.php',
    '/admin/reservations'        => 'resources/views/admin/reservations.php',
    '/admin/reservations/data'   => 'app/Http/admin/reservations-data.php',
    '/admin/reservations/action' => 'app/Http/admin/reservation-action.php',
    '/admin/reservations/delete' => 'app/Http/admin/reservation-delete.php', // admins only, permanent
    '/admin/reservations/all'    => 'resources/views/admin/all.php',
    '/admin/reservations/view'   => 'resources/views/admin/view.php',
    '/admin/reservations/payment' => 'app/Http/admin/payment-proof.php', // admin adds proof of payment by hand
    '/admin/reservations/receipt' => 'app/Http/admin/receipt.php',       // admin uploads the official receipt once paid
    '/admin/reservations/edit'   => 'resources/views/admin/edit.php',     // admins and auditors edit details / status
    '/admin/audit'               => 'resources/views/admin/audit.php',    // auditors (and admins, read-only)
    '/admin/audit/action'        => 'app/Http/admin/audit-action.php',
    '/admin/emails'              => 'resources/views/admin/emails.php',   // failed emails: retry or dismiss
    '/admin/approvals'           => 'resources/views/admin/approvals.php',
    '/admin/rates'               => 'resources/views/admin/rates.php',
    '/admin/reports'             => 'app/Http/admin/report.php',  // ?set=approved | pending
    '/admin/users'               => 'resources/views/admin/users.php',
    '/admin/file'                => 'app/Http/admin/file.php',
];
