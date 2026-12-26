<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$s = current_student();
[$p, $t, $pct] = attendance_of($s['id']);
$months = q("SELECT DATE_FORMAT(ar.att_date,'%Y-%m-01') m, COUNT(*) t, SUM(a.status='present') p FROM attendance_statuses a JOIN attendance_records ar ON ar.id = a.record_id WHERE a.student_id = ? GROUP BY m ORDER BY m DESC LIMIT 12", [$s['id']])->fetchAll();
$recent = q('SELECT ar.att_date, ar.period, a.status, u.name teacher FROM attendance_statuses a JOIN attendance_records ar ON ar.id = a.record_id LEFT JOIN users u ON u.id = ar.teacher_user_id WHERE a.student_id = ? ORDER BY ar.att_date DESC, ar.period DESC LIMIT 40', [$s['id']])->fetchAll();
portal_open('Attendance', 'attendance', 'You need at least 75% to sit the exams.'); ?>
<div class="p-stats"><div class="p-stat"><b><?= $pct === null ? '—' : "$pct%" ?></b><span>Overall</span></div><div class="p-stat"><b><?= $p ?></b><span>Present</span></div><div class="p-stat"><b><?= $t - $p ?></b><span>Absent</span></div></div>
<div class="p-grid"><section class="p-card"><h2>By month</h2><?php if (!$months) echo empty_note('No attendance recorded yet.'); else { ?><table class="p-table"><tbody><?php foreach ($months as $m): ?><tr><td><?= fdate($m['m'], 'F Y') ?></td><td><?= percent_bar(round(100 * $m['p'] / $m['t'], 1)) ?></td><td class="num"><?= $m['p'] ?>/<?= $m['t'] ?></td></tr><?php endforeach; ?></tbody></table><?php } ?></section>
<section class="p-card"><h2>Recent classes</h2><?php if (!$recent) echo empty_note('Nothing recorded yet.'); else { ?><table class="p-table"><tbody><?php foreach ($recent as $r): ?><tr><td><?= fdate($r['att_date'], 'D, j M') ?><small>Period <?= $r['period'] ?><?= $r['teacher'] ? ', ' . h($r['teacher']) : '' ?></small></td><td class="num"><?= $r['status'] === 'present' ? badge('Present', 'ok') : badge('Absent', 'bad') ?></td></tr><?php endforeach; ?></tbody></table><?php } ?></section></div>
<?php portal_close();
