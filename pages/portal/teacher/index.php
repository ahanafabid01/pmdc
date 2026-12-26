<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$uid    = (int)$user['id'];
$mine   = assignments_of($uid);
$today  = routine_rows('r.teacher_user_id = ? AND r.day = ?', [$uid, (int)date('w')]);
$toMark = (int)q("SELECT COUNT(*) FROM submissions s JOIN materials m ON m.id = s.material_id WHERE m.teacher_user_id = ? AND s.mark = '' AND s.feedback IS NULL", [$uid])->fetchColumn();
$taken  = (int)q('SELECT COUNT(*) FROM attendance_records WHERE teacher_user_id = ? AND att_date = CURDATE()', [$uid])->fetchColumn();
$exams  = q("SELECT id, name, year, class_year FROM exams WHERE status = 'active' ORDER BY id DESC LIMIT 5")->fetchAll();
portal_open('Today', '', date('l, j F Y'));
if (!$mine): ?><div class="p-alert is-warn">No subjects are assigned to you yet. The college office can assign them.</div><?php endif; ?>
<div class="p-stats">
    <a class="p-stat" href="<?= BASE_URL ?>/teacher/routine"><b><?= count($today) ?></b><span>Classes today</span></a>
    <a class="p-stat" href="<?= BASE_URL ?>/teacher/attendance"><b><?= $taken ?></b><span>Attendance sheets saved today</span></a>
    <a class="p-stat" href="<?= BASE_URL ?>/teacher/materials"><b><?= $toMark ?></b><span>Submissions to review</span></a>
    <div class="p-stat"><b><?= count($mine) ?></b><span>Subjects assigned</span></div>
</div>
<div class="p-grid">
    <section class="p-card"><h2>Today's classes</h2>
        <?php if (!$today) echo empty_note('No classes in your routine today.'); else { ?><ul class="p-list"><?php foreach ($today as $r): ?>
            <li><strong><?= h(subject_en($r['subject'])) ?></strong><small><?= fdate($r['start_time'], 'g:i A') ?> to <?= fdate($r['end_time'], 'g:i A') ?>, <?= h(class_label($r['program_id'], $r['year'], $r['section'])) ?><?= $r['room'] ? ', Room ' . h($r['room']) : '' ?></small></li>
        <?php endforeach; ?></ul><?php } ?>
    </section>
    <section class="p-card"><h2>Open exams</h2>
        <?php if (!$exams) echo empty_note('No exam is open for marks entry.'); else { ?><ul class="p-list"><?php foreach ($exams as $e): ?>
            <li><a href="<?= BASE_URL ?>/teacher/grades?exam=<?= $e['id'] ?>"><?= h("{$e['name']} {$e['year']}") ?></a><small><?= h(YEARS[$e['class_year']] ?? 'All years') ?></small></li>
        <?php endforeach; ?></ul><?php } ?>
    </section>
    <section class="p-card"><h2>My subjects</h2>
        <?php if (!$mine) echo empty_note('Nothing assigned.'); else { ?><ul class="p-list"><?php foreach ($mine as $a): ?><li><?= h(paper_label($a)) ?><small><?= h(programs()[$a['program_id']] ?? '') ?></small></li><?php endforeach; ?></ul><?php } ?>
    </section>
    <section class="p-card"><h2>Latest notices</h2>
        <?php $n = notices_for('teacher', 4); if (!$n) echo empty_note('No notices.'); else { ?><ul class="p-list"><?php foreach ($n as $x): ?><li><a href="<?= BASE_URL ?>/teacher/notices#n<?= $x['id'] ?>"><?= h($x['title']) ?></a><small><?= fdate($x['date']) ?></small></li><?php endforeach; ?></ul><?php } ?>
    </section>
</div>
<?php portal_close();
