<?php
/** Demo data for a test machine. Run through install.php --demo. Logins are written to database/demo-logins.txt. */
if (PHP_SAPI !== 'cli' || !defined('APP_ROOT')) { http_response_code(404); exit; }
if (q('SELECT 1 FROM students LIMIT 1')->fetch()) { echo "Demo data skipped: this database already has students.\n"; return; }
require_once __DIR__ . '/../pages/portal/shell.php';
db()->beginTransaction();
mt_srand(1994);
$logins = [];
$login = function (string $u, string $role, string $name, ?string $stu = null, ?int $staff = null) use (&$logins) {
    $pw = create_login($u, $role, $name, $stu, $staff); q('UPDATE users SET must_change_password = 0 WHERE username = ?', [mb_strtolower($u)]); $logins[] = "$role  $u  $pw";
    return (int)db()->lastInsertId() ?: (int)q('SELECT id FROM users WHERE username = ?', [mb_strtolower($u)])->fetchColumn();
};
$login('admin@demo.test', 'admin', 'Demo Administrator');
$teachers = [];
foreach (q("SELECT id, name FROM staff WHERE category = 'teacher' AND is_principal = 0 ORDER BY id LIMIT 4")->fetchAll() as $i => $t) $teachers[] = $login('teacher' . ($i + 1) . '@demo.test', 'teacher', $t['name'], null, (int)$t['id']);

$first = ['Fatema', 'Ayesha', 'Nusrat', 'Sumaiya', 'Tania', 'Mim', 'Sadia', 'Jannat', 'Rima', 'Laboni', 'Shirin', 'Farzana'];
$last = ['Akter', 'Khatun', 'Begum', 'Sultana', 'Jahan'];
$prog = q("SELECT * FROM academics_programs WHERE id = 'hsc-science'")->fetch();
$comp = json_decode($prog['compulsory_subjects'], true); $opt = array_slice(json_decode($prog['optional_subjects'], true), 0, 3);
$fourth = array_values(array_filter(json_decode($prog['fourth_subjects'], true) ?: [], fn($s) => !in_array($s, $opt, true)))[0] ?? '';
$subjects = [...$comp, ...$opt]; $students = [];
foreach (['xi' => 12, 'xii' => 8] as $year => $n) for ($i = 1; $i <= $n; $i++) {
    $roll = ($year === 'xi' ? '26' : '25') . sprintf('1%03d', $i); $name = $first[$i - 1] . ' ' . $last[$i % 5]; $id = "stu-demo-$roll";
    q('INSERT INTO students (id, name, initials, roll, regno, program_type, program_id, academic_group, year, section, session, optional_subject, fourth_subject, gender, father_name, guardian_phone, added_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,CURDATE())',
        [$id, $name, name_initials($name), $roll, '20' . $roll . '77', 'hsc', $prog['id'], $prog['name'], $year, 'A', ($year === 'xi' ? 2026 : 2025) . '-' . ($year === 'xi' ? 2027 : 2026), implode(',', $opt), $fourth, 'Female', 'Demo Father', '017000' . $roll]);
    $students[$year][] = $id;
    if ($i <= 2) $login($roll, 'student', $name, $id);
}
foreach ($subjects as $i => $s) q("INSERT INTO teacher_assignments (user_id, program_id, subject_name, paper) VALUES (?,?,?,'')", [$teachers[$i % 4], $prog['id'], $s]);
foreach (range(0, 4) as $d) foreach (range(0, 3) as $p) { $k = ($d + $p) % count($subjects); foreach (['xi', 'xii'] as $j => $y) { $k2 = ($k + $j) % count($subjects);
    q("INSERT INTO class_routine (program_id, year, section, day, start_time, end_time, subject, teacher_user_id, room) VALUES (?,?,'A',?,?,?,?,?,?)", [$prog['id'], $y, $d, sprintf('%02d:00', 9 + $p), sprintf('%02d:45', 9 + $p), $subjects[$k2], $teachers[$k2 % 4], (string)(101 + $j)]); } }
for ($back = 1; $back <= 28; $back++) {
    $date = date('Y-m-d', strtotime("-$back days")); if ((int)date('w', strtotime($date)) > 4) continue;
    foreach (['xi', 'xii'] as $y) { q("INSERT INTO attendance_records (teacher_user_id, program_id, academic_group, year, section, period, att_date) VALUES (?,?,?,?,'A',1,?)", [$teachers[0], $prog['id'], $prog['name'], $y, $date]); $rid = (int)db()->lastInsertId();
        foreach ($students[$y] as $i => $sid) q('INSERT INTO attendance_statuses (record_id, student_id, status) VALUES (?,?,?)', [$rid, $sid, mt_rand(1, 100) <= ($i % 5 === 4 ? 60 : 92) ? 'present' : 'absent']); }
}
$yr = date('Y');
q("INSERT INTO exams (name, year, status, class_year) VALUES ('Half-Yearly Examination', ?, 'active', 'xi')", [$yr]); $done = (int)db()->lastInsertId();
q("INSERT INTO exams (name, year, status, class_year, admit_cards) VALUES ('Pre-Test Examination', ?, 'active', 'xii', 1)", [date('Y', strtotime('+20 days'))]); $next = (int)db()->lastInsertId();
foreach ($students['xi'] as $i => $sid) foreach ($subjects as $k => $s) q("INSERT INTO exam_marks (exam_id, student_id, program_id, subject_name, paper, teacher_id, mark, full_marks, is_published) VALUES (?,?,?,?,'',?,?,100,1)", [$done, $sid, $prog['id'], $s, $teachers[$k % 4], max(20, min(98, mt_rand(45, 92) - ($i === 4 ? 30 : 0)))]);
foreach ($students['xi'] as $sid) if ($fourth) q("INSERT INTO exam_marks (exam_id, student_id, program_id, subject_name, paper, teacher_id, mark, full_marks, is_published) VALUES (?,?,?,?,'',?,?,100,1)", [$done, $sid, $prog['id'], $fourth, $teachers[0], mt_rand(50, 90)]);
q('INSERT INTO exam_releases (exam_id, program_id, is_released, released_at) VALUES (?,?,1,NOW())', [$done, $prog['id']]);
foreach ($subjects as $k => $s) q("INSERT INTO exam_schedule (exam_id, program_id, subject, exam_date, start_time, end_time, room) VALUES (?,'hsc-science',?,?,'10:00','13:00','201')", [$next, $s, date('Y-m-d', strtotime('+' . (20 + 2 * $k) . ' days'))]);
foreach ($students as $list) foreach ($list as $i => $sid) { q("INSERT INTO fees (student_id, title, amount, due_date, paid_at, method) VALUES (?,'Tuition, first quarter',1200,?,?,?)", [$sid, date('Y-m-d', strtotime('-10 days')), $i % 3 ? date('Y-m-d', strtotime('-15 days')) : null, $i % 3 ? 'Cash' : '']); }
q("INSERT INTO materials (teacher_user_id, program_id, year, section, subject, kind, title, body, due_at) VALUES (?,?,'xi','A',?,'assignment','Problem set 1','Solve the exercises at the end of chapter 1. Write your answers on paper and upload a photo or PDF.',?)", [$teachers[0], $prog['id'], $subjects[0], date('Y-m-d 23:59:00', strtotime('+7 days'))]);
q("INSERT INTO leave_requests (student_id, from_date, to_date, reason) VALUES (?,?,?,'Family event')", [$students['xi'][0], date('Y-m-d', strtotime('+3 days')), date('Y-m-d', strtotime('+4 days'))]);
db()->commit();
file_put_contents(__DIR__ . '/demo-logins.txt', "Demo logins. Delete this file and the demo data before real use.\n\n" . implode("\n", $logins) . "\n");
echo "Demo data added. Logins are in database/demo-logins.txt\n";
