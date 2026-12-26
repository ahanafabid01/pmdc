<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/papers.php';
$s = current_student();
$print = '<a class="p-btn is-plain" href="' . BASE_URL . '/student/exams">Back</a><button class="p-btn" type="button" data-print>Print or save PDF</button>';
if ($id = (int)get('admit')) {
    if (!$ex = admit_exam($s, $id)) { flash('Admit cards for that exam are not available.', 'error'); go('student/exams'); }
    portal_open('Admit card', 'exams', '', $print); admit_card($s, $ex); portal_close(); exit;
}
if ($id = (int)get('result')) {
    $ex = q('SELECT * FROM exams WHERE id = ?', [$id])->fetch(); $r = $ex ? released_result($s, $id) : null;
    if (!$r) { flash('That result has not been published.', 'error'); go('student/exams'); }
    portal_open('Marksheet', 'exams', '', $print); marksheet($s, $ex, $r); portal_close(); exit;
}
portal_open('Exams & results', 'exams');
$any = false; $results = '';
foreach (q('SELECT * FROM exams ORDER BY id DESC')->fetchAll() as $e) {
    if ($r = released_result($s, (int)$e['id'])) $results .= '<tr><td><a class="p-link" href="?result=' . $e['id'] . '">' . h("{$e['name']} {$e['year']}") . '</a></td><td class="num">' . $r['gpa'] . '</td><td class="num">' . $r['letter'] . '</td><td>' . ($r['passed'] ? badge('Passed', 'ok') : badge('Failed', 'bad')) . '</td></tr>';
    if ($e['status'] !== 'active' || ($e['class_year'] !== '' && $e['class_year'] !== $s['year'])) continue;
    $rows = exam_rows($s, (int)$e['id']);
    if (!$rows && $r) continue;   // finished, listed under Results
    $any = true; ?>
    <section class="p-card"><div class="p-head" style="margin-bottom:10px"><h2 style="margin:0"><?= h("{$e['name']} {$e['year']}") ?></h2><?php if ($e['admit_cards'] && $rows): ?><a class="p-btn is-small" href="?admit=<?= $e['id'] ?>">Admit card</a><?php endif; ?></div>
    <?php $rows ? schedule_table($rows) : print(empty_note('The exam routine has not been published yet.')); ?></section>
<?php }
if (!$any) echo '<div class="p-card">' . empty_note('No upcoming exams.') . '</div>'; ?>
<section class="p-card"><h2>Results</h2><?= $results ? '<table class="p-table"><thead><tr><th>Exam</th><th class="num">GPA</th><th class="num">Grade</th><th>Result</th></tr></thead><tbody>' . $results . '</tbody></table>' : empty_note('No results have been published for you yet.') ?></section>
<?php portal_close();
