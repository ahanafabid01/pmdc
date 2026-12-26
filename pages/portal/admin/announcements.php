<?php
/** Notices for the website, students or teachers. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/announcements-data.php';
require_once __DIR__ . '/../shell.php';
const NOTICE_TYPES = ['notice' => 'Notice', 'exam' => 'Exam', 'admission' => 'Admission', 'holiday' => 'Holiday', 'event' => 'Event', 'result' => 'Result'];
const AUDIENCES = ['public' => 'Everyone, on the website', 'students' => 'Students only', 'teachers' => 'Teachers only'];
$row = fn(int $id) => q('SELECT * FROM pmdc_announcements WHERE id = ?', [$id])->fetch() ?: null;
$drop = function (?string $json) { $u = json_decode((string)$json, true)['url'] ?? ''; if (str_starts_with($u, 'uploads/announcements/') && is_file(APP_ROOT . "/$u")) unlink(APP_ROOT . "/$u"); };
$typed = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n = $row((int)post('id')); $act = post('action');
    if ($act === 'delete' && $n) { $drop($n['attachment']); q('DELETE FROM pmdc_announcements WHERE id = ?', [$n['id']]); audit('notice deleted', $n['title']); flash('Notice deleted.'); go('admin/announcement'); }
    if ($act === 'toggle' && $n) { q('UPDATE pmdc_announcements SET published = 1 - published WHERE id = ?', [$n['id']]); flash($n['published'] ? 'Notice hidden.' : 'Notice published.'); go('admin/announcement'); }
    if ($act === 'save') {
        $typed = ['id' => $n['id'] ?? 0, 'title' => post('title', 200), 'body' => post('body', 20000), 'date' => post('date'), 'category' => post('category'), 'audience' => post('audience'), 'published' => post('published') ? 1 : 0, 'attachment' => $n['attachment'] ?? null];
        $err = $typed['title'] === '' || $typed['body'] === '' ? 'Write a title and a message.' : (!valid_date($typed['date']) || !isset(NOTICE_TYPES[$typed['category']], AUDIENCES[$typed['audience']]) ? 'Check the date, type and audience.' : '');
        try { $f = $err ? null : save_upload($_FILES['file'] ?? null, 'announcements', ['pdf', 'jpg', 'png', 'webp', 'docx'], 10); } catch (UploadError $e) { $err = $e->getMessage(); }
        if (!$err) {
            $att = $typed['attachment'];
            if ($f || post('remove_file')) { $drop($att); $att = $f ? json_encode(['name' => mb_substr(basename($_FILES['file']['name']), 0, 200), 'url' => $f, 'size' => $_FILES['file']['size']], JSON_UNESCAPED_UNICODE) : null; }
            $v = [$typed['title'], pmdc_unique_slug($typed['title'], (int)$typed['id']), $typed['category'], NOTICE_TYPES[$typed['category']], $typed['date'], $typed['published'], $typed['body'], $att, $typed['audience']];
            if ($n) q('UPDATE pmdc_announcements SET title=?, slug=?, category=?, category_label=?, date=?, published=?, body=?, attachment=?, audience=? WHERE id=?', [...$v, $n['id']]);
            else q('INSERT INTO pmdc_announcements (title, slug, category, category_label, date, published, body, attachment, audience) VALUES (?,?,?,?,?,?,?,?,?)', $v);
            audit($n ? 'notice changed' : 'notice added', $typed['title']);
            flash($typed['published'] ? 'Notice published.' : 'Saved as a draft.'); go('admin/announcement');
        }
        flash($err, 'error');
    }
}
if ($typed || get('edit') !== '') {
    $n = $typed ?? $row((int)get('edit')) ?? ['id' => 0, 'title' => '', 'body' => '', 'date' => date('Y-m-d'), 'category' => 'notice', 'audience' => 'public', 'published' => 1, 'attachment' => null];
    portal_open($n['id'] ? 'Edit notice' : 'New notice', 'announcement', '', '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/announcement">Cancel</a>'); $att = json_decode((string)$n['attachment'], true); ?>
    <form class="p-card p-form" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $n['id'] ?>">
        <?= field('Title', 'title', 'text', $n['title'], 'required maxlength="200"') ?><?= field('Message', 'body', 'textarea', $n['body'], 'required maxlength="20000" style="min-height:220px"') ?>
        <div class="p-row"><?= field('Who can read it', 'audience', AUDIENCES, $n['audience']) ?><?= field('Type', 'category', NOTICE_TYPES, $n['category']) ?><?= field('Date', 'date', 'date', $n['date'], 'required', 'A future date stays hidden until that day.') ?></div>
        <?= field('Attachment', 'file', 'file', '', 'accept=".pdf,.jpg,.jpeg,.png,.webp,.docx"', 'PDF, image or Word file, up to 10 MB.') ?><?php if (!empty($att['url'])): ?><label class="p-check"><input type="checkbox" name="remove_file" value="1"> Remove <?= h($att['name']) ?></label><?php endif; ?>
        <label class="p-check"><input type="checkbox" name="published" value="1"<?= $n['published'] ? ' checked' : '' ?>> Published</label><button class="p-btn" type="submit">Save notice</button></form>
    <?php portal_close(); exit;
}
$rows = q('SELECT * FROM pmdc_announcements ORDER BY date DESC, id DESC LIMIT 300')->fetchAll();
portal_open('Notices', 'announcement', '', '<a class="p-btn" href="?edit=0">New notice</a>'); ?>
<div class="p-card"><?php if (!$rows) echo empty_note('No notices yet.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Notice</th><th>For</th><th>Date</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><a class="p-link" href="?edit=<?= $r['id'] ?>"><?= h($r['title']) ?></a><small><?= h($r['category_label']) ?><?= $r['attachment'] ? ', with attachment' : '' ?></small></td><td><?= ['public' => 'Everyone', 'students' => 'Students', 'teachers' => 'Teachers'][$r['audience']] ?? '' ?></td><td><?= fdate($r['date']) ?></td><td><?= !$r['published'] ? badge('Draft') : ($r['date'] > date('Y-m-d') ? badge('Scheduled', 'info') : badge('Published', 'ok')) ?></td><td class="num"><form method="post" class="p-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="p-btn is-plain is-small" type="submit"><?= $r['published'] ? 'Hide' : 'Publish' ?></button></form> <?= delete_button((int)$r['id'], 'this notice') ?></td></tr><?php endforeach; ?></tbody></table></div><?php } ?></div>
<?php portal_close();
