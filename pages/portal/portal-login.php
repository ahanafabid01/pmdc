<?php
require_once __DIR__ . '/../../includes/config.php';
if ($u = current_user()) { header('Location: ' . BASE_URL . '/' . $u['role']); exit; }
$page = 'login'; $title = t('পোর্টালে প্রবেশ', 'Portal sign in'); $intro = t('ক্লাস, উপস্থিতি, ফলাফল ও বেতনের হিসাব।', 'Classes, attendance, results and fees.');
include __DIR__ . '/../../includes/header.php'; ?>
<form class="form lookup login" id="loginForm">
    <p class="alert" id="loginError" role="alert" hidden></p>
    <fieldset class="roles"><legend><?= t('আমি একজন', 'I am a') ?></legend>
        <?php foreach (['student' => t('শিক্ষার্থী', 'Student'), 'teacher' => t('শিক্ষক', 'Teacher'), 'admin' => t('অফিস', 'Office')] as $k => $l): ?><label><input type="radio" name="portal" value="<?= $k ?>"<?= $k === 'student' ? ' checked' : '' ?>><span><?= $l ?></span></label><?php endforeach; ?></fieldset>
    <div class="field"><label for="username" id="idLabel"><?= t('শ্রেণি রোল', 'Class roll') ?></label><input id="username" name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="190"></div>
    <div class="field"><label for="password"><?= t('পাসওয়ার্ড', 'Password') ?></label><input id="password" name="password" type="password" required autocomplete="current-password">
        <label class="check"><input type="checkbox" id="showPass"> <?= t('পাসওয়ার্ড দেখান', 'Show password') ?></label></div>
    <div><button class="btn" id="btnSignIn"><?= t('প্রবেশ করুন', 'Sign in') ?></button></div>
    <p class="note"><?= t('লগইন দেয় কলেজ অফিস। পাসওয়ার্ড ভুলে গেলে পরিচয়পত্র নিয়ে অফিসে আসুন', 'The college office gives out logins. If you forget your password, bring your ID card to the office') ?><?php if ($site_phone): ?><?= t(' অথবা ফোন করুন', ' or call') ?> <a href="tel:<?= h($site_tel) ?>"><?= h($site_phone) ?></a><?php endif; ?><?= t("।", ".") ?></p>
</form>
<script>
(() => {
    const f = document.getElementById('loginForm'), err = document.getElementById('loginError'), btn = document.getElementById('btnSignIn');
    const label = { student: <?= json_encode(t('শ্রেণি রোল', 'Class roll')) ?>, other: <?= json_encode(t('ইমেইল', 'Email address')) ?> };
    const said = <?= json_encode(lang() === 'bn' ? ['401' => 'লগইন বা পাসওয়ার্ড ঠিক নয়। উপরে সঠিক পরিচয় বেছে নিয়েছেন কি না দেখুন।', '429' => 'অনেকবার ভুল হয়েছে। ১৫ মিনিট পর আবার চেষ্টা করুন।'] : (object)[]) ?>;
    const relabel = () => { document.getElementById('idLabel').textContent = label[f.portal.value] || label.other; };
    f.addEventListener('change', relabel); relabel();
    document.getElementById('showPass').addEventListener('change', e => { f.password.type = e.target.checked ? 'text' : 'password'; });
    f.addEventListener('submit', async e => {
        e.preventDefault(); btn.disabled = true; err.hidden = true; let code = 0;
        const r = await fetch(window.BASE_URL + '/pages/portal/api/auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ username: f.username.value.trim(), password: f.password.value, portal: f.portal.value }) })
            .then(x => { code = x.status; return x.json(); }).catch(() => null);
        if (r?.success) { location.href = r.redirect; return; }
        btn.disabled = false; err.textContent = said[code] || r?.message || <?= json_encode(t('সংযোগ নেই। আবার চেষ্টা করুন।', 'No connection. Please try again.')) ?>; err.hidden = false; f.password.value = ''; f.password.focus();
    });
})();
</script>
<?php include __DIR__ . '/../../includes/footer.php';
