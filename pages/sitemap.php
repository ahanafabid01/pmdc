<?php
/** /sitemap.xml and /robots.txt */
require_once __DIR__ . '/../includes/announcements-data.php';
$root = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . BASE_URL;
if (isset($_GET['robots'])) {
    header('Content-Type: text/plain; charset=utf-8');
    exit("User-agent: *\nDisallow: " . BASE_URL . "/admin\nDisallow: " . BASE_URL . "/teacher/\nDisallow: " . BASE_URL . "/student/\nDisallow: " . BASE_URL . "/account\nSitemap: $root/sitemap.xml\n");
}
header('Content-Type: application/xml; charset=utf-8');
$urls = ['/', '/about', '/academic', '/hsc-program', '/degree-program', '/academic/holiday-list', '/academic/calendar', '/academic/class-routine', '/academic/exam-routine', '/academic/syllabus', '/academic/uniform', '/academic/rules', '/academic/student-instruction', '/announcement', '/gallery', '/teachers', '/results', '/contact', '/apply/hsc', '/apply/degree', '/apply/status', '/privacy', '/terms'];
foreach (pmdc_get_published_announcements() as $a) $urls[] = '/announcement/' . ($a['slug'] ?: $a['id']);
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach ($urls as $u) echo '<url><loc>' . h($root . $u) . '</loc></url>';
echo '</urlset>';
