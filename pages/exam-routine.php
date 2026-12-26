<?php
require_once '../includes/papers.php';
$exams = array_column(q("SELECT DISTINCT e.id, e.name, e.year, e.class_year FROM exams e JOIN exam_schedule s ON s.exam_id = e.id WHERE e.status = 'active' ORDER BY e.id DESC")->fetchAll(), null, 'id');
$exam = $exams[(int)get('exam')] ?? reset($exams); $prog = isset(programs()[get('group')]) ? get('group') : '';
$rows = $exam ? q('SELECT * FROM exam_schedule WHERE exam_id = ?' . ($prog ? " AND program_id IN ('', ?)" : '') . ' ORDER BY exam_date, start_time, program_id', $prog ? [$exam['id'], $prog] : [$exam['id']])->fetchAll() : [];
$page = 'exam-routine'; $title = t('পরীক্ষার রুটিন', 'Exam routine');
include '../includes/header.php';
if (!$exam): ?><p class="empty"><b><?= t('এখন কোনো পরীক্ষার রুটিন নেই', 'No exam routine published') ?></b><?= t('কলেজ ঘোষণা করলে এখানে দেখা যাবে।', 'The next routine appears here once the college announces it.') ?></p>
<?php else: ?>
<form method="get" class="filter"><div class="field"><label for="exam"><?= t('পরীক্ষা', 'Exam') ?></label><select id="exam" name="exam" onchange="this.form.submit()"><?php foreach ($exams as $e): ?><option value="<?= $e['id'] ?>"<?= $e['id'] === $exam['id'] ? ' selected' : '' ?>><?= h(implode(', ', array_filter(["{$e['name']} {$e['year']}", $e['class_year'] ? class_name('', $e['class_year']) : '']))) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="group"><?= t('বিভাগ', 'Group') ?></label><select id="group" name="group" onchange="this.form.submit()"><option value=""><?= t('সব বিভাগ', 'All groups') ?></option><?php foreach (programs() as $id => $n): ?><option value="<?= h($id) ?>"<?= $id === $prog ? ' selected' : '' ?>><?= h(class_name($id)) ?></option><?php endforeach; ?></select></div><noscript><button class="btn"><?= t('দেখুন', 'Show') ?></button></noscript></form>
<div class="scroll"><table class="table"><thead><tr><th><?= t('তারিখ', 'Date') ?></th><th><?= t('সময়', 'Time') ?></th><th><?= t('বিষয়', 'Subject') ?></th><th><?= t('বিভাগ', 'Group') ?></th><th><?= t('কক্ষ', 'Room') ?></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr class="<?= $r['exam_date'] < date('Y-m-d') ? 'is-past' : ($r['exam_date'] === date('Y-m-d') ? 'is-today' : '') ?>"><td><?= ldate($r['exam_date'], 'D, j F') ?></td><td><?= ltime($r['start_time']) ?><?= t(' থেকে ', ' to ') ?><?= ltime($r['end_time']) ?></td><td><?= h(t_pair($r['subject'])) ?></td><td><?= h($r['program_id'] ? class_name($r['program_id']) : t('সব', 'All')) ?></td><td><?= h(num($r['room'] ?: '—')) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif;
include '../includes/footer.php';
