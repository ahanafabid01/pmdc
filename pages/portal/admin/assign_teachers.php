<?php
/** Which teacher teaches which subject. This decides what each teacher can open. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$teachers = q("SELECT id, name FROM users WHERE role = 'teacher' AND is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
$choices = [];
foreach (q('SELECT id, compulsory_subjects c, optional_subjects o, fourth_subjects f, subject_codes FROM academics_programs ORDER BY type, name')->fetchAll() as $p) {
    $codes = json_decode($p['subject_codes'] ?? '{}', true) ?: [];
    foreach (array_unique(array_merge(...array_map(fn($k) => json_decode($p[$k] ?? '[]', true) ?: [], ['c', 'o', 'f']))) as $s) {
        $two = isset($codes[subject_en($s)]['1st'], $codes[subject_en($s)]['2nd']);
        foreach ($two ? ['1st', '2nd'] : [''] as $paper) $choices[programs()[$p['id']]][json_encode([$p['id'], $s, $paper], JSON_UNESCAPED_UNICODE)] = subject_en($s) . ($paper ? ", $paper paper" : '');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete') { q('DELETE FROM teacher_assignments WHERE id = ?', [(int)post('id')]); audit('teacher unassigned', 'assignment ' . (int)post('id')); flash('Assignment removed. Marks and attendance already recorded are kept.'); go('admin/assign-teachers'); }
    $t = (int)post('teacher'); $n = 0; $all = array_merge(...array_values($choices));
    if (!isset($teachers[$t])) flash('Choose a teacher.', 'error');
    else foreach ((array)($_POST['subjects'] ?? []) as $c) if (is_string($c) && isset($all[$c])) { [$p, $s, $paper] = json_decode($c, true); $n += q('INSERT IGNORE INTO teacher_assignments (user_id, program_id, subject_name, paper) VALUES (?,?,?,?)', [$t, $p, $s, $paper])->rowCount(); }
    if ($n) audit('teacher assigned', "{$teachers[$t]}: $n subjects");
    flash($n ? "$n subject" . ($n > 1 ? 's' : '') . " assigned to {$teachers[$t]}." : 'Nothing new was assigned.', $n ? 'ok' : 'warn'); go('admin/assign-teachers');
}
$by = [];
foreach (q('SELECT a.*, u.name FROM teacher_assignments a JOIN users u ON u.id = a.user_id ORDER BY u.name, a.program_id, a.subject_name, a.paper')->fetchAll() as $r) $by[$r['name']][] = $r;
portal_open('Assign teachers', 'assign-teachers', 'Teachers can only take attendance, share work and enter marks for the subjects you assign here.');
if (!$teachers): ?><div class="p-alert is-warn">No teacher has a login yet. Create one under <a class="p-link" href="<?= BASE_URL ?>/admin/accounts">Login accounts</a> first.</div><?php else: ?>
<form class="p-card p-form" method="post"><h2 style="margin:0">New assignment</h2><div class="p-row"><?= field('Teacher', 'teacher', ['' => 'Choose a teacher'] + $teachers, '', 'required') ?></div>
<div class="p-field"><label for="subs">Subjects</label><select id="subs" name="subjects[]" multiple size="10" required><?php foreach ($choices as $g => $o): ?><optgroup label="<?= h($g) ?>"><?= options($o) ?></optgroup><?php endforeach; ?></select><small>Hold Ctrl (or Cmd) to choose more than one.</small></div><button class="p-btn" type="submit">Assign</button></form><?php endif; ?>
<div class="p-card"><?php if (!$by) echo empty_note('No subjects assigned yet.'); else { ?><table class="p-table"><tbody><?php foreach ($by as $name => $list) foreach ($list as $i => $r): ?><tr><td><?= $i ? '' : '<strong>' . h($name) . '</strong>' ?></td><td><?= h(paper_label($r)) ?><small><?= h(programs()[$r['program_id']] ?? '') ?></small></td><td class="num"><?= delete_button((int)$r['id'], 'this assignment') ?></td></tr><?php endforeach; ?></tbody></table><?php } ?></div>
<?php portal_close();
