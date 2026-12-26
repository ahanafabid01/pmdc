<?php
/** Results: who has submitted marks, the tabulation sheet, and release to students. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/grading.php';
require_once __DIR__ . '/../shell.php';
$exams = array_map(fn($e) => "{$e['name']} {$e['year']}" . ($e['class_year'] ? ' (' . YEARS[$e['class_year']] . ')' : ''), q('SELECT id, name, year, class_year FROM exams ORDER BY id DESC')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC));
$exam = (int)get('exam'); $program = get('program');
$ready = isset($exams[$exam], programs()[$program]);
if ($ready) {
    $progress = q('SELECT ta.subject_name, ta.paper, GROUP_CONCAT(DISTINCT u.name SEPARATOR \', \') teacher,
            (SELECT MAX(em.is_published) FROM exam_marks em WHERE em.exam_id = ? AND em.program_id = ta.program_id AND em.subject_name = ta.subject_name AND em.paper = ta.paper) pub
        FROM teacher_assignments ta JOIN users u ON u.id = ta.user_id WHERE ta.program_id = ? GROUP BY ta.program_id, ta.subject_name, ta.paper ORDER BY ta.subject_name, ta.paper', [$exam, $program])->fetchAll();
    $done = count(array_filter($progress, fn($r) => $r['pub']));
    $released = (bool)q('SELECT is_released FROM exam_releases WHERE exam_id = ? AND program_id = ?', [$exam, $program])->fetchColumn();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $act = post('action');
        if ($act === 'release' || $act === 'withdraw') {
            if ($act === 'release' && !$done) flash('No subject has been submitted yet.', 'error');
            else { q('INSERT INTO exam_releases (exam_id, program_id, is_released, released_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE is_released = VALUES(is_released), released_at = NOW()', [$exam, $program, (int)($act === 'release')]); audit($act === 'release' ? 'results released' : 'results withdrawn', "{$exams[$exam]} / $program"); flash($act === 'release' ? 'Results released. Students can see them now.' : 'Results withdrawn. Students can no longer see them.'); }
        } elseif ($act === 'reopen') {
            if ($released) flash('Withdraw the results before reopening a subject.', 'error');
            else { q('UPDATE exam_marks SET is_published = 0 WHERE exam_id = ? AND program_id = ? AND subject_name = ? AND paper = ?', [$exam, $program, post('subject'), post('paper')]); audit('marks reopened', "{$exams[$exam]} / $program / " . subject_en(post('subject'))); flash('Reopened. The teacher can correct the marks and submit again.'); }
        }
        go("admin/results?exam=$exam&program=$program");
    }
    // Tabulation: every student with submitted marks, best result first
    $by = [];
    foreach (q('SELECT m.*, s.name, s.roll, s.year, s.section, s.fourth_subject FROM exam_marks m JOIN students s ON s.id = m.student_id WHERE m.exam_id = ? AND m.program_id = ? AND m.is_published = 1', [$exam, $program])->fetchAll() as $r) $by[$r['student_id']][] = $r;
    $tab = [];
    foreach ($by as $m) $tab[] = $m[0] + ['r' => compute_result($m, (string)$m[0]['fourth_subject'])];
    usort($tab, fn($a, $b) => [$b['r']['gpa'], array_sum(array_column($b['r']['subjects'], 'mark'))] <=> [$a['r']['gpa'], array_sum(array_column($a['r']['subjects'], 'mark'))]);
    if (get('csv')) csv_out('results-' . $exams[$exam] . "-$program", ['Place', 'Roll', 'Name', 'GPA', 'Grade', 'Result', 'Subjects'], array_map(fn($t, $i) => [$i + 1, $t['roll'], $t['name'], $t['r']['gpa'], $t['r']['letter'], $t['r']['passed'] ? 'Passed' : 'Failed', implode('; ', array_map(fn($x) => subject_en($x['subject']) . ' ' . ($x['absent'] ? 'Ab' : 0 + $x['mark']) . ' ' . $x['letter'], $t['r']['subjects']))], $tab, array_keys($tab)));
}
portal_open('Results', 'results', 'Check that every teacher has submitted, then release the results to students.'); ?>
<form class="p-filter" method="get"><?= field('Exam', 'exam', ['' => 'Choose an exam'] + $exams, (string)$exam, 'data-autosubmit') ?><?= field('Programme', 'program', ['' => 'Choose a programme'] + programs(), $program, 'data-autosubmit') ?></form>
<?php if (!$ready) { echo '<div class="p-card">' . empty_note($exams ? 'Choose an exam and a programme.' : 'Create an exam first, under Exams.') . '</div>'; portal_close(); exit; }
$wait = count($progress) - $done; ?>
<div class="p-card"><h2>Marks submitted: <?= $done ?> of <?= count($progress) ?> subjects <?= $released ? badge('Released to students', 'ok') : badge('Not released') ?></h2>
<?php if (!$progress) echo empty_note('No teachers are assigned to this programme yet.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Subject</th><th>Teacher</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($progress as $r): ?><tr><td><?= h(paper_label($r)) ?></td><td><?= h($r['teacher']) ?></td><td><?= $r['pub'] ? badge('Submitted', 'ok') : ($r['pub'] === null ? badge('Not started', 'bad') : badge('Draft', 'warn')) ?></td><td class="num"><?php if ($r['pub'] && !$released): ?><form method="post" class="p-inline"><input type="hidden" name="action" value="reopen"><input type="hidden" name="subject" value="<?= h($r['subject_name']) ?>"><input type="hidden" name="paper" value="<?= h($r['paper']) ?>"><button class="p-btn is-plain is-small" type="submit">Reopen</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<form method="post"<?= !$released && $wait ? ' data-confirm="' . $wait . ' subjects are not submitted. GPAs will be worked out without them. Release anyway?"' : '' ?>><input type="hidden" name="action" value="<?= $released ? 'withdraw' : 'release' ?>"><p><button class="p-btn <?= $released ? 'is-danger' : '' ?>" type="submit"<?= $done ? '' : ' disabled' ?>><?= $released ? 'Withdraw results' : 'Release results' ?></button></p></form><?php } ?></div>
<?php if ($tab): ?><div class="p-card"><div class="p-head" style="margin-bottom:10px"><h2 style="margin:0">Tabulation sheet, <?= h($exams[$exam]) ?>, <?= h(programs()[$program]) ?></h2><div class="p-actions"><a class="p-btn is-plain is-small" href="?exam=<?= $exam ?>&amp;program=<?= h($program) ?>&amp;csv=1">Download CSV</a><button class="p-btn is-plain is-small" type="button" data-print>Print</button></div></div>
<div class="p-scroll"><table class="p-table"><thead><tr><th>Roll</th><th>Name</th><th>Marks</th><th class="num">GPA</th><th class="num">Grade</th></tr></thead><tbody><?php foreach ($tab as $t): ?><tr><td><?= h($t['roll']) ?></td><td><?= h($t['name']) ?></td><td><?= h(implode(', ', array_map(fn($x) => subject_en($x['subject']) . ' ' . ($x['absent'] ? 'Ab' : 0 + $x['mark']), $t['r']['subjects']))) ?></td><td class="num"><?= $t['r']['gpa'] ?></td><td class="num"><?= $t['r']['passed'] ? $t['r']['letter'] : badge('F', 'bad') ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif;
portal_close();
