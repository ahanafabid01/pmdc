<?php
/** Printable marksheet and admit card, shared by the student portal and the public lookups. */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/grading.php';
require_once __DIR__ . '/../pages/portal/shell.php';

function paper_head(string $title): void {
    echo '<header><h2>Phulpur Mohila Degree College</h2><p>Phulpur, Mymensingh. Established 1994.</p><h3>' . h($title) . '</h3></header>';
}
function paper_student(array $s): void {
    echo '<dl>';
    foreach (['Name' => $s['name'], 'Class roll' => $s['roll'], 'Registration no.' => $s['regno'] ?: '—', 'Class' => class_label($s['program_id'], $s['year'], (string)$s['section']), 'Session' => $s['session'] ?: '—', "Father's name" => $s['father_name'] ?: '—'] as $k => $v) echo '<div><dt>' . $k . '</dt><dd>' . h($v) . '</dd></div>';
    echo '</dl>';
}
function marksheet(array $s, array $exam, array $r): void { ?>
<article class="paper"><?php paper_head("Marksheet: {$exam['name']} {$exam['year']}"); paper_student($s); ?>
    <div style="overflow-x:auto"><table><thead><tr><th>Subject</th><th class="num">Full marks</th><th class="num">Obtained</th><th class="num">Grade</th><th class="num">Point</th></tr></thead><tbody>
    <?php foreach ($r['subjects'] as $x): $f = $x['letter'] === 'F' ? ' is-fail' : ''; ?><tr><td><?= h(subject_en($x['subject'])) ?><?= $x['is_fourth'] ? ' (4th subject)' : '' ?></td><td class="num"><?= 0 + $x['full_marks'] ?></td><td class="num"><?= $x['absent'] ? 'Absent' : 0 + $x['mark'] ?></td><td class="num<?= $f ?>"><?= $x['letter'] ?></td><td class="num<?= $f ?>"><?= number_format($x['gp'], 2) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="paper-total"><span>Result <b class="<?= $r['passed'] ? '' : 'is-fail' ?>"><?= $r['passed'] ? 'Passed' : 'Failed' ?></b></span><span>GPA <b><?= $r['gpa'] ?></b></span><span>Grade <b><?= $r['letter'] ?></b></span></div>
    <div class="paper-sign"><span>Class teacher</span><span>Exam controller</span><span>Principal</span></div>
    <p class="paper-note">Printed on <?= date('j F Y') ?>. The office copy is the official record.</p>
</article>
<?php }
/** Schedule rows of an exam that apply to this student. */
function exam_rows(array $s, int $examId): array {
    $prog = q('SELECT * FROM academics_programs WHERE id = ?', [$s['program_id']])->fetch() ?: [];
    return array_values(array_filter(q("SELECT * FROM exam_schedule WHERE exam_id = ? AND program_id IN ('', ?) ORDER BY exam_date, start_time", [$examId, $s['program_id']])->fetchAll(), fn($r) => takes_subject($s, $r['subject'], $prog)));
}
function schedule_table(array $rows): void { ?>
    <div style="overflow-x:auto"><table class="p-table"><thead><tr><th>Date</th><th>Time</th><th>Subject</th><th>Room</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= fdate($r['exam_date'], 'D, j M Y') ?></td><td><?= fdate($r['start_time'], 'g:i A') ?> to <?= fdate($r['end_time'], 'g:i A') ?></td><td><?= h(subject_en($r['subject'])) ?></td><td><?= h($r['room'] ?: '—') ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
<?php }
/** Exam this student may download an admit card for, or null. */
function admit_exam(array $s, int $examId): ?array {
    return q("SELECT * FROM exams WHERE id = ? AND admit_cards = 1 AND class_year IN ('', ?)", [$examId, $s['year']])->fetch() ?: null;
}
function admit_card(array $s, array $exam): void { ?>
<article class="paper"><?php paper_head("Admit card: {$exam['name']} {$exam['year']}"); paper_student($s); schedule_table(exam_rows($s, (int)$exam['id'])); ?>
    <div class="paper-sign"><span>Student</span><span>Exam controller</span><span>Principal</span></div>
    <p class="paper-note">Bring this card and your college ID to every paper. Arrive 15 minutes early. Phones are not allowed in the exam room.</p>
</article>
<?php }
/** Public lookups need roll AND registration number, and are limited per address. Returns the student or an error text. */
function lookup_student(string $roll, string $reg): array|string {
    if ($roll === '' || $reg === '') return t('শ্রেণি রোল ও রেজিস্ট্রেশন নম্বর দুটোই লিখুন।', 'Enter both your class roll and registration number.');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (q("SELECT COUNT(*) FROM login_attempts WHERE username = '#lookup' AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE", [$ip])->fetchColumn() >= 40) return t('অনেকবার চেষ্টা করা হয়েছে। ১৫ মিনিট পর আবার চেষ্টা করুন।', 'Too many attempts from this connection. Please wait 15 minutes.');
    $s = q("SELECT * FROM students WHERE roll = ? AND regno = ? AND regno <> ''", [$roll, $reg])->fetch();
    if ($s) return $s;
    q("INSERT INTO login_attempts (username, ip) VALUES ('#lookup', ?)", [$ip]);
    return t('এই রোল ও রেজিস্ট্রেশন নম্বরে কাউকে পাওয়া যায়নি। পরিচয়পত্র দেখে নিন অথবা কলেজ অফিসে জিজ্ঞাসা করুন।', 'No student matches that roll and registration number. Check your ID card or ask the college office.');
}
function receipt(array $s, array $fee): void { ?>
<article class="paper"><?php paper_head('Payment receipt no. ' . str_pad((string)$fee['id'], 6, '0', STR_PAD_LEFT)); paper_student($s); ?>
    <table><thead><tr><th>Description</th><th class="num">Amount</th></tr></thead><tbody><tr><td><?= h($fee['title']) ?></td><td class="num">৳<?= number_format((float)$fee['amount'], 2) ?></td></tr></tbody></table>
    <div class="paper-total"><span>Paid on <b><?= fdate($fee['paid_at'], 'j F Y') ?></b></span><span><?= h($fee['method']) ?><?= $fee['reference'] ? ', ref. ' . h($fee['reference']) : '' ?></span></div>
    <div class="paper-sign"><span>Paid by</span><span>Accounts office</span></div>
</article>
<?php }

/** "Science, class XI" in the visitor's language, for the public pages. */
function class_name(string $program, string $year = ''): string {
    static $names = null;
    $names ??= array_column(q('SELECT id, name, bengali_name FROM academics_programs')->fetchAll(), null, 'id');
    $p = $names[$program] ?? null;
    $y = ['xi' => t('একাদশ শ্রেণি', 'class XI'), 'xii' => t('দ্বাদশ শ্রেণি', 'class XII'), '1st' => t('১ম বর্ষ', '1st year'), '2nd' => t('২য় বর্ষ', '2nd year'), '3rd' => t('৩য় বর্ষ', '3rd year')][$year] ?? '';
    return implode(', ', array_filter([$p ? t($p['bengali_name'], $p['name']) : '', $y]));
}
/** The exam + roll + registration form of the results and admit card pages. */
function lookup_form(array $exams, string $err, string $button): void { ?>
<form class="lookup form" method="post"><?php if ($err): ?><p class="alert" role="alert"><?= h($err) ?></p><?php endif; ?>
<div class="field"><label for="exam"><?= t('পরীক্ষা', 'Exam') ?></label><select id="exam" name="exam" required><?php foreach ($exams as $e): ?><option value="<?= $e['id'] ?>"<?= post('exam') === (string)$e['id'] ? ' selected' : '' ?>><?= h("{$e['name']} {$e['year']}") ?></option><?php endforeach; ?></select></div>
<div class="form-row"><div class="field"><label for="roll"><?= t('শ্রেণি রোল', 'Class roll') ?></label><input id="roll" name="roll" required maxlength="20" value="<?= h(post('roll', 20)) ?>"></div>
<div class="field"><label for="regno"><?= t('রেজিস্ট্রেশন নম্বর', 'Registration number') ?></label><input id="regno" name="regno" required maxlength="30" value="<?= h(post('regno', 30)) ?>"></div></div>
<div><button class="btn" type="submit"><?= h($button) ?></button></div></form>
<?php }
