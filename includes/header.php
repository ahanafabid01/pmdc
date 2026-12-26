<?php
/**
 * Public page frame. A page sets, before including this file:
 *   $page   key of the current page, marks it in the menus
 *   $title  page title in the visitor's language (also the <h1>)
 *   $intro  one line under the title (optional)
 *   $hero   true when the page draws its own top section (home)
 */
require_once dirname(__DIR__) . '/includes/config.php';
if (isset($_GET['lang'])) {
    setcookie('lang', $_GET['lang'] === 'en' ? 'en' : 'bn', ['expires' => time() + 31536000, 'path' => '/', 'secure' => IS_HTTPS, 'httponly' => true, 'samesite' => 'Lax']);
    $rest = http_build_query(array_diff_key($_GET, ['lang' => 1, 'id' => 1, 'slug' => 1, 'type' => 1]));
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . ($rest ? "?$rest" : ''), true, 303);
    exit;
}
header('Vary: Cookie');

/** Line icons (Lucide-style), inline so they take the text colour. */
function icon(string $name): string {
    static $paths = [
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'pin' => '<path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.400-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'apply' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'result' => '<circle cx="12" cy="9" r="6"/><path d="M8.500 14 7 22l5-3 5 3-1.500-8"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'routine' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10M15 10v10"/>',
        'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-2 5.500-2 6 0M14 10h4M14 14h4"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.300-4.300"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'shirt' => '<path d="M8 3 3 6l2 5 2-1v11h10V10l2 1 2-5-5-3c-1 3-7 3-8 0z"/>',
        'shoe' => '<path d="M3 7v11h18v-2c0-2-2-3-5-3.500L12 7l-2 2-3-2z"/><path d="M3 15h18"/>',
        'layers' => '<path d="M12 3 3 8l9 5 9-5z"/><path d="m3 13 9 5 9-5"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

$academic = [
    t('পড়াশোনা', 'Study')     => ['academics' => ['academic', t('বিভাগ ও প্রোগ্রাম', 'Programmes')], 'hsc-program' => ['hsc-program', t('এইচএসসি', 'HSC')], 'degree-program' => ['degree-program', t('ডিগ্রি', 'Degree')], 'syllabus' => ['academic/syllabus', t('সিলেবাস', 'Syllabus')]],
    t('সময়সূচি', 'Schedules') => ['class-routine' => ['academic/class-routine', t('ক্লাস রুটিন', 'Class routine')], 'exam-routine' => ['academic/exam-routine', t('পরীক্ষার রুটিন', 'Exam routine')], 'academic-calendar' => ['academic/calendar', t('একাডেমিক ক্যালেন্ডার', 'Academic calendar')], 'holiday-list' => ['academic/holiday-list', t('ছুটির তালিকা', 'Holidays')]],
    t('ফরম', 'Forms')          => ['admit-card' => ['academic/admit-card', t('প্রবেশপত্র', 'Admit card')], 'hsc-form-fillup' => ['academic/hsc-form', t('এইচএসসি ফরম পূরণ', 'HSC form fill-up')], 'degree-form-fillup' => ['academic/degree-form', t('ডিগ্রি ফরম পূরণ', 'Degree form fill-up')]],
    t('নিয়ম', 'Rules')        => ['rules-regulation' => ['academic/rules', t('নিয়ম ও বিধিমালা', 'Rules')], 'student-instruction' => ['academic/student-instruction', t('শিক্ষার্থী নির্দেশিকা', 'Student guide')], 'uniform' => ['academic/uniform', t('পোশাক বিধি', 'Uniform')]],
];
$admission = ['register-hsc' => ['apply/hsc', t('এইচএসসি ভর্তির আবেদন', 'Apply for HSC')], 'register-degree' => ['apply/degree', t('ডিগ্রি ভর্তির আবেদন', 'Apply for a degree')], 'apply-status' => ['apply/status', t('আবেদনের অবস্থা', 'Application status')]];
$page ??= ''; $hero ??= false; $intro ??= '';
$in_academic = false; foreach ($academic as $g) if (isset($g[$page])) $in_academic = true;
$college = t('ফুলপুর মহিলা ডিগ্রি কলেজ', 'Phulpur Mohila Degree College');
$doc_title = $page === 'home' ? $college : "$title | $college";
$meta = $page_meta_description ?? t('ফুলপুর, ময়মনসিংহের মহিলা কলেজ, প্রতিষ্ঠিত ১৯৯৪। এইচএসসি ও ডিগ্রি: ভর্তি, নোটিশ, রুটিন ও ফলাফল।', "Women's college in Phulpur, Mymensingh, founded in 1994. HSC and degree: admission, notices, routines and results.");
$site_phone = setting('phone'); $site_email = setting('email'); $site_tel = preg_replace('/[^\d+]/', '', $site_phone);
$origin = (IS_HTTPS ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$portal_user = isset($_COOKIE['pmdc_session']) ? current_user() : null;
$portal_url = BASE_URL . '/' . ($portal_user ? $portal_user['role'] : 'login');
$link = fn(string $key, string $path, string $label): string => '<a href="' . BASE_URL . "/$path\"" . ($page === $key ? ' aria-current="page"' : '') . '>' . h($label) . '</a>';
?>
<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($doc_title) ?></title>
    <meta name="description" content="<?= h($meta) ?>">
    <link rel="canonical" href="<?= h($origin . strtok($_SERVER['REQUEST_URI'] ?? '/', '?')) ?>">
    <meta property="og:type" content="<?= $page === 'announcements' && !empty($announcement) ? 'article' : 'website' ?>">
    <meta property="og:site_name" content="<?= h($college) ?>">
    <meta property="og:title" content="<?= h($doc_title) ?>">
    <meta property="og:description" content="<?= h($meta) ?>">
    <meta name="theme-color" content="#10294f">
    <link rel="icon" href="<?= asset('images/flower.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600&family=Noto+Serif+Bengali:wght@600&display=swap">
    <link rel="stylesheet" href="<?= asset('styles/main.css') ?>">
    <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
<a class="skip" href="#main"><?= t('মূল অংশে যান', 'Skip to content') ?></a>
<header class="site">
    <div class="wrap mast">
        <a class="brand" href="<?= BASE_URL ?>/"><img src="<?= asset('images/flower.svg') ?>" alt="" width="56" height="56"><span><b><?= h($college) ?></b><small><?= t('Phulpur Mohila Degree College', 'ফুলপুর মহিলা ডিগ্রি কলেজ') ?></small></span></a>
        <?php if ($site_phone): ?><a class="contact-item" href="tel:<?= h($site_tel) ?>"><?= icon('phone') ?><span><small><?= t('অফিসে ফোন করুন', 'Call the office') ?></small><?= h($site_phone) ?></span></a><?php endif; ?>
        <?php if ($site_email): ?><a class="contact-item is-mail" href="mailto:<?= h($site_email) ?>"><?= icon('mail') ?><span><small><?= t('ইমেইল', 'Email') ?></small><?= h($site_email) ?></span></a><?php endif; ?>
        <a class="lang" href="?<?= h(http_build_query(['lang' => t('en', 'bn')] + array_diff_key($_GET, ['id' => 1, 'slug' => 1, 'type' => 1]))) ?>" lang="<?= t('en', 'bn') ?>"><?= t('English', 'বাংলা') ?></a>
        <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav"><?= t('মেনু', 'Menu') ?></button>
    </div>
    <nav class="nav" id="nav" aria-label="<?= t('প্রধান মেনু', 'Main menu') ?>"><div class="wrap">
        <?= $link('home', '', t('হোম', 'Home')), $link('about', 'about', t('পরিচিতি', 'About')) ?>
        <details name="nav"<?= $in_academic ? ' class="is-current"' : '' ?>><summary><?= t('একাডেমিক', 'Academics') ?></summary><div class="drop drop-wide">
            <?php foreach ($academic as $g => $items): ?><div><h2><?= $g ?></h2><?php foreach ($items as $k => [$p, $l]) echo $link($k, $p, $l); ?></div><?php endforeach; ?>
        </div></details>
        <details name="nav"<?= isset($admission[$page]) ? ' class="is-current"' : '' ?>><summary><?= t('ভর্তি', 'Admission') ?></summary><div class="drop">
            <?php foreach ($admission as $k => [$p, $l]) echo $link($k, $p, $l); ?>
        </div></details>
        <details name="nav"<?= $page === 'results' ? ' class="is-current"' : '' ?>><summary><?= t('ফলাফল', 'Results') ?></summary><div class="drop">
            <?= $link('results', 'results', t('কলেজের পরীক্ষা', 'College exams')) ?>
            <a href="https://www.educationboardresults.gov.bd/" target="_blank" rel="noopener"><?= t('এইচএসসি, শিক্ষা বোর্ড', 'HSC, Education Board') ?></a>
            <a href="https://results.nu.ac.bd/" target="_blank" rel="noopener"><?= t('ডিগ্রি, জাতীয় বিশ্ববিদ্যালয়', 'Degree, National University') ?></a>
        </div></details>
        <?= $link('announcements', 'announcement', t('নোটিশ', 'Notices')), $link('teachers', 'teachers', t('শিক্ষক', 'Teachers')), $link('gallery', 'gallery', t('গ্যালারি', 'Gallery')), $link('contact', 'contact', t('যোগাযোগ', 'Contact')) ?>
        <a class="nav-portal" href="<?= h($portal_url) ?>"<?= $page === 'login' ? ' aria-current="page"' : '' ?>><?= icon('user') ?><?= t('পোর্টাল', 'Portal') ?></a>
        <a class="nav-apply" href="<?= BASE_URL ?>/apply/hsc"><?= t('অনলাইনে ভর্তি', 'Apply online') ?></a>
    </div></nav>
</header>
<main id="main" tabindex="-1">
<?php if (!$hero):
    $parent = $in_academic ? t('একাডেমিক', 'Academics') : (isset($admission[$page]) ? t('ভর্তি', 'Admission') : '');
    $layout = in_array($page, ['teachers', 'gallery', 'class-routine', 'exam-routine', 'syllabus', 'academic-calendar', '404'], true) ? ' is-wide' : ($page === 'login' ? ' is-narrow' : ''); ?>
<div class="banner"><div class="wrap">
    <nav class="crumbs" aria-label="<?= t('আপনি যেখানে আছেন', 'Breadcrumb') ?>"><a href="<?= BASE_URL ?>/"><?= t('হোম', 'Home') ?></a><?php if ($parent): ?><span><?= $parent ?></span><?php elseif (!empty($announcement)): ?><span><a href="<?= BASE_URL ?>/announcement"><?= t('নোটিশ', 'Notices') ?></a></span><?php endif; ?><span><?= h(mb_strimwidth($title, 0, 48, '…')) ?></span></nav>
    <h1><?= h($title) ?></h1><?php if ($intro): ?><p><?= h($intro) ?></p><?php endif; ?>
</div></div>
<div class="wrap layout<?= $layout ?>">
<div class="content">
<?php endif; ?>
