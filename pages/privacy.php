<?php
require_once '../includes/config.php';
$page = 'privacy'; $title = t('গোপনীয়তা নীতি', 'Privacy');
include '../includes/header.php'; $mail = '<a href="mailto:' . h($site_email) . '">' . h($site_email) . '</a>'; ?>
<div class="prose">
<h2><?= t('আমরা কী তথ্য রাখি', 'What we collect') ?></h2><ul>
<li><?= t('ভর্তির ফরম: নাম, পিতা-মাতার নাম, জন্মতারিখ, যোগাযোগের তথ্য, জন্ম নিবন্ধন বা এনআইডি নম্বর, এসএসসি বা এইচএসসির ফলাফল, ছবি, সনদ ও ট্রানজেকশন আইডি।', "Admission forms: name, parents' names, date of birth, contact details, birth certificate or NID number, SSC or HSC results, photo, certificates and payment transaction ID.") ?></li>
<li><?= t('শিক্ষার্থীর রেকর্ড: শ্রেণি, উপস্থিতি, ছুটি, নম্বর, বেতন ও জমা দেওয়া কাজ।', 'Student records: class, attendance, leave, marks, fees and submitted work.') ?></li>
<li><?= t('যোগাযোগ পাতা থেকে পাঠানো বার্তা।', 'Messages sent through the contact page.') ?></li>
<li><?= t('লগইনের সময় এবং লগইন, অনুসন্ধান ও ফরমে ব্যবহৃত নেটওয়ার্ক ঠিকানা। অপব্যবহার ঠেকাতে এটি রাখা হয়।', 'Sign-in times, and the network address used for sign-in, lookups and forms. We use these to stop misuse.') ?></li></ul>
<h2><?= t('কেন ব্যবহার করি', 'How we use it') ?></h2><p><?= t('ভর্তি, ক্লাস, পরীক্ষা ও বেতনের কাজে এবং শিক্ষা বোর্ড ও জাতীয় বিশ্ববিদ্যালয়ের নিয়ম মানতে। আমরা এই তথ্য বিক্রি করি না, বিজ্ঞাপনেও ব্যবহার করি না।', 'To run admissions, classes, exams and fees, and to meet the rules of the Education Board and the National University. We do not sell it or use it for advertising.') ?></p>
<h2><?= t('কে দেখতে পারে', 'Who can see it') ?></h2><p><?= t('অফিসের কর্মীরা প্রয়োজনীয় রেকর্ড দেখেন। শিক্ষকেরা নিজেদের ক্লাসের শিক্ষার্থীদের দেখেন। শিক্ষার্থী শুধু নিজের রেকর্ড দেখে। ছবি ও সনদ সবার জন্য উন্মুক্ত নয়। ফলাফল বা প্রবেশপত্র দেখতে রোল ও রেজিস্ট্রেশন নম্বর দুটোই লাগে।', 'Office staff see the records they need. Teachers see the students they teach. A student sees only their own record. Uploaded photos and certificates are not public. A result or admit card opens only with both the class roll and the registration number.') ?></p>
<h2><?= t('কুকি ও অন্যান্য সেবা', 'Cookies and other services') ?></h2><p><?= t('একটি কুকি আপনাকে লগইন রাখে, আরেকটি আপনার ভাষা মনে রাখে। কোনো বিজ্ঞাপন বা নজরদারি নেই। অক্ষরগুলো আসে গুগল ফন্টস থেকে, পোর্টালের আইকন সিডিএনজেএস থেকে, আর যোগাযোগ পাতায় গুগল ম্যাপ আছে। পাতা খুললে এসব সেবা আপনার নেটওয়ার্ক ঠিকানা পায়।', 'One cookie keeps you signed in and another remembers your language. There is no advertising or visitor tracking. Fonts load from Google Fonts, portal icons from cdnjs, and the contact page shows a Google map. Those services receive your network address when a page loads.') ?></p>
<h2><?= t('সংশোধন ও প্রশ্ন', 'Corrections and questions') ?></h2><p><?= t("আপনার রেকর্ড দেখতে বা সংশোধন করতে কলেজ অফিসে আসুন অথবা $mail ঠিকানায় লিখুন।", "To see or correct your record, visit the college office or write to $mail.") ?></p>
</div>
<?php include '../includes/footer.php';
