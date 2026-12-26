<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/gallery-data.php';
require_once __DIR__ . '/../shell.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete') { pmdc_gallery_delete((int)post('id')); flash('Photo deleted.'); go('admin/gallery'); }
    if (post('action') === 'rename') { q('UPDATE gallery_photos SET title = ? WHERE id = ?', [post('title', 200), (int)post('id')]); flash('Title saved.'); go('admin/gallery'); }
    $year = (int)post('year'); $f = $_FILES['photos'] ?? ['name' => []]; $ok = 0;
    if ($year < 1994 || $year > (int)date('Y') + 1) { flash('Check the year.', 'error'); go('admin/gallery'); }
    foreach ((array)$f['name'] as $i => $name) {
        try { if ($p = save_upload(['name' => $name, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]], "gallery/$year", ['jpg', 'png', 'webp'], 5)) { $ok += pmdc_gallery_insert(post('title', 200), substr($p, strlen('uploads/gallery/')), $year, date('Y-m-d'), $user['name']); shrink_image(APP_ROOT . "/$p", 1600); } }
        catch (UploadError $e) { flash("$name: " . $e->getMessage(), 'error'); }
    }
    flash($ok ? "$ok photo" . ($ok > 1 ? 's' : '') . ' added.' : 'No photos were added.', $ok ? 'ok' : 'warn'); go('admin/gallery');
}
/** Reduce a large photo in place. Does nothing when the server has no GD extension. */
function shrink_image(string $path, int $max): void {
    if (!function_exists('imagescale') || !($s = getimagesize($path)) || max($s[0], $s[1]) <= $max || $s[0] * $s[1] > 40000000) return;
    $im = imagecreatefromstring(file_get_contents($path)); if (!$im) return;
    $im = $s[0] >= $s[1] ? imagescale($im, $max) : imagescale($im, (int)round($s[0] * $max / $s[1]), $max);
    match ($s[2]) { IMAGETYPE_JPEG => imagejpeg($im, $path, 82), IMAGETYPE_WEBP => imagewebp($im, $path, 82), default => imagepng($im, $path) };
}
$rows = pmdc_gallery_get_all();
portal_open('Gallery', 'gallery', 'Photos on the website.'); ?>
<form class="p-card p-form" method="post" enctype="multipart/form-data"><h2 style="margin:0">Add photos</h2><div class="p-row"><div class="p-field"><label for="ph">Photos</label><input id="ph" type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp"><small>Up to 5 MB each. Choose at most 20 at a time.</small></div><?= field('Title', 'title', 'text', '', 'maxlength="200" placeholder="Annual sports day"') ?><?= field('Year', 'year', 'number', date('Y'), 'required min="1994" max="' . (date('Y') + 1) . '"') ?></div><button class="p-btn" type="submit">Upload</button></form>
<?php if (!$rows) echo '<div class="p-card">' . empty_note('No photos yet.') . '</div>'; ?><div class="p-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))"><?php foreach ($rows as $r): ?><div class="p-card" style="padding:12px"><img src="<?= BASE_URL ?>/uploads/gallery/<?= h($r['filename']) ?>" alt="" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:6px;display:block"><form method="post" style="display:flex;gap:6px;margin:10px 0"><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input name="title" maxlength="200" value="<?= h($r['title']) ?>" aria-label="Title"><button class="p-btn is-plain is-small" type="submit">Save</button></form><small><?= $r['year'] ?></small> <?= delete_button((int)$r['id'], 'this photo') ?></div><?php endforeach; ?></div>
<?php portal_close();
