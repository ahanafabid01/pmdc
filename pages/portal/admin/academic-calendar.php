<?php
/** One calendar file (image or PDF) for each academic year. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/academic-calendar-data.php';
require_once __DIR__ . '/../shell.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year = (int)post('year'); $old = q('SELECT filename FROM academic_calendars WHERE year = ?', [$year])->fetchColumn();
    $drop = fn() => $old && is_file(ACAL_UPLOAD_DIR . basename($old)) ? unlink(ACAL_UPLOAD_DIR . basename($old)) : null;
    if (post('action') === 'delete') { $drop(); q('DELETE FROM academic_calendars WHERE year = ?', [$year]); flash('Calendar deleted.'); go('admin/calendar'); }
    try {
        if ($year < 2000 || $year > 2100) throw new UploadError('Check the year.');
        if (!$p = save_upload($_FILES['file'] ?? null, 'academic-calendar', ['pdf', 'jpg', 'png', 'webp'], 10)) throw new UploadError('Choose a file.');
        $drop();
        q('INSERT INTO academic_calendars (year, filename, file_type) VALUES (?,?,?) ON DUPLICATE KEY UPDATE filename = VALUES(filename), file_type = VALUES(file_type)', [$year, basename($p), str_ends_with($p, '.pdf') ? 'pdf' : 'image']);
        audit('calendar uploaded', (string)$year); flash('Calendar published.');
    } catch (UploadError $e) { flash($e->getMessage(), 'error'); }
    go('admin/calendar');
}
$rows = acal_list();
portal_open('Academic calendar', 'calendar', 'One file for each year. Uploading again replaces it.'); ?>
<form class="p-card p-form p-narrow" method="post" enctype="multipart/form-data"><div class="p-row"><?= field('Year', 'year', 'number', date('Y'), 'required min="2000" max="2100"') ?><?= field('File', 'file', 'file', '', 'required accept=".pdf,image/jpeg,image/png,image/webp"', 'PDF or image, up to 10 MB.') ?></div><button class="p-btn" type="submit">Publish calendar</button></form>
<div class="p-card"><?php if (!$rows) echo empty_note('No calendar published.'); else { ?><table class="p-table"><tbody><?php foreach ($rows as $r): ?><tr><td><a class="p-link" href="<?= BASE_URL ?>/uploads/academic-calendar/<?= h($r['filename']) ?>" target="_blank" rel="noopener"><?= $r['year'] ?></a></td><td><?= strtoupper($r['file_type']) ?></td><td>Updated <?= fdate($r['updated_at']) ?></td><td class="num"><form method="post" class="p-inline" data-confirm="Delete the <?= $r['year'] ?> calendar?"><input type="hidden" name="action" value="delete"><input type="hidden" name="year" value="<?= $r['year'] ?>"><button class="p-btn is-danger is-small" type="submit">Delete</button></form></td></tr><?php endforeach; ?></tbody></table><?php } ?></div>
<?php portal_close();
