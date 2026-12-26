<?php
require_once '../includes/config.php';
$page = 'contact'; $title = t('যোগাযোগ', 'Contact'); $intro = t('ভর্তি, ফলাফল বা অন্য যেকোনো প্রশ্নে অফিসে আসুন, ফোন করুন বা লিখুন।', 'Visit, call or write to the office about admission, results or anything else.');
include '../includes/header.php'; ?>
<div class="contact">
    <dl>
        <div><span class="icon-box"><?= icon('pin') ?></span><dt><?= t('ঠিকানা', 'Address') ?></dt><dd><?= h(t('ফুলপুর, ময়মনসিংহ', setting('address'))) ?></dd></div>
        <div><span class="icon-box"><?= icon('clock') ?></span><dt><?= t('অফিস খোলা', 'Office open') ?></dt><dd><?= t('রবি থেকে বৃহস্পতি', 'Sunday to Thursday') ?></dd></div>
        <?php if ($site_phone): ?><div><span class="icon-box"><?= icon('phone') ?></span><dt><?= t('ফোন, অধ্যক্ষ', 'Phone, Principal') ?></dt><dd><a href="tel:<?= h($site_tel) ?>"><?= h($site_phone) ?></a></dd></div><?php endif; ?>
        <?php if ($site_email): ?><div><span class="icon-box"><?= icon('mail') ?></span><dt><?= t('ইমেইল', 'Email') ?></dt><dd><a href="mailto:<?= h($site_email) ?>"><?= h($site_email) ?></a></dd></div><?php endif; ?>
    </dl>
    <div>
        <form class="form" id="contactForm">
            <p class="alert" id="contactError" role="alert" hidden></p>
            <div class="form-row"><div class="field"><label for="cf_name"><?= t('নাম', 'Name') ?></label><input id="cf_name" name="name" autocomplete="name" maxlength="150" required></div>
            <div class="field"><label for="cf_email"><?= t('ইমেইল', 'Email') ?></label><input id="cf_email" name="email" type="email" autocomplete="email" maxlength="190" required></div></div>
            <div class="form-row"><div class="field"><label for="cf_phone"><?= t('ফোন', 'Phone') ?> <span class="opt"><?= t('(ঐচ্ছিক)', '(optional)') ?></span></label><input id="cf_phone" name="phone" type="tel" autocomplete="tel" maxlength="30"></div>
            <div class="field"><label for="cf_subject"><?= t('বিষয়', 'Subject') ?></label><select id="cf_subject" name="subject" required><option value=""><?= t('বেছে নিন', 'Choose') ?></option><?php foreach (['admission' => t('ভর্তি', 'Admission'), 'results' => t('ফলাফল ও পরীক্ষা', 'Results and exams'), 'scholarship' => t('বৃত্তি', 'Scholarship'), 'academic' => t('পড়াশোনা', 'Studies'), 'other' => t('অন্যান্য', 'Other')] as $v => $l): ?><option value="<?= $v ?>"><?= $l ?></option><?php endforeach; ?></select></div></div>
            <div class="field"><label for="cf_message"><?= t('বার্তা', 'Message') ?></label><textarea id="cf_message" name="message" rows="6" maxlength="5000" required></textarea></div>
            <div><button class="btn" id="submitBtn"><?= t('বার্তা পাঠান', 'Send message') ?></button></div>
        </form>
        <p class="alert is-ok" id="successMsg" role="status" hidden><?= t('আপনার বার্তা পাঠানো হয়েছে। অফিস ইমেইল বা ফোনে উত্তর দেবে।', 'Your message has been sent. The office will reply by email or phone.') ?></p>
    </div>
</div>
<iframe class="map" src="https://maps.google.com/maps?q=Phulpur%20Mohila%20Degree%20College%2C%20Phulpur%2C%20Mymensingh&amp;z=14&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?= t('ম্যাপে ফুলপুর', 'Phulpur on the map') ?>"></iframe>
<script>
document.getElementById('contactForm').addEventListener('submit', async e => {
    e.preventDefault();
    const f = e.target, btn = document.getElementById('submitBtn'), err = document.getElementById('contactError'); btn.disabled = true; err.hidden = true;
    const r = await fetch('<?= BASE_URL ?>/api/contact-submit.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.fromEntries(new FormData(f))) }).then(x => x.json()).catch(() => null);
    btn.disabled = false;
    if (r?.ok) { f.hidden = true; document.getElementById('successMsg').hidden = false; }
    else { err.textContent = r?.message || <?= json_encode(t('সংযোগ নেই। আবার চেষ্টা করুন।', 'No connection. Please try again.'), JSON_UNESCAPED_UNICODE) ?>; err.hidden = false; err.scrollIntoView({ block: 'center' }); }
});
</script>
<?php include '../includes/footer.php';
