<?php
require_once '../includes/academics-data.php';
$page = 'degree-program'; $title = t('ডিগ্রি', 'Degree');
$intro = t('জাতীয় বিশ্ববিদ্যালয়ের অধীনে তিন বছরের কোর্স।', 'Three-year courses under the National University.');
include '../includes/header.php';
foreach (pmdc_academics_get_all('degree') as $p): ?>
<section id="<?= h($p['id']) ?>"><h2><?= h(program_name($p)) ?></h2><div class="subjects">
<?php subject_list(t('সবার জন্য', 'Everyone takes'), $p['compulsory'], $p['subject_codes']);
if ($p['optional']) subject_list(t('ঐচ্ছিক', 'Optional'), $p['optional'], $p['subject_codes'], t('পাঠ্যক্রম অনুযায়ী বেছে নিন', 'Choose as the curriculum allows')); ?>
</div></section>
<?php endforeach; ?>
<p class="note is-gap"><?= t('চূড়ান্ত পরীক্ষা নেয় জাতীয় বিশ্ববিদ্যালয়। কলেজ প্রতি বছর নিজস্ব পরীক্ষা নেয়। প্রবেশপত্র পরীক্ষার ১০ দিন আগে সংগ্রহ করতে হবে।', 'Final exams are held by the National University. The college holds its own exams every year. Collect admit cards 10 days before the exam.') ?></p>
<?php include '../includes/footer.php';
