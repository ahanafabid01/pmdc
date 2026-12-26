<?php
require_once __DIR__ . '/includes/announcements-data.php';
require_once __DIR__ . '/includes/academics-data.php';
require_once __DIR__ . '/includes/registration-data.php';
$notices = array_slice(pmdc_get_published_announcements(), 0, 7);
$open    = array_filter(['hsc' => reg_get_status('hsc'), 'degree' => reg_get_status('degree')], fn($r) => $r['state'] === 'open');
// What is coming: admission deadlines, exams, events and holidays
$next = [];
foreach ($open as $k => $r) if (!empty($r['close_date'])) $next[] = [$r['close_date'], $k === 'hsc' ? t('এইচএসসি ভর্তির আবেদন শেষ', 'HSC applications close') : t('ডিগ্রি ভর্তির আবেদন শেষ', 'Degree applications close'), 'apply/' . $k];
foreach (q('SELECT e.name, MIN(s.exam_date) d FROM exam_schedule s JOIN exams e ON e.id = s.exam_id GROUP BY e.id, e.name HAVING d >= CURDATE() ORDER BY d LIMIT 2')->fetchAll() as $r) $next[] = [$r['d'], $r['name'] . t(' শুরু', ' begins'), 'academic/exam-routine'];
foreach (q('SELECT * FROM holidays WHERE date >= CURDATE() ORDER BY date LIMIT 3')->fetchAll() as $r) $next[] = [$r['date'], t($r['name_bn'] ?: $r['name_en'], $r['name_en']), 'academic/holiday-list'];
sort($next); $next = array_slice($next, 0, 4);
$page = 'home'; $hero = true;
include 'includes/header.php'; ?>
<section class="wrap hero">
    <div>
        <h1><?= t('<span>ফুলপুরের মেয়েদের</span> এইচএসসি ও ডিগ্রি পড়ার কলেজ', 'HSC and degree study for the <span>women of Phulpur</span>') ?></h1>
        <p><?= t('১৯৯৪ সালে এলাকার সব মতের মানুষ মিলে গড়া। এইচএসসিতে বিজ্ঞান, মানবিক ও ব্যবসায় শিক্ষা, ডিগ্রিতে বিএ, বিএসএস, বিএসসি ও বিএমটি।', 'Built in 1994 by people of every political side. Science, Humanities and Business Studies at HSC, then BA, BSS, BSc and BMT.') ?></p>
        <div class="btns">
            <?php if ($open): ?><a class="btn" href="<?= BASE_URL ?>/apply/<?= array_key_first($open) ?>"><?= t('ভর্তির আবেদন করুন', 'Apply for admission') ?></a><?php else: ?><a class="btn" href="<?= BASE_URL ?>/academic"><?= t('বিভাগ ও বিষয় দেখুন', 'See programmes and subjects') ?></a><?php endif; ?>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/results"><?= t('ফলাফল দেখুন', 'Check a result') ?></a>
        </div>
    </div>
    <figure><img src="<?= asset('images/kantha.svg') ?>" width="800" height="800" fetchpriority="high" alt="<?= t('নকশি কাঁথার ফোঁড়ে আঁকা একটি ফুল', 'A flower in nakshi kantha embroidery, the running stitch quilts of Mymensingh') ?>"></figure>
</section>

<section class="band"><div class="wrap sec desk">
    <div>
        <div class="sec-head"><h2><?= t('নোটিশ', 'Notices') ?></h2><a href="<?= BASE_URL ?>/announcement"><?= t('সব নোটিশ', 'All notices') ?></a></div>
        <?php if ($notices): notice_rows($notices); else: ?><p class="empty"><?= t('এখন কোনো নোটিশ নেই।', 'There are no notices at the moment.') ?></p><?php endif; ?>
    </div>
    <div>
        <div class="sec-head"><h2><?= t('দরকারি পাতা', 'Look up') ?></h2></div>
        <ul class="rows links">
            <?php foreach (['academic/class-routine' => t('ক্লাস রুটিন', 'Class routine'), 'academic/exam-routine' => t('পরীক্ষার রুটিন', 'Exam routine'), 'academic/admit-card' => t('প্রবেশপত্র', 'Admit card'), 'academic/syllabus' => t('সিলেবাস', 'Syllabus'), 'apply/status' => t('আবেদনের অবস্থা', 'Application status')] as $p => $l): ?><li><a href="<?= BASE_URL . "/$p" ?>"><?= $l ?></a></li><?php endforeach; ?>
        </ul>
        <?php if ($next): ?><h3 class="sub"><?= t('সামনে', 'Coming up') ?></h3>
        <ul class="rows links"><?php foreach ($next as [$d, $l, $p]): ?><li><a href="<?= BASE_URL . "/$p" ?>"><?= h($l) ?><small><?= ldate($d, 'j F') ?></small></a></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
</div></section>

<section class="wrap sec split">
    <h2><?= t('যা পড়ানো হয়', 'What you can study') ?></h2>
    <div>
        <?php foreach (['hsc' => t('এইচএসসি, দুই বছর', 'HSC, two years'), 'degree' => t('ডিগ্রি, তিন বছর, জাতীয় বিশ্ববিদ্যালয়', 'Degree, three years, National University')] as $type => $label): ?>
        <h3 class="sub"><?= $label ?></h3>
        <ul class="rows prog"><?php foreach (pmdc_academics_get_all($type) as $p): ?><li><a href="<?= BASE_URL . "/$type-program#" . h($p['id']) ?>"><b><?= h(program_name($p)) ?></b><span><?= h(implode(', ', array_unique(array_map('t_pair', $p['optional'] ?: $p['compulsory'])))) ?></span></a></li><?php endforeach; ?></ul>
        <?php endforeach; ?>
    </div>
</section>

<section class="band"><div class="wrap sec split">
    <h2><?= t('কলেজ সম্পর্কে', 'About the college') ?></h2>
    <div>
        <p class="lead"><?= t('ফুলপুরের মেয়েরা যেন ছেলেদের সমান সুযোগে উচ্চশিক্ষা নিতে পারে, সেই লক্ষ্যে ১৯৯৪ সালে কলেজটি প্রতিষ্ঠিত হয়। ডিগ্রি চালু হয় ২০০৩-০৪ শিক্ষাবর্ষে। ক্যাম্পাসটি শুধু মেয়েদের জন্য।', 'The college was founded in 1994 so that the girls of Phulpur could go on to higher education on equal terms with boys. Degree courses began in the 2003-04 session. The campus is for women only.') ?></p>
        <p class="lead"><?= t('এখানে আছে বড় কম্পিউটার ল্যাব, পাঠাগার, বিজ্ঞানাগার ও সিসিটিভি নজরদারি।', 'It has a large computer lab, a library, science labs and CCTV.') ?></p>
        <p><a href="<?= BASE_URL ?>/about"><?= t('ইতিহাস ও অধ্যক্ষের বার্তা', 'History and a message from the Principal') ?></a></p>
    </div>
</div></section>
<?php include 'includes/footer.php';
