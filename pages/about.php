<?php
require_once '../includes/staff-data.php';
$principal = pmdc_staff_get_all()[0] ?? null;
if (empty($principal['is_principal'])) $principal = null;
$page = 'about'; $title = t('কলেজ পরিচিতি', 'About the college');
$intro = t('ফুলপুর, ময়মনসিংহের মেয়েদের কলেজ, ১৯৯৪ সাল থেকে।', "The women's college of Phulpur, Mymensingh, since 1994.");
include '../includes/header.php'; ?>
<section class="message">
    <?php if (!empty($principal['photo'])): ?><img class="portrait" src="<?= BASE_URL . '/' . h($principal['photo']) ?>" alt="<?= h($principal['name']) ?>"><?php endif; ?>
    <div class="prose">
        <h2><?= t('অধ্যক্ষের বার্তা', 'From the Principal') ?></h2>
        <p><?= t('ফুলপুর মহিলা ডিগ্রি কলেজ ১৯৯৪ সালে সকল রাজনৈতিক দলের মানুষের সম্মিলিত প্রচেষ্টায় প্রতিষ্ঠিত হয়। লক্ষ্য ছিল, ফুলপুরের মেয়েরা যেন ছেলেদের সমান সুযোগে উচ্চশিক্ষা নিতে পারে।', 'Phulpur Mohila Degree College was founded in 1994 through the joint effort of people from every political party. The aim was for the girls of Phulpur to have the same chance of higher education as boys.') ?></p>
        <p><?= t('বিএ, বিএসএস ও বিএসসি শুরু হয় ২০০৩-২০০৪ শিক্ষাবর্ষে। এইচএসসি এবং ব্যবসায় ব্যবস্থাপনা ও প্রযুক্তি (বিএমটি) শুরু হয় ২০০৪-২০০৫ শিক্ষাবর্ষে। কলেজে আছেন অভিজ্ঞ ও প্রশিক্ষিত শিক্ষক, সুশৃঙ্খল প্রশাসন, বড় কম্পিউটার ল্যাব, পাঠাগার এবং সিসিটিভি নজরদারি।', 'BA, BSS and BSc began in the 2003-2004 session. HSC, with Business Management and Technology (BMT), followed in 2004-2005. The college has experienced, trained teachers, an orderly administration, a large computer lab, a library and CCTV.') ?></p>
        <p><?= t('প্রতিটি শিক্ষার্থী, অভিভাবক ও দর্শনার্থীকে আমি আন্তরিকভাবে স্বাগত জানাই।', 'I warmly welcome every student, parent and visitor.') ?></p>
        <p><b><?= t('রওশন আরা বেগম', h($principal['name'] ?? 'Rowshan Ara Begum')) ?></b><br><?= t('অধ্যক্ষ', 'Principal') ?></p>
    </div>
</section>
<h2><?= t('ইতিহাস', 'History') ?></h2>
<ol class="timeline"><?php foreach ([
    ['1994', t('কলেজ প্রতিষ্ঠা', 'The college is founded')],
    ['2003-04', t('বিএ, বিএসএস ও বিএসসি চালু', 'BA, BSS and BSc begin')],
    ['2004-05', t('এইচএসসি ও বিএমটি চালু', 'HSC and BMT begin')],
    [date('Y'), t('তিন বিভাগে এইচএসসি ও চারটি ডিগ্রি প্রোগ্রাম চলছে', 'Three HSC groups and four degree programmes')],
] as [$y, $l]): ?><li><b><?= num($y) ?></b><span><?= $l ?></span></li><?php endforeach; ?></ol>
<h2><?= t('আমাদের লক্ষ্য', 'What we work for') ?></h2>
<ul class="tiles"><?php foreach ([
    ['arrow', t('লক্ষ্য', 'Mission'), t('ফুলপুর অঞ্চলের মেয়েদের মানসম্পন্ন শিক্ষা দেওয়া, যাতে তারা পড়াশোনা ও পেশায় এগিয়ে যেতে পারে।', 'To give the girls of the Phulpur area a sound education that carries them on in study and work.')],
    ['search', t('উদ্দেশ্য', 'Vision'), t('পড়াশোনা ও নৈতিকতায় ময়মনসিংহ বিভাগের অগ্রণী মহিলা কলেজ হওয়া।', "To be a leading women's college of Mymensingh Division in learning and in conduct.")],
    ['layers', t('মূল্যবোধ', 'Values'), t('সততা, শৃঙ্খলা, পরস্পরের প্রতি সম্মান ও সহানুভূতি।', 'Honesty, discipline, respect and care for one another.')],
] as [$i, $a, $b]): ?><li><span class="icon-box"><?= icon($i) ?></span><b><?= $a ?></b><p><?= $b ?></p></li><?php endforeach; ?></ul>
<?php include '../includes/footer.php';
