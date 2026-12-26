<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/papers.php';
$s = current_student();
[$pres, $tot, $pct] = attendance_of($s['id']);
$today = routine_rows("r.program_id = ? AND r.year = ? AND r.section IN ('', ?) AND r.day = ?", [$s['program_id'], $s['year'], (string)$s['section'], (int)date('w')]);
$due   = q('SELECT COALESCE(SUM(amount),0) total, MIN(due_date) d FROM fees WHERE student_id = ? AND paid_at IS NULL', [$s['id']])->fetch();
$work  = q("SELECT m.id, m.title, m.subject, m.due_at FROM materials m LEFT JOIN submissions x ON x.material_id = m.id AND x.student_id = ? WHERE m.kind = 'assignment' AND m.program_id = ? AND m.year = ? AND m.section IN ('', ?) AND m.due_at >= NOW() AND x.id IS NULL ORDER BY m.due_at", [$s['id'], $s['program_id'], $s['year'], (string)$s['section']])->fetchAll();
$prog  = q('SELECT * FROM academics_programs WHERE id = ?', [$s['program_id']])->fetch() ?: [];
$work  = array_filter($work, fn($m) => takes_subject($s, $m['subject'], $prog));
$next  = [];
foreach (q("SELECT id FROM exams WHERE class_year IN ('', ?)", [$s['year']])->fetchAll(PDO::FETCH_COLUMN) as $id) $next = array_merge($next, array_filter(exam_rows($s, (int)$id), fn($r) => $r['exam_date'] >= date('Y-m-d')));
usort($next, fn($a, $b) => [$a['exam_date'], $a['start_time']] <=> [$b['exam_date'], $b['start_time']]);
portal_open('Today', '', class_label($s['program_id'], $s['year'], (string)$s['section']) . '. Roll ' . $s['roll'] . '.');
if ($pct !== null && $pct < 75): ?><div class="p-alert is-warn">Your attendance is <?= $pct ?>%, below the 75% needed to sit exams. Talk to your class teacher.</div><?php endif; ?>
<div class="p-stats">
    <a class="p-stat" href="<?= BASE_URL ?>/student/attendance"><b><?= $pct === null ? '—' : $pct . '%' ?></b><span>Attendance</span><small><?= $pres ?> of <?= $tot ?> classes</small></a>
    <a class="p-stat" href="<?= BASE_URL ?>/student/materials"><b><?= count($work) ?></b><span>Assignments due</span></a>
    <a class="p-stat" href="<?= BASE_URL ?>/student/fees"><b>৳<?= number_format((float)$due['total']) ?></b><span>Fees to pay</span><?php if ($due['d']): ?><small><?= $due['d'] < date('Y-m-d') ? 'Overdue since ' : 'Due ' ?><?= fdate($due['d']) ?></small><?php endif; ?></a>
    <a class="p-stat" href="<?= BASE_URL ?>/student/exams"><b><?= $next ? fdate($next[0]['exam_date'], 'j M') : '—' ?></b><span>Next exam</span><?php if ($next): ?><small><?= h(subject_en($next[0]['subject'])) ?></small><?php endif; ?></a>
</div>
<div class="p-grid">
    <section class="p-card"><h2>Today's classes</h2><?php if (!$today) echo empty_note('No classes today.'); else { ?><ul class="p-list"><?php foreach ($today as $r): ?><li><strong><?= h(subject_en($r['subject'])) ?></strong><small><?= fdate($r['start_time'], 'g:i A') ?> to <?= fdate($r['end_time'], 'g:i A') ?><?= $r['room'] ? ', Room ' . h($r['room']) : '' ?><?= $r['teacher_name'] ? ', ' . h($r['teacher_name']) : '' ?></small></li><?php endforeach; ?></ul><?php } ?></section>
    <section class="p-card"><h2>Assignments to hand in</h2><?php if (!$work) echo empty_note('Nothing due. You are up to date.'); else { ?><ul class="p-list"><?php foreach ($work as $m): ?><li><a href="<?= BASE_URL ?>/student/materials#m<?= $m['id'] ?>"><?= h($m['title']) ?></a><small><?= h(subject_en($m['subject'])) ?>, due <?= fdate($m['due_at']) ?></small></li><?php endforeach; ?></ul><?php } ?></section>
    <section class="p-card"><h2>Latest notices</h2><?php $n = notices_for('student', 5); if (!$n) echo empty_note('No notices.'); else { ?><ul class="p-list"><?php foreach ($n as $x): ?><li><a href="<?= BASE_URL ?>/student/notices#n<?= $x['id'] ?>"><?= h($x['title']) ?></a><small><?= fdate($x['date']) ?></small></li><?php endforeach; ?></ul><?php } ?></section>
</div>
<?php portal_close();
