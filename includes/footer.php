<?php if (!$hero): ?></div></div><?php endif; ?>
</main>
<footer class="foot">
    <div class="wrap foot-grid">
        <div><b class="foot-name"><?= h($college) ?></b><p><?= t('১৯৯৪ সাল থেকে ফুলপুরের মেয়েদের উচ্চশিক্ষা।', 'Higher education for the women of Phulpur since 1994.') ?></p></div>
        <div><h2><?= t('অফিস', 'Office') ?></h2>
            <p><?= h(t('ফুলপুর, ময়মনসিংহ', setting('address'))) ?><br><?php if ($site_phone): ?><a href="tel:<?= h($site_tel) ?>"><?= h($site_phone) ?></a><br><?php endif; if ($site_email): ?><a href="mailto:<?= h($site_email) ?>"><?= h($site_email) ?></a><?php endif; ?></p>
            <p><?= t('রবি থেকে বৃহস্পতি খোলা', 'Open Sunday to Thursday') ?></p></div>
        <div><h2><?= t('দরকারি', 'Useful') ?></h2><ul>
            <li><a href="<?= BASE_URL ?>/announcement"><?= t('নোটিশ', 'Notices') ?></a></li>
            <li><a href="<?= BASE_URL ?>/academic/class-routine"><?= t('ক্লাস রুটিন', 'Class routine') ?></a></li>
            <li><a href="<?= BASE_URL ?>/results"><?= t('ফলাফল', 'Results') ?></a></li>
            <li><a href="<?= BASE_URL ?>/apply/status"><?= t('আবেদনের অবস্থা', 'Application status') ?></a></li></ul></div>
        <div><h2><?= t('অন্যান্য', 'More') ?></h2><ul>
            <li><a href="<?= BASE_URL ?>/privacy"><?= t('গোপনীয়তা নীতি', 'Privacy') ?></a></li>
            <li><a href="<?= BASE_URL ?>/terms"><?= t('ব্যবহারের শর্ত', 'Terms') ?></a></li>
            <?php foreach (['facebook' => 'Facebook', 'youtube' => 'YouTube'] as $k => $l): if (setting($k) !== ''): ?><li><a href="<?= h(setting($k)) ?>" target="_blank" rel="noopener noreferrer"><?= $l ?></a></li><?php endif; endforeach; ?></ul></div>
    </div>
</footer>
<script src="<?= asset('javascript/main.js') ?>" defer></script>
</body>
</html>
