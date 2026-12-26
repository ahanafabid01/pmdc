<?php
/** Programmes and their subjects. Used by the website, admissions, routine, exams and marks. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
const SUBJECT_LISTS = ['compulsory_subjects' => 'Compulsory subjects', 'optional_subjects' => 'Elective subjects', 'fourth_subjects' => '4th subject choices'];
$p = q('SELECT * FROM academics_programs WHERE id = ?', [get('id')])->fetch() ?: null;
$new = get('id') === 'new';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete' && $p) {
        if (q('SELECT 1 FROM students WHERE program_id = ? UNION SELECT 1 FROM exam_marks WHERE program_id = ? LIMIT 1', [$p['id'], $p['id']])->fetch()) flash('This programme has students or results, so it cannot be deleted.', 'error');
        else { q('DELETE FROM academics_programs WHERE id = ?', [$p['id']]); audit('programme deleted', $p['name']); flash('Programme deleted.'); }
        go('admin/academics');
    }
    $type = $p['type'] ?? post('type'); $id = $p['id'] ?? ($type === 'hsc' ? 'hsc-' : 'deg-') . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(post('name', 40))), '-');
    $lists = []; $codes = json_decode($p['subject_codes'] ?? '{}', true) ?: []; $err = post('name') === '' || !in_array($type, ['hsc', 'degree'], true) || strlen($id) < 5 ? 'Enter a name in English letters and choose a level.' : (!$p && q('SELECT 1 FROM academics_programs WHERE id = ?', [$id])->fetch() ? 'That programme already exists.' : '');
    foreach (SUBJECT_LISTS as $k => $_) {
        $lists[$k] = [];
        foreach (preg_split('/\R/', post($k, 8000)) as $line) {
            if (($line = trim($line)) === '') continue;
            [$s, $a, $b] = array_pad(array_map('trim', explode('|', $line)), 3, '');
            if (str_contains($s, ',')) $err = "Write \"$s\" without a comma.";   // electives are stored as a comma list
            $lists[$k][] = $s; $en = subject_en($s);
            if (ctype_digit($a) && ctype_digit($b)) $codes[$en] = ['1st' => (int)$a, '2nd' => (int)$b]; elseif (ctype_digit($a)) $codes[$en] = ['only' => (int)$a]; else unset($codes[$en]);
        }
        $lists[$k] = array_values(array_unique($lists[$k]));
    }
    if (!$err && !$lists['compulsory_subjects']) $err = 'Add at least one compulsory subject.';
    // Renaming a subject that is in use would detach its marks and teachers
    if (!$err && $p) foreach (q('SELECT subject_name FROM teacher_assignments WHERE program_id = ? UNION SELECT subject_name FROM exam_marks WHERE program_id = ?', [$id, $id])->fetchAll(PDO::FETCH_COLUMN) as $used) if (!in_array($used, array_merge(...array_values($lists)), true)) $err = subject_en($used) . ' has a teacher or marks, so it must stay in the list exactly as it was.';
    if ($err) { flash($err, 'error'); $_SESSION['prog'] = array_map(fn($k) => post($k, 8000), array_combine(array_keys(SUBJECT_LISTS), array_keys(SUBJECT_LISTS))); go('admin/academics?id=' . ($p['id'] ?? 'new')); }
    $c = ['name' => post('name', 100), 'bengali_name' => post('bengali_name') ?: post('name', 100), 'full_name' => post('full_name'), 'conductor' => post('conductor'), 'optional_note' => post('optional_note'), 'subject_codes' => json_encode($codes ?: new stdClass, JSON_UNESCAPED_UNICODE)] + array_map(fn($l) => json_encode($l, JSON_UNESCAPED_UNICODE), $lists);
    // The group name is also stored on students and used by the admission form, so it is fixed once created
    if ($p) { unset($c['name']); q('UPDATE academics_programs SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($c))) . ' WHERE id = ?', [...array_values($c), $id]); }
    else { $c += ['id' => $id, 'type' => $type, 'icon' => 'fas fa-book', 'accent_color' => '#1b2d57']; q('INSERT INTO academics_programs (' . implode(',', array_keys($c)) . ') VALUES (' . rtrim(str_repeat('?,', count($c)), ',') . ')', array_values($c)); }
    audit($p ? 'programme changed' : 'programme added', $id); flash('Programme saved.'); go('admin/academics');
}
if ($p || $new) {
    $codes = json_decode($p['subject_codes'] ?? '{}', true) ?: []; $keep = $_SESSION['prog'] ?? null; unset($_SESSION['prog']);
    $text = fn($k) => $keep[$k] ?? implode("\n", array_map(function ($s) use ($codes) { $c = $codes[subject_en($s)] ?? null; return $s . ($c ? ' | ' . implode(' | ', array_values($c)) : ''); }, json_decode($p[$k] ?? '[]', true) ?: []));
    portal_open($p ? programs()[$p['id']] : 'New programme', 'academics', '', '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/academics">Cancel</a>'); ?>
    <form class="p-card p-form" method="post"><div class="p-row"><?php if ($new) echo field('Level', 'type', ['hsc' => 'HSC', 'degree' => 'Degree']); ?><?= field('Name', 'name', 'text', (string)($p['name'] ?? ''), $p ? 'readonly' : 'required maxlength="40"') ?><?= field('Name in Bangla', 'bengali_name', 'text', (string)($p['bengali_name'] ?? '')) ?><?= field('Full name', 'full_name', 'text', (string)($p['full_name'] ?? '')) ?></div><div class="p-row"><?= field('Awarded by', 'conductor', 'text', (string)($p['conductor'] ?? '')) ?><?= field('Note about electives', 'optional_note', 'text', (string)($p['optional_note'] ?? '')) ?></div>
        <p class="p-empty" style="padding:0">Write one subject on each line. Add paper codes after a bar: <code>Physics (পদার্থ বিজ্ঞান) | 174 | 175</code>, or one code for a single paper: <code>ICT | 275</code>.</p><?php foreach (SUBJECT_LISTS as $k => $l) echo field($l, $k, 'textarea', $text($k), 'maxlength="8000" style="min-height:150px"'); ?><button class="p-btn" type="submit">Save programme</button></form>
    <?php portal_close(); exit;
}
$rows = q('SELECT p.*, (SELECT COUNT(*) FROM students s WHERE s.program_id = p.id AND s.year <> \'left\') n FROM academics_programs p ORDER BY type, name')->fetchAll();
portal_open('Programmes', 'academics', 'Groups, degrees and the subjects in each.', '<a class="p-btn" href="?id=new">New programme</a>'); ?>
<div class="p-card"><div class="p-scroll"><table class="p-table"><thead><tr><th>Programme</th><th class="num">Compulsory</th><th class="num">Electives</th><th class="num">Students</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><a class="p-link" href="?id=<?= h($r['id']) ?>"><?= h(programs()[$r['id']]) ?></a><small lang="bn"><?= h($r['bengali_name']) ?></small></td><td class="num"><?= count(json_decode($r['compulsory_subjects'] ?? '[]', true) ?: []) ?></td><td class="num"><?= count(json_decode($r['optional_subjects'] ?? '[]', true) ?: []) ?></td><td class="num"><?= $r['n'] ?></td><td class="num"><?php if (!$r['n']): ?><form method="post" class="p-inline" action="?id=<?= h($r['id']) ?>" data-confirm="Delete <?= h($r['name']) ?>?"><input type="hidden" name="action" value="delete"><button class="p-btn is-danger is-small" type="submit">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php portal_close();
