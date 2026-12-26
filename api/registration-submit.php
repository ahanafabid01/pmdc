<?php
/** Public admission form. Everything the browser sends is checked again here. */
require_once dirname(__DIR__) . '/includes/registration-data.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);
// PHP drops the whole body when it is larger than post_max_size
if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) json_error('Your files are too large together. Use a smaller photo and PDFs under 5 MB each.', 413);
$type = $_POST['type'] ?? '';
if (!in_array($type, ['hsc', 'degree'], true)) json_error('Unknown form.');
$reg = reg_get_status($type);
if ($reg['state'] !== 'open') json_error('Admission is not open at the moment.');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (q("SELECT COUNT(*) FROM login_attempts WHERE username = '#apply' AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE", [$ip])->fetchColumn() >= 30) json_error('Too many applications from this connection. Please wait 15 minutes.', 429);

$errors = []; $clean = [];
foreach (reg_fields($type) as $part => $fields) {
    $in = json_decode((string)($_POST["{$part}_data"] ?? ''), true) ?: [];
    foreach ($fields as $k => [$label, $required, $pattern, $max]) {
        $v = is_scalar($in[$k] ?? '') ? trim((string)($in[$k] ?? '')) : '';
        if ($v === '' && $required) $errors[$k] = "$label is required.";
        elseif (mb_strlen($v) > $max) $errors[$k] = "$label is too long.";
        elseif ($v !== '' && $pattern && !preg_match($pattern, $v)) $errors[$k] = "Check the $label.";
        $clean[$part][$k] = $v;
    }
    $raw[$part] = $in;
}
$p = $clean['personal']; $a = $clean['academic'];
if (!isset($errors['dob'])) {
    $d = DateTime::createFromFormat('!Y-m-d', $p['dob']);
    if (!$d || $d->format('Y-m-d') !== $p['dob'] || $d > new DateTime('-13 years') || $d < new DateTime('-60 years')) $errors['dob'] = 'Check the date of birth.';
}
$name = $a[$type === 'hsc' ? 'desired_group' : 'desired_program'];
$prog = q('SELECT * FROM academics_programs WHERE type = ? AND name = ?', [$type, $name])->fetch();
$key  = $type === 'hsc' ? 'desired_group' : 'desired_program';
if (!$prog && !isset($errors[$key])) $errors[$key] = 'Choose one from the list.';
if ($prog && $type === 'hsc') {
    $opt = array_values(array_unique(array_filter((array)($raw['academic']['optional_subjects'] ?? []), 'is_string')));
    $fourth = is_string($raw['academic']['fourth_subject'] ?? null) ? $raw['academic']['fourth_subject'] : '';
    $okOpt = json_decode($prog['optional_subjects'] ?? '[]', true) ?: []; $ok4 = json_decode($prog['fourth_subjects'] ?? '[]', true) ?: [];
    if ($okOpt && (count($opt) !== 3 || array_diff($opt, $okOpt))) $errors[$key] = 'Choose exactly 3 elective subjects.';
    elseif ($ok4 && (!in_array($fourth, $ok4, true) || in_array($fourth, $opt, true))) $errors[$key] = 'Choose a 4th subject that is not one of your electives.';
    $a += ['optional_subjects' => $opt, 'fourth_subject' => $fourth];
}
$pay = ['method' => (string)($_POST['payment_method'] ?? ''), 'txn' => strtoupper(trim((string)($_POST['transaction_id'] ?? ''))), 'amount' => (float)($_POST['amount_paid'] ?? 0), 'date' => (string)($_POST['payment_date'] ?? '')];
if (!in_array($pay['method'], ['bKash', 'Nagad', 'Rocket'], true)) $errors['payment_method'] = 'Choose how you paid.';
if (!preg_match('/^[A-Z0-9]{6,30}$/', $pay['txn'])) $errors['transaction_id'] = 'Check the transaction ID.';
if ($pay['amount'] < (float)$reg['fee'] || $pay['amount'] > 100000) $errors['amount_paid'] = "The fee is ৳{$reg['fee']}.";
$d = DateTime::createFromFormat('!Y-m-d', $pay['date']);
if (!$d || $d->format('Y-m-d') !== $pay['date'] || $d > new DateTime()) $errors['payment_date'] = 'Check the payment date.';
foreach (['photo' => 'photo', 'certificate' => 'certificate', 'birth_cert' => 'birth certificate'] as $k => $l) if (($_FILES[$k]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) $errors["file_$k"] = "Add your $l.";
if ($errors) json_out(['success' => false, 'message' => reset($errors), 'errors' => $errors], 422);
if ($dup = reg_duplicate($type, $reg['session'], $p, $a, $pay['txn'])) json_error($dup, 409);

$files = [];
try {
    $files['photo']       = save_upload($_FILES['photo'], 'private/applications', ['jpg', 'png'], 2);
    $files['certificate'] = save_upload($_FILES['certificate'], 'private/applications', ['pdf', 'jpg', 'png'], 5);
    $files['birth_cert']  = save_upload($_FILES['birth_cert'], 'private/applications', ['pdf', 'jpg', 'png'], 5);
    $ref = reg_insert($type, $reg['session'], $p, $a, $pay, $files);
} catch (Throwable $e) {
    foreach (array_filter($files) as $f) @unlink(APP_ROOT . '/' . $f);   // do not keep documents of a failed application
    if ($e instanceof UploadError) json_error($e->getMessage(), 422);
    throw $e;
}
q("INSERT INTO login_attempts (username, ip) VALUES ('#apply', ?)", [$ip]);
json_out(['success' => true, 'ref_number' => $ref]);
