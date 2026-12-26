<?php
require_once '../includes/papers.php';
$opts = [];
foreach (q("SELECT DISTINCT program_id, year FROM class_routine ORDER BY program_id DESC, year")->fetchAll() as $r) $opts["{$r['program_id']}|{$r['year']}"] = class_name($r['program_id'], $r['year']);
$class = isset($opts[get('class')]) ? get('class') : (string)array_key_first($opts);
$page = 'class-routine'; $title = t('ক্লাস রুটিন', 'Class routine');
include '../includes/header.php'; ?>
<link rel="stylesheet" href="<?= asset('styles/papers.css') ?>">
<?php if (!$opts): ?><p class="empty"><b><?= t('রুটিন তৈরি হচ্ছে', 'The routine is being prepared') ?></b><?= t('ততদিন নোটিশ বোর্ড দেখুন অথবা অফিসে জিজ্ঞাসা করুন।', 'Until it is published, see the notice board or ask the office.') ?></p>
<?php else: ?>
<form method="get" class="filter"><div class="field"><label for="class"><?= t('শ্রেণি', 'Class') ?></label><select id="class" name="class" onchange="this.form.submit()"><?= options($opts, $class) ?></select></div><noscript><button class="btn"><?= t('দেখুন', 'Show') ?></button></noscript><button type="button" class="btn btn-ghost is-end" onclick="print()"><?= t('প্রিন্ট', 'Print') ?></button></form>
<?php routine_view(routine_rows('r.program_id = ? AND r.year = ?', explode('|', $class))); endif;
include '../includes/footer.php';
