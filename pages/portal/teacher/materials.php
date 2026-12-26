<?php
/** Study materials and assignments: publish, then review what students hand in. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$uid  = (int)$user['id'];
$mine = array_column(assignments_of($uid), null, 'id');
$own  = fn(int $id) => q('SELECT * FROM materials WHERE id = ? AND teacher_user_id = ?', [$id, $uid])->fetch();
$drop = fn(?string $p) => $p && is_file(APP_ROOT . "/$p") ? unlink(APP_ROOT . "/$p") : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action');
    if ($act === 'create') {
        $a = $mine[(int)post('subject')] ?? null; $year = post('year'); $sec = strtoupper(post('section', 10)); $kind = post('kind'); $due = post('due');
        $err = !$a || !year_fits($a['program_id'], $year) ? 'Choose a subject and a year that belong together.'
             : (post('title') === '' ? 'Enter a title.' : (!in_array($kind, ['material', 'assignment'], true) ? 'Choose material or assignment.'
             : ($kind === 'assignment' && (!valid_date($due) || $due < date('Y-m-d')) ? 'An assignment needs a due date from today onwards.' : '')));
        try { $file = $err ? null : save_upload($_FILES['file'] ?? null, 'private/materials', array_values(DOC_TYPES), 15); } catch (UploadError $e) { $err = $e->getMessage(); }
        if ($err) { flash($err, 'error'); go('teacher/materials'); }
        q('INSERT INTO materials (teacher_user_id, program_id, year, section, subject, kind, title, body, file_path, file_name, due_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$uid, $a['program_id'], $year, $sec, $a['subject_name'], $kind, post('title', 200), post('body', 5000), $file, $file ? mb_substr(basename($_FILES['file']['name']), 0, 200) : null, $kind === 'assignment' ? "$due 23:59:59" : null]);
        flash('Published. Students in this class can see it now.');
    } elseif ($act === 'delete' && ($m = $own((int)post('id')))) {
        foreach (q('SELECT file_path FROM submissions WHERE material_id = ?', [$m['id']])->fetchAll(PDO::FETCH_COLUMN) as $p) $drop($p);
        $drop($m['file_path']);
        q('DELETE FROM materials WHERE id = ?', [$m['id']]);
        flash('Deleted.');
    } elseif ($act === 'review' && ($m = $own((int)post('material')))) {
        q('UPDATE submissions SET mark = ?, feedback = ? WHERE id = ? AND material_id = ?', [post('mark', 20), post('feedback', 2000), (int)post('id'), $m['id']]);
        flash('Review saved.');
        go('teacher/materials?id=' . $m['id']);
    }
    go('teacher/materials');
}

if ($m = $own((int)get('id'))) {
    $subs = q('SELECT s.*, st.name, st.roll FROM submissions s JOIN students st ON st.id = s.student_id WHERE s.material_id = ? ORDER BY LENGTH(st.roll), st.roll', [$m['id']])->fetchAll();
    portal_open($m['title'], 'materials', subject_en($m['subject']) . ', ' . class_label($m['program_id'], $m['year'], $m['section']) . '. Due ' . fdate($m['due_at'], 'j M Y') . '.', '<a class="p-btn is-plain" href="' . BASE_URL . '/teacher/materials">Back to list</a>');
    if (!$subs) echo '<div class="p-card">' . empty_note('No one has handed in work yet.') . '</div>';
    foreach ($subs as $s): ?>
    <form class="p-card p-form" method="post">
        <h2>Roll <?= h($s['roll']) ?>, <?= h($s['name']) ?> <?= $s['submitted_at'] > $m['due_at'] ? badge('Late', 'warn') : '' ?> <?= $s['mark'] !== '' || $s['feedback'] !== null ? badge('Reviewed', 'ok') : '' ?></h2>
        <?php if ($s['note'] !== ''): ?><div class="p-text"><?= h($s['note']) ?></div><?php endif; ?>
        <?php if ($s['file_path']): ?><a class="p-link" href="<?= BASE_URL ?>/file?submission=<?= $s['id'] ?>" target="_blank" rel="noopener"><i class="fas fa-paperclip" aria-hidden="true"></i> <?= h($s['file_name']) ?></a><?php endif; ?>
        <input type="hidden" name="action" value="review"><input type="hidden" name="material" value="<?= $m['id'] ?>"><input type="hidden" name="id" value="<?= $s['id'] ?>">
        <div class="p-row"><div class="p-field"><label for="mk<?= $s['id'] ?>">Mark</label><input id="mk<?= $s['id'] ?>" name="mark" maxlength="20" value="<?= h($s['mark']) ?>" placeholder="8/10"></div>
        <div class="p-field"><label for="fb<?= $s['id'] ?>">Feedback</label><input id="fb<?= $s['id'] ?>" name="feedback" maxlength="2000" value="<?= h($s['feedback']) ?>"></div><button class="p-btn" type="submit">Save review</button></div>
    </form>
    <?php endforeach; portal_close(); exit;
}

$list = q("SELECT m.*, (SELECT COUNT(*) FROM submissions s WHERE s.material_id = m.id) got, (SELECT COUNT(*) FROM submissions s WHERE s.material_id = m.id AND s.mark = '' AND s.feedback IS NULL) waiting FROM materials m WHERE teacher_user_id = ? ORDER BY m.id DESC LIMIT 200", [$uid])->fetchAll();
$types = array_unique(array_map(fn($a) => str_starts_with($a['program_id'], 'hsc') ? 'hsc' : 'degree', $mine));
$years = array_filter(YEARS, fn($y) => in_array(in_array($y, ['xi', 'xii'], true) ? 'hsc' : 'degree', $types, true), ARRAY_FILTER_USE_KEY);
portal_open('Materials & assignments', 'materials', 'Share notes with a class, or set work and collect it here.');
if ($mine): ?>
<details class="p-card"<?= $list ? '' : ' open' ?>><summary class="p-link">Publish something new</summary>
    <form class="p-form" method="post" enctype="multipart/form-data" style="margin-top:16px"><input type="hidden" name="action" value="create">
        <div class="p-row"><?= field('Type', 'kind', ['material' => 'Study material', 'assignment' => 'Assignment']) ?>
        <?= field('Subject', 'subject', array_map(fn($x) => paper_label($x) . ', ' . (programs()[$x['program_id']] ?? ''), $mine)) ?>
        <?= field('Year', 'year', $years) ?><?= field('Section', 'section', 'text', '', 'maxlength="10" placeholder="All sections"') ?></div>
        <?= field('Title', 'title', 'text', '', 'required maxlength="200"') ?>
        <?= field('Instructions or description', 'body', 'textarea', '', 'maxlength="5000"') ?>
        <div class="p-row"><?= field('File', 'file', 'file', '', 'accept=".pdf,.docx,.pptx,.xlsx,.jpg,.jpeg,.png,.webp"', 'PDF, Word, PowerPoint, Excel or image, up to 15 MB.') ?><?= field('Due date', 'due', 'date', '', 'min="' . date('Y-m-d') . '"', 'Only for assignments.') ?></div>
        <button class="p-btn" type="submit">Publish</button>
    </form></details>
<?php endif; ?>
<div class="p-card"><h2>Published</h2>
<?php if (!$list) echo empty_note($mine ? 'Nothing published yet.' : 'You can publish once a subject is assigned to you.'); else { ?>
<div class="p-scroll"><table class="p-table"><thead><tr><th>Title</th><th>Class</th><th>Due</th><th>Handed in</th><th></th></tr></thead><tbody>
<?php foreach ($list as $m): ?><tr>
    <td><?php if ($m['kind'] === 'assignment'): ?><a class="p-link" href="?id=<?= $m['id'] ?>"><?= h($m['title']) ?></a><?php else: echo h($m['title']); endif; ?><small><?= h(subject_en($m['subject'])) ?><?php if ($m['file_path']): ?>, <a class="p-link" href="<?= BASE_URL ?>/file?material=<?= $m['id'] ?>" target="_blank" rel="noopener">file</a><?php endif; ?></small></td>
    <td><?= h(class_label($m['program_id'], $m['year'], $m['section'])) ?></td><td><?= fdate($m['due_at']) ?></td>
    <td><?= $m['kind'] === 'assignment' ? $m['got'] . ($m['waiting'] ? ' ' . badge("{$m['waiting']} to review", 'warn') : '') : '—' ?></td>
    <td class="num"><?= delete_button((int)$m['id'], 'this item' . ($m['got'] ? ' and the ' . $m['got'] . ' submissions with it' : '')) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php } ?></div>
<?php portal_close();
