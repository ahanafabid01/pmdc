<?php
require_once '../includes/config.php';
$page = 'terms'; $title = t('ব্যবহারের শর্ত', 'Terms');
include '../includes/header.php'; ?>
<div class="prose">
<h2><?= t('আপনার লগইন', 'Your login') ?></h2><p><?= t('পোর্টালের লগইন শুধু আপনার জন্য। পাসওয়ার্ড কাউকে দেবেন না। অন্য কেউ ব্যবহার করেছে মনে হলে সঙ্গে সঙ্গে অফিসে জানান।', 'Your portal login is for you alone. Do not share the password. Tell the office at once if you think someone else has used it.') ?></p>
<h2><?= t('ভর্তির ফরম', 'Admission forms') ?></h2><p><?= t('সঠিক তথ্য ও আসল কাগজ দিন। ভুল তথ্য দিলে আবেদন বা ভর্তি বাতিল হতে পারে। ফরম পাঠালেই ভর্তি নিশ্চিত হয় না।', 'Give true information and genuine documents. An application with false information can be rejected, and an admission based on it can be cancelled. Sending a form does not guarantee a place.') ?></p>
<h2><?= t('ফলাফল ও রুটিন', 'Results and routines') ?></h2><p><?= t('আমরা ওয়েবসাইটের তথ্য সঠিক রাখার চেষ্টা করি, তবে কলেজ অফিসের স্বাক্ষরিত কপিই চূড়ান্ত।', 'We take care to keep this website correct, but the signed copy in the college office is the official record.') ?></p>
<h2><?= t('সঠিক ব্যবহার', 'Fair use') ?></h2><p><?= t('অন্যের রেকর্ড খোলার চেষ্টা, ওয়েবসাইটে বাধা দেওয়া বা ক্ষতিকর ফাইল পাঠানো নিষেধ। করলে কলেজ অ্যাকাউন্ট বন্ধ করতে পারে।', "Do not try to open other people's records, disrupt the website or upload harmful files. The college may close the account of anyone who does.") ?></p>
</div>
<?php include '../includes/footer.php';
