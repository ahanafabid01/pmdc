<?php
require_once '../includes/config.php';
$rules = [
    t('উপস্থিতি', 'Attendance') => [
        [t('অন্তত ৭৫% উপস্থিতি', 'At least 75% attendance'), t('সব ক্লাসে অন্তত ৭৫% উপস্থিতি না থাকলে পরীক্ষার ফরম বাতিল হবে।', 'Below 75% in all classes, the examination form is cancelled.')],
        [t('ছুটির আবেদন', 'Leave'), t('অনুপস্থিত থাকার আগে শ্রেণিশিক্ষকের মাধ্যমে অধ্যক্ষের কাছে লিখিত আবেদন করতে হবে।', 'Apply in writing before being absent, through the class teacher to the Principal.')],
        [t('দেরিতে আসা', 'Late arrival'), t('সকাল ৯:১৫-এর পরে এলে দেরি ধরা হবে। তিন দিন দেরি মানে এক দিন অনুপস্থিত।', 'Arriving after 9:15 am counts as late. Three late arrivals count as one absence.')],
        [t('উপস্থিতির হিসাব', 'Records'), t('প্রতি মাসের উপস্থিতি নোটিশ বোর্ডে দেওয়া হয়। অভিভাবক চাইলে দেখতে পারেন।', 'Monthly attendance is posted on the notice board. Guardians may ask to see it.')],
    ],
    t('পরীক্ষা', 'Exams') => [
        [t('পরিচয়পত্র ও প্রবেশপত্র', 'ID card and admit card'), t('দুটোই সঙ্গে আনতে হবে। না থাকলে পরীক্ষার হলে ঢোকা যাবে না।', 'Bring both. Without them you cannot enter the hall.')],
        [t('মোবাইল ও যন্ত্র নিষেধ', 'No phones or devices'), t('মোবাইল, স্মার্টওয়াচ বা ইয়ারফোন সঙ্গে থাকলে পরীক্ষা বাতিল হবে।', 'Having a phone, smartwatch or earphones in the hall means disqualification.')],
        [t('নকল', 'Cheating'), t('নকল বা অননুমোদিত কাগজ পাওয়া গেলে হল থেকে বহিষ্কার করা হবে, সাময়িক বরখাস্তও হতে পারে।', 'Copying or carrying unauthorised papers means expulsion from the hall and possible suspension.')],
        [t('আসন', 'Seating'), t('আসন পরিকল্পনা অনুযায়ী বসতে হবে। অনুমতি ছাড়া আসন বদলানো যাবে না।', 'Sit by the seating plan. Do not change seats without permission.')],
        [t('হলে নীরবতা', 'Silence'), t('অন্য পরীক্ষার্থীর সঙ্গে কথা বলা বা পরিদর্শকের কাজে বাধা দেওয়া নিষেধ।', 'Do not talk to others or disturb the invigilators.')],
    ],
    t('আচরণ', 'Conduct') => [
        [t('সম্মান', 'Respect'), t('শিক্ষক, কর্মচারী ও সহপাঠীদের সঙ্গে সবসময় সম্মানের সঙ্গে আচরণ করতে হবে।', 'Treat teachers, staff and fellow students with respect at all times.')],
        [t('মোবাইল ফোন', 'Mobile phones'), t('ক্লাস ও অনুষ্ঠানের সময় বন্ধ বা নীরব রাখতে হবে। শ্রেণিকক্ষে ব্যবহার নিষেধ।', 'Off or silent during classes and events. No use in the classroom.')],
        [t('পরিচ্ছন্নতা', 'Cleanliness'), t('ক্যাম্পাস পরিষ্কার রাখতে হবে। কলেজের সম্পদ নষ্ট করা শাস্তিযোগ্য।', 'Keep the campus clean. Damaging college property is punishable.')],
        [t('র‍্যাগিং ও হয়রানি', 'Ragging and harassment'), t('যেকোনো শারীরিক বা মৌখিক হয়রানি নিষেধ। এর শাস্তি বহিষ্কার পর্যন্ত হতে পারে।', 'Any physical or verbal harassment is forbidden and can lead to expulsion.')],
        [t('রাজনীতি', 'Politics'), t('ক্যাম্পাসে রাজনৈতিক সভা, মিছিল বা দলীয় কার্যক্রম নিষেধ।', 'No political meetings, rallies or party activity on campus.')],
    ],
    t('পাঠাগার', 'Library') => [
        [t('বই ধার', 'Borrowing'), t('একবারে ২টি বই, ৭ দিনের জন্য। দেরি হলে প্রতি বইয়ে দিনে ২ টাকা জরিমানা।', 'Two books at a time, for 7 days. The fine is BDT 2 per book per day.')],
        [t('নীরবতা', 'Quiet'), t('পাঠাগারে কথা বলা বা ফোন ধরা যাবে না।', 'No talking or phone calls in the library.')],
        [t('বইয়ের ক্ষতি', 'Damage'), t('বই নষ্ট করলে পুরো দাম ও জরিমানা দিতে হবে।', 'If you damage a book you pay its full price and a penalty.')],
    ],
];
$page = 'rules-regulation'; $title = t('নিয়ম ও বিধিমালা', 'Rules'); $intro = t('ভর্তির দিন থেকে প্রত্যেক শিক্ষার্থীর জন্য প্রযোজ্য।', 'These apply to every student from the day of admission.');
include '../includes/header.php';
foreach ($rules as $group => $list): ?><h2><?= $group ?></h2><ol class="steps"><?php foreach ($list as [$a, $b]): ?><li><b><?= $a ?></b><span><?= $b ?></span></li><?php endforeach; ?></ol><?php endforeach;
include '../includes/footer.php';
