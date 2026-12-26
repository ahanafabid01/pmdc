<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$s = current_student();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete') { $n = q("DELETE FROM leave_requests WHERE id = ? AND student_id = ? AND status = 'pending'", [(int)post('id'), $s['id']])->rowCount(); flash($n ? 'Application withdrawn.' : 'That application can no longer be withdrawn.', $n ? 'ok' : 'error'); go('student/leave'); }
    [$f, $t, $why] = [post('from'), post('to'), post('reason', 1000)];
    $err = !valid_date($f) || !valid_date($t) || $t < $f ? 'Choose a first and last day, in that order.' : ((strtotime($t) - strtotime($f)) / 86400 > 60 ? 'For more than 60 days, please visit the office.' : ($f < date('Y-m-d', strtotime('-14 days')) ? 'Leave can be requested up to 14 days after the absence.' : (mb_strlen($why) < 10 ? 'Explain the reason in a sentence or two.' : '')));
    if (!$err && q("SELECT 1 FROM leave_requests WHERE student_id = ? AND status <> 'rejected' AND from_date <= ? AND to_date >= ?", [$s['id'], $t, $f])->fetch()) $err = 'You already have an application for some of those days.';
    if (!$err) q('INSERT INTO leave_requests (student_id, from_date, to_date, reason) VALUES (?,?,?,?)', [$s['id'], $f, $t, $why]);
    flash($err ?: 'Application sent to the office.', $err ? 'error' : 'ok');
    go('student/leave');
}
$rows = q('SELECT * FROM leave_requests WHERE student_id = ? ORDER BY id DESC', [$s['id']])->fetchAll();
portal_open('Leave application', 'leave'); ?>
<div class="p-grid"><form class="p-card p-form" method="post"><h2 style="margin:0">Apply for leave</h2><div class="p-row"><?= field('First day', 'from', 'date', '', 'required') ?><?= field('Last day', 'to', 'date', '', 'required') ?></div><?= field('Reason', 'reason', 'textarea', '', 'required minlength="10" maxlength="1000"') ?><button class="p-btn" type="submit">Send application</button></form>
<section class="p-card"><h2>My applications</h2><?php if (!$rows) echo empty_note('You have not applied for leave.'); else { ?><ul class="p-list"><?php foreach ($rows as $r): ?><li><strong><?= fdate($r['from_date']) ?><?= $r['to_date'] !== $r['from_date'] ? ' to ' . fdate($r['to_date']) : '' ?></strong> <?= badge(ucfirst($r['status']), ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'bad'][$r['status']]) ?><small><?= h($r['reason']) ?></small><?php if ($r['status'] === 'pending') echo '<form method="post" class="p-inline" data-confirm="Withdraw this application?"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $r['id'] . '"><button class="p-btn is-plain is-small" type="submit">Withdraw</button></form>'; ?></li><?php endforeach; ?></ul><?php } ?></section></div>
<?php portal_close();
