<?php
require_once '../includes/papers.php';
$exams = array_column(q('SELECT id, name, year FROM exams WHERE admit_cards = 1 ORDER BY id DESC')->fetchAll(), null, 'id');
$err = ''; $s = $card = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = lookup_student(post('roll', 20), post('regno', 30));
    if (is_string($s)) { $err = $s; $s = null; }
    elseif (!($card = admit_exam($s, (int)post('exam'))) || !exam_rows($s, (int)$card['id'])) { $card = null; $err = t('এই পরীক্ষায় এই শিক্ষার্থীর কোনো প্রবেশপত্র নেই।', 'There is no admit card for this student in that exam.'); }
}
$page = 'admit-card'; $title = t('প্রবেশপত্র', 'Admit card'); $intro = t('কলেজের পরীক্ষার প্রবেশপত্র নামিয়ে প্রিন্ট করুন।', 'Download and print the admit card for a college exam.');
include '../includes/header.php'; ?>
<link rel="stylesheet" href="<?= asset('styles/papers.css') ?>">
<?php if ($card): ?>
<div class="paper-tools"><button class="btn" type="button" onclick="print()"><?= t('প্রিন্ট বা পিডিএফ', 'Print or save PDF') ?></button><a class="btn btn-ghost" href="<?= BASE_URL ?>/academic/admit-card"><?= t('ফিরে যান', 'Back') ?></a></div>
<?php admit_card($s, $card); elseif (!$exams): ?>
<p class="empty"><b><?= t('এখন কোনো প্রবেশপত্র নেই', 'No admit cards at the moment') ?></b><?= t('প্রতিটি পরীক্ষার আগে এখানে দেওয়া হয়।', 'They appear here before each exam.') ?></p>
<?php else: lookup_form($exams, $err, t('প্রবেশপত্র দেখুন', 'Show admit card')); endif;
include '../includes/footer.php';
