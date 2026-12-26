<?php
/** Marks entry. A teacher can only read or write marks for a subject and paper assigned to them. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/grading.php';
require_once __DIR__ . '/../shell.php';
$uid    = (int)$user['id'];
$exams  = q("SELECT * FROM exams WHERE status = 'active' ORDER BY id DESC")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$mine   = array_column(assignments_of($uid), null, 'id');
$exam   = (int)get('exam'); $ex = $exams[$exam] ?? null;
$aid    = (int)get('subject'); $a = $mine[$aid] ?? null;
$students = $saved = []; $locked = false; $full = 100.0;
if ($ex && $a) {
    $prog = q('SELECT * FROM academics_programs WHERE id = ?', [$a['program_id']])->fetch();
    $students = q('SELECT id, name, roll, section, optional_subject, fourth_subject FROM students WHERE year <> \'left\' AND program_id = ?' . ($ex['class_year'] ? ' AND year = ?' : '') . ' ORDER BY LENGTH(roll), roll', $ex['class_year'] ? [$a['program_id'], $ex['class_year']] : [$a['program_id']])->fetchAll();
    $students = array_filter($students, fn($s) => takes_subject($s, $a['subject_name'], $prog));
    $key    = [$exam, $a['program_id'], $a['subject_name'], $a['paper']];
    $rows   = q('SELECT student_id, mark, full_marks, is_published FROM exam_marks WHERE exam_id = ? AND program_id = ? AND subject_name = ? AND paper = ?', $key)->fetchAll();
    $saved  = array_column($rows, 'mark', 'student_id');
    $locked = (bool)array_filter($rows, fn($r) => $r['is_published']);
    $full   = (float)($rows[0]['full_marks'] ?? 100);
}
$entered = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ex && $a) {
    $full = (float)post('full'); $given = (array)($_POST['m'] ?? []); $errors = []; $clean = [];
    if ($locked) $errors[] = 'These marks are submitted and locked. Ask the office to reopen them.';
    if ($full < 1 || $full > 300) $errors[] = 'Full marks must be between 1 and 300.';
    foreach ($students as $s) {
        $v = is_string($given[$s['id']] ?? null) ? trim($given[$s['id']]) : '';
        $entered[$s['id']] = $v;
        if ($v !== '' && (!is_numeric($v) || $v < 0 || $v > $full)) $errors[] = "{$s['name']} (roll {$s['roll']}): the mark must be between 0 and " . (0 + $full) . '.';
        $clean[$s['id']] = $v === '' ? null : (float)$v;
    }
    if (!$errors && $students) {
        $submit = post('do') === 'submit';
        db()->beginTransaction();
        $ins = db()->prepare('INSERT INTO exam_marks (exam_id, student_id, program_id, subject_name, paper, teacher_id, mark, full_marks, is_published) VALUES (?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE mark = VALUES(mark), full_marks = VALUES(full_marks), teacher_id = VALUES(teacher_id), is_published = VALUES(is_published)');
        foreach ($clean as $id => $v) $ins->execute([$exam, $id, $a['program_id'], $a['subject_name'], $a['paper'], $uid, $v, $full, (int)$submit]);
        audit($submit ? 'marks submitted' : 'marks draft saved', "{$ex['name']} / {$a['program_id']} / " . paper_label($a));
        db()->commit();
        flash($submit ? 'Marks submitted to the office and locked.' : 'Draft saved. Submit when every mark is final.');
        go("teacher/grades?exam=$exam&subject=$aid");
    }
    foreach (array_slice($errors, 0, 5) as $e) flash($e, 'error');   // shown below, with the typed values kept
}
portal_open('Marks entry', 'grades', 'Save a draft at any time. Submitting locks the marks and sends them to the office.');
?>
<form class="p-filter" method="get">
    <?= field('Exam', 'exam', ['' => 'Choose an exam'] + array_map(fn($e) => "{$e['name']} {$e['year']}" . ($e['class_year'] ? ' (' . YEARS[$e['class_year']] . ')' : ''), $exams), (string)$exam, 'data-autosubmit') ?>
    <?= field('Subject', 'subject', ['' => 'Choose a subject'] + array_map(fn($x) => paper_label($x) . ', ' . (programs()[$x['program_id']] ?? ''), $mine), (string)$aid, 'data-autosubmit') ?>
</form>
<?php if (!$ex || !$a) { echo '<div class="p-card">' . empty_note(!$exams ? 'No exam is open for marks entry.' : (!$mine ? 'No subject is assigned to you.' : 'Choose an exam and a subject to begin.')) . '</div>'; portal_close(); exit; } ?>
<form class="p-card" method="post">
    <h2><?= h(paper_label($a)) ?>, <?= h("{$ex['name']} {$ex['year']}") ?> <?= $locked ? badge('Submitted and locked', 'ok') : ($saved ? badge('Draft', 'warn') : badge('Not started')) ?></h2>
    <?php if (!$students) echo empty_note('No students take this subject in this class.'); else { ?>
    <?= field('Full marks', 'full', 'number', (string)(0 + $full), 'min="1" max="300" step="0.5" required ' . ($locked ? 'disabled' : '') . ' style="max-width:140px"') ?>
    <table class="p-table" style="margin:14px 0"><thead><tr><th>Roll</th><th>Name</th><th>Mark</th></tr></thead><tbody>
    <?php foreach ($students as $s): $v = $entered[$s['id']] ?? (isset($saved[$s['id']]) ? (string)(0 + $saved[$s['id']]) : ''); ?>
        <tr><td><?= h($s['roll']) ?></td><td><?= h($s['name']) ?></td><td><?php if ($locked) echo $v === '' ? badge('Absent', 'bad') : h($v); else { ?><input type="number" name="m[<?= h($s['id']) ?>]" value="<?= h($v) ?>" min="0" max="300" step="0.5" inputmode="decimal" aria-label="Mark for <?= h($s['name']) ?>"><?php } ?></td></tr>
    <?php endforeach; ?></tbody></table>
    <?php if (!$locked): ?><p class="p-empty">Leave a mark blank if the student was absent. An absent student fails the subject.</p>
        <div class="p-actions"><button class="p-btn is-plain" type="submit" name="do" value="draft">Save draft</button><button class="p-btn" type="submit" name="do" value="submit" onclick="return confirm('Submit these marks? You will not be able to change them afterwards.')">Submit marks</button></div>
    <?php endif; } ?>
</form>
<?php portal_close();
