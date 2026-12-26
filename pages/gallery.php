<?php
require_once '../includes/gallery-data.php';
$page = 'gallery'; $title = t('গ্যালারি', 'Gallery');
include '../includes/header.php';
if (!$years = pmdc_gallery_grouped()): ?><p class="empty"><?= t('এখনো কোনো ছবি দেওয়া হয়নি।', 'No photos have been added yet.') ?></p><?php endif;
foreach ($years as $year => $photos): ?>
<h2><?= num($year) ?></h2>
<div class="shots"><?php foreach ($photos as $g): $src = !empty($g['is_external']) ? $g['filename'] : BASE_URL . '/uploads/gallery/' . $g['filename'];
    $thumb = empty($g['is_external']) && is_file("../uploads/gallery/thumbs/{$g['filename']}") ? BASE_URL . '/uploads/gallery/thumbs/' . $g['filename'] : $src; ?>
<button type="button" data-src="<?= h($src) ?>" data-text="<?= h(trim($g['title'] . ', ' . ldate($g['date_uploaded']), ', ')) ?>"><img src="<?= h($thumb) ?>" alt="<?= h($g['title'] ?: t('কলেজের ছবি', 'College photo')) ?>" loading="lazy"></button><?php endforeach; ?></div>
<?php endforeach; if ($years): ?>
<dialog class="viewer" id="viewer"><img alt=""><form method="dialog"><p></p><button type="button" class="btn btn-ghost" data-go="-1"><?= t('আগের', 'Previous') ?></button><button type="button" class="btn btn-ghost" data-go="1"><?= t('পরের', 'Next') ?></button><button class="btn"><?= t('বন্ধ', 'Close') ?></button></form></dialog>
<script>
(() => {
    const v = document.getElementById('viewer'), all = [...document.querySelectorAll('.shots button')]; let at = 0;
    const show = i => { at = (i + all.length) % all.length; const b = all[at]; v.querySelector('img').src = b.dataset.src; v.querySelector('img').alt = b.dataset.text; v.querySelector('p').textContent = b.dataset.text; };
    all.forEach((b, i) => b.addEventListener('click', () => { show(i); v.showModal(); }));
    v.addEventListener('click', e => { if (e.target === v) v.close(); if (e.target.dataset.go) show(at + +e.target.dataset.go); });
    v.addEventListener('keydown', e => { if (e.key === 'ArrowRight') show(at + 1); if (e.key === 'ArrowLeft') show(at - 1); });
})();
</script>
<?php endif;
include '../includes/footer.php';
