<?php
require_once '../includes/config.php';
$rows = q("SELECT * FROM holidays WHERE date >= DATE_FORMAT(CURDATE(), '%Y-01-01') ORDER BY date")->fetchAll();
$types = ['govt' => t('সরকারি', 'Government'), 'college' => t('কলেজ', 'College'), 'religious' => t('ধর্মীয়', 'Religious')];
$page = 'holiday-list'; $title = t('ছুটির তালিকা', 'Holidays'); $intro = t('চাঁদ দেখার ওপর নির্ভর করে কিছু ছুটি এক দিন এদিক-ওদিক হতে পারে।', 'Holidays that depend on the moon may move by a day.');
include '../includes/header.php';
if (!$rows): ?><p class="empty"><?= t('এখনো ছুটির তালিকা দেওয়া হয়নি।', 'No holidays have been published yet.') ?></p><?php else: ?>
<div class="scroll"><table class="table"><thead><tr><th><?= t('তারিখ', 'Date') ?></th><th><?= t('ছুটি', 'Holiday') ?></th><th><?= t('ধরন', 'Type') ?></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $r['date'] < date('Y-m-d') ? 'is-past' : ($r['date'] === date('Y-m-d') ? 'is-today' : '') ?>"><td><?= ldate($r['date'], 'D, j F Y') ?></td><td><?= h(t($r['name_bn'] ?: $r['name_en'], $r['name_en'])) ?></td><td><?= $types[$r['type']] ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif;
include '../includes/footer.php';
