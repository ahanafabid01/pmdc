<?php
/** Admission applications and their settings (open/closed dates, fee, payment numbers). */
require_once __DIR__ . '/config.php';

function reg_init(): void {
    $db = db();
    $db->exec("CREATE TABLE IF NOT EXISTS registrations (
        id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ref_number       VARCHAR(30)  NOT NULL UNIQUE,
        session          VARCHAR(9)   NOT NULL,
        program_type     ENUM('hsc','degree') NOT NULL,
        personal_data    JSON         NOT NULL,
        academic_data    JSON         NOT NULL,
        payment_method   VARCHAR(20)  NOT NULL DEFAULT '',
        transaction_id   VARCHAR(60)  NOT NULL DEFAULT '',
        amount_paid      DECIMAL(8,2) NOT NULL DEFAULT 0,
        payment_date     DATE         NOT NULL,
        photo_path       VARCHAR(255) DEFAULT NULL,
        certificate_path VARCHAR(255) DEFAULT NULL,
        birth_cert_path  VARCHAR(255) DEFAULT NULL,
        status           ENUM('pending','approved','rejected') DEFAULT 'pending',
        rejection_reason TEXT         DEFAULT NULL,
        admin_note       TEXT         DEFAULT NULL,
        submitted_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
        reviewed_at      TIMESTAMP    NULL,
        reviewed_by      VARCHAR(100) DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $db->exec("CREATE TABLE IF NOT EXISTS registration_settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value JSON NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

/** Validation rules: personal/academic field => [label, required, pattern|null, max length]. */
function reg_fields(string $type): array {
    $x = $type === 'hsc' ? 'ssc' : 'hsc'; $X = strtoupper($x);
    return ['personal' => [
        'full_name_en' => ['Full name (English)', true, "/^[A-Za-z .'\\-]{3,}$/", 100], 'full_name_bn' => ['Full name (Bangla)', true, null, 100],
        'dob' => ['Date of birth', true, '/^\d{4}-\d\d-\d\d$/', 10], 'religion' => ['Religion', true, null, 30], 'blood_group' => ['Blood group', false, '/^(A|B|AB|O)[+-]$/', 3],
        'nid_number' => ['National ID number', false, '/^\d{10}(\d{3})?(\d{4})?$/', 17], 'birth_cert_num' => ['Birth certificate number', true, '/^\d{16,17}$/', 17],
        'father_name' => ["Father's name", true, null, 100], 'father_nid' => ["Father's NID", false, '/^\d{10}(\d{3})?(\d{4})?$/', 17], 'father_occupation' => ["Father's occupation", false, null, 100],
        'mother_name' => ["Mother's name", true, null, 100], 'mother_nid' => ["Mother's NID", false, '/^\d{10}(\d{3})?(\d{4})?$/', 17], 'mother_occupation' => ["Mother's occupation", false, null, 100],
        'guardian_phone' => ['Guardian phone', true, '/^01[3-9]\d{8}$/', 11], 'student_phone' => ['Student phone', false, '/^01[3-9]\d{8}$/', 11], 'email' => ['Email', true, '/^[^@\s]+@[^@\s]+\.[^@\s]+$/', 150],
        'present_address' => ['Present address', true, null, 500], 'permanent_address' => ['Permanent address', false, null, 500],
    ], 'academic' => [
        "{$x}_roll" => ["$X roll", true, '/^\d{4,12}$/', 12], "{$x}_reg" => ["$X registration number", true, '/^\d{6,15}$/', 15], "{$x}_board" => ["$X board", true, null, 40],
        "{$x}_year" => ["$X passing year", true, '/^20\d\d$/', 4], "{$x}_gpa" => ["$X GPA", true, '/^([1-4](\.\d{1,2})?|5(\.0{1,2})?)$/', 4], "{$x}_group" => ["$X group", true, null, 40],
        'prev_institution' => ['Previous institution', true, null, 200], ($type === 'hsc' ? 'desired_group' : 'desired_program') => [$type === 'hsc' ? 'Group' : 'Programme', true, null, 60],
    ]];
}

/** Same person or payment already used this session? Returns a message or ''. */
function reg_duplicate(string $type, string $session, array $p, array $a, string $txn): string {
    $x = $type === 'hsc' ? 'ssc' : 'hsc';
    foreach ([['transaction_id = ?', $txn, t('এই ট্রানজেকশন আইডি আগে ব্যবহার করা হয়েছে।', 'This transaction ID has already been used.')],
              ["JSON_VALUE(personal_data, '$.birth_cert_num') = ?", $p['birth_cert_num'], t('এই জন্ম নিবন্ধন নম্বরে আগেই একটি আবেদন আছে।', 'An application with this birth certificate number already exists.')],
              ["JSON_VALUE(academic_data, '$.{$x}_reg') = ?", $a["{$x}_reg"], t('এই রেজিস্ট্রেশন নম্বরে আগেই একটি আবেদন আছে।', 'An application with this registration number already exists.')]] as [$cond, $v, $msg]) {
        // A rejected applicant may apply again, but a payment can only be used once
        if (q("SELECT 1 FROM registrations WHERE program_type = ? AND session = ? AND $cond" . ($v === $txn ? '' : " AND status <> 'rejected'"), [$type, $session, $v])->fetch()) return $msg;
    }
    return '';
}

/** Store an application and return its reference number. */
function reg_insert(string $type, string $session, array $p, array $a, array $pay, array $files): string {
    db()->beginTransaction();
    q('INSERT INTO registrations (ref_number, session, program_type, personal_data, academic_data, payment_method, transaction_id, amount_paid, payment_date, photo_path, certificate_path, birth_cert_path) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
        [bin2hex(random_bytes(8)), $session, $type, json_encode($p, JSON_UNESCAPED_UNICODE), json_encode($a, JSON_UNESCAPED_UNICODE), $pay['method'], $pay['txn'], $pay['amount'], $pay['date'], $files['photo'], $files['certificate'], $files['birth_cert']]);
    // Built from the row id, so two applicants at the same moment never share a number
    $id  = (int)db()->lastInsertId();
    $ref = 'PMDC-' . ($type === 'hsc' ? 'HSC' : 'DEG') . '-' . substr($session, 0, 4) . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
    while (q('SELECT 1 FROM registrations WHERE ref_number = ?', [$ref])->fetch()) $ref .= 'A';   // older references used a different count
    q('UPDATE registrations SET ref_number = ? WHERE id = ?', [$ref, $id]);
    db()->commit();
    return $ref;
}

function reg_get(string $ref): ?array {
    $r = q('SELECT * FROM registrations WHERE ref_number = ?', [$ref])->fetch();
    if (!$r) return null;
    foreach (['personal_data', 'academic_data'] as $k) $r[$k] = json_decode($r[$k], true) ?: [];
    return $r;
}

/** Turn an application into a student. Must run inside a transaction. Returns [student id, roll]. */
function reg_enroll(array $r, string $section, string $roll = ''): array {
    $p = $r['personal_data']; $a = $r['academic_data'];
    $prog = q('SELECT id, name FROM academics_programs WHERE type = ? AND name = ?', [$r['program_type'], $a['desired_group'] ?? $a['desired_program'] ?? ''])->fetch();
    if (!$prog) throw new RuntimeException('The programme in this application no longer exists.');
    if ($roll === '') {
        // Session year + programme number + serial, e.g. 26 3 001. The lock stops two approvals taking the same roll.
        $no = array_search($prog['id'], q('SELECT id FROM academics_programs ORDER BY id')->fetchAll(PDO::FETCH_COLUMN), true) + 1;
        $prefix = substr($r['session'], 2, 2) . $no;
        $last = (int)q("SELECT COALESCE(MAX(CAST(SUBSTRING(roll, ?) AS UNSIGNED)), 0) FROM students WHERE roll REGEXP ? FOR UPDATE", [strlen($prefix) + 1, "^{$prefix}[0-9]{3}$"])->fetchColumn();
        $roll = $prefix . str_pad((string)($last + 1), 3, '0', STR_PAD_LEFT);
    }
    $id = 'stu-' . bin2hex(random_bytes(6));
    $w  = preg_split('/\s+/', trim($p['full_name_en']));
    $col = ['id' => $id, 'name' => $p['full_name_en'], 'initials' => strtoupper($w[0][0] . (count($w) > 1 ? end($w)[0] : '')), 'roll' => $roll, 'regno' => '', 'year' => $r['program_type'] === 'hsc' ? 'xi' : '1st',
        'academic_group' => $prog['name'], 'program_type' => $r['program_type'], 'program_id' => $prog['id'], 'optional_subject' => implode(',', (array)($a['optional_subjects'] ?? [])), 'fourth_subject' => $a['fourth_subject'] ?? '',
        'section' => $section, 'session' => $r['session'], 'institution' => $a['prev_institution'] ?? '', 'dob' => $p['dob'] ?: null, 'gender' => 'Female', 'religion' => $p['religion'] ?? '', 'blood_group' => $p['blood_group'] ?? '',
        'nid' => $p['nid_number'] ?? '', 'birth_cert' => $p['birth_cert_num'] ?? '', 'phone' => $p['student_phone'] ?? '', 'email' => $p['email'] ?? '', 'present_addr' => $p['present_address'] ?? '', 'permanent_addr' => $p['permanent_address'] ?? '',
        'father_name' => $p['father_name'] ?? '', 'father_nid' => $p['father_nid'] ?? '', 'father_occ' => $p['father_occupation'] ?? '', 'mother_name' => $p['mother_name'] ?? '', 'mother_nid' => $p['mother_nid'] ?? '', 'mother_occ' => $p['mother_occupation'] ?? '',
        'guardian_phone' => $p['guardian_phone'] ?? '', 'photo_url' => $r['photo_path'], 'color' => '#1d4ed8', 'added_date' => date('Y-m-d'), 'registration_ref' => $r['ref_number']];
    q('INSERT INTO students (' . implode(',', array_keys($col)) . ') VALUES (' . rtrim(str_repeat('?,', count($col)), ',') . ')', array_values($col));
    return [$id, $roll];
}

/* ── Settings ── */
function reg_settings_get(): array {
    $d = ['status' => 'closed', 'session' => date('Y') . '-' . (date('Y') + 1), 'fee' => 200, 'open_date' => '', 'close_date' => '', 'bkash' => '', 'nagad' => '', 'rocket' => ''];
    $s = ['hsc' => $d, 'degree' => $d];
    foreach (q('SELECT setting_key, setting_value FROM registration_settings')->fetchAll() as $r) if (isset($s[$r['setting_key']])) $s[$r['setting_key']] = array_merge($d, json_decode($r['setting_value'], true) ?: []);
    return $s;
}
function reg_settings_save(string $type, array $v): void {
    q('INSERT INTO registration_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$type, json_encode($v, JSON_UNESCAPED_UNICODE)]);
}

/**
 * Determine actual registration state for a type.
 * Returns array with 'state' => 'not_open_yet' | 'open' | 'closed'
 *
 * Rules:
 *  1. status !== 'open'                       → closed (admin manually closed)
 *  2. open_date set and today < open_date      → not_open_yet
 *  3. close_date set and today > close_date    → closed (auto-expired)
 *  4. Otherwise                               → open
 */
function reg_get_status(string $type): array {
    $settings = reg_settings_get();
    $s        = $settings[$type] ?? [];

    $status     = $s['status']     ?? 'closed';
    $open_date  = $s['open_date']  ?? '';
    $close_date = $s['close_date'] ?? '';
    $session    = $s['session']    ?? '2026-2027';
    $fee        = $s['fee']        ?? 200;

    $today = date('Y-m-d');

    if ($status !== 'open') {
        return [
            'state'      => 'closed',
            'session'    => $session,
            'fee'        => $fee,
            'open_date'  => $open_date,
            'close_date' => $close_date,
            'settings'   => $s,
        ];
    }

    if ($open_date && $today < $open_date) {
        return [
            'state'      => 'not_open_yet',
            'session'    => $session,
            'fee'        => $fee,
            'open_date'  => $open_date,
            'close_date' => $close_date,
            'settings'   => $s,
        ];
    }

    if ($close_date && $today > $close_date) {
        return [
            'state'      => 'closed',
            'session'    => $session,
            'fee'        => $fee,
            'open_date'  => $open_date,
            'close_date' => $close_date,
            'settings'   => $s,
        ];
    }

    return [
        'state'      => 'open',
        'session'    => $session,
        'fee'        => $fee,
        'open_date'  => $open_date,
        'close_date' => $close_date,
        'settings'   => $s,
    ];
}
