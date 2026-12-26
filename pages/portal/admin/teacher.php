<?php
/** Teachers and staff shown on the website. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
const STAFF_TYPES = ['teacher' => 'Teaching', 'admin' => 'Office', 'support' => 'Support'];
$drop = fn(?string $p) => $p && str_starts_with($p, 'uploads/staff/') && is_file(APP_ROOT . "/$p") ? unlink(APP_ROOT . "/$p") : null;
$typed = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = q('SELECT * FROM staff WHERE id = ?', [(int)post('id')])->fetch() ?: null;
    if (post('action') === 'delete' && $old) { $drop($old['photo']); q('DELETE FROM staff WHERE id = ?', [$old['id']]); audit('staff deleted', $old['name']); flash('Deleted. Their login, if any, still works until you disable it under Login accounts.'); go('admin/staff'); }
    if (post('action') === 'save') {
        $c = ['name' => post('name', 150), 'designation' => post('designation', 150), 'category' => post('category'), 'subject' => post('subject', 150) ?: '—', 'qualification' => post('qualification') ?: 'N/A', 'email' => post('email', 190) ?: 'N/A', 'phone' => post('phone', 30) ?: 'N/A', 'is_principal' => post('is_principal') ? 1 : 0, 'photo' => $old['photo'] ?? null];
        $err = $c['name'] === '' || $c['designation'] === '' || !isset(STAFF_TYPES[$c['category']]) ? 'Enter a name and designation.' : ($c['email'] !== 'N/A' && !filter_var($c['email'], FILTER_VALIDATE_EMAIL) ? 'Check the email address.' : '');
        try { $f = $err ? null : save_upload($_FILES['photo'] ?? null, 'staff', ['jpg', 'png', 'webp'], 3); } catch (UploadError $e) { $err = $e->getMessage(); }
        if (!$err) {
            if ($f || post('remove_photo')) { $drop($c['photo']); $c['photo'] = $f; }
            if ($c['is_principal']) q('UPDATE staff SET is_principal = 0');
            if ($old) q('UPDATE staff SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($c))) . ' WHERE id = ?', [...array_values($c), $old['id']]);
            else q('INSERT INTO staff (' . implode(',', array_keys($c)) . ') VALUES (' . rtrim(str_repeat('?,', count($c)), ',') . ')', array_values($c));
            audit($old ? 'staff changed' : 'staff added', $c['name']); flash('Saved.'); go('admin/staff');
        }
        flash($err, 'error'); $typed = $c + ['id' => $old['id'] ?? 0];
    }
    if (!$typed) go('admin/staff');
}
if ($typed || get('edit') !== '') {
    $s = $typed ?? (q('SELECT * FROM staff WHERE id = ?', [(int)get('edit')])->fetch() ?: ['id' => 0]); $v = fn($k) => in_array($s[$k] ?? '', ['N/A', '—'], true) ? '' : (string)($s[$k] ?? '');
    portal_open($s['id'] ? 'Edit staff member' : 'Add staff member', 'staff', '', '<a class="p-btn is-plain" href="' . BASE_URL . '/admin/staff">Cancel</a>'); ?>
    <form class="p-card p-form" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $s['id'] ?>">
        <div class="p-row"><?= field('Name', 'name', 'text', $v('name'), 'required maxlength="150"') ?><?= field('Designation', 'designation', 'text', $v('designation'), 'required maxlength="150"') ?><?= field('Group', 'category', STAFF_TYPES, $v('category')) ?></div><div class="p-row"><?= field('Subject', 'subject', 'text', $v('subject'), 'maxlength="150"') ?><?= field('Qualification', 'qualification', 'text', $v('qualification'), 'maxlength="255"') ?></div>
        <div class="p-row"><?= field('Email', 'email', 'email', $v('email'), 'maxlength="190"') ?><?= field('Phone', 'phone', 'tel', $v('phone'), 'maxlength="30"', 'Shown on the website.') ?></div><?= field('Photo', 'photo', 'file', '', 'accept="image/jpeg,image/png,image/webp"', 'A square photo works best. Up to 3 MB.') ?><?php if (!empty($s['photo'])): ?><label class="p-check"><input type="checkbox" name="remove_photo" value="1"> Remove the current photo</label><?php endif; ?>
        <label class="p-check"><input type="checkbox" name="is_principal" value="1"<?= !empty($s['is_principal']) ? ' checked' : '' ?>> Principal</label><button class="p-btn" type="submit">Save</button></form>
    <?php portal_close(); exit;
}
$rows = q('SELECT s.*, u.username login FROM staff s LEFT JOIN users u ON u.staff_id = s.id ORDER BY is_principal DESC, category, s.id')->fetchAll();
portal_open('Teachers & staff', 'staff', 'This list appears on the website.', '<a class="p-btn" href="?edit=0">Add staff member</a>'); ?>
<div class="p-card"><div class="p-scroll"><table class="p-table"><thead><tr><th>Name</th><th>Designation</th><th>Subject</th><th>Phone</th><th>Login</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><a class="p-link" href="?edit=<?= $r['id'] ?>"><?= h($r['name']) ?></a><small><?= STAFF_TYPES[$r['category']] ?></small></td><td><?= h($r['designation']) ?></td><td><?= h($r['subject']) ?></td><td><?= h($r['phone'] === 'N/A' ? '—' : $r['phone']) ?></td><td><?= $r['login'] ? badge('Yes', 'ok') : '—' ?></td><td class="num"><?= delete_button((int)$r['id'], $r['name']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php portal_close();
