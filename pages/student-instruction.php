<?php
require_once '../includes/config.php';
$page = 'student-instruction'; $title = t('শিক্ষার্থী নির্দেশিকা', 'Student guide');
include '../includes/header.php'; ?>
<ol class="steps"><?php foreach ([
    t('নির্ধারিত পোশাকে নিয়মিত কলেজে আসতে হবে: সাদা সালোয়ার ও কামিজ, নেভি ব্লু ওড়না ও বেল্ট, সাদা মোজা, ক্যানভাস জুতা, অ্যাপ্রন ও স্কার্ফ।', 'Come to college regularly in uniform: white shalwar and kamiz, navy blue orna and belt, white socks, canvas shoes, apron and scarf.'),
    t('কলেজের ও জাতীয় সমাবেশে শিক্ষার্থী, শিক্ষক ও কর্মচারী সবার উপস্থিতি বাধ্যতামূলক।', 'Attendance at college and national assemblies is compulsory for students, teachers and staff.'),
    t('জাতীয় পতাকাকে সম্মান করতে হবে। জাতীয় সংগীত শুরু হলে যে যেখানে আছে সেখানেই সোজা হয়ে দাঁড়াবে।', 'Respect the national flag. When the national anthem begins, stand at attention wherever you are.'),
    t('শ্রেণিকক্ষ পরিষ্কার ও গোছানো রাখা প্রত্যেকের দায়িত্ব। জুতা পায়ে বেঞ্চে ওঠা যাবে না।', 'Keeping classrooms clean is everyone\'s duty. No shoes on the benches.'),
    t('ছেঁড়া কাগজ বা টিফিনের ময়লা শ্রেণিকক্ষ বা বারান্দার ঝুড়িতে ফেলতে হবে।', 'Put torn paper and tiffin waste in the bins in classrooms and corridors.'),
    t('কলেজের পোশাকে কলেজের বাইরে অশোভন আচরণ করলে কর্তৃপক্ষ ব্যবস্থা নিতে পারে।', 'The college may take action over improper behaviour outside while in uniform.'),
    t('পরিচয়পত্র সংগ্রহ করে গলায় ঝুলিয়ে রাখতে হবে।', 'Get your identity card and wear it around your neck.'),
    t('প্রতি ৩ মাসে বেতন ও অন্যান্য পাওনা কলেজ অফিসে জমা দিয়ে রশিদ নিতে হবে।', 'Pay fees and other dues at the college office every 3 months and collect a receipt.'),
    t('অনুমতি ছাড়া ১ দিন অনুপস্থিত থাকলে পরদিন অভিভাবকের স্বাক্ষর ও মন্তব্যসহ আবেদন শ্রেণিশিক্ষককে দিতে হবে। না দিলে ক্লাসে ঢোকা যাবে না।', 'After one day of absence without permission, give the class teacher an application signed by your guardian the next day. Without it you cannot enter the classroom.'),
    t('বর্ষ পরিবর্তন পরীক্ষায় কোনো বিষয়ে ফেল করলে দ্বাদশ শ্রেণিতে ওঠা যাবে না। টেস্ট পরীক্ষায় এক বিষয়ে ফেল করলেও এইচএসসির ফরম পূরণ করা যাবে না।', 'Failing any subject in the Year-Change exam means no promotion to class XII. Failing even one subject in the Test exam means the HSC form cannot be filled up.'),
] as $x): ?><li><?= h($x) ?></li><?php endforeach; ?></ol>
<?php include '../includes/footer.php';
