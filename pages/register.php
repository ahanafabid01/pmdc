<?php
/** Online admission form, HSC and degree. The answers are checked again in api/registration-submit.php. */
require_once '../includes/registration-data.php';
$type = ($_GET['type'] ?? '') === 'degree' ? 'degree' : 'hsc'; $hsc = $type === 'hsc'; $x = $hsc ? 'ssc' : 'hsc'; $X = $hsc ? t('এসএসসি', 'SSC') : t('এইচএসসি', 'HSC');
$reg = reg_get_status($type); $fee = (int)($reg['fee'] ?? 200); $s = $reg['settings'] ?? [];
$pay = array_filter(['bKash' => $s['bkash'] ?? '', 'Nagad' => $s['nagad'] ?? '', 'Rocket' => $s['rocket'] ?? ''], fn($n) => $n !== '' && !str_contains($n, 'X'));
$program_subjects = [];
if ($hsc) foreach (q("SELECT name, optional_subjects, fourth_subjects, subject_codes FROM academics_programs WHERE type = 'hsc'")->fetchAll() as $r)
    $program_subjects[$r['name']] = ['optional' => json_decode($r['optional_subjects'], true) ?: [], 'fourth' => json_decode($r['fourth_subjects'], true) ?: [], 'codes' => json_decode($r['subject_codes'] ?? '{}', true) ?: []];

/** One labelled answer. $kind: an input type, 'textarea', or [value => label] for a list. */
function ask(string $id, string $label, string|array $kind = 'text', bool $need = true, string $attrs = '', string $hint = '', bool $full = false): void {
    $a = "id=\"$id\" $attrs" . ($need ? ' required' : '') . " aria-describedby=\"err_$id\""; ?>
<div class="field<?= $full ? ' is-full' : '' ?>"><label for="<?= $id ?>"><?= $label ?><?php if (!$need): ?> <span class="opt"><?= t('(ঐচ্ছিক)', '(optional)') ?></span><?php endif; ?></label>
<?php if (is_array($kind)): ?><select <?= $a ?>><option value=""><?= t('বেছে নিন', 'Choose') ?></option><?php foreach ($kind as $v => $l): ?><option value="<?= h($v) ?>"><?= h($l) ?></option><?php endforeach; ?></select>
<?php elseif ($kind === 'textarea'): ?><textarea <?= $a ?> rows="3"></textarea><?php else: ?><input type="<?= $kind ?>" <?= $a ?>><?php endif; ?>
<?php if ($hint): ?><small><?= $hint ?></small><?php endif; ?><p class="err" id="err_<?= $id ?>" hidden></p></div>
<?php }
$groups = ['Science' => t_pair('Science'), 'Humanities' => t_pair('Humanities'), 'Business Studies' => t_pair('Business Studies')];
$boards = []; foreach (['Dhaka' => 'ঢাকা', 'Mymensingh' => 'ময়মনসিংহ', 'Rajshahi' => 'রাজশাহী', 'Chittagong' => 'চট্টগ্রাম', 'Comilla' => 'কুমিল্লা', 'Jessore' => 'যশোর', 'Sylhet' => 'সিলেট', 'Barisal' => 'বরিশাল', 'Dinajpur' => 'দিনাজপুর', 'Madrasha' => 'মাদ্রাসা', 'Technical' => 'কারিগরি'] as $e => $b) $boards[$e] = t($b, $e);
$years = []; for ($y = (int)date('Y'); $y >= ($hsc ? 2020 : 2018); $y--) $years[$y] = num($y);
$phone = 'maxlength="11" inputmode="numeric" placeholder="01XXXXXXXXX"';
$steps = [t('ব্যক্তিগত', 'Personal'), t('পড়াশোনা', 'Studies'), t('কাগজপত্র', 'Documents'), t('ফি', 'Fee')];
$nav = function (int $i) { ?><div class="btns"><?php if ($i): ?><button type="button" class="btn btn-ghost" data-step="<?= $i - 1 ?>"><?= t('আগের ধাপ', 'Back') ?></button><?php else: ?><span></span><?php endif; ?><button class="btn"<?= $i === 3 ? ' id="btnSubmit"' : '' ?>><?= $i === 3 ? t('আবেদন জমা দিন', 'Submit application') : t('পরের ধাপ', 'Next') ?></button></div><?php };

$page = "register-$type"; $title = $hsc ? t('এইচএসসি ভর্তির আবেদন', 'Apply for HSC') : t('ডিগ্রি ভর্তির আবেদন', 'Apply for a degree');
$intro = t('শিক্ষাবর্ষ ', 'Session ') . num($reg['session']);
include '../includes/header.php';
if ($reg['state'] !== 'open'): ?>
<p class="empty"><b><?= $reg['state'] === 'not_open_yet' ? t('ভর্তির আবেদন এখনো শুরু হয়নি', 'Applications are not open yet') : t('ভর্তির আবেদন এখন বন্ধ', 'Applications are closed') ?></b>
<?php if ($reg['state'] === 'not_open_yet' && $reg['open_date']): ?><?= t('শুরু হবে ' . ldate($reg['open_date']) . '।', 'They open on ' . ldate($reg['open_date']) . '.') ?><?php elseif ($reg['close_date'] && $reg['close_date'] < date('Y-m-d')): ?><?= t('সময়সীমা শেষ হয়েছে ' . ldate($reg['close_date']) . '।', 'The deadline was ' . ldate($reg['close_date']) . '.') ?><?php else: ?><?= t('নতুন তারিখ নোটিশে জানানো হবে।', 'New dates will be announced in the notices.') ?><?php endif; ?></p>
<p class="note is-gap"><?= t('ভর্তির বিষয়ে জানতে কলেজ অফিসে ফোন করুন', 'For admission questions, call the college office') ?>: <a href="tel:<?= h($site_tel) ?>"><?= h($site_phone) ?></a></p>
<?php else: ?>
<div id="regSuccess" class="apply" tabindex="-1" hidden>
    <p class="alert is-ok"><?= t('আপনার আবেদন জমা হয়েছে।', 'Your application has been received.') ?></p>
    <p><?= t('রেফারেন্স নম্বর। এটি লিখে রাখুন।', 'Reference number. Write it down.') ?></p><p class="ref" id="successRefNumber"></p>
    <p><?= t('৭ দিনের মধ্যে সব মূল কাগজপত্র নিয়ে কলেজ অফিসে আসুন।', 'Bring all original documents to the college office within 7 days.') ?></p>
    <div class="scroll"><table class="table" id="successSummary"></table></div>
    <div class="btns paper-tools"><button type="button" class="btn" onclick="print()"><?= t('প্রিন্ট করুন', 'Print') ?></button><a class="btn btn-ghost" href="<?= BASE_URL ?>/apply/status"><?= t('আবেদনের অবস্থা', 'Application status') ?></a></div>
</div>
<div id="regForm">
<ol class="stepper"><?php foreach ($steps as $i => $l): ?><li<?= $i ? '' : ' aria-current="step"' ?>><?= num($i + 1) ?>. <?= $l ?></li><?php endforeach; ?></ol>
<p class="note"><?= t('আবেদন ফি ৳' . num($fee), "The fee is ৳$fee") ?><?= $reg['close_date'] ? t(', শেষ তারিখ ' . ldate($reg['close_date']), ', closing on ' . ldate($reg['close_date'])) : '' ?><?= t('। ', '. ') ?><?= t('হাতে রাখুন ছবি, সনদ, জন্ম নিবন্ধন ও মোবাইল ব্যাংকিং।', 'Have a photo, certificate, birth certificate and mobile banking ready.') ?></p>

<form class="apply" data-type="<?= $type ?>" novalidate data-part="personal">
    <h2><?= t('ব্যক্তিগত তথ্য', 'Personal details') ?></h2>
    <div class="form-row">
    <?php ask('full_name_en', t('নাম, ইংরেজিতে', 'Full name in English'), 'text', true, 'autocomplete="name" maxlength="100"', t('এসএসসি সনদে যেমন আছে', 'As on your SSC certificate'));
    ask('full_name_bn', t('নাম, বাংলায়', 'Full name in Bangla'), 'text', true, 'maxlength="100"');
    ask('dob', t('জন্মতারিখ', 'Date of birth'), 'date', true, 'max="' . date('Y-m-d') . '"');
    ask('birth_cert_num', t('জন্ম নিবন্ধন নম্বর', 'Birth certificate number'), 'text', true, 'maxlength="17" inputmode="numeric"');
    ask('nid_number', t('জাতীয় পরিচয়পত্র নম্বর', 'National ID number'), 'text', false, 'maxlength="17" inputmode="numeric"');
    ask('religion', t('ধর্ম', 'Religion'), ['Islam' => t('ইসলাম', 'Islam'), 'Hindu' => t('হিন্দু', 'Hindu'), 'Christian' => t('খ্রিস্টান', 'Christian'), 'Buddhist' => t('বৌদ্ধ', 'Buddhist'), 'Other' => t('অন্যান্য', 'Other')]);
    ask('blood_group', t('রক্তের গ্রুপ', 'Blood group'), array_combine($b = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'], $b), false);
    ask('email', t('ইমেইল', 'Email'), 'email', true, 'autocomplete="email" maxlength="150"'); ?>
    </div>
    <h3><?= t('পিতা-মাতা ও অভিভাবক', 'Parents and guardian') ?></h3>
    <div class="form-row">
    <?php foreach (['father' => t('পিতার', "Father's"), 'mother' => t('মাতার', "Mother's")] as $k => $l) { ask("{$k}_name", "$l " . t('নাম', 'name'), 'text', true, 'maxlength="100"'); ask("{$k}_occupation", "$l " . t('পেশা', 'occupation'), 'text', false, 'maxlength="100"'); ask("{$k}_nid", "$l " . t('এনআইডি', 'NID'), 'text', false, 'maxlength="17" inputmode="numeric"', '', true); }
    ask('guardian_phone', t('অভিভাবকের মোবাইল', 'Guardian phone'), 'tel', true, $phone);
    ask('student_phone', t('শিক্ষার্থীর মোবাইল', 'Student phone'), 'tel', false, $phone); ?>
    </div>
    <h3><?= t('ঠিকানা', 'Address') ?></h3>
    <div class="form">
    <?php ask('present_address', t('বর্তমান ঠিকানা', 'Present address'), 'textarea', true, 'maxlength="500"', t('গ্রাম বা রাস্তা, ইউনিয়ন, উপজেলা, জেলা', 'Village or road, union, upazila, district')); ?>
    <label class="check"><input type="checkbox" id="same_address"> <?= t('স্থায়ী ঠিকানা একই', 'Permanent address is the same') ?></label>
    <?php ask('permanent_address', t('স্থায়ী ঠিকানা', 'Permanent address'), 'textarea', false, 'maxlength="500"'); ?>
    </div>
    <?php $nav(0); ?>
</form>

<form class="apply" novalidate data-part="academic" hidden>
    <h2><?= $X . t(' পরীক্ষার তথ্য', ' exam details') ?></h2>
    <div class="form-row">
    <?php ask("{$x}_roll", t('রোল নম্বর', 'Roll number'), 'text', true, 'maxlength="12" inputmode="numeric" pattern="\d{4,12}"');
    ask("{$x}_reg", t('রেজিস্ট্রেশন নম্বর', 'Registration number'), 'text', true, 'maxlength="15" inputmode="numeric" pattern="\d{6,15}"');
    ask("{$x}_board", t('বোর্ড', 'Board'), $boards); ask("{$x}_year", t('পাসের বছর', 'Passing year'), $years);
    ask("{$x}_gpa", t('জিপিএ', 'GPA'), 'number', true, 'min="1" max="5" step="0.01" inputmode="decimal"'); ask("{$x}_group", t('বিভাগ', 'Group'), $groups);
    ask('prev_institution', $hsc ? t('যে স্কুল থেকে পাস করেছেন', 'School you passed from') : t('যে কলেজ থেকে পাস করেছেন', 'College you passed from'), 'text', true, 'maxlength="200"', '', true); ?>
    </div>
    <h3><?= t('যা পড়তে চান', 'What you want to study') ?></h3>
    <div class="form">
    <?php if ($hsc) ask('desired_group', t('বিভাগ', 'Group'), $groups); else ask('desired_program', t('প্রোগ্রাম', 'Programme'), ['BA' => t('বিএ, কলা', 'BA, Bachelor of Arts'), 'BSS' => t('বিএসএস, সমাজবিজ্ঞান', 'BSS, Bachelor of Social Science'), 'BSc' => t('বিএসসি, বিজ্ঞান', 'BSc, Bachelor of Science'), 'BMT' => t('বিএমটি, ব্যবসায় ব্যবস্থাপনা ও প্রযুক্তি', 'BMT, Business Management and Technology')]); ?>
    <div id="subjects" class="form"></div>
    </div>
    <?php $nav(1); ?>
</form>

<form class="apply" novalidate data-part="files" hidden>
    <h2><?= t('কাগজপত্র', 'Documents') ?></h2>
    <div class="form">
    <?php ask('upload_photo', t('পাসপোর্ট সাইজ ছবি', 'Passport-size photo'), 'file', true, 'accept="image/jpeg,image/png" data-mb="2" data-name="photo"', t('সাদা পটভূমি, JPG বা PNG, ২ MB পর্যন্ত', 'White background, JPG or PNG, up to 2 MB'));
    ask('upload_cert', $X . t(' সনদ বা নম্বরপত্র', ' certificate or marksheet'), 'file', true, 'accept="application/pdf,image/jpeg,image/png" data-mb="5" data-name="certificate"', t('স্পষ্ট স্ক্যান বা ছবি, PDF, JPG বা PNG, ৫ MB পর্যন্ত', 'Clear scan or photo, PDF, JPG or PNG, up to 5 MB'));
    ask('upload_birth', t('জন্ম নিবন্ধন সনদ', 'Birth certificate'), 'file', true, 'accept="application/pdf,image/jpeg,image/png" data-mb="5" data-name="birth_cert"', t('PDF, JPG বা PNG, ৫ MB পর্যন্ত', 'PDF, JPG or PNG, up to 5 MB')); ?>
    </div>
    <?php $nav(2); ?>
</form>

<form class="apply" novalidate data-part="payment" hidden>
    <h2><?= t('আবেদন ফি ৳' . num($fee), "Application fee ৳$fee") ?></h2>
    <p><?= t('নিচের যেকোনো নম্বরে "সেন্ড মানি" করুন, তারপর ট্রানজেকশন আইডি লিখুন।', 'Use Send Money to any number below, then enter the transaction ID.') ?></p>
    <ul class="rows pay is-gap"><?php foreach ($pay as $k => $n): ?><li><b><?= $k ?></b><span><?= h($n) ?></span><button type="button" class="btn btn-ghost" data-copy="<?= h($n) ?>"><?= t('কপি', 'Copy') ?></button></li><?php endforeach; ?></ul>
    <h3><?= t('পেমেন্টের তথ্য', 'Your payment') ?></h3>
    <div class="form-row">
    <?php ask('payment_method', t('যেভাবে পাঠিয়েছেন', 'Paid with'), array_combine(array_keys($pay), array_keys($pay)));
    ask('transaction_id', t('ট্রানজেকশন আইডি', 'Transaction ID'), 'text', true, 'maxlength="30" autocapitalize="characters" autocomplete="off"');
    ask('amount_paid', t('টাকার পরিমাণ', 'Amount paid'), 'number', true, "value=\"$fee\" min=\"$fee\" step=\"0.01\"");
    ask('payment_date', t('পেমেন্টের তারিখ', 'Payment date'), 'date', true, 'max="' . date('Y-m-d') . '"'); ?>
    </div>
    <h3><?= t('জমা দেওয়ার আগে দেখে নিন', 'Check before you submit') ?></h3>
    <div class="scroll"><table class="table" id="summary"></table></div>
    <?php $nav(3); ?>
</form>
</div>
<dialog class="ask" id="ask"><h2><?= t('আবেদন জমা দেবেন?', 'Submit this application?') ?></h2><p><?= t('জমা দেওয়ার পর আর বদলানো যাবে না।', 'You cannot change it afterwards.') ?></p><form method="dialog" class="btns"><button class="btn btn-ghost" value=""><?= t('আবার দেখি', 'Review again') ?></button><button class="btn" value="yes" id="confirmSubmit"><?= t('জমা দিন', 'Submit') ?></button></form></dialog>
<script>const programSubjects = <?= json_encode((object)$program_subjects, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= asset('javascript/registration.js') ?>"></script>
<?php endif; ?>
<p class="is-gap"><?= t('আগে আবেদন করেছেন?', 'Already applied?') ?> <a href="<?= BASE_URL ?>/apply/status"><?= t('অবস্থা দেখুন', 'Check your status') ?></a></p>
<?php include '../includes/footer.php';
