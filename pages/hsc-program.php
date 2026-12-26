<?php
require_once '../includes/academics-data.php';
$page = 'hsc-program'; $title = t('এইচএসসি', 'HSC');
$intro = t('দুই বছরের কোর্স, একাদশ ও দ্বাদশ শ্রেণি। পাশের সংখ্যা বিষয় কোড।', 'A two-year course, classes XI and XII. The numbers are subject codes.');
include '../includes/header.php';
foreach (pmdc_academics_get_all('hsc') as $g): ?>
<section id="<?= h($g['id']) ?>"><h2><?= h(program_name($g)) ?></h2><div class="subjects">
<?php subject_list(t('সবার জন্য', 'Everyone takes'), $g['compulsory'], $g['subject_codes'] + $g['compulsory_codes']);
subject_list(t('যেকোনো তিনটি', 'Choose three'), $g['optional'], $g['subject_codes']);
if ($g['fourth']) subject_list(t('চতুর্থ বিষয়, একটি', 'Fourth subject, choose one'), $g['fourth'], $g['subject_codes']); ?>
</div></section>
<?php endforeach; ?>
<h2 id="grading"><?= t('গ্রেড', 'Grades') ?></h2>
<div class="scroll"><table class="table"><thead><tr><th><?= t('নম্বর', 'Marks') ?></th><th><?= t('গ্রেড', 'Grade') ?></th><th><?= t('পয়েন্ট', 'Point') ?></th></tr></thead><tbody>
<?php foreach (['80-100' => ['A+', '5.00'], '70-79' => ['A', '4.00'], '60-69' => ['A-', '3.50'], '50-59' => ['B', '3.00'], '40-49' => ['C', '2.00'], '33-39' => ['D', '1.00'], '0-32' => ['F', '0.00']] as $m => [$l, $p]): ?><tr><td><?= num($m) ?></td><td><?= $l ?></td><td><?= num($p) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p class="note is-gap"><?= t('চতুর্থ বিষয়ে ২.০০-এর বেশি পয়েন্ট পেলে বাড়তি অংশ জিপিএতে যোগ হয়। প্রতিটি পরীক্ষার জিপিএ আলাদা।', 'Points above 2.00 in the fourth subject are added to the GPA. Every exam has its own GPA.') ?></p>
<?php include '../includes/footer.php';
