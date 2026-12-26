<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = post('status');
    if (in_array($to, ['approved', 'rejected'], true) && q('UPDATE leave_requests SET status = ?, reviewed_by = ? WHERE id = ?', [$to, $user['id'], (int)post('id')])->rowCount()) { audit("leave $to", 'request ' . (int)post('id')); flash("Leave $to."); }
    go('admin/leave');
}
$rows = q("SELECT l.*, s.name, s.roll, s.program_id, s.year, s.section, s.phone FROM leave_requests l JOIN students s ON s.id = l.student_id ORDER BY l.status = 'pending' DESC, l.id DESC LIMIT 200")->fetchAll();
portal_open('Leave requests', 'leave'); ?>
<div class="p-card"><?php if (!$rows) echo empty_note('No one has applied for leave.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Student</th><th>Dates</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= h($r['name']) ?><small>Roll <?= h($r['roll']) ?>, <?= h(class_label($r['program_id'], $r['year'], (string)$r['section'])) ?></small></td><td><?= fdate($r['from_date']) ?><?= $r['to_date'] !== $r['from_date'] ? ' to ' . fdate($r['to_date']) : '' ?></td><td class="p-text"><?= h($r['reason']) ?></td><td><?= badge(ucfirst($r['status']), ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'bad'][$r['status']]) ?></td>
<td class="num"><form method="post"><input type="hidden" name="id" value="<?= $r['id'] ?>"><?php foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $v => $l) if ($r['status'] !== $v): ?><button class="p-btn is-small <?= $v === 'approved' ? '' : 'is-danger' ?>" name="status" value="<?= $v ?>" type="submit"><?= $l ?></button> <?php endif; ?></form></td></tr><?php endforeach; ?></tbody></table></div><?php } ?></div>
<?php portal_close();
