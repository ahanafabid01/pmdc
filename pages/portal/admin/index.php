<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$one = fn(string $sql, array $p = []) => q($sql, $p)->fetchColumn();
$n = [
    'students' => (int)$one('SELECT COUNT(*) FROM students WHERE year <> \'left\''), 'teachers' => (int)$one("SELECT COUNT(*) FROM staff WHERE category = 'teacher'"),
    'hsc' => (int)$one("SELECT COUNT(*) FROM registrations WHERE status = 'pending' AND program_type = 'hsc'"), 'degree' => (int)$one("SELECT COUNT(*) FROM registrations WHERE status = 'pending' AND program_type = 'degree'"),
    'messages' => (int)$one('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0'), 'leave' => (int)$one("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'"),
    'nologin' => (int)$one("SELECT COUNT(*) FROM students s LEFT JOIN users u ON u.student_id = s.id WHERE u.id IS NULL AND s.year <> 'left'"),
    'overdue' => (int)$one('SELECT COUNT(*) FROM fees WHERE paid_at IS NULL AND due_date < CURDATE()'),
];
$att  = q("SELECT COUNT(*) t, COALESCE(SUM(a.status='present'),0) p FROM attendance_statuses a JOIN attendance_records r ON r.id = a.record_id WHERE r.att_date = CURDATE()")->fetch();
$paid = (float)$one("SELECT COALESCE(SUM(amount),0) FROM fees WHERE paid_at >= DATE_FORMAT(CURDATE(),'%Y-%m-01')");
$by   = q('SELECT program_id, COUNT(*) n FROM students WHERE year <> \'left\' GROUP BY program_id ORDER BY n DESC')->fetchAll();
$todo = array_filter([[$n['hsc'], 'HSC applications to review', 'registration'], [$n['degree'], 'Degree applications to review', 'registration-degree'], [$n['leave'], 'Leave requests to answer', 'leave'], [$n['messages'], 'Unread messages', 'contact-messages'], [$n['overdue'], 'Overdue fees', 'fees?show=overdue'], [$n['nologin'], 'Students without a login', 'accounts']], fn($t) => $t[0]);
$log  = q('SELECT a.*, u.name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8')->fetchAll();
portal_open('Dashboard', '', date('l, j F Y')); ?>
<div class="p-stats">
    <a class="p-stat" href="<?= BASE_URL ?>/admin/students"><b><?= number_format($n['students']) ?></b><span>Students</span></a>
    <a class="p-stat" href="<?= BASE_URL ?>/admin/staff"><b><?= $n['teachers'] ?></b><span>Teachers</span></a>
    <a class="p-stat" href="<?= BASE_URL ?>/admin/attendance"><b><?= $att['t'] ? round(100 * $att['p'] / $att['t']) . '%' : '—' ?></b><span>Present today</span><?= $att['t'] ? '' : '<small>Nothing recorded yet</small>' ?></a>
    <a class="p-stat" href="<?= BASE_URL ?>/admin/fees"><b>৳<?= number_format($paid) ?></b><span>Fees received this month</span></a>
</div>
<div class="p-grid">
    <section class="p-card"><h2>Needs attention</h2><?php if (!$todo) echo empty_note('Nothing is waiting for you.'); else { ?><ul class="p-list"><?php foreach ($todo as [$c, $l, $u]): ?><li><a href="<?= BASE_URL ?>/admin/<?= $u ?>"><?= $l ?></a> <?= badge((string)$c, 'warn') ?></li><?php endforeach; ?></ul><?php } ?></section>
    <section class="p-card"><h2>Students by programme</h2><?php if (!$by) echo empty_note('No students yet. Add them under Students, or approve an application.'); else { ?><table class="p-table"><tbody><?php foreach ($by as $r): ?><tr><td><?= h(programs()[$r['program_id']] ?? 'Not set') ?></td><td style="width:45%"><span class="p-bar"><i style="width:<?= round(100 * $r['n'] / $by[0]['n']) ?>%"></i></span></td><td class="num"><?= $r['n'] ?></td></tr><?php endforeach; ?></tbody></table><?php } ?></section>
    <section class="p-card"><h2>Recent activity</h2><?php if (!$log) echo empty_note('No activity yet.'); else { ?><ul class="p-list"><?php foreach ($log as $r): ?><li><?= h($r['name'] ?: 'System') ?>: <?= h($r['action']) ?><small><?= h($r['detail'] ? $r['detail'] . ', ' : '') ?><?= fdate($r['created_at'], 'j M, g:i A') ?></small></li><?php endforeach; ?></ul><?php } ?></section>
</div>
<?php portal_close();
