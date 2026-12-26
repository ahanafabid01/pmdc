<?php
/** Login accounts. New and reset passwords are shown once and must be changed at first sign-in. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action'); $slips = [];
    if ($act === 'create') {
        [$email, $role] = [mb_strtolower(post('email', 190)), post('role')];
        $staff = q('SELECT id, name FROM staff WHERE id = ?', [(int)post('staff')])->fetch();
        $name  = post('name') ?: ($staff['name'] ?? '');
        $err = !filter_var($email, FILTER_VALIDATE_EMAIL) ? 'Enter a valid email address.' : (!in_array($role, ['teacher', 'admin'], true) ? 'Choose a role.' : ($name === '' ? 'Enter a name or choose a staff member.' : (q('SELECT 1 FROM users WHERE username = ?', [$email])->fetch() ? 'That email already has an account.' : '')));
        if ($err) { flash($err, 'error'); go('admin/accounts'); }
        $slips[] = [$name, $email, create_login($email, $role, $name, null, $staff['id'] ?? null)];
        audit('account created', "$role $email");
    } elseif ($act === 'students') {
        [$p, $y] = array_pad(explode('|', post('class')), 2, '');
        $left = 0;
        foreach (q('SELECT s.id, s.name, s.roll FROM students s LEFT JOIN users u ON u.student_id = s.id WHERE u.id IS NULL AND s.program_id = ? AND s.year = ? ORDER BY LENGTH(s.roll), s.roll', [$p, $y])->fetchAll() as $s) {
            // ponytail: 60 per click keeps password hashing within the request time limit; click again for more
            if (count($slips) >= 60) { $left++; continue; }
            if ($s['roll'] === '' || q('SELECT 1 FROM users WHERE username = ?', [mb_strtolower($s['roll'])])->fetch()) { flash("Skipped {$s['name']}: roll \"{$s['roll']}\" is empty or already used as a login.", 'warn'); continue; }
            $slips[] = [$s['name'], mb_strtolower($s['roll']), create_login(mb_strtolower($s['roll']), 'student', $s['name'], $s['id'])];
        }
        if ($left) flash("$left more students in this class still need a login. Print these, then run it again.", 'warn');
        if ($slips) audit('student accounts created', count($slips) . " in $p $y"); else flash('Every student in that class already has a login.', 'warn');
    } elseif ($u = q('SELECT * FROM users WHERE id = ?', [(int)post('id')])->fetch()) {
        if ($act === 'reset') {
            $pw = temp_password();
            q('UPDATE users SET password_hash = ?, must_change_password = 1, password_version = password_version + 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
            q('DELETE FROM login_attempts WHERE username = ?', [$u['username']]);
            $slips[] = [$u['name'], $u['username'], $pw];
            audit('password reset', $u['username']);
        } elseif ($act === 'toggle') {
            if ((int)$u['id'] === (int)$user['id']) flash('You cannot disable your own account.', 'error');
            else { q('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$u['id']]); audit($u['is_active'] ? 'account disabled' : 'account enabled', $u['username']); flash($u['name'] . ($u['is_active'] ? ' can no longer sign in.' : ' can sign in again.')); }
        }
    }
    if ($slips) $_SESSION['slips'] = $slips;
    go('admin/accounts' . ($slips ? '?slips=1' : ''));
}
if (get('slips') && !empty($_SESSION['slips'])) {
    $slips = $_SESSION['slips']; unset($_SESSION['slips']);
    portal_open('New login details', 'accounts', '', '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/accounts">Done</a><button class="p-btn" type="button" data-print>Print slips</button>'); ?>
    <div class="p-alert is-warn">These passwords are shown only once. Print or copy them now, and hand each person their own slip.</div>
    <div class="slips"><?php foreach ($slips as [$name, $login, $pw]): ?><div class="slip"><b><?= h($name) ?></b>Login ID: <code><?= h($login) ?></code><br>One-time password: <code><?= h($pw) ?></code><br><small>Sign in at <?= h(BASE_URL) ?>/login and choose your own password.</small></div><?php endforeach; ?></div>
    <?php portal_close(); exit;
}
[$role, $find] = [get('role'), get('q')]; $where = ['1']; $p = [];
if (isset(ROLE_LABELS[$role])) { $where[] = 'role = ?'; $p[] = $role; }
if ($find !== '') { $where[] = '(name LIKE ? OR username LIKE ?)'; $like = '%' . addcslashes($find, '%_\\') . '%'; array_push($p, $like, $like); }
$rows = q('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY role, name LIMIT 300', $p)->fetchAll();
$staff = q("SELECT s.id, CONCAT(s.name, ', ', s.designation) l FROM staff s LEFT JOIN users u ON u.staff_id = s.id WHERE u.id IS NULL ORDER BY s.name")->fetchAll(PDO::FETCH_KEY_PAIR);
portal_open('Login accounts', 'accounts', 'Students sign in with their class roll. Teachers and administrators use an email address.'); ?>
<div class="p-grid">
    <form class="p-card p-form" method="post"><h2 style="margin:0">Add a teacher or administrator</h2><input type="hidden" name="action" value="create">
        <?= field('Staff member', 'staff', ['' => 'Not on the staff list'] + $staff) ?><?= field('Name', 'name', 'text', '', 'maxlength="150"', 'Only needed if they are not on the staff list.') ?>
        <div class="p-row"><?= field('Email', 'email', 'email', '', 'required maxlength="190"') ?><?= field('Role', 'role', ['teacher' => 'Teacher', 'admin' => 'Administrator']) ?></div><button class="p-btn" type="submit">Create account</button></form>
    <form class="p-card p-form" method="post"><h2 style="margin:0">Give a whole class their logins</h2><input type="hidden" name="action" value="students">
        <p class="p-empty" style="padding:0">Creates a login for every student in the class who does not have one, and prints a slip for each.</p><?= field('Class', 'class', year_options()) ?><button class="p-btn" type="submit">Create student logins</button></form>
</div>
<div class="p-card"><form class="p-filter" method="get"><?= field('Role', 'role', ['' => 'Everyone', 'student' => 'Students', 'teacher' => 'Teachers', 'admin' => 'Administrators'], $role, 'data-autosubmit') ?><?= field('Name or login ID', 'q', 'search', $find) ?><button class="p-btn is-plain" type="submit">Search</button></form>
<div class="p-scroll"><table class="p-table"><thead><tr><th>Name</th><th>Login ID</th><th>Role</th><th>Last sign-in</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td><?= h($u['name']) ?> <?= $u['is_active'] ? '' : badge('Disabled', 'bad') ?></td><td><?= h($u['username']) ?></td><td><?= ucfirst($u['role']) ?></td><td><?= $u['last_login'] ? fdate($u['last_login'], 'j M Y, g:i A') : 'Never' ?></td>
<td class="num"><form method="post" class="p-inline" data-confirm="Reset the password for <?= h($u['name']) ?>? Their current password stops working."><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="p-btn is-plain is-small" type="submit">Reset password</button></form>
<?php if ((int)$u['id'] !== (int)$user['id']): ?><form method="post" class="p-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="p-btn is-plain is-small" type="submit"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$rows) echo empty_note('No matching accounts.'); if (count($rows) === 300) echo empty_note('Showing the first 300. Search to narrow the list.'); ?></div>
<?php portal_close();
