<?php
require_once '../includes/config.php';
$all = [
    ['subject'=>'Bangla', 'year'=>'1st Year', 'group'=>'All', 'exam'=>'Half-Yearly', 'note'=>'বিজ্ঞানের প্রতি মেঘনাদ, সোনার তরী, বিদ্রোহী, প্রতিদান, সুচেতনা; অপরিচিতা, বিলাসী, গৃহ, আহ্বান, আমার পথ'],
    ['subject'=>'Bangla', 'year'=>'1st Year', 'group'=>'All', 'exam'=>'Year-Change', 'note'=>'তাহারেই পড়ে মনে, পদ্মা, আঠারো বছর বয়স, ফেব্রুয়ারি ১৯৬৯, আমি কিংবদন্তির কথা বলছি, নূরলদীনের কথা মনে পড়ে যায়, ছবি; বাঙালার নয়া লেখকদের প্রতি নিবেদন, মানব কল্যাণ, মাসি-পিসি, বায়ান্নার দিনগুলো, রেইনকোট, মহাজাগতিক কিউরেটর, নেকলেস'],
    ['subject'=>'Bangla', 'year'=>'2nd Year', 'group'=>'All', 'exam'=>'Pre-Test', 'note'=>'বাংলা উচ্চারণের নিয়ম ও উচ্চারণ লেখা, বানানের নিয়ম, শব্দ গঠন, শব্দ শ্রেণি, পারিভাষিক শব্দ/অনুবাদ, দিনলিপি, ভাষণ, প্রবন্ধরচনা: ৫টি'],
    ['subject'=>'Bangla', 'year'=>'2nd Year', 'group'=>'All', 'exam'=>'Test Exam', 'note'=>'বাক্য প্রণয়ণ, শুদ্ধ প্রয়োগ, প্রতিবেদন, সমাস প্রত্যয়, অভিজ্ঞতা বর্ণনা, বৈদ্যুতিন চিঠি, খুদে বার্তা, পত্র লিখন, আবেদনপত্র, সারাংশ, ভাবসম্প্রসারণ, সংলাপ, খুদে গল্প, প্রবন্ধ: ৫টি'],

    ['subject'=>'English', 'year'=>'1st Year', 'group'=>'All', 'exam'=>'Half-Yearly', 'note'=>'Unit 1 to Unit 7, Grammar Part, Paragraph, Completing Story'],
    ['subject'=>'English', 'year'=>'1st Year', 'group'=>'All', 'exam'=>'Year-Change', 'note'=>'Unit 8 to Unit 13, Grammar, Re-arrange, Email, With Clue, Without Clue'],
    ['subject'=>'English', 'year'=>'2nd Year', 'group'=>'All', 'exam'=>'Pre-Test', 'note'=>'Grammar according to syllabus, Paragraph, Application'],
    ['subject'=>'English', 'year'=>'2nd Year', 'group'=>'All', 'exam'=>'Test Exam', 'note'=>'Grammar, Composition, Letter/Application, Paragraph'],

    ['subject'=>'ICT', 'year'=>'1st Year', 'group'=>'All', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১: বিশ্বগ্রাম ও বাংলাদেশের প্রেক্ষিত; অধ্যায় ০২: কমিউনিকেশন সিস্টেম ও নেটওয়াকিং'],
    ['subject'=>'ICT', 'year'=>'1st Year', 'group'=>'All', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০১–০৪: বিশ্বগ্রাম, কমিউনিকেশন, সংখ্যা পদ্ধতি ও ডিজিটাল ডিভাইস, ওয়েব সাইট ডিজাইন ও HTML পরিচিতি'],
    ['subject'=>'ICT', 'year'=>'2nd Year', 'group'=>'All', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৫: previous topics + প্রোগ্রামিং ভাষা'],
    ['subject'=>'ICT', 'year'=>'2nd Year', 'group'=>'All', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০১–০৬: previous topics + ডাটাবেজ ম্যানেজমেন্ট সিস্টেম'],

    ['subject'=>'Higher Mathematics', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১ (ম্যাট্রিক্স ও নির্ণায়ক), ০২ (ভেক্টর), ০৬ (ত্রিকোণমিতিক অনুপাত), ০৯ (অন্তরীকরণ)'],
    ['subject'=>'Higher Mathematics', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০৩, ০৪, ০৫, ০৭, ০৮, ০১, ০৯, ১০'],
    ['subject'=>'Higher Mathematics', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০৩, ০৪, ০৬, ০৮'],
    ['subject'=>'Higher Mathematics', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০১, ০২, ০৫, ০৭, ০৯, ১০, ০৬, ০৮'],

    ['subject'=>'Physics', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৫'],
    ['subject'=>'Physics', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০৬–১০'],
    ['subject'=>'Physics', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৫: তাপ গতিবিদ্যা, স্থির ও চল তড়িৎ, তড়িৎ প্রবাহের চৌম্বক ক্রিয়া'],
    ['subject'=>'Physics', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০৬–১১: জ্যামিতিক আলোক বিজ্ঞান, ভৌত আলোক বিজ্ঞান, আধুনিক পদার্থ বিজ্ঞান, পরমাণু মডেল, সেমিকন্ডাক্টর, জ্যোতি বিজ্ঞান'],

    ['subject'=>'Chemistry', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১ (ল্যাবরেটরির নিরাপদ ব্যবহার), ০২ (গুণগত রসায়ন)'],
    ['subject'=>'Chemistry', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০৩, ০৪, ০৫'],
    ['subject'=>'Chemistry', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১ (পরিবেশ রসায়ন), ০২ (জৈব রসায়ন)'],
    ['subject'=>'Chemistry', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০৩ (পরিমাণগত রসায়ন), ০৪ (তড়িৎ রসায়ন), ০৫ (অর্থনৈতিক রসায়ন)'],

    ['subject'=>'Biology', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Half-Yearly', 'note'=>'1st Paper: অধ্যায় ০১–০২ | 2nd Paper: অধ্যায় ০১–০২'],
    ['subject'=>'Biology', 'year'=>'1st Year', 'group'=>'Science', 'exam'=>'Year-Change', 'note'=>'1st Paper: অধ্যায় ০৩, ০৪, ০৫, ০৯ | 2nd Paper: অধ্যায় ০৩, ০৪, ০৫, ১১'],
    ['subject'=>'Biology', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Pre-Test', 'note'=>'1st Paper: অধ্যায় ০৬, ০৭, ০৮, ১১ | 2nd Paper: অধ্যায় ০৬, ০৭, ০৮, ০৯'],
    ['subject'=>'Biology', 'year'=>'2nd Year', 'group'=>'Science', 'exam'=>'Test Exam', 'note'=>'1st Paper: অধ্যায় ১০, ১২, ০১, ০৯, ১১ | 2nd Paper: অধ্যায় ১০, ১২, ০৪, ০৫, ১১'],

    ['subject'=>'History', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৩: ভারত বর্ষে ইউরোপীয়দের আগমন, কোম্পানি আমল, ব্রিটিশ আমল'],
    ['subject'=>'History', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০৪–০৮: পাকিস্তানি আমল, ভাষা আন্দোলন, স্বাধীনতা ঘোষণা ও মুক্তিযুদ্ধ'],
    ['subject'=>'History', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৫: শিল্প বিপ্লব, ফরাসী বিপ্লব, প্রথম বিশ্বযুদ্ধ, বলশেভিক বিপ্লব, হিটলার'],
    ['subject'=>'History', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০৬–০৯: জাতিসংঘ, স্নায়ুযুদ্ধ, বর্ণবাদ বিরোধী আন্দোলন'],

    ['subject'=>'Economics', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৫'],
    ['subject'=>'Economics', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০৬–১০: মূলধন, সংগঠন, খাজনা, সামগ্রিক আয়, মুদ্রা ও ব্যাংক'],
    ['subject'=>'Economics', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৫: বাংলাদেশের অর্থনীতি, কৃষি, শিল্প, জনসংখ্যা, খাদ্য নিরাপত্তা'],
    ['subject'=>'Economics', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০৬–১০: অর্থায়ন, মুদ্রাস্ফিতি, আন্তর্জাতিক বাণিজ্য, সরকারি অর্থব্যবস্থা, উন্নয়ন পরিকল্পনা'],

    ['subject'=>'Civics & Good Governance', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৫'],
    ['subject'=>'Civics & Good Governance', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Year-Change', 'note'=>'সম্পূর্ণ বই (১ম–১০ম অধ্যায়)'],
    ['subject'=>'Civics & Good Governance', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Pre-Test', 'note'=>'১ম–৫ম অধ্যায়'],
    ['subject'=>'Civics & Good Governance', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Test Exam', 'note'=>'সম্পূর্ণ বই (১ম–১০ম অধ্যায়)'],

    ['subject'=>'Logic', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৫ (1st Paper)'],
    ['subject'=>'Logic', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Year-Change', 'note'=>'সম্পূর্ণ বই (১ম–৮ম অধ্যায়)'],
    ['subject'=>'Logic', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৫: যৌক্তিক সংজ্ঞা, যৌক্তিক বিভাগ, আরোহের প্রকারভেদ, প্রকল্প, কার্য-কারণ'],
    ['subject'=>'Logic', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Test Exam', 'note'=>'সম্পূর্ণ বই (১ম–৮ম অধ্যায়)'],

    ['subject'=>'Geography', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৪'],
    ['subject'=>'Geography', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০৫–১০'],
    ['subject'=>'Geography', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৫: মানব ভূগোল, জনসংখ্যা, কৃষি, খনিজ ও শক্তি সম্পদ'],
    ['subject'=>'Geography', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০৬–১০: শিল্প, পরিবহন, বাণিজ্য, দূষণ, মানচিত্র'],

    ['subject'=>'Social Work', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৩'],
    ['subject'=>'Social Work', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Year-Change', 'note'=>'সবটুকু'],
    ['subject'=>'Social Work', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৪ (2nd Paper)'],
    ['subject'=>'Social Work', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Test Exam', 'note'=>'সবটুকু'],

    ['subject'=>'Islamic Studies', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০২'],
    ['subject'=>'Islamic Studies', 'year'=>'1st Year', 'group'=>'Humanities', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০১–০৭: ইসলামী পরিবার, সমাজ জীবন'],
    ['subject'=>'Islamic Studies', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Pre-Test', 'note'=>'আল-হাদীস'],
    ['subject'=>'Islamic Studies', 'year'=>'2nd Year', 'group'=>'Humanities', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০৩–০৭: আল ইজমা, আল-কিয়াস, ফিকহ শাস্ত্র, মৌলিক ইবাদত, তাসাউফ'],

    ['subject'=>'Business Organization & Management', 'year'=>'1st Year', 'group'=>'Business Studies', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৪'],
    ['subject'=>'Business Organization & Management', 'year'=>'1st Year', 'group'=>'Business Studies', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০১–০৮: যৌথ মূলধনী, সমবায়, রাষ্ট্রীয় ব্যবসায়, আইনগত দিক'],
    ['subject'=>'Business Organization & Management', 'year'=>'2nd Year', 'group'=>'Business Studies', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১–০৪: ব্যবস্থাপনার ধারণা, নীতি, পরিকল্পনা, সংগঠিত করণ'],
    ['subject'=>'Business Organization & Management', 'year'=>'2nd Year', 'group'=>'Business Studies', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০২–১০: কর্মীসংস্থান, নেতৃত্ব, প্রেষণা, সমন্বয়, নিয়ন্ত্রণ'],

    ['subject'=>'Accounting', 'year'=>'1st Year', 'group'=>'Business Studies', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৪'],
    ['subject'=>'Accounting', 'year'=>'1st Year', 'group'=>'Business Studies', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০১–০৯'],
    ['subject'=>'Accounting', 'year'=>'2nd Year', 'group'=>'Business Studies', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০২, ০৪, ০৫, ০৬'],
    ['subject'=>'Accounting', 'year'=>'2nd Year', 'group'=>'Business Studies', 'exam'=>'Test Exam', 'note'=>'অধ্যায় ০২, ০৪, ০৫, ০৬, ০৭, ০৮, ০১'],

    ['subject'=>'Marketing / Production Management', 'year'=>'1st Year', 'group'=>'Business Studies', 'exam'=>'Half-Yearly', 'note'=>'অধ্যায় ০১–০৫'],
    ['subject'=>'Marketing / Production Management', 'year'=>'1st Year', 'group'=>'Business Studies', 'exam'=>'Year-Change', 'note'=>'অধ্যায় ০৬–১০ + পূর্বের যে কোন ৩টি'],
    ['subject'=>'Marketing / Production Management', 'year'=>'2nd Year', 'group'=>'Business Studies', 'exam'=>'Pre-Test', 'note'=>'অধ্যায় ০১, ০২, ০৫, ০৮, ০৯'],
    ['subject'=>'Marketing / Production Management', 'year'=>'2nd Year', 'group'=>'Business Studies', 'exam'=>'Test Exam', 'note'=>'পূর্ণ সিলেবাস'],
];
$years  = ['1st Year' => t('একাদশ', 'Class XI'), '2nd Year' => t('দ্বাদশ', 'Class XII')];
$groups = ['Science', 'Humanities', 'Business Studies'];
$year   = isset($years[$_GET['year'] ?? '']) ? $_GET['year'] : '1st Year';
$group  = in_array($_GET['group'] ?? '', $groups, true) ? $_GET['group'] : '';
$exams  = $year === '1st Year' ? ['Half-Yearly' => t('অর্ধ-বার্ষিক', 'Half-Yearly'), 'Year-Change' => t('বর্ষ পরিবর্তন', 'Year-Change')] : ['Pre-Test' => t('প্রি-টেস্ট', 'Pre-Test'), 'Test Exam' => t('টেস্ট', 'Test')];
$rows   = [];
foreach ($all as $s) if ($s['year'] === $year && (!$group || in_array($s['group'], ['All', $group], true))) $rows[$s['subject']][$s['exam']] = $s['note'];
$page = 'syllabus'; $title = t('সিলেবাস', 'Syllabus'); $intro = t('এনসিটিবি ও শিক্ষা বোর্ড অনুযায়ী, কলেজের প্রতিটি পরীক্ষার জন্য।', 'For each college exam, following NCTB and the Education Board.');
include '../includes/header.php'; ?>
<form class="filter" method="get">
    <div class="field"><label for="year"><?= t('শ্রেণি', 'Class') ?></label><select id="year" name="year" onchange="this.form.submit()"><?php foreach ($years as $k => $l): ?><option value="<?= $k ?>"<?= $k === $year ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="group"><?= t('বিভাগ', 'Group') ?></label><select id="group" name="group" onchange="this.form.submit()"><option value=""><?= t('সব বিভাগ', 'All groups') ?></option><?php foreach ($groups as $g): ?><option<?= $g === $group ? ' selected' : '' ?> value="<?= $g ?>"><?= t_pair($g) ?></option><?php endforeach; ?></select></div>
    <noscript><button class="btn"><?= t('দেখুন', 'Show') ?></button></noscript>
</form>
<div class="scroll" tabindex="0" role="region" aria-label="<?= h($title) ?>"><table class="table table-text"><thead><tr><th><?= t('বিষয়', 'Subject') ?></th><?php foreach ($exams as $l): ?><th><?= $l ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($rows as $subject => $notes): ?><tr><td><?= h(t_pair($subject)) ?></td><?php foreach ($exams as $k => $l): ?><td><?= h($notes[$k] ?? '—') ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php';
