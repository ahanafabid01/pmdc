<?php
require_once '../includes/academic-calendar-data.php';
acal_init();
$list = array_column(acal_list(), null, 'year');
$cal = $list[(int)($_GET['year'] ?? 0)] ?? reset($list) ?: null;
$session = fn($y) => num($y . '-' . ($y + 1));
$page = 'academic-calendar'; $title = t('একাডেমিক ক্যালেন্ডার', 'Academic calendar');
include '../includes/header.php';
if (!$cal): ?><p class="empty"><b><?= t('ক্যালেন্ডার এখনো প্রকাশ হয়নি', 'Not published yet') ?></b><?= t('প্রকাশ হলে এখানে দেখা যাবে। ছুটির তারিখ দেখুন ছুটির তালিকায়।', 'The calendar appears here once it is published. For days off, see the holiday list.') ?></p>
<?php else: $src = BASE_URL . '/uploads/academic-calendar/' . h($cal['filename']); ?>
<form class="filter" method="get"><div class="field"><label for="year"><?= t('শিক্ষাবর্ষ', 'Session') ?></label><select id="year" name="year" onchange="this.form.submit()"><?php foreach ($list as $y => $c): ?><option value="<?= $y ?>"<?= $c === $cal ? ' selected' : '' ?>><?= $session($y) ?></option><?php endforeach; ?></select></div><a class="btn btn-ghost is-end" href="<?= $src ?>" target="_blank" rel="noopener"><?= t('ফাইল খুলুন', 'Open file') ?></a></form>
<?php if ($cal['file_type'] === 'pdf'): ?><iframe class="map" style="height:800px;margin-top:0" src="<?= $src ?>" title="<?= h($title . ' ' . $session($cal['year'])) ?>"></iframe><?php else: ?><img src="<?= $src ?>" alt="<?= h($title . ' ' . $session($cal['year'])) ?>"><?php endif;
endif;
include '../includes/footer.php';
