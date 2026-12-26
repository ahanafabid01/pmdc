<?php
require_once '../includes/announcements-data.php';
$all = pmdc_get_published_announcements(); $at = null;
foreach ($all as $i => $n) if ((int)$n['id'] === (int)($_GET['id'] ?? 0) || ($n['slug'] && $n['slug'] === ($_GET['slug'] ?? ''))) { $at = $i; break; }
if ($at === null) { http_response_code(404); include '404.php'; exit; }
$announcement = $all[$at]; $older = $all[$at + 1] ?? null; $newer = $all[$at - 1] ?? null; $file = $announcement['attachment'] ?? null;
$page = 'announcements'; $title = $announcement['title'];
$page_meta_description = mb_strimwidth(trim(preg_replace('/\s+/u', ' ', $announcement['body'])), 0, 155, '…');
include '../includes/header.php'; ?>
<p class="article-meta"><?= icon('calendar') ?><time datetime="<?= h($announcement['date']) ?>"><?= ldate($announcement['date']) ?></time>, <?= h(notice_kind($announcement['category'])) ?></p>
<article class="article">
    <?php foreach (preg_split('/\R{2,}/', trim($announcement['body'])) as $p): ?><p><?= nl2br(h(trim($p))) ?></p><?php endforeach; ?>
    <?php if ($file): ?><div class="attach"><?php if (($file['type'] ?? '') === 'image'): ?><img src="<?= h($file['url']) ?>" alt="<?= h($file['name']) ?>"><?php endif; ?><b><?= h($file['name'] ?? '') ?></b><a class="btn btn-ghost" href="<?= h($file['url'] ?? '#') ?>" target="_blank" rel="noopener"><?= t('ফাইল খুলুন', 'Open file') ?></a></div><?php endif; ?>
</article>
<nav class="pager" aria-label="<?= t('অন্য নোটিশ', 'Other notices') ?>"><?php if ($newer): ?><a href="<?= h(notice_url($newer)) ?>"><?= t('পরের', 'Newer') ?>: <?= h($newer['title']) ?></a><?php endif; if ($older): ?><a href="<?= h(notice_url($older)) ?>"><?= t('আগের', 'Older') ?>: <?= h($older['title']) ?></a><?php endif; ?></nav>
<?php include '../includes/footer.php';
