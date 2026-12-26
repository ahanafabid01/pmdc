<?php
/** Exams, exam routine and admit cards. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action'); $id = (int)post('id'); $back = 'admin/exams';
    if ($act === 'create') {
        $y = post('class_year');
        if (post('name') === '' || !preg_match('/^20\d\d$/', post('year')) || ($y !== '' && !isset(YEARS[$y]))) flash('Enter a name and a four-digit year.', 'error');
        else { q('INSERT INTO exams (name, year, class_year) VALUES (?,?,?)', [post('name', 150), post('year'), $y]); $back = 'admin/exams?id=' . db()->lastInsertId(); audit('exam created', post('name') . ' ' . post('year')); flash('Exam created. Now add its routine.'); }
    } elseif ($act === 'toggle') q("UPDATE exams SET status = IF(status = 'active', 'closed', 'active') WHERE id = ?", [$id]);
    elseif ($act === 'admit') { q('UPDATE exams SET admit_cards = 1 - admit_cards WHERE id = ?', [$id]); $back .= "?id=$id"; }
    elseif ($act === 'delete') {
        if (q('SELECT 1 FROM exam_marks WHERE exam_id = ? LIMIT 1', [$id])->fetch()) flash('This exam has marks, so it cannot be deleted. Close it instead.', 'error');
        else { q('DELETE FROM exams WHERE id = ?', [$id]); audit('exam deleted', "exam $id"); flash('Exam deleted.'); }
    } elseif ($act === 'slot') {
        $back .= "?id=$id"; [$p, $d, $f, $t] = [post('program'), post('date'), post('start'), post('end')];
        if (!q('SELECT 1 FROM exams WHERE id = ?', [$id])->fetch() || ($p !== '' && !isset(programs()[$p])) || post('subject') === '' || !valid_date($d) || !valid_time($f) || !valid_time($t) || $t <= $f) flash('Choose a subject and date, with an end time after the start time.', 'error');
        else { q('INSERT INTO exam_schedule (exam_id, program_id, subject, exam_date, start_time, end_time, room) VALUES (?,?,?,?,?,?,?)', [$id, $p, post('subject'), $d, $f, $t, post('room', 60)]); $_SESSION['slot'] = [$p, $d, $f, $t]; flash('Paper added.'); }
    } elseif ($act === 'unslot') { $row = q('SELECT exam_id FROM exam_schedule WHERE id = ?', [$id])->fetchColumn(); q('DELETE FROM exam_schedule WHERE id = ?', [$id]); $back .= "?id=$row"; flash('Paper removed.'); }
    go($back);
}
if ($e = q('SELECT * FROM exams WHERE id = ?', [(int)get('id')])->fetch()) {
    $slots = q('SELECT * FROM exam_schedule WHERE exam_id = ? ORDER BY exam_date, start_time, program_id', [$e['id']])->fetchAll();
    $progs = array_filter(programs(), fn($id) => !$e['class_year'] || year_fits($id, $e['class_year']), ARRAY_FILTER_USE_KEY);
    $subs = [];
    foreach (q('SELECT id, compulsory_subjects c, optional_subjects o, fourth_subjects f FROM academics_programs')->fetchAll() as $r) if (isset($progs[$r['id']])) foreach (['c', 'o', 'f'] as $k) foreach (json_decode($r[$k] ?? '[]', true) ?: [] as $x) $subs[$x] = subject_en($x);
    asort($subs); [$p, $d, $f, $t] = $_SESSION['slot'] ?? ['', '', '10:00', '13:00'];
    portal_open("{$e['name']} {$e['year']}", 'exams', YEARS[$e['class_year']] ?? 'All years', '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/exams">All exams</a><form method="post"><input type="hidden" name="action" value="admit"><input type="hidden" name="id" value="' . $e['id'] . '"><button class="p-btn" type="submit">' . ($e['admit_cards'] ? 'Stop admit cards' : 'Issue admit cards') . '</button></form>');
    if ($e['admit_cards']) echo '<div class="p-alert">Students can download their admit cards now.</div>'; ?>
    <form class="p-card p-form" method="post"><h2 style="margin:0">Add a paper</h2><input type="hidden" name="action" value="slot"><input type="hidden" name="id" value="<?= $e['id'] ?>"><div class="p-row">
        <?= field('Programme', 'program', ['' => 'All programmes'] + $progs, $p) ?><?= field('Subject', 'subject', $subs) ?><?= field('Date', 'date', 'date', $d, 'required') ?><?= field('Starts', 'start', 'time', $f, 'required') ?><?= field('Ends', 'end', 'time', $t, 'required') ?><?= field('Room', 'room', 'text', '', 'maxlength="60"') ?></div><button class="p-btn" type="submit">Add paper</button></form>
    <div class="p-card"><h2>Routine</h2><?php if (!$slots) echo empty_note('No papers added yet.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Date</th><th>Time</th><th>Subject</th><th>Programme</th><th>Room</th><th></th></tr></thead><tbody><?php foreach ($slots as $r): ?><tr><td><?= fdate($r['exam_date'], 'D, j M Y') ?></td><td><?= fdate($r['start_time'], 'g:i A') ?> to <?= fdate($r['end_time'], 'g:i A') ?></td><td><?= h(subject_en($r['subject'])) ?></td><td><?= h(programs()[$r['program_id']] ?? 'All') ?></td><td><?= h($r['room'] ?: '—') ?></td><td class="num"><?= delete_button((int)$r['id'], 'this paper', 'unslot') ?></td></tr><?php endforeach; ?></tbody></table></div><?php } ?></div>
    <?php portal_close(); exit;
}
$rows = q('SELECT e.*, (SELECT COUNT(*) FROM exam_schedule s WHERE s.exam_id = e.id) papers FROM exams e ORDER BY e.id DESC')->fetchAll();
portal_open('Exams', 'exams', 'Teachers can enter marks while an exam is open.'); ?>
<form class="p-card p-form" method="post"><h2 style="margin:0">New exam</h2><input type="hidden" name="action" value="create"><div class="p-row"><?= field('Name', 'name', 'text', '', 'required maxlength="150" list="names" placeholder="Half-Yearly"') ?><?= field('Year', 'year', 'number', date('Y'), 'required min="2000" max="2099"') ?><?= field('For', 'class_year', ['' => 'All years'] + YEARS) ?><button class="p-btn" type="submit">Create exam</button></div><datalist id="names"><option>Half-Yearly</option><option>Year-Change</option><option>Pre-Test</option><option>Test</option></datalist></form>
<div class="p-card"><?php if (!$rows) echo empty_note('No exams yet.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Exam</th><th>For</th><th>Papers</th><th>Marks entry</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): $open = $r['status'] === 'active'; ?><tr><td><a class="p-link" href="?id=<?= $r['id'] ?>"><?= h("{$r['name']} {$r['year']}") ?></a></td><td><?= h(YEARS[$r['class_year']] ?? 'All years') ?></td><td><?= $r['papers'] ?></td><td><?= $open ? badge('Open', 'ok') : badge('Closed') ?></td><td class="num"><form method="post" class="p-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="p-btn is-plain is-small" type="submit"><?= $open ? 'Close' : 'Reopen' ?></button></form> <?= delete_button((int)$r['id'], "{$r['name']} {$r['year']}") ?></td></tr><?php endforeach; ?></tbody></table></div><?php } ?></div>
<?php portal_close();
