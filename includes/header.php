<?php
/**
 * Public page frame. A page sets, before including this file:
 *   $page     key of the current page, marks it in the menus
 *   $title    page title in the visitor's language (also the <h1>); leave $hero = true to draw your own
 *   $intro    one line under the title (optional)
 */
require_once dirname(__DIR__) . '/includes/config.php';
if (isset($_GET['lang'])) {
    setcookie('lang', $_GET['lang'] === 'en' ? 'en' : 'bn', ['expires' => time() + 31536000, 'path' => '/', 'secure' => IS_HTTPS, 'httponly' => true, 'samesite' => 'Lax']);
    $rest = http_build_query(array_diff_key($_GET, ['lang' => 1, 'id' => 1, 'slug' => 1, 'type' => 1]));
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . ($rest ? "?$rest" : ''), true, 303);
    exit;
}
header('Vary: Cookie');
$academic = [
    t('পড়াশোনা', 'Study')     => ['academics' => ['academic', t('বিভাগ ও প্রোগ্রাম', 'Programmes')], 'hsc-program' => ['hsc-program', t('এইচএসসি', 'HSC')], 'degree-program' => ['degree-program', t('ডিগ্রি', 'Degree')], 'syllabus' => ['academic/syllabus', t('সিলেবাস', 'Syllabus')]],
    t('সময়সূচি', 'Schedules') => ['class-routine' => ['academic/class-routine', t('ক্লাস রুটিন', 'Class routine')], 'exam-routine' => ['academic/exam-routine', t('পরীক্ষার রুটিন', 'Exam routine')], 'academic-calendar' => ['academic/calendar', t('একাডেমিক ক্যালেন্ডার', 'Academic calendar')], 'holiday-list' => ['academic/holiday-list', t('ছুটির তালিকা', 'Holidays')]],
    t('ফরম', 'Forms')          => ['admit-card' => ['academic/admit-card', t('প্রবেশপত্র', 'Admit card')], 'hsc-form-fillup' => ['academic/hsc-form', t('এইচএসসি ফরম পূরণ', 'HSC form fill-up')], 'degree-form-fillup' => ['academic/degree-form', t('ডিগ্রি ফরম পূরণ', 'Degree form fill-up')]],
    t('নিয়ম', 'Rules')        => ['rules-regulation' => ['academic/rules', t('নিয়ম ও বিধিমালা', 'Rules')], 'student-instruction' => ['academic/student-instruction', t('শিক্ষার্থী নির্দেশিকা', 'Student guide')], 'uniform' => ['academic/uniform', t('পোশাক বিধি', 'Uniform')]],
];
$page ??= ''; $hero ??= false; $intro ??= '';
$in_academic = false; foreach ($academic as $g) if (isset($g[$page])) $in_academic = true;
$college = t('ফুলপুর মহিলা ডিগ্রি কলেজ', 'Phulpur Mohila Degree College');
$doc_title = $page === 'home' ? $college : "$title | $college";
$meta = $page_meta_description ?? t('ফুলপুর, ময়মনসিংহের মহিলা কলেজ, প্রতিষ্ঠিত ১৯৯৪। এইচএসসি ও ডিগ্রি: ভর্তি, নোটিশ, রুটিন ও ফলাফল।', "Women's college in Phulpur, Mymensingh, founded in 1994. HSC and degree: admission, notices, routines and results.");
$site_phone = setting('phone'); $site_email = setting('email'); $site_tel = preg_replace('/[^\d+]/', '', $site_phone);
$origin = (IS_HTTPS ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$portal_user = isset($_COOKIE['pmdc_session']) ? current_user() : null;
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
    <meta name="theme-color" content="#1b2d57">
    <link rel="icon" href="<?= asset('images/flower.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600&family=Tiro+Bangla&display=swap">
    <link rel="stylesheet" href="<?= asset('styles/main.css') ?>">
    <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
<a class="skip" href="#main"><?= t('মূল অংশে যান', 'Skip to content') ?></a>
<header class="site">
    <div class="wrap site-top">
        <a class="brand" href="<?= BASE_URL ?>/"><img src="<?= asset('images/flower.svg') ?>" alt="" width="40" height="40"><span><b><?= h($college) ?></b><small><?= t('ফুলপুর, ময়মনসিংহ', 'Phulpur, Mymensingh') ?></small></span></a>
        <div class="site-tools">
            <a class="lang" href="?<?= h(http_build_query(['lang' => t('en', 'bn')] + array_diff_key($_GET, ['id' => 1, 'slug' => 1, 'type' => 1]))) ?>" lang="<?= t('en', 'bn') ?>"><?= t('English', 'বাংলা') ?></a>
            <a href="<?= BASE_URL ?>/<?= $portal_user ? h($portal_user['role']) : 'login' ?>"<?= $page === 'login' ? ' aria-current="page"' : '' ?>><?= t('পোর্টাল', 'Portal') ?></a>
            <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav"><?= t('মেনু', 'Menu') ?></button>
        </div>
    </div>
    <nav class="nav" id="nav" aria-label="<?= t('প্রধান মেনু', 'Main menu') ?>"><div class="wrap">
        <?= $link('home', '', t('হোম', 'Home')), $link('about', 'about', t('পরিচিতি', 'About')) ?>
        <details name="nav"<?= $in_academic ? ' class="is-current"' : '' ?>><summary><?= t('একাডেমিক', 'Academics') ?></summary><div class="drop drop-wide">
            <?php foreach ($academic as $g => $items): ?><div><h2><?= $g ?></h2><?php foreach ($items as $k => [$p, $l]) echo $link($k, $p, $l); ?></div><?php endforeach; ?>
        </div></details>
        <?= $link('announcements', 'announcement', t('নোটিশ', 'Notices')), $link('teachers', 'teachers', t('শিক্ষক ও কর্মচারী', 'Teachers and staff')) ?>
        <details name="nav"<?= $page === 'results' ? ' class="is-current"' : '' ?>><summary><?= t('ফলাফল', 'Results') ?></summary><div class="drop">
            <?= $link('results', 'results', t('কলেজের পরীক্ষা', 'College exams')) ?>
            <a href="https://www.educationboardresults.gov.bd/" target="_blank" rel="noopener"><?= t('এইচএসসি, শিক্ষা বোর্ড', 'HSC, Education Board') ?></a>
            <a href="https://results.nu.ac.bd/" target="_blank" rel="noopener"><?= t('ডিগ্রি, জাতীয় বিশ্ববিদ্যালয়', 'Degree, National University') ?></a>
        </div></details>
        <?= $link('gallery', 'gallery', t('গ্যালারি', 'Gallery')), $link('contact', 'contact', t('যোগাযোগ', 'Contact')) ?>
        <details name="nav" class="nav-end<?= str_starts_with($page, 'register') || $page === 'apply-status' ? ' is-current' : '' ?>"><summary><?= t('ভর্তি', 'Admission') ?></summary><div class="drop">
            <?= $link('register-hsc', 'apply/hsc', t('এইচএসসি ভর্তির আবেদন', 'Apply for HSC')), $link('register-degree', 'apply/degree', t('ডিগ্রি ভর্তির আবেদন', 'Apply for a degree')), $link('apply-status', 'apply/status', t('আবেদনের অবস্থা', 'Application status')) ?>
        </div></details>
        <a class="only-small" href="<?= BASE_URL ?>/<?= $portal_user ? h($portal_user['role']) : 'login' ?>"><?= t('পোর্টাল', 'Portal') ?></a>
    </div></nav>
</header>
<main id="main" tabindex="-1">
<?php if (!$hero): ?>
<div class="wrap<?= $in_academic ? ' with-side' : '' ?>">
    <?php if ($in_academic): ?><aside class="side" aria-label="<?= t('একাডেমিক', 'Academics') ?>"><?php foreach ($academic as $g => $items): ?><h2><?= $g ?></h2><?php foreach ($items as $k => [$p, $l]) echo $link($k, $p, $l); endforeach; ?></aside><?php endif; ?>
    <div class="page">
        <header class="page-head"><h1><?= h($title) ?></h1><?php if ($intro): ?><p><?= h($intro) ?></p><?php endif; ?></header>
<?php endif; ?>
