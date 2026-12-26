<?php
require_once '../includes/announcements-data.php';
$all = pmdc_get_published_announcements();
$kinds = array_values(array_unique(array_column($all, 'category')));
$kind = in_array($_GET['kind'] ?? '', $kinds, true) ? $_GET['kind'] : '';
$page = 'announcements'; $title = t('নোটিশ', 'Notices');
include '../includes/header.php';
if (count($kinds) > 1): ?><nav class="tabs" aria-label="<?= t('ধরন', 'Type') ?>"><a href="<?= BASE_URL ?>/announcement"<?= $kind ? '' : ' aria-current="true"' ?>><?= t('সব', 'All') ?></a><?php foreach ($kinds as $k): ?><a href="?kind=<?= h($k) ?>"<?= $k === $kind ? ' aria-current="true"' : '' ?>><?= h(notice_kind($k)) ?></a><?php endforeach; ?></nav><?php endif;
if ($all): notice_rows($kind ? array_filter($all, fn($n) => $n['category'] === $kind) : $all);
else: ?><p class="empty"><?= t('এখন কোনো নোটিশ নেই।', 'There are no notices at the moment.') ?></p><?php endif;
include '../includes/footer.php';
