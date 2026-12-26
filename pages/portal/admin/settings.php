<?php
/** Site details, holidays and the activity log. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
const SITE_FIELDS = ['phone' => 'Phone', 'email' => 'Email', 'address' => 'Address', 'facebook' => 'Facebook page', 'youtube' => 'YouTube channel'];
const HOLIDAY_TYPES = ['govt' => 'Government', 'college' => 'College', 'religious' => 'Religious'];
$tab = in_array(get('tab'), ['forms', 'holidays', 'log'], true) ? get('tab') : 'site';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action');
    if ($act === 'site') {
        $err = !filter_var(post('email'), FILTER_VALIDATE_EMAIL) ? 'Enter a valid email address.' : '';
        foreach (['facebook', 'youtube'] as $k) if (post($k) !== '' && !preg_match('#^https://#', post($k))) $err = 'Links must start with https://';
        if (!$err) { foreach (SITE_FIELDS as $k => $_) q('INSERT INTO site_settings VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, post($k)]); audit('site details changed'); }
        flash($err ?: 'Saved. The website shows the new details.', $err ? 'error' : 'ok'); go('admin/settings');
    }
    if ($act === 'forms') {
        $err = '';
        foreach (['hsc', 'degree'] as $t) { $a = post("{$t}_fill_start"); $b = post("{$t}_fill_end"); if ($a . $b !== '' && (!valid_date($a) || !valid_date($b) || $a > $b)) $err = 'Enter both dates, with the start date first.'; }
        if (!$err) foreach (['hsc', 'degree'] as $t) foreach (['start', 'end', 'fee'] as $k) q('INSERT INTO site_settings VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', ["{$t}_fill_$k", post("{$t}_fill_$k", 60)]);
        flash($err ?: 'Saved.', $err ? 'error' : 'ok'); go('admin/settings?tab=forms');
    }
    if ($act === 'holiday') {
        if (post('name_en') === '' || !valid_date(post('date')) || !isset(HOLIDAY_TYPES[post('type')])) flash('Enter a name and a date.', 'error');
        else { q('INSERT IGNORE INTO holidays (name_en, name_bn, date, type) VALUES (?,?,?,?)', [post('name_en', 150), post('name_bn', 200), post('date'), post('type')]); flash('Holiday added.'); }
    } elseif ($act === 'delete') { q('DELETE FROM holidays WHERE id = ?', [(int)post('id')]); flash('Holiday deleted.'); }
    go('admin/settings?tab=holidays');
}
portal_open('Settings', 'settings'); ?>
<nav class="p-tabs" aria-label="Settings"><?php foreach (['site' => 'College details', 'forms' => 'Form fill-up', 'holidays' => 'Holidays', 'log' => 'Activity log'] as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<?php if ($tab === 'site'): ?>
<form class="p-card p-form p-narrow" method="post"><input type="hidden" name="action" value="site"><?php foreach (SITE_FIELDS as $k => $l) echo field($l, $k, $k === 'email' ? 'email' : (in_array($k, ['facebook', 'youtube'], true) ? 'url' : 'text'), setting($k), in_array($k, ['facebook', 'youtube'], true) ? 'placeholder="https://"' : 'required', in_array($k, ['facebook', 'youtube'], true) ? 'Leave blank to hide the link.' : ''); ?><button class="p-btn" type="submit">Save</button></form>
<?php elseif ($tab === 'forms'): ?>
<form class="p-card p-form p-narrow" method="post"><input type="hidden" name="action" value="forms"><p class="p-empty" style="padding:0">The website shows these dates until the last day. Leave them empty if nothing is announced.</p><?php foreach (['hsc' => 'HSC board exam', 'degree' => 'National University exam'] as $t => $l): ?><h2 style="margin:0"><?= $l ?></h2><div class="p-row"><?= field('Starts', "{$t}_fill_start", 'date', setting("{$t}_fill_start")) ?><?= field('Ends', "{$t}_fill_end", 'date', setting("{$t}_fill_end")) ?><?= field('Fee', "{$t}_fill_fee", 'text', setting("{$t}_fill_fee"), 'maxlength="60" placeholder="BDT 500"') ?></div><?php endforeach; ?><button class="p-btn" type="submit">Save</button></form>
<?php elseif ($tab === 'holidays'): $rows = q('SELECT * FROM holidays WHERE date >= DATE_FORMAT(CURDATE(), \'%Y-01-01\') ORDER BY date')->fetchAll(); ?>
<form class="p-card p-form" method="post"><h2 style="margin:0">Add a holiday</h2><input type="hidden" name="action" value="holiday"><div class="p-row"><?= field('Name', 'name_en', 'text', '', 'required maxlength="150"') ?><?= field('Name in Bangla', 'name_bn', 'text', '', 'maxlength="200" lang="bn"') ?><?= field('Date', 'date', 'date', '', 'required') ?><?= field('Type', 'type', HOLIDAY_TYPES) ?></div><button class="p-btn" type="submit">Add holiday</button></form>
<div class="p-card"><?php if (!$rows) echo empty_note('No holidays added.'); else { ?><table class="p-table"><tbody><?php foreach ($rows as $r): ?><tr><td><?= fdate($r['date'], 'D, j M Y') ?></td><td><?= h($r['name_en']) ?><small lang="bn"><?= h($r['name_bn']) ?></small></td><td><?= HOLIDAY_TYPES[$r['type']] ?></td><td class="num"><?= delete_button((int)$r['id'], $r['name_en']) ?></td></tr><?php endforeach; ?></tbody></table><?php } ?></div>
<?php else: $rows = q('SELECT a.*, u.name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 300')->fetchAll(); ?>
<div class="p-card"><div class="p-scroll"><table class="p-table"><thead><tr><th>When</th><th>Who</th><th>What</th><th>Address</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= fdate($r['created_at'], 'j M Y, g:i A') ?></td><td><?= h($r['name'] ?: 'System') ?></td><td><?= h(ucfirst($r['action'])) ?><small><?= h($r['detail']) ?></small></td><td><?= h($r['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php endif; portal_close();
