<?php
require_once __DIR__ . '/includes/announcements-data.php';
require_once __DIR__ . '/includes/academics-data.php';
require_once __DIR__ . '/includes/registration-data.php';
require_once __DIR__ . '/includes/staff-data.php';
$notices = array_slice(pmdc_get_published_announcements(), 0, 4);
$open    = array_filter(['hsc' => reg_get_status('hsc'), 'degree' => reg_get_status('degree')], fn($r) => $r['state'] === 'open');
// What is coming: admission deadlines, exams and holidays
$next = [];
foreach ($open as $k => $r) if (!empty($r['close_date'])) $next[] = [$r['close_date'], $k === 'hsc' ? t('এইচএসসি ভর্তির আবেদন শেষ', 'HSC applications close') : t('ডিগ্রি ভর্তির আবেদন শেষ', 'Degree applications close'), 'apply/' . $k];
foreach (q('SELECT e.name, MIN(s.exam_date) d FROM exam_schedule s JOIN exams e ON e.id = s.exam_id GROUP BY e.id, e.name HAVING d >= CURDATE() ORDER BY d LIMIT 2')->fetchAll() as $r) $next[] = [$r['d'], $r['name'] . t(' শুরু', ' begins'), 'academic/exam-routine'];
foreach (q('SELECT * FROM holidays WHERE date >= CURDATE() ORDER BY date LIMIT 4')->fetchAll() as $r) $next[] = [$r['date'], t($r['name_bn'] ?: $r['name_en'], $r['name_en']), 'academic/holiday-list'];
sort($next); $next = array_slice($next, 0, 4);
$staff = pmdc_staff_get_all();
$principal = !empty($staff[0]['is_principal']) ? $staff[0] : null;
$teachers = count(array_filter($staff, fn($m) => $m['category'] === 'teacher'));
$programs = ['hsc' => pmdc_academics_get_all('hsc'), 'degree' => pmdc_academics_get_all('degree')];
$page = 'home'; $hero = true;
include 'includes/header.php'; ?>
<section class="hero"<?php if (is_file(__DIR__ . '/images/campus.jpg')): ?> style="--photo:url('<?= asset('images/campus.jpg') ?>')"<?php endif; ?>><div class="wrap hero-grid">
    <div>
        <p class="kicker"><?= icon('pin') ?><?= t('ফুলপুর, ময়মনসিংহ · স্থাপিত ১৯৯৪', 'Phulpur, Mymensingh · Founded 1994') ?></p>
        <h1><?= t('ফুলপুরের মেয়েদের এইচএসসি ও ডিগ্রি কলেজ', 'HSC and degree college for the women of Phulpur') ?></h1>
        <p class="lead"><?= t('বিজ্ঞান, মানবিক ও ব্যবসায় শিক্ষায় এইচএসসি। জাতীয় বিশ্ববিদ্যালয়ের অধীনে বিএ, বিএসএস, বিএসসি ও বিএমটি।', 'HSC in Science, Humanities and Business Studies. BA, BSS, BSc and BMT under the National University.') ?></p>
        <div class="btns">
            <?php if ($open): ?><a class="btn" href="<?= BASE_URL ?>/apply/<?= array_key_first($open) ?>"><?= t('ভর্তির আবেদন করুন', 'Apply for admission') ?></a><?php else: ?><a class="btn" href="<?= BASE_URL ?>/academic"><?= t('বিভাগ ও বিষয় দেখুন', 'See programmes') ?></a><?php endif; ?>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/about"><?= t('কলেজ পরিচিতি', 'About the college') ?></a>
        </div>
    </div>
    <div class="board">
        <div class="board-head"><h2><?= t('নোটিশ বোর্ড', 'Notice board') ?></h2><a href="<?= BASE_URL ?>/announcement"><?= t('সব নোটিশ', 'All notices') ?></a></div>
        <?php if ($notices): notice_rows($notices); else: ?><p class="empty"><?= t('এখন কোনো নোটিশ নেই।', 'There are no notices at the moment.') ?></p><?php endif; ?>
    </div>
</div></section>

<nav class="wrap" aria-label="<?= t('দ্রুত যান', 'Quick links') ?>"><ul class="quick">
    <?php foreach ([['apply/' . (array_key_first($open) ?? 'hsc'), 'apply', t('ভর্তি আবেদন', 'Admission')], ['results', 'result', t('ফলাফল', 'Results')], ['academic/class-routine', 'routine', t('ক্লাস রুটিন', 'Class routine')], ['academic/exam-routine', 'calendar', t('পরীক্ষার রুটিন', 'Exam routine')], ['academic/admit-card', 'card', t('প্রবেশপত্র', 'Admit card')], ['apply/status', 'search', t('আবেদনের অবস্থা', 'Application status')]] as [$p, $i, $l]): ?>
    <li><a href="<?= BASE_URL . "/$p" ?>"><span class="icon-box"><?= icon($i) ?></span><?= $l ?></a></li><?php endforeach; ?>
</ul></nav>

<section class="wrap sec intro">
    <div class="card message">
        <?php if (!empty($principal['photo'])): ?><img class="portrait" src="<?= BASE_URL . '/' . h($principal['photo']) ?>" alt="<?= h($principal['name']) ?>"><?php endif; ?>
        <div>
            <h2><?= t('অধ্যক্ষের বার্তা', 'From the Principal') ?></h2>
            <p><?= t('ফুলপুরের মেয়েরা যেন ছেলেদের সমান সুযোগে উচ্চশিক্ষা নিতে পারে, সেই লক্ষ্যে ১৯৯৪ সালে কলেজটি প্রতিষ্ঠিত হয়। প্রতিটি শিক্ষার্থী, অভিভাবক ও দর্শনার্থীকে আমি আন্তরিকভাবে স্বাগত জানাই।', 'The college was founded in 1994 so that the girls of Phulpur could go on to higher education on equal terms with boys. I warmly welcome every student, parent and visitor.') ?></p>
            <p class="who"><b><?= t('রওশন আরা বেগম', h($principal['name'] ?? 'Rowshan Ara Begum')) ?></b><small><?= t('অধ্যক্ষ', 'Principal') ?></small></p>
            <p><a href="<?= BASE_URL ?>/about"><?= t('পুরো বার্তা ও ইতিহাস পড়ুন', 'Read the full message and history') ?></a></p>
        </div>
    </div>
    <div class="stats">
        <?php foreach ([[num(1994), t('প্রতিষ্ঠার বছর', 'Founded')], [num($teachers), t('শিক্ষক', 'Teachers')], [num(count($programs['hsc'])), t('এইচএসসি বিভাগ', 'HSC groups')], [num(count($programs['degree'])), t('ডিগ্রি প্রোগ্রাম', 'Degree programmes')]] as [$n, $l]): ?><div><b><?= $n ?></b><span><?= $l ?></span></div><?php endforeach; ?>
    </div>
</section>

<section class="sec white"><div class="wrap">
    <div class="sec-head"><h2><?= t('যা পড়ানো হয়', 'What you can study') ?></h2><a href="<?= BASE_URL ?>/academic"><?= t('সব বিভাগ ও প্রোগ্রাম', 'All programmes') ?><?= icon('arrow') ?></a></div>
    <?php foreach (['hsc' => t('এইচএসসি, দুই বছর', 'HSC, two years'), 'degree' => t('ডিগ্রি, তিন বছর, জাতীয় বিশ্ববিদ্যালয়', 'Degree, three years, National University')] as $type => $label): ?>
    <h3 class="group-label"><?= $label ?></h3>
    <div class="cards"><?php foreach ($programs[$type] as $p): ?><a class="prog-card" href="<?= BASE_URL . "/$type-program#" . h($p['id']) ?>"><b><?= h(program_name($p)) ?></b><span><?= h(implode(', ', array_slice(array_unique(array_map('t_pair', $p['optional'] ?: $p['compulsory'])), 0, 4))) ?></span><em><?= t('বিষয় দেখুন', 'See subjects') ?><?= icon('arrow') ?></em></a><?php endforeach; ?></div>
    <?php endforeach; ?>
</div></section>

<?php if ($next): ?><section class="wrap sec">
    <div class="sec-head"><h2><?= t('সামনে যা আছে', 'Coming up') ?></h2><a href="<?= BASE_URL ?>/academic/holiday-list"><?= t('ছুটির তালিকা', 'Holiday list') ?><?= icon('arrow') ?></a></div>
    <ul class="dates"><?php foreach ($next as [$d, $l, $p]): ?><li><a href="<?= BASE_URL . "/$p" ?>"><time class="day" datetime="<?= h($d) ?>"><b><?= ldate($d, 'j') ?></b><span><?= ldate($d, lang() === 'en' ? 'M' : 'F') ?></span></time><?= h($l) ?></a></li><?php endforeach; ?></ul>
</section><?php endif; ?>
<?php include 'includes/footer.php';
