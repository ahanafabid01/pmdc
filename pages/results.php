<?php
require_once '../includes/papers.php';
// Only exams with at least one released result
$exams = array_column(q('SELECT DISTINCT e.id, e.name, e.year FROM exams e JOIN exam_releases r ON r.exam_id = e.id AND r.is_released = 1 ORDER BY e.id DESC')->fetchAll(), null, 'id');
$err = ''; $s = $r = null; $exam = $exams[(int)post('exam')] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = $exam ? lookup_student(post('roll', 20), post('regno', 30)) : t('পরীক্ষা বেছে নিন।', 'Choose an exam.');
    if (is_string($s)) { $err = $s; $s = null; }
    elseif (!$r = released_result($s, (int)$exam['id'])) $err = t('এই পরীক্ষায় এই শিক্ষার্থীর কোনো ফলাফল প্রকাশ হয়নি।', 'No result has been published for this student in that exam.');
}
$page = 'results'; $title = t('কলেজের পরীক্ষার ফলাফল', 'College exam results');
include '../includes/header.php'; ?>
<link rel="stylesheet" href="<?= asset('styles/papers.css') ?>">
<?php if ($r): ?>
<div class="paper-tools"><button class="btn" type="button" onclick="print()"><?= t('প্রিন্ট বা পিডিএফ', 'Print or save PDF') ?></button><a class="btn btn-ghost" href="<?= BASE_URL ?>/results"><?= t('আরেকটি ফলাফল', 'Check another result') ?></a></div>
<?php marksheet($s, $exam, $r); elseif (!$exams): ?>
<p class="empty"><b><?= t('এখনো কোনো ফলাফল প্রকাশ হয়নি', 'No results published yet') ?></b><?= t('কলেজ ফলাফল প্রকাশ করলে এখানে দেখা যাবে।', 'Results appear here as soon as the college releases them.') ?></p>
<?php else: lookup_form($exams, $err, t('ফলাফল দেখুন', 'Show result')); endif;
if (!$r): ?>
<h2><?= t('বোর্ড ও বিশ্ববিদ্যালয়ের ফলাফল', 'Board and university results') ?></h2>
<ul class="rows links"><li><a href="https://www.educationboardresults.gov.bd/" target="_blank" rel="noopener noreferrer"><?= t('এইচএসসির ফলাফল', 'HSC results') ?><small><?= t('শিক্ষা বোর্ড', 'Education Boards') ?></small></a></li><li><a href="https://results.nu.ac.bd/" target="_blank" rel="noopener noreferrer"><?= t('ডিগ্রির ফলাফল', 'Degree results') ?><small><?= t('জাতীয় বিশ্ববিদ্যালয়', 'National University') ?></small></a></li></ul>
<?php endif;
include '../includes/footer.php';
