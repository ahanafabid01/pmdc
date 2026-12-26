<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/papers.php';
$s = current_student();
$prog = q('SELECT * FROM academics_programs WHERE id = ?', [$s['program_id']])->fetch() ?: [];
$all = q("SELECT m.*, u.name teacher, x.id sub_id, x.note, x.file_name sub_file, x.file_path sub_path, x.submitted_at, x.mark, x.feedback
    FROM materials m JOIN users u ON u.id = m.teacher_user_id LEFT JOIN submissions x ON x.material_id = m.id AND x.student_id = ?
    WHERE m.program_id = ? AND m.year = ? AND m.section IN ('', ?) ORDER BY m.id DESC LIMIT 300", [$s['id'], $s['program_id'], $s['year'], (string)$s['section']])->fetchAll();
$all = array_filter($all, fn($m) => takes_subject($s, $m['subject'], $prog));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $m = array_column($all, null, 'id')[(int)post('id')] ?? null;
    $err = !$m || $m['kind'] !== 'assignment' ? 'That assignment is not available.' : ($m['due_at'] < date('Y-m-d H:i:s') ? 'The due date has passed. Speak to your teacher.' : ($m['mark'] !== '' && $m['mark'] !== null || $m['feedback'] !== null ? 'This work has already been reviewed.' : ''));
    try { $file = $err ? null : save_upload($_FILES['file'] ?? null, 'private/submissions', array_values(DOC_TYPES), 10); } catch (UploadError $e) { $err = $e->getMessage(); }
    if (!$err && !$file && post('note', 5000) === '' && !$m['sub_path']) $err = 'Add a file or write your answer.';
    if ($err) { flash($err, 'error'); go('student/materials'); }
    $name = $file ? mb_substr(basename($_FILES['file']['name']), 0, 200) : null;
    q('INSERT INTO submissions (material_id, student_id, note, file_path, file_name) VALUES (?,?,?,?,?)
       ON DUPLICATE KEY UPDATE note = VALUES(note), file_path = COALESCE(VALUES(file_path), file_path), file_name = COALESCE(VALUES(file_name), file_name), submitted_at = NOW()', [$m['id'], $s['id'], post('note', 5000), $file, $name]);
    if ($file && $m['sub_path'] && is_file(APP_ROOT . '/' . $m['sub_path'])) unlink(APP_ROOT . '/' . $m['sub_path']);
    flash('Your work has been handed in.');
    go('student/materials#m' . $m['id']);
}
$tab = get('show') === 'notes' ? 'material' : 'assignment';
portal_open('Materials & assignments', 'materials'); ?>
<nav class="p-tabs" aria-label="Type"><a href="?"<?= $tab === 'assignment' ? ' aria-current="page"' : '' ?>>Assignments</a><a href="?show=notes"<?= $tab === 'material' ? ' aria-current="page"' : '' ?>>Study materials</a></nav>
<?php $list = array_filter($all, fn($m) => $m['kind'] === $tab);
if (!$list) echo '<div class="p-card">' . empty_note($tab === 'assignment' ? 'No assignments yet.' : 'No study materials yet.') . '</div>';
foreach ($list as $m): $open = $m['due_at'] >= date('Y-m-d H:i:s'); $reviewed = $m['sub_id'] && ($m['mark'] !== '' || $m['feedback'] !== null); ?>
<article class="p-card" id="m<?= $m['id'] ?>">
    <h2><?= h($m['title']) ?> <?= $tab === 'material' ? '' : ($reviewed ? badge('Reviewed', 'ok') : ($m['sub_id'] ? badge('Handed in', 'info') : ($open ? badge('To do', 'warn') : badge('Missed', 'bad')))) ?></h2>
    <p><small><?= h(subject_en($m['subject'])) ?>, <?= h($m['teacher']) ?>, <?= $m['due_at'] ? 'due ' . fdate($m['due_at'], 'l j F') : fdate($m['created_at']) ?></small></p>
    <?php if ($m['body'] !== ''): ?><p class="p-text"><?= h($m['body']) ?></p><?php endif; ?>
    <?php if ($m['file_path']): ?><p><a class="p-link" href="<?= BASE_URL ?>/file?material=<?= $m['id'] ?>" target="_blank" rel="noopener"><i class="fas fa-paperclip" aria-hidden="true"></i> <?= h($m['file_name']) ?></a></p><?php endif; ?>
    <?php if ($m['sub_id']): ?><p>You handed this in on <?= fdate($m['submitted_at'], 'j M, g:i A') ?><?php if ($m['sub_path']): ?>: <a class="p-link" href="<?= BASE_URL ?>/file?submission=<?= $m['sub_id'] ?>" target="_blank" rel="noopener"><?= h($m['sub_file']) ?></a><?php endif; ?></p><?php endif; ?>
    <?php if ($reviewed): ?><div class="p-alert"><?= $m['mark'] !== '' ? '<strong>Mark: ' . h($m['mark']) . '</strong> ' : '' ?><?= h($m['feedback']) ?></div>
    <?php elseif ($tab === 'assignment' && $open): ?>
    <details<?= $m['sub_id'] ? '' : ' open' ?>><summary class="p-link"><?= $m['sub_id'] ? 'Change my work' : 'Hand in' ?></summary>
    <form class="p-form" method="post" enctype="multipart/form-data" style="margin-top:12px"><input type="hidden" name="id" value="<?= $m['id'] ?>">
        <div class="p-field"><label for="n<?= $m['id'] ?>">Your answer or a note</label><textarea id="n<?= $m['id'] ?>" name="note" rows="3" maxlength="5000"><?= h($m['note']) ?></textarea></div>
        <div class="p-field"><label for="u<?= $m['id'] ?>">File</label><input id="u<?= $m['id'] ?>" type="file" name="file" accept=".pdf,.docx,.pptx,.xlsx,.jpg,.jpeg,.png,.webp"><small>PDF, Word or a clear photo, up to 10 MB.</small></div>
        <button class="p-btn" type="submit">Hand in</button></form></details><?php endif; ?>
</article>
<?php endforeach; portal_close();
