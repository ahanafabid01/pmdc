<?php if (!$hero): ?>
</div>
<?php if ($layout === ''): ?><aside class="aside">
    <div class="box"><?php if ($in_academic): ?><h2><?= t('একাডেমিক', 'Academics') ?></h2><nav aria-label="<?= t('একাডেমিক', 'Academics') ?>"><?php foreach ($academic as $g => $items): ?><h3><?= $g ?></h3><?php foreach ($items as $k => [$p, $l]) echo $link($k, $p, $l); endforeach; ?></nav>
    <?php elseif (isset($admission[$page])): ?><h2><?= t('ভর্তি', 'Admission') ?></h2><nav aria-label="<?= t('ভর্তি', 'Admission') ?>"><?php foreach ($admission as $k => [$p, $l]) echo $link($k, $p, $l); ?></nav>
    <?php else: ?><h2><?= t('দরকারি পাতা', 'Quick links') ?></h2><nav aria-label="<?= t('দরকারি পাতা', 'Quick links') ?>"><?= $link('announcements', 'announcement', t('নোটিশ', 'Notices')), $link('class-routine', 'academic/class-routine', t('ক্লাস রুটিন', 'Class routine')), $link('exam-routine', 'academic/exam-routine', t('পরীক্ষার রুটিন', 'Exam routine')), $link('results', 'results', t('ফলাফল', 'Results')), $link('admit-card', 'academic/admit-card', t('প্রবেশপত্র', 'Admit card')), $link('register-hsc', 'apply/hsc', t('অনলাইনে ভর্তি', 'Apply online')) ?></nav><?php endif; ?></div>
    <div class="box"><h2><?= t('কলেজ অফিস', 'College office') ?></h2><div class="box-body">
        <?php if ($site_phone): ?><a class="contact-item" href="tel:<?= h($site_tel) ?>"><?= icon('phone') ?><span><small><?= t('ফোন', 'Phone') ?></small><?= h($site_phone) ?></span></a><?php endif; ?>
        <span class="contact-item"><?= icon('clock') ?><span><small><?= t('খোলা থাকে', 'Open') ?></small><?= t('রবি থেকে বৃহস্পতি', 'Sunday to Thursday') ?></span></span>
    </div></div>
</aside><?php endif; ?>
</div>
<?php endif; ?>
</main>
<footer class="foot">
    <div class="wrap foot-grid">
        <div><b class="foot-name"><img src="<?= asset('images/flower.svg') ?>" alt="" width="40" height="40"><?= h($college) ?></b><p><?= t('১৯৯৪ সাল থেকে ফুলপুরের মেয়েদের উচ্চশিক্ষা।', 'Higher education for the women of Phulpur since 1994.') ?></p></div>
        <div><h2><?= t('পড়াশোনা', 'Study') ?></h2><ul>
            <li><a href="<?= BASE_URL ?>/hsc-program"><?= t('এইচএসসি', 'HSC') ?></a></li>
            <li><a href="<?= BASE_URL ?>/degree-program"><?= t('ডিগ্রি', 'Degree') ?></a></li>
            <li><a href="<?= BASE_URL ?>/academic/syllabus"><?= t('সিলেবাস', 'Syllabus') ?></a></li>
            <li><a href="<?= BASE_URL ?>/academic/class-routine"><?= t('ক্লাস রুটিন', 'Class routine') ?></a></li></ul></div>
        <div><h2><?= t('দরকারি', 'Useful') ?></h2><ul>
            <li><a href="<?= BASE_URL ?>/results"><?= t('ফলাফল', 'Results') ?></a></li>
            <li><a href="<?= BASE_URL ?>/apply/status"><?= t('আবেদনের অবস্থা', 'Application status') ?></a></li>
            <li><a href="<?= h($portal_url) ?>"><?= t('পোর্টাল লগইন', 'Portal login') ?></a></li>
            <li><a href="<?= BASE_URL ?>/privacy"><?= t('গোপনীয়তা নীতি', 'Privacy') ?></a></li>
            <li><a href="<?= BASE_URL ?>/terms"><?= t('ব্যবহারের শর্ত', 'Terms') ?></a></li>
            <?php foreach (['facebook' => 'Facebook', 'youtube' => 'YouTube'] as $k => $l): if (setting($k) !== ''): ?><li><a href="<?= h(setting($k)) ?>" target="_blank" rel="noopener noreferrer"><?= $l ?></a></li><?php endif; endforeach; ?></ul></div>
        <div><h2><?= t('যোগাযোগ', 'Contact') ?></h2>
            <p class="contact-line"><?= icon('pin') ?><span><?= h(t('ফুলপুর, ময়মনসিংহ', setting('address'))) ?></span></p>
            <?php if ($site_phone): ?><p class="contact-line"><?= icon('phone') ?><a href="tel:<?= h($site_tel) ?>"><?= h($site_phone) ?></a></p><?php endif; ?>
            <?php if ($site_email): ?><p class="contact-line"><?= icon('mail') ?><a href="mailto:<?= h($site_email) ?>"><?= h($site_email) ?></a></p><?php endif; ?>
            <p class="contact-line"><?= icon('clock') ?><span><?= t('রবি থেকে বৃহস্পতি খোলা', 'Open Sunday to Thursday') ?></span></p></div>
    </div>
    <div class="foot-bar"><div class="wrap"><span>&copy; <?= num(date('Y')) ?> <?= h($college) ?></span><a href="<?= BASE_URL ?>/contact"><?= t('মতামত পাঠান', 'Send feedback') ?></a></div></div>
</footer>
<script src="<?= asset('javascript/main.js') ?>" defer></script>
</body>
</html>
