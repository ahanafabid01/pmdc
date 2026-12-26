<?php
require_once '../includes/academics-data.php';
$page = 'academics'; $title = t('বিভাগ ও প্রোগ্রাম', 'Programmes');
$intro = t('এইচএসসিতে তিনটি বিভাগ, ডিগ্রিতে চারটি প্রোগ্রাম।', 'Three groups at HSC and four degree programmes.');
include '../includes/header.php';
foreach (['hsc' => t('এইচএসসি', 'HSC'), 'degree' => t('ডিগ্রি', 'Degree')] as $type => $label): ?>
<h2><?= $label ?></h2>
<div class="cards"><?php foreach (pmdc_academics_get_all($type) as $p): ?><a class="prog-card" href="<?= BASE_URL . "/$type-program#" . h($p['id']) ?>"><b><?= h(program_name($p)) ?></b><span><?= h(implode(', ', array_unique(array_map('t_pair', $p['optional'] ?: $p['compulsory'])))) ?></span><em><?= t('বিষয় দেখুন', 'See subjects') ?><?= icon('arrow') ?></em></a><?php endforeach; ?></div>
<?php endforeach; ?>
<h2><?= t('বছরে কোন পরীক্ষা', 'Exams in each year') ?></h2>
<div class="scroll"><table class="table table-text"><thead><tr><th><?= t('শ্রেণি', 'Class') ?></th><th><?= t('পরীক্ষা', 'Exams') ?></th><th><?= t('মনে রাখুন', 'Remember') ?></th></tr></thead><tbody>
<tr><td><?= t('একাদশ', 'XI, 1st year') ?></td><td><?= t('অর্ধ-বার্ষিক ও বর্ষ পরিবর্তন পরীক্ষা', 'Half-Yearly and Year-Change') ?></td><td><?= t('বর্ষ পরিবর্তন পরীক্ষায় কোনো বিষয়ে ফেল করলে দ্বাদশ শ্রেণিতে ওঠা যাবে না।', 'Failing any subject in the Year-Change exam means no promotion to class XII.') ?></td></tr>
<tr><td><?= t('দ্বাদশ', 'XII, 2nd year') ?></td><td><?= t('প্রি-টেস্ট ও টেস্ট পরীক্ষা', 'Pre-Test and Test') ?></td><td><?= t('টেস্টে এক বিষয়ে ফেল করলেও এইচএসসির ফরম পূরণ করা যাবে না।', 'Failing even one subject in the Test exam means the HSC form cannot be filled up.') ?></td></tr>
<tr><td><?= t('ডিগ্রি', 'Degree') ?></td><td><?= t('প্রতি বছর কলেজের পরীক্ষা, চূড়ান্ত পরীক্ষা জাতীয় বিশ্ববিদ্যালয়ের', 'College exams each year, finals by the National University') ?></td><td><?= t('তিন বছরের কোর্স।', 'A three-year course.') ?></td></tr>
</tbody></table></div>
<p class="note is-gap"><?= t('পরীক্ষার ১০ দিন আগে প্রবেশপত্র সংগ্রহ করতে হবে, নইলে আসন বরাদ্দ হবে না।', 'Collect your admit card 10 days before the exam. Without it no seat is allocated.') ?></p>
<?php include '../includes/footer.php';
