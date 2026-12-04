<?php
// Saving a proof-of-payment file, shared by the guest pay page (resources/views/pay.php)
// and the admin's manual upload (app/Http/admin/payment-proof.php). Needs config.php loaded first.
declare(strict_types=1);

const MAX_PROOF = 5 * 1024 * 1024;
const PROOF_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

/**
 * Checks the uploaded file ($_FILES['proof']) and moves it under UPLOAD_DIR/Y/m/.
 * Returns the stored path relative to UPLOAD_DIR, or null with $error set to a message for the person uploading.
 * With $validateOnly the file is only checked (call again without it to save).
 */
function store_payment_proof(?array $f, ?string &$error, bool $validateOnly = false): ?string
{
    $error = null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) $error = 'Please attach the proof of payment.';
    elseif (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_PROOF) $error = 'File is larger than 5 MB.';
    elseif ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $error = 'The upload failed. Please try again.';
    if ($error) return null;

    // Real type from content, not from the name
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = PROOF_TYPES[$mime] ?? null;
    if (!$ext || (str_starts_with($mime, 'image/') && @getimagesize($f['tmp_name']) === false)) {
        $error = 'Only JPG, PNG or PDF files are accepted.';
        return null;
    }
    if ($validateOnly) return '';

    $subdir = date('Y/m');
    $rel = "$subdir/" . bin2hex(random_bytes(16)) . ".$ext";
    if ((!is_dir(UPLOAD_DIR . "/$subdir") && !mkdir(UPLOAD_DIR . "/$subdir", 0750, true)) || !move_uploaded_file($f['tmp_name'], UPLOAD_DIR . "/$rel")) {
        error_log('payment proof: could not save upload');
        $error = 'We could not save the file. Please try again later.';
        return null;
    }
    return $rel;
}
