<?php
require_once __DIR__ . '/../../includes/session_check.php';
require_once __DIR__ . '/shell.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $row  = q('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetch();
    $new  = (string)($_POST['new'] ?? '');
    $err  = !password_verify((string)($_POST['current'] ?? ''), $row['password_hash']) ? 'Your current password is not correct.'
          : (strlen($new) < 10 || strlen($new) > 72 ? 'Use between 10 and 72 characters.'
          : ($new !== ($_POST['confirm'] ?? '') ? 'The two new passwords do not match.'
          : (password_verify($new, $row['password_hash']) ? 'Choose a password you have not used here before.'
          : (stripos($new, explode('@', $user['username'])[0]) !== false ? 'Your password must not contain your login ID.' : ''))));
    if ($err) { flash($err, 'error'); go('account'); }
    q('UPDATE users SET password_hash = ?, must_change_password = 0, password_version = password_version + 1 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
    $_SESSION['pv'] = $user['password_version'] + 1;
    session_regenerate_id(true);
    audit('password changed');
    flash('Password changed. Any other device that was signed in has been signed out.');
    go($user['must_change_password'] ? $user['role'] : 'account');
}
portal_open('My account', 'account', $user['must_change_password'] ? 'Choose your own password to continue. The one you were given works only once.' : 'Your sign-in details.');
?>
<div class="p-card p-narrow">
    <dl class="p-facts"><div><dt>Name</dt><dd><?= h($user['name']) ?></dd></div><div><dt>Login ID</dt><dd><?= h($user['username']) ?></dd></div></dl>
    <h2>Change password</h2>
    <form method="post" class="p-form">
        <?= field('Current password', 'current', 'password', '', 'required autocomplete="current-password"') ?>
        <?= field('New password', 'new', 'password', '', 'required minlength="10" maxlength="72" autocomplete="new-password"', 'At least 10 characters. Three or four unrelated words work well.') ?>
        <?= field('Repeat new password', 'confirm', 'password', '', 'required minlength="10" maxlength="72" autocomplete="new-password"') ?>
        <button class="p-btn" type="submit">Save password</button>
    </form>
</div>
<?php portal_close();
