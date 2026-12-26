<?php
http_response_code(404);
require_once dirname(__DIR__) . '/includes/config.php';
$page = '404'; $title = t('পাতাটি পাওয়া যায়নি', 'Page not found'); $intro = t('ঠিকানাটি ভুল হতে পারে, অথবা পাতাটি সরানো হয়েছে।', 'The address may be wrong, or the page has moved.');
include dirname(__DIR__) . '/includes/header.php'; ?>
<div class="btns"><a class="btn" href="<?= BASE_URL ?>/"><?= t('হোম পাতায় যান', 'Go to the home page') ?></a><a class="btn btn-ghost" href="<?= BASE_URL ?>/announcement"><?= t('নোটিশ দেখুন', 'See notices') ?></a></div>
<?php include dirname(__DIR__) . '/includes/footer.php';
