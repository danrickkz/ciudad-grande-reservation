<?php
// SMTP settings for mailer.php. Contains a password: keep this file out of version control and public folders.
if (!defined('MAILER')) { http_response_code(404); exit; } // only loaded by mailer.php

// Gmail: the password is a 16-character App Password (Google Account > Security > 2-Step Verification > App passwords),
// not the normal Gmail password. Gmail sends at most about 500 emails a day from a personal account.
$s = require dirname(__DIR__) . '/secrets.php';
return [
    'host'       => $s['smtp_host'],
    'port'       => $s['smtp_port'],
    'encryption' => 'tls',
    'username'   => $s['smtp_user'],
    'password'   => $s['smtp_pass'],
    'from_email' => $s['smtp_user'],
    'from_name'  => 'Ciudad Grande Reservations',
];
