<?php
/** Board and National University form fill-up. Dates and fee come from Admin → Settings. */
require_once '../includes/config.php';
$type = ($_GET['type'] ?? '') === 'degree' ? 'degree' : 'hsc'; $hsc = $type === 'hsc';
$start = setting("{$type}_fill_start"); $end = setting("{$type}_fill_end");
$page = "$type-form-fillup"; $title = $hsc ? t('এইচএসসি ফরম পূরণ', 'HSC form fill-up') : t('ডিগ্রি ফরম পূরণ', 'Degree form fill-up');
$intro = $hsc ? t('দ্বাদশ শ্রেণির শিক্ষার্থীদের বোর্ড পরীক্ষার জন্য।', 'For class XII students sitting the board exam.') : t('জাতীয় বিশ্ববিদ্যালয়ের পরীক্ষার জন্য।', 'For the National University exam.');
include '../includes/header.php';
if ($end >= date('Y-m-d')): ?>
<dl class="facts"><div><dt><?= t('শুরু', 'Starts') ?></dt><dd><?= ldate($start) ?></dd></div><div><dt><?= t('শেষ', 'Ends') ?></dt><dd><?= ldate($end) ?></dd></div><div><dt><?= t('ফি', 'Fee') ?></dt><dd><?= h(setting("{$type}_fill_fee") ?: t('হিসাব শাখায় জেনে নিন', 'Ask the accounts office')) ?></dd></div><div><dt><?= t('জমা দেওয়ার স্থান', 'Hand in at') ?></dt><dd><?= t('কলেজের হিসাব শাখা', 'College accounts office') ?></dd></div></dl>
<?php else: ?><p class="empty"><b><?= t('তারিখ এখনো ঘোষণা হয়নি', 'Dates not announced yet') ?></b><?= t('ঘোষণা হলে এখানে ও নোটিশে দেওয়া হবে।', 'They will appear here and in the notices.') ?></p><?php endif; ?>
<h2><?= t('যা যা লাগবে', 'What to bring') ?></h2>
<ol class="steps"><?php foreach ($hsc ? [
    t('জন্ম নিবন্ধন সনদ বা জাতীয় পরিচয়পত্র, মূল কপি', 'Birth certificate or National ID card, original'),
    t('এসএসসির প্রবেশপত্র ও সনদ, মূল ও ১টি ফটোকপি', 'SSC admit card and certificate, original and 1 photocopy'),
    t('কলেজের রেজিস্ট্রেশন কার্ড, মূল ও ১টি ফটোকপি', 'College registration card, original and 1 photocopy'),
    t('সাদা পটভূমিতে সদ্য তোলা পাসপোর্ট সাইজের ৪টি ছবি', '4 recent passport-size photos on a white background'),
    t('আগের পরীক্ষার ফলাফল বা প্রবেশপত্র', 'Result sheet or admit card of the previous exam'),
    t('ফি জমার রশিদ', 'Fee payment receipt'),
] : [
    t('এইচএসসির সনদ ও নম্বরপত্র, মূল ও ২টি ফটোকপি', 'HSC certificate and mark sheet, original and 2 photocopies'),
    t('এসএসসির সনদ ও নম্বরপত্র, মূল ও ১টি ফটোকপি', 'SSC certificate and mark sheet, original and 1 photocopy'),
    t('জাতীয় পরিচয়পত্র বা জন্ম নিবন্ধন সনদ, মূল ও ১টি ফটোকপি', 'National ID card or birth certificate, original and 1 photocopy'),
    t('কলেজে ভর্তির রশিদ, মূল কপি', 'College admission receipt, original'),
    t('সাদা পটভূমিতে সদ্য তোলা পাসপোর্ট সাইজের ৪টি ছবি', '4 recent passport-size photos on a white background'),
    t('অনলাইন ফরম পূরণের প্রিন্ট কপি, থাকলে', 'Printout of the online form, if there is one'),
    t('ফি জমার রশিদ', 'Fee payment receipt'),
] as $x): ?><li><?= $x ?></li><?php endforeach; ?></ol>
<p class="note is-gap"><?= t('সময়সীমার মধ্যে ফরম জমা না দিলে পরীক্ষায় বসা যাবে না। কোনো সমস্যা হলে দেরি না করে কলেজ অফিসে জানান।', 'Miss the deadline and you cannot sit the exam. If anything goes wrong, tell the college office straight away.') ?></p>
<?php include '../includes/footer.php';
