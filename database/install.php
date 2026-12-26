<?php
/**
 * Create or upgrade the PMDC database. Safe to re-run.
 *   php database/install.php --admin=principal@example.com    first install (prints a one-time password)
 *   php database/install.php                                  upgrade only
 *   php database/install.php --demo                           also add demo data, on a test machine only
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['SCRIPT_NAME'] ??= '';
require __DIR__ . '/../includes/config.php';
$opt = getopt('', ['admin:', 'demo']);

if (!preg_match('/^\w+$/', DB_NAME)) exit("DB_NAME may only contain letters, numbers and underscores.\n");
$root = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
try { $root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); }
catch (PDOException) { /* shared hosting: the database is created in the control panel */ }

// Tables owned by the data modules
foreach (['academic-calendar', 'academics', 'announcements', 'contact', 'gallery', 'staff', 'students', 'registration'] as $m) require_once __DIR__ . "/../includes/$m-data.php";
acal_init(); pmdc_academics_init(); pmdc_announcements_init(); pmdc_contact_init(); pmdc_gallery_init(); pmdc_staff_init(); pmdc_students_init(); reg_init();

$sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/schema.sql'));
foreach (array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql))) as $stmt) db()->exec($stmt);

if (!q('SELECT 1 FROM staff LIMIT 1')->fetch()) {
    $st = db()->prepare('INSERT INTO staff (name, designation, category, is_principal, subject, phone) VALUES (?,?,?,?,?,?)');
    foreach (require __DIR__ . '/staff-seed.php' as $row) $st->execute($row);
    echo "Added staff list from the prospectus.\n";
}
foreach ([['International Mother Language Day', 'আন্তর্জাতিক মাতৃভাষা দিবস', '02-21'], ['Independence Day', 'স্বাধীনতা দিবস', '03-26'], ['Bengali New Year', 'বাংলা নববর্ষ', '04-14'], ['May Day', 'মে দিবস', '05-01'], ['Victory Day', 'বিজয় দিবস', '12-16'], ['Christmas Day', 'বড়দিন', '12-25']] as [$en, $bn, $md]) {
    $y = (int)date('Y') + ((int)date('n') === 12 ? 1 : 0);
    q('INSERT IGNORE INTO holidays (name_en, name_bn, date) VALUES (?,?,?)', [$en, $bn, "$y-$md"]);
}

if ($email = strtolower(trim($opt['admin'] ?? ''))) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) exit("--admin must be an email address.\n");
    $pw = temp_password();
    q("INSERT INTO users (username, password_hash, role, name, must_change_password) VALUES (?,?,'admin','Administrator',1)
       ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), must_change_password = 1, is_active = 1, password_version = password_version + 1", [$email, password_hash($pw, PASSWORD_DEFAULT)]);
    echo "Admin login: $email\nOne-time password: $pw\nYou will choose a new password at first sign-in.\n";
}
if (isset($opt['demo'])) require __DIR__ . '/demo-seed.php';
echo "Database '" . DB_NAME . "' is ready.\n";
