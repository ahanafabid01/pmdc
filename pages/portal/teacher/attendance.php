<?php
/** Take attendance and see reports. A teacher only reaches classes in their assigned programmes. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/grading.php';
require_once __DIR__ . '/../shell.php';
$uid     = (int)$user['id'];
$classes = class_options($uid);
$class   = get('class');
if (!isset($classes[$class])) $class = (string)array_key_first($classes);
[$program, $year, $section] = $class ? explode('|', $class) : ['', '', ''];
$report  = get('view') === 'report';
$date    = valid_date(get('date')) ? get('date') : date('Y-m-d');
$period  = min(8, max(1, (int)(get('period') ?: 1)));
$oldest  = date('Y-m-d', strtotime('-7 days'));

// Only students who take one of this teacher's subjects
$students = [];
if ($class) {
    $prog = q('SELECT * FROM academics_programs WHERE id = ?', [$program])->fetch();
    $subs = array_column(array_filter(assignments_of($uid), fn($a) => $a['program_id'] === $program), 'subject_name');
    foreach (q("SELECT id, name, roll, optional_subject, fourth_subject FROM students WHERE program_id = ? AND year = ? AND UPPER(COALESCE(NULLIF(section,''),'A')) = ? ORDER BY LENGTH(roll), roll", [$program, $year, $section])->fetchAll() as $s) {
        foreach ($subs as $sub) if (takes_subject($s, $sub, $prog)) { $students[$s['id']] = $s; break; }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'teacher/attendance?' . http_build_query(['class' => $class, 'date' => $date, 'period' => $period]);
    if (!$students || get('class') !== $class) { flash('There are no students in this class.', 'error'); go('teacher/attendance'); }
    if ($date > date('Y-m-d') || $date < $oldest) { flash('Attendance can be recorded for today or the last 7 days.', 'error'); go($back); }
    $marks  = array_filter((array)($_POST['s'] ?? []), 'is_string');
    db()->beginTransaction();
    // LAST_INSERT_ID(id) returns the existing sheet when it is being corrected
    q('INSERT INTO attendance_records (teacher_user_id, program_id, academic_group, year, section, period, att_date) VALUES (?,?,?,?,?,?,?)
       ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), updated_at = NOW()', [$uid, $program, $program, $year, $section, $period, $date]);
    $rid = (int)db()->lastInsertId();
    q('DELETE FROM attendance_statuses WHERE record_id = ?', [$rid]);
    $ins = db()->prepare('INSERT INTO attendance_statuses (record_id, student_id, status) VALUES (?,?,?)');
    $n = 0;
    foreach ($students as $id => $_) { $a = ($marks[$id] ?? 'present') === 'absent'; $n += $a; $ins->execute([$rid, $id, $a ? 'absent' : 'present']); }
    db()->commit();
    flash('Attendance saved: ' . (count($students) - $n) . " present, $n absent.");
    go($back);
}

$from = valid_date(get('from')) ? get('from') : date('Y-m-01');
$to   = valid_date(get('to')) ? get('to') : date('Y-m-d');
if ($report && $class) {
    // Counts only the classes a student was listed in, so late joiners are not marked absent
    $rows = q("SELECT s.roll, s.name, COUNT(a.record_id) total, COALESCE(SUM(a.status='present'),0) present
        FROM students s JOIN attendance_statuses a ON a.student_id = s.id JOIN attendance_records ar ON ar.id = a.record_id
        WHERE ar.teacher_user_id = ? AND ar.program_id = ? AND ar.year = ? AND ar.section = ? AND ar.att_date BETWEEN ? AND ?
        GROUP BY s.id, s.roll, s.name ORDER BY LENGTH(s.roll), s.roll", [$uid, $program, $year, $section, $from, $to])->fetchAll();
    if (get('csv')) csv_out("attendance-$program-$year-$section", ['Roll', 'Name', 'Classes', 'Present', 'Absent', 'Percent'],
        array_map(fn($r) => [$r['roll'], $r['name'], $r['total'], $r['present'], $r['total'] - $r['present'], round(100 * $r['present'] / $r['total'], 1)], $rows));
}

portal_open('Attendance', 'attendance', $report ? 'Totals for the classes you have recorded.' : 'Everyone starts as present. Mark who is absent, then save.');
$q = fn(array $x) => BASE_URL . '/teacher/attendance?' . http_build_query($x);
?>
<nav class="p-tabs" aria-label="Attendance"><a href="<?= h($q(['class' => $class])) ?>"<?= $report ? '' : ' aria-current="page"' ?>>Take attendance</a><a href="<?= h($q(['class' => $class, 'view' => 'report'])) ?>"<?= $report ? ' aria-current="page"' : '' ?>>Report</a></nav>
<?php if (!$classes) { echo empty_note('No classes yet. They appear once the office assigns you a subject and students are enrolled.'); portal_close(); exit; } ?>
<form class="p-filter no-print" method="get">
    <?php if ($report): ?><input type="hidden" name="view" value="report"><?php endif; ?>
    <?= field('Class', 'class', $classes, $class, 'data-autosubmit') ?>
    <?php if ($report) echo field('From', 'from', 'date', $from), field('To', 'to', 'date', $to), '<button class="p-btn" type="submit">Show</button><button class="p-btn is-plain" type="submit" name="csv" value="1">Download CSV</button><button class="p-btn is-plain" type="button" data-print>Print</button>';
    else echo field('Date', 'date', 'date', $date, 'data-autosubmit min="' . $oldest . '" max="' . date('Y-m-d') . '"'), field('Period', 'period', array_combine(range(1, 8), array_map(fn($p) => "Period $p", range(1, 8))), (string)$period, 'data-autosubmit'); ?>
</form>
<?php if ($report): ?>
    <div class="p-card"><h2><?= h(class_label($program, $year, $section)) ?>, <?= fdate($from) ?> to <?= fdate($to) ?></h2>
        <?php if (!$rows) echo empty_note('No attendance recorded in this period.'); else { ?>
        <div class="p-scroll"><table class="p-table"><thead><tr><th>Roll</th><th>Name</th><th class="num">Classes</th><th class="num">Present</th><th class="num">Absent</th><th>Attendance</th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?><tr><td><?= h($r['roll']) ?></td><td><?= h($r['name']) ?></td><td class="num"><?= $r['total'] ?></td><td class="num"><?= $r['present'] ?></td><td class="num"><?= $r['total'] - $r['present'] ?></td><td><?= percent_bar(round(100 * $r['present'] / $r['total'], 1)) ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php } ?>
    </div>
<?php else:
    $saved = q('SELECT a.student_id, a.status FROM attendance_statuses a JOIN attendance_records ar ON ar.id = a.record_id WHERE ar.teacher_user_id = ? AND ar.program_id = ? AND ar.year = ? AND ar.section = ? AND ar.period = ? AND ar.att_date = ?', [$uid, $program, $year, $section, $period, $date])->fetchAll(PDO::FETCH_KEY_PAIR); ?>
    <form class="p-card" method="post" action="<?= h($q(['class' => $class, 'date' => $date, 'period' => $period])) ?>">
        <h2><?= h(class_label($program, $year, $section)) ?>, <?= fdate($date, 'l j F') ?>, Period <?= $period ?> <?= $saved ? badge('Already saved, you can correct it', 'info') : '' ?></h2>
        <?php if (!$students) echo empty_note('No students in this class take your subjects.'); else { ?>
        <table class="p-table"><thead><tr><th>Roll</th><th>Name</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($students as $id => $s): $abs = ($saved[$id] ?? '') === 'absent'; ?>
            <tr><td><?= h($s['roll']) ?></td><td><?= h($s['name']) ?></td><td><span class="p-choice" role="radiogroup" aria-label="<?= h($s['name']) ?>">
                <label><input type="radio" name="s[<?= h($id) ?>]" value="present"<?= $abs ? '' : ' checked' ?>><span>Present</span></label><label><input type="radio" name="s[<?= h($id) ?>]" value="absent"<?= $abs ? ' checked' : '' ?>><span>Absent</span></label></span></td></tr>
        <?php endforeach; ?></tbody></table>
        <p><button class="p-btn" type="submit">Save attendance</button></p><?php } ?>
    </form>
<?php endif; portal_close();
