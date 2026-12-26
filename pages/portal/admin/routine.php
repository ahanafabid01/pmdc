<?php
/** Weekly class routine. Refuses a slot that clashes with the class, the teacher or the room. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$classes = year_options();
$class = isset($classes[get('class')]) ? get('class') : (string)array_key_first($classes);
[$program, $year] = explode('|', $class);
$prog = q('SELECT * FROM academics_programs WHERE id = ?', [$program])->fetch();
$subjects = array_values(array_unique(array_merge(...array_map(fn($k) => json_decode($prog[$k] ?? '[]', true) ?: [], ['compulsory_subjects', 'optional_subjects', 'fourth_subjects']))));
$teachers = q("SELECT id, name FROM users WHERE role = 'teacher' AND is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete') { q('DELETE FROM class_routine WHERE id = ?', [(int)post('id')]); flash('Class removed from the routine.'); go("admin/routine?class=$class"); }
    [$day, $from, $to, $sub, $sec, $room, $t] = [(int)post('day'), post('start'), post('end'), post('subject'), strtoupper(post('section', 10)), post('room', 60), (int)post('teacher') ?: null];
    $err = !isset(DAYS[$day]) || !in_array($sub, $subjects, true) || ($t && !isset($teachers[$t])) ? 'Choose a day, subject and teacher from the lists.' : (!valid_time($from) || !valid_time($to) || $to <= $from ? 'The end time must be after the start time.' : '');
    if (!$err) foreach (q('SELECT r.*, u.name tname FROM class_routine r LEFT JOIN users u ON u.id = r.teacher_user_id WHERE day = ? AND start_time < ? AND end_time > ?', [$day, $to, $from])->fetchAll() as $r) {
        $where = class_label($r['program_id'], $r['year'], $r['section']) . ' (' . subject_en($r['subject']) . ')';
        if ($t && (int)$r['teacher_user_id'] === $t) $err = "{$r['tname']} is already teaching $where at that time.";
        elseif ($room !== '' && strcasecmp($r['room'], $room) === 0) $err = "Room $room is already used by $where at that time.";
        // Electives of one class may run side by side, so only the same subject is a clash
        elseif ($r['program_id'] === $program && $r['year'] === $year && $r['subject'] === $sub && ($r['section'] === $sec || $r['section'] === '' || $sec === '')) $err = "$where is already on the routine at that time.";
    }
    if (!$err) q('INSERT INTO class_routine (program_id, year, section, day, start_time, end_time, subject, teacher_user_id, room) VALUES (?,?,?,?,?,?,?,?,?)', [$program, $year, $sec, $day, $from, $to, $sub, $t, $room]);
    $_SESSION['rt'] = compact('day', 'from', 'to', 'sec');
    flash($err ?: 'Class added.', $err ? 'error' : 'ok');
    go("admin/routine?class=$class");
}
$last = $_SESSION['rt'] ?? ['day' => 0, 'from' => '10:00', 'to' => '10:40', 'sec' => ''];
portal_open('Class routine', 'routine', 'What you add here appears on the website and in the teacher and student portals.', '<button class="p-btn is-plain" type="button" data-print>Print</button>'); ?>
<form class="p-filter" method="get"><?= field('Class', 'class', $classes, $class, 'data-autosubmit') ?></form>
<form class="p-card p-form no-print" method="post" action="?class=<?= h($class) ?>"><h2 style="margin:0">Add a class</h2><div class="p-row">
    <?= field('Day', 'day', DAYS, (string)$last['day']) ?><?= field('Starts', 'start', 'time', $last['from'], 'required') ?><?= field('Ends', 'end', 'time', $last['to'], 'required') ?>
    <?= field('Subject', 'subject', array_combine($subjects, array_map('subject_en', $subjects))) ?><?= field('Teacher', 'teacher', ['' => 'Not decided'] + $teachers) ?><?= field('Room', 'room', 'text', '', 'maxlength="60"') ?><?= field('Section', 'section', 'text', $last['sec'], 'maxlength="10" placeholder="All"') ?></div>
    <button class="p-btn" type="submit">Add to routine</button></form>
<?php routine_view(routine_rows('r.program_id = ? AND r.year = ?', [$program, $year]), false, fn($r) => '<div class="no-print">' . delete_button((int)$r['id'], 'this class') . '</div>');
portal_close();
