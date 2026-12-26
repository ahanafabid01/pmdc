<?php
/** Student records: search, add, edit, import, export, move a class up a year. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
const RELIGIONS = ['', 'Islam', 'Hindu', 'Christian', 'Buddhist', 'Other'];
const BLOOD = ['', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
// column => [label, max length, pattern]
const STUDENT_TEXT = ['name' => ['Full name', 150, null], 'roll' => ['Class roll', 20, '/^[A-Za-z0-9\-]+$/'], 'regno' => ['Registration no.', 30, null], 'section' => ['Section', 10, null], 'session' => ['Session', 20, null], 'institution' => ['Previous institution', 200, null],
    'dob' => ['Date of birth', 10, null], 'religion' => ['Religion', 30, null], 'blood_group' => ['Blood group', 3, null], 'nid' => ['National ID', 17, '/^\d{10}(\d{3})?(\d{4})?$/'], 'birth_cert' => ['Birth certificate no.', 17, '/^\d{16,17}$/'],
    'phone' => ['Phone', 11, '/^01[3-9]\d{8}$/'], 'email' => ['Email', 190, '/^[^@\s]+@[^@\s]+\.[^@\s]+$/'], 'present_addr' => ['Present address', 500, null], 'permanent_addr' => ['Permanent address', 500, null],
    'father_name' => ["Father's name", 150, null], 'father_phone' => ["Father's phone", 11, '/^01[3-9]\d{8}$/'], 'father_occ' => ["Father's occupation", 100, null], 'father_nid' => ["Father's NID", 17, '/^\d{10}(\d{3})?(\d{4})?$/'],
    'mother_name' => ["Mother's name", 150, null], 'mother_phone' => ["Mother's phone", 11, '/^01[3-9]\d{8}$/'], 'mother_occ' => ["Mother's occupation", 100, null], 'mother_nid' => ["Mother's NID", 17, '/^\d{10}(\d{3})?(\d{4})?$/'],
    'guardian_name' => ['Guardian', 150, null], 'guardian_phone' => ["Guardian's phone", 11, '/^01[3-9]\d{8}$/'], 'guardian_rel' => ['Relationship', 50, null]];
const IMPORT_COLS = ['roll', 'name', 'regno', 'programme', 'year', 'section', 'session', 'phone', 'father_name', 'mother_name', 'guardian_phone', 'electives', 'fourth_subject'];

/** Clean and check one student. Returns [columns, error]. */
$check = function (array $in, string $id): array {
    $c = [];
    foreach (STUDENT_TEXT as $k => [$label, $max, $re]) {
        $c[$k] = mb_substr(trim((string)($in[$k] ?? '')), 0, $max);
        if ($c[$k] !== '' && $re && !preg_match($re, $c[$k])) return [$c, "Check the $label."];
    }
    $c['section'] = strtoupper($c['section']) ?: 'A';
    [$c['program_id'], $c['year']] = array_pad(explode('|', (string)($in['class'] ?? '')), 2, '');
    if ($c['name'] === '' || $c['roll'] === '') return [$c, 'Name and class roll are required.'];
    if (!isset(programs()[$c['program_id']]) || !(year_fits($c['program_id'], $c['year']) || $c['year'] === 'left')) return [$c, 'Choose a class.'];
    if ($c['dob'] !== '' && (!valid_date($c['dob']) || $c['dob'] >= date('Y-m-d'))) return [$c, 'Check the date of birth.'];
    foreach (['roll', 'regno'] as $u) if ($c[$u] !== '' && q("SELECT 1 FROM students WHERE $u = ? AND id <> ?", [$c[$u], $id])->fetch()) return [$c, STUDENT_TEXT[$u][0] . " {$c[$u]} belongs to another student."];
    $c['dob'] = $c['dob'] ?: null;
    $c['program_type'] = str_starts_with($c['program_id'], 'hsc') ? 'hsc' : 'degree';
    $c['academic_group'] = q('SELECT name FROM academics_programs WHERE id = ?', [$c['program_id']])->fetchColumn();
    $c['optional_subject'] = mb_substr(implode(',', array_filter((array)($in['electives'] ?? []), 'is_string')), 0, 255);
    $c['fourth_subject'] = mb_substr(trim((string)($in['fourth_subject'] ?? '')), 0, 100);
    if ($c['fourth_subject'] !== '' && in_array(subject_en($c['fourth_subject']), array_map('subject_en', explode(',', $c['optional_subject'])), true)) return [$c, 'The 4th subject cannot also be an elective.'];
    $c['initials'] = mb_substr(name_initials($c['name']), 0, 5);
    return [$c, ''];
};
$insert = function (array $c): string {
    $c += ['id' => 'stu-' . bin2hex(random_bytes(6)), 'gender' => 'Female', 'added_date' => date('Y-m-d')];
    q('INSERT INTO students (' . implode(',', array_keys($c)) . ') VALUES (' . rtrim(str_repeat('?,', count($c)), ',') . ')', array_values($c));
    return $c['id'];
};
$typed = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action'); $id = post('sid', 50); $old = $id ? q('SELECT * FROM students WHERE id = ?', [$id])->fetch() : null;
    if ($act === 'save' && (!$id || $old)) {
        [$c, $err] = $check($_POST, $id);
        try { $photo = $err ? null : save_upload($_FILES['photo'] ?? null, 'private/students', ['jpg', 'png', 'webp'], 2); } catch (UploadError $e) { $err = $e->getMessage(); }
        if (!$err) {
            if ($photo) $c['photo_url'] = $photo;
            if ($old) {
                q('UPDATE students SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($c))) . ' WHERE id = ?', [...array_values($c), $id]);
                // The login follows the roll and name
                q('UPDATE IGNORE users SET username = ?, name = ? WHERE student_id = ?', [mb_strtolower($c['roll']), $c['name'], $id]);
                if ($photo && str_starts_with((string)$old['photo_url'], 'uploads/private/students/') && is_file(APP_ROOT . '/' . $old['photo_url'])) unlink(APP_ROOT . '/' . $old['photo_url']);
            } else $id = $insert($c);
            audit($old ? 'student changed' : 'student added', "{$c['name']}, roll {$c['roll']}");
            flash('Saved.'); go('admin/students?id=' . urlencode($id));
        }
        flash($err, 'error'); $typed = $c + ['id' => $id, 'photo_url' => $old['photo_url'] ?? null];
    } elseif ($act === 'delete' && $old) {
        if (q('SELECT 1 FROM exam_marks WHERE student_id = ? AND is_published = 1 UNION SELECT 1 FROM fees WHERE student_id = ? AND paid_at IS NOT NULL LIMIT 1', [$id, $id])->fetch()) { flash('This student has exam results or payments, which the college must keep. Set the class to "Left college" instead.', 'error'); go('admin/students?id=' . urlencode($id)); }
        db()->beginTransaction();
        foreach (['exam_marks', 'attendance_statuses', 'leave_requests', 'fees', 'submissions'] as $t) q("DELETE FROM $t WHERE student_id = ?", [$id]);
        q('DELETE FROM users WHERE student_id = ?', [$id]); q('DELETE FROM students WHERE id = ?', [$id]);
        audit('student deleted', "{$old['name']}, roll {$old['roll']}"); db()->commit(); flash('Student deleted.');
    } elseif ($act === 'login' && $old) {
        if (q('SELECT 1 FROM users WHERE student_id = ? OR username = ?', [$id, mb_strtolower($old['roll'])])->fetch()) { flash('A login with this roll already exists.', 'error'); go('admin/students?id=' . urlencode($id)); }
        $_SESSION['slips'] = [[$old['name'], $old['roll'], create_login($old['roll'], 'student', $old['name'], $id)]]; audit('account created', "student {$old['roll']}"); go('admin/accounts?slips=1');
    } elseif ($act === 'promote') {
        [$p, $y] = array_pad(explode('|', post('class')), 2, ''); $next = ['xi' => 'xii', 'xii' => 'left', '1st' => '2nd', '2nd' => '3rd', '3rd' => 'left'][$y] ?? '';
        if (!year_fits($p, $y)) flash('Choose a class.', 'error');
        elseif (q('SELECT 1 FROM students WHERE program_id = ? AND year = ? LIMIT 1', [$p, $next])->fetch() && $next !== 'left') flash('Move ' . class_label($p, $next) . ' up first, so the two classes do not mix.', 'error');
        else { $n = q('UPDATE students SET year = ? WHERE program_id = ? AND year = ?', [$next, $p, $y])->rowCount(); audit('class moved up', class_label($p, $y) . ": $n students"); flash("$n students moved to " . ($next === 'left' ? 'left college.' : YEARS[$next] . '.')); }
    } elseif ($act === 'import') {
        $f = $_FILES['csv'] ?? null; $errors = []; $good = 0;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2097152) { flash('Choose a CSV file smaller than 2 MB.', 'error'); go('admin/students?import=1'); }
        $h = fopen($f['tmp_name'], 'r'); $head = array_map(fn($x) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$x))), fgetcsv($h, escape: '') ?: []);
        if (array_diff(['roll', 'name', 'programme', 'year'], $head)) { flash('The first row must have the column names from the template.', 'error'); go('admin/students?import=1'); }
        db()->beginTransaction();
        for ($line = 2; ($row = fgetcsv($h, escape: '')) !== false; $line++) {
            if ($row === [null] || trim(implode('', $row)) === '') continue;
            $d = array_combine($head, array_slice(array_pad($row, count($head), ''), 0, count($head)));
            $d['class'] = trim($d['programme']) . '|' . strtolower(trim($d['year'])); $d['electives'] = array_filter(array_map('trim', explode(';', $d['electives'] ?? '')));
            [$c, $err] = $check($d, ''); if ($err) $errors[] = "Row $line: $err"; else { $insert($c); $good++; }
        }
        // All or nothing, so a corrected file can simply be uploaded again
        if ($errors) { db()->rollBack(); foreach (array_slice($errors, 0, 8) as $e) flash($e, 'error'); flash(count($errors) . ' rows have problems. Nothing was imported.', 'error'); go('admin/students?import=1'); }
        audit('students imported', "$good students"); db()->commit(); flash("$good students imported. Give them logins under Login accounts.");
    }
    if (!$typed) go('admin/students');
}
if (get('template')) csv_out('students-template', IMPORT_COLS, [['263001', 'Example Student', '', 'hsc-science', 'xi', 'A', date('Y') . '-' . (date('Y') + 1), '01712345678', 'Father Name', 'Mother Name', '01812345678', 'Physics;Chemistry;Biology', 'Higher Mathematics']]);
if (get('import')) {
    portal_open('Import students', 'students', 'Add many students at once from a spreadsheet.', '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/students">Back</a>'); ?>
    <form class="p-card p-form p-narrow" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="import"><p style="margin:0">1. <a class="p-link" href="?template=1">Download the template</a> and fill it in with Excel or Google Sheets.<br>2. Delete the example row, then save as CSV (UTF-8).<br>3. Upload it here.</p>
        <p class="p-empty" style="padding:0">Programme is one of: <?= h(implode(', ', array_keys(programs()))) ?>. Year is one of: <?= h(implode(', ', array_keys(YEARS))) ?>. Separate electives with a semicolon.</p><?= field('CSV file', 'csv', 'file', '', 'accept=".csv,text/csv" required') ?><button class="p-btn" type="submit">Import</button></form>
    <?php portal_close(); exit;
}
$classOpts = year_options(); foreach (programs() as $k => $l) $classOpts["$k|left"] = "$l, Left college";
if ($typed || get('edit') !== '' || get('id') !== '') {
    $s = $typed ?? q('SELECT * FROM students WHERE id = ?', [get('edit') ?: get('id')])->fetch();
    if (!$s && get('edit') !== 'new') { flash('Student not found.', 'error'); go('admin/students'); }
    $login = $s && $s['id'] ? q('SELECT * FROM users WHERE student_id = ?', [$s['id']])->fetch() : null;
    if ($s && !$typed && get('edit') === '') {
        [$pr, $to, $pc] = attendance_of($s['id']); $owed = (float)q('SELECT COALESCE(SUM(amount),0) FROM fees WHERE student_id = ? AND paid_at IS NULL', [$s['id']])->fetchColumn(); $sid = h($s['id']);
        portal_open($s['name'], 'students', 'Roll ' . $s['roll'] . ', ' . class_label($s['program_id'], $s['year'], (string)$s['section']), '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/students">All students</a><a class="p-btn" href="?edit=' . h(urlencode($s['id'])) . '">Edit</a>'); ?>
        <div class="p-stats"><div class="p-stat"><b><?= $pc === null ? '—' : "$pc%" ?></b><span>Attendance</span></div><a class="p-stat" href="<?= BASE_URL ?>/admin/fees?q=<?= h(urlencode($s['roll'])) ?>"><b>৳<?= number_format($owed) ?></b><span>Fees owed</span></a><div class="p-stat"><b><?= $login ? ($login['is_active'] ? 'Yes' : 'Disabled') : 'No' ?></b><span>Portal login</span></div></div>
        <div class="p-card"><?php if ($s['photo_url']): ?><p><img class="p-photo" src="<?= BASE_URL ?>/file?student=<?= h(urlencode($s['id'])) ?>" alt="Photo of <?= h($s['name']) ?>"></p><?php endif; ?><dl class="p-facts"><?php foreach (STUDENT_TEXT as $k => [$l]): ?><div><dt><?= h($l) ?></dt><dd><?= h($k === 'dob' ? fdate($s['dob']) : ($s[$k] ?: '—')) ?></dd></div><?php endforeach; ?><div><dt>Electives</dt><dd><?= h(implode(', ', array_map('subject_en', array_filter(explode(',', (string)$s['optional_subject'])))) ?: '—') ?></dd></div><div><dt>4th subject</dt><dd><?= h(subject_en((string)$s['fourth_subject']) ?: '—') ?></dd></div></dl>
        <?php if (!$login): ?><form method="post" class="p-inline"><input type="hidden" name="action" value="login"><input type="hidden" name="sid" value="<?= $sid ?>"><button class="p-btn is-plain" type="submit">Create login</button></form><?php endif; ?>
        <form method="post" class="p-inline" data-confirm="Delete this student and their attendance, leave and unpaid fees? This cannot be undone."><input type="hidden" name="action" value="delete"><input type="hidden" name="sid" value="<?= $sid ?>"><button class="p-btn is-danger" type="submit">Delete student</button></form></div>
        <?php portal_close(); exit;
    }
    $s = $s ?: ['id' => '', 'session' => date('Y') . '-' . (date('Y') + 1), 'section' => 'A']; $v = fn($k) => (string)($s[$k] ?? '');
    $input = fn($k, $type = 'text', $attrs = '') => field(STUDENT_TEXT[$k][0], $k, $type, $v($k), $attrs . (is_array($type) ? '' : ' maxlength="' . STUDENT_TEXT[$k][1] . '"'));
    $subs = []; foreach (q('SELECT id, optional_subjects o, fourth_subjects f FROM academics_programs')->fetchAll() as $r) foreach (['o', 'f'] as $k) foreach (json_decode($r[$k] ?? '[]', true) ?: [] as $x) $subs[$k][programs()[$r['id']]][$x] = subject_en($x);
    portal_open($s['id'] ? 'Edit student' : 'Add student', 'students', '', '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/students' . ($s['id'] ? '?id=' . h(urlencode($s['id'])) : '') . '">Cancel</a>'); $chosen = explode(',', $v('optional_subject')); ?>
    <form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="save"><input type="hidden" name="sid" value="<?= h($s['id']) ?>">
        <section class="p-card p-form"><h2 style="margin:0">Academic</h2><div class="p-row"><?= $input('name', 'text', 'required') ?><?= $input('roll', 'text', 'required') ?><?= $input('regno') ?></div><div class="p-row"><?= field('Class', 'class', ['' => 'Choose a class'] + $classOpts, $v('program_id') . '|' . $v('year'), 'required') ?><?= $input('section') ?><?= $input('session') ?></div>
            <div class="p-row"><div class="p-field"><label for="el">Electives</label><select id="el" name="electives[]" multiple size="6"><?php foreach ($subs['o'] ?? [] as $g => $o): ?><optgroup label="<?= h($g) ?>"><?php foreach ($o as $x => $l): ?><option value="<?= h($x) ?>"<?= in_array($x, $chosen, true) && $g === (programs()[$v('program_id')] ?? $g) ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select><small>Hold Ctrl (or Cmd) to choose more than one. Leave empty if not decided.</small></div>
            <div class="p-field"><label for="fo">4th subject (HSC)</label><select id="fo" name="fourth_subject"><option value="">None</option><?php foreach ($subs['f'] ?? [] as $g => $o): ?><optgroup label="<?= h($g) ?>"><?php foreach ($o as $x => $l): ?><option value="<?= h($x) ?>"<?= $x === $v('fourth_subject') && $g === (programs()[$v('program_id')] ?? $g) ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div></div><?= $input('institution') ?></section>
        <section class="p-card p-form"><h2 style="margin:0">Personal</h2><div class="p-row"><?= $input('dob', 'date') ?><?= $input('religion', array_combine(RELIGIONS, RELIGIONS)) ?><?= $input('blood_group', array_combine(BLOOD, BLOOD)) ?></div><div class="p-row"><?= $input('nid') ?><?= $input('birth_cert') ?></div><div class="p-row"><?= $input('phone', 'tel') ?><?= $input('email', 'email') ?></div><div class="p-row"><?= $input('present_addr') ?><?= $input('permanent_addr') ?></div><?= field('Photo', 'photo', 'file', '', 'accept="image/jpeg,image/png,image/webp"', 'JPG, PNG or WEBP, up to 2 MB.' . ($v('photo_url') ? ' Leave empty to keep the current photo.' : '')) ?></section>
        <section class="p-card p-form"><h2 style="margin:0">Family</h2><?php foreach (['father', 'mother'] as $w): ?><div class="p-row"><?= $input("{$w}_name") ?><?= $input("{$w}_phone", 'tel') ?><?= $input("{$w}_occ") ?><?= $input("{$w}_nid") ?></div><?php endforeach; ?><div class="p-row"><?= $input('guardian_name') ?><?= $input('guardian_phone', 'tel') ?><?= $input('guardian_rel') ?></div></section>
        <button class="p-btn" type="submit">Save student</button></form>
    <?php portal_close(); exit;
}
$class = get('class'); $find = get('q'); $page = max(1, (int)get('page')); $w = ['1']; $par = [];
if (isset($classOpts[$class])) { [$w[], $w[]] = ['program_id = ?', 'year = ?']; array_push($par, ...explode('|', $class)); } elseif ($find === '') $w[] = "year <> 'left'";
if ($find !== '') { $like = '%' . addcslashes($find, '%_\\') . '%'; $w[] = '(name LIKE ? OR roll LIKE ? OR regno LIKE ? OR phone LIKE ? OR guardian_phone LIKE ?)'; array_push($par, $like, $like, $like, $like, $like); }
$sql = ' FROM students WHERE ' . implode(' AND ', $w); $total = (int)q("SELECT COUNT(*)$sql", $par)->fetchColumn(); $per = 50;
$rows = q("SELECT *$sql ORDER BY program_id, year, section, LENGTH(roll), roll " . (get('csv') ? '' : "LIMIT $per OFFSET " . ($page - 1) * $per), $par)->fetchAll();
if (get('csv')) { $keys = [...array_keys(STUDENT_TEXT), 'optional_subject', 'fourth_subject']; csv_out('students', ['Class', ...array_map(fn($k) => STUDENT_TEXT[$k][0] ?? ucfirst(str_replace('_', ' ', $k)), $keys)], array_map(fn($r) => [class_label($r['program_id'], $r['year']), ...array_map(fn($k) => $r[$k], $keys)], $rows)); }
portal_open('Students', 'students', number_format($total) . ' shown.', '<a class="p-btn is-plain" href="?import=1">Import</a><a class="p-btn" href="?edit=new">Add student</a>'); ?>
<div class="p-card"><form class="p-filter" method="get"><?= field('Class', 'class', ['' => 'All current students'] + $classOpts, $class, 'data-autosubmit') ?><?= field('Name, roll, registration or phone', 'q', 'search', $find) ?><button class="p-btn is-plain" type="submit">Search</button><button class="p-btn is-plain" type="submit" name="csv" value="1">Download CSV</button></form>
<?php if (!$rows) echo empty_note($find || $class ? 'No students match.' : 'No students yet. Add or import them, or approve an application.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Roll</th><th>Name</th><th>Class</th><th>Session</th><th>Phone</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= h($r['roll']) ?></td><td><a class="p-link" href="?id=<?= h(urlencode($r['id'])) ?>"><?= h($r['name']) ?></a></td><td><?= h(class_label($r['program_id'], $r['year'], (string)$r['section'])) ?></td><td><?= h($r['session']) ?></td><td><?= h($r['phone'] ?: $r['guardian_phone'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php if ($total > $per): $link = fn($n) => '?' . h(http_build_query(['class' => $class, 'q' => $find, 'page' => $n])); ?><p><?php if ($page > 1): ?><a class="p-btn is-plain is-small" href="<?= $link($page - 1) ?>">Previous</a> <?php endif; ?>Page <?= $page ?> of <?= ceil($total / $per) ?> <?php if ($page * $per < $total): ?><a class="p-btn is-plain is-small" href="<?= $link($page + 1) ?>">Next</a><?php endif; ?></p><?php endif; } ?></div>
<details class="p-card"><summary class="p-link">Move a whole class up a year</summary><form class="p-filter" method="post" style="margin-top:14px" data-confirm="Move every student in this class up a year?"><input type="hidden" name="action" value="promote"><div class="p-field"><label for="pc">Class</label><select id="pc" name="class"><?= options(year_options()) ?></select></div><button class="p-btn is-plain" type="submit">Move up</button></form><p class="p-empty">Start with the final year. HSC 2nd Year and Degree 3rd Year move to "Left college".</p></details>
<?php portal_close();
