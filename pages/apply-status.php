<?php
require_once '../includes/registration-data.php';
$r = null; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (q("SELECT COUNT(*) FROM login_attempts WHERE username = '#status' AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE", [$ip])->fetchColumn() >= 15) $err = t('অনেকবার চেষ্টা করা হয়েছে। ১৫ মিনিট পর আবার চেষ্টা করুন।', 'Too many attempts. Please wait 15 minutes.');
    else {
        $r = is_string($_POST['ref'] ?? null) ? reg_get(strtoupper(trim($_POST['ref']))) : null;
        if (!$r || ($r['personal_data']['dob'] ?? '') !== ($_POST['dob'] ?? '')) { $r = null; $err = t('এই রেফারেন্স নম্বর ও জন্মতারিখে কোনো আবেদন পাওয়া যায়নি।', 'No application matches that reference number and date of birth.'); q("INSERT INTO login_attempts (username, ip) VALUES ('#status', ?)", [$ip]); }
    }
}
$page = 'apply-status'; $title = t('আবেদনের অবস্থা', 'Application status');
include '../includes/header.php';
if ($r): $msg = ['pending' => [t('আপনার আবেদন যাচাই করা হচ্ছে।', 'Your application is being reviewed.'), t('মূল কাগজপত্র নিয়ে না এসে থাকলে কলেজ অফিসে আসুন।', 'Bring your original documents to the college office if you have not already.')], 'approved' => [t('আপনি ভর্তি হয়েছেন।', 'You have been admitted.'), t('কলেজ অফিস থেকে শ্রেণি রোল ও পোর্টালের লগইন নিন।', 'Collect your class roll and portal login from the college office.')], 'rejected' => [t('আপনার আবেদন গৃহীত হয়নি।', 'Your application was not accepted.'), $r['rejection_reason'] ?: t('বিস্তারিত জানতে কলেজ অফিসে যোগাযোগ করুন।', 'Contact the college office for details.')]][$r['status']]; ?>
<h2><?= h($msg[0]) ?></h2><p><?= h($msg[1]) ?></p>
<dl class="facts note is-gap"><div><dt><?= t('নাম', 'Name') ?></dt><dd><?= h($r['personal_data']['full_name_en'] ?? '') ?></dd></div><div><dt><?= t('রেফারেন্স', 'Reference') ?></dt><dd><?= h($r['ref_number']) ?></dd></div><div><dt><?= t('পাঠানোর তারিখ', 'Sent on') ?></dt><dd><?= ldate($r['submitted_at']) ?></dd></div></dl>
<p><a href="<?= BASE_URL ?>/apply/status"><?= t('আরেকটি আবেদন দেখুন', 'Check another application') ?></a></p>
<?php else: ?>
<form class="lookup form" method="post"><?php if ($err): ?><p class="alert" role="alert"><?= h($err) ?></p><?php endif; ?>
<div class="form-row"><div class="field"><label for="ref"><?= t('রেফারেন্স নম্বর', 'Reference number') ?></label><input id="ref" name="ref" required maxlength="30" autocapitalize="characters" placeholder="PMDC-HSC-<?= date('Y') ?>-00001" value="<?= h($_POST['ref'] ?? '') ?>"></div><div class="field"><label for="dob"><?= t('জন্মতারিখ', 'Date of birth') ?></label><input id="dob" name="dob" type="date" required></div></div>
<div><button class="btn" type="submit"><?= t('অবস্থা দেখুন', 'Check status') ?></button></div></form>
<?php endif;
include '../includes/footer.php';
