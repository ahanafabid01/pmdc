<?php
/**
 * HSC grading (Bangladesh education board scale) and GPA.
 * Self-check: php includes/grading.php
 */
require_once __DIR__ . '/config.php';
function grade_for(float $pct): array {
    foreach ([[80, 'A+', 5.0], [70, 'A', 4.0], [60, 'A-', 3.5], [50, 'B', 3.0], [40, 'C', 2.0], [33, 'D', 1.0]] as [$min, $letter, $gp]) {
        if ($pct >= $min) return [$letter, $gp];
    }
    return ['F', 0.0];
}

/**
 * @param array  $marks  rows: subject_name, paper, mark (null = absent), full_marks
 * @param string $fourth the student's 4th subject ('' if none)
 * Papers of one subject are combined. The 4th subject only adds (GP - 2), never fails a student. GPA is capped at 5.
 */
function compute_result(array $marks, string $fourth = ''): array {
    $key = fn(string $s) => mb_strtolower(trim(preg_replace('/\s*\(.*?\)\s*/u', '', $s)));
    $subjects = [];
    foreach ($marks as $m) {
        $k = $key($m['subject_name']);
        $subjects[$k] ??= ['subject' => $m['subject_name'], 'mark' => 0.0, 'full_marks' => 0.0, 'papers' => [], 'absent' => false];
        $subjects[$k]['mark']       += (float)$m['mark'];
        $subjects[$k]['full_marks'] += (float)$m['full_marks'];
        $subjects[$k]['absent']      = $subjects[$k]['absent'] || $m['mark'] === null;
        $subjects[$k]['papers'][]    = ['paper' => $m['paper'] ?? '', 'mark' => $m['mark'] === null ? 'Ab' : (float)$m['mark'], 'full_marks' => (float)$m['full_marks']];
    }
    $sum = 0.0; $main = 0; $bonus = 0.0; $failed = [];
    foreach ($subjects as $k => &$s) {
        [$s['letter'], $s['gp']] = $s['absent'] || $s['full_marks'] <= 0 ? ['F', 0.0] : grade_for($s['mark'] * 100 / $s['full_marks']);
        $s['is_fourth'] = $fourth !== '' && $k === $key($fourth);
        if ($s['is_fourth']) { $bonus = max(0, $s['gp'] - 2); continue; }
        $sum += $s['gp']; $main++;
        if ($s['letter'] === 'F') $failed[] = $s['subject'];
    }
    unset($s);
    $gpa = $main && !$failed ? min(5, round(($sum + $bonus) / $main, 2)) : 0.0;
    $letter = 'F';
    if ($main && !$failed) foreach ([[5, 'A+'], [4, 'A'], [3.5, 'A-'], [3, 'B'], [2, 'C'], [1, 'D']] as [$min, $l]) if ($gpa >= $min) { $letter = $l; break; }
    return ['subjects' => array_values($subjects), 'gpa' => number_format($gpa, 2), 'letter' => $letter, 'passed' => $main > 0 && !$failed, 'failed' => $failed];
}

/** Marks of one student in one exam, or null unless the college has released them. */
function released_result(array $student, int $examId): ?array {
    if (!q('SELECT 1 FROM exam_releases WHERE exam_id = ? AND program_id = ? AND is_released = 1', [$examId, $student['program_id']])->fetch()) return null;
    $marks = q('SELECT subject_name, paper, mark, full_marks FROM exam_marks WHERE exam_id = ? AND student_id = ? AND is_published = 1 ORDER BY subject_name, paper', [$examId, $student['id']])->fetchAll();
    return $marks ? compute_result($marks, (string)$student['fourth_subject']) : null;
}

/** Does this student take the subject? Compulsory, chosen elective, or 4th subject. */
function takes_subject(array $student, string $subject, array $program): bool {
    $en   = fn(string $s) => trim(preg_replace('/\s*\(.*?\)\s*/u', '', $s));
    $sub  = $en($subject);
    if (in_array($sub, array_map($en, json_decode($program['compulsory_subjects'] ?? '[]', true) ?: []), true)) return true;
    if ($sub === $en((string)$student['fourth_subject'])) return true;
    $opt  = array_filter(array_map($en, explode(',', (string)$student['optional_subject'])));
    return !$opt || in_array($sub, $opt, true);   // no electives recorded yet: do not hide the student
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $check = function (bool $ok, string $what) { if (!$ok) { fwrite(STDERR, "FAILED: $what\n"); exit(1); } };
    $m = fn($s, $v, $p = '', $f = 100) => ['subject_name' => $s, 'mark' => $v, 'paper' => $p, 'full_marks' => $f];
    $base = [$m('Bangla (বাংলা)', 85), $m('English', 72), $m('ICT', 88), $m('Physics', 71), $m('Chemistry', 82), $m('Biology', 74)];
    $check(compute_result([...$base, $m('Higher Mathematics (উচ্চতর গণিত)', 83)], 'Higher Mathematics')['gpa'] === '5.00', 'worked example from pmdc.md section 11');
    $check(compute_result($base)['gpa'] === '4.50', 'no 4th subject');
    $r = compute_result([...$base, $m('Higher Mathematics', 10)], 'Higher Mathematics');
    $check($r['passed'] && $r['gpa'] === '4.50', 'failing the 4th subject does not fail or lower the result');
    $check(compute_result([...$base, $m('Logic', 32)])['gpa'] === '0.00', 'failing a main subject fails the exam');
    $check(!compute_result([$m('Bangla', null)])['passed'], 'absent in a main subject fails');
    $check(compute_result([$m('Bangla', 70, '1st'), $m('Bangla', 90, '2nd')])['subjects'][0]['letter'] === 'A+', 'papers combine');
    $check(grade_for(79.99)[0] === 'A' && grade_for(33)[0] === 'D' && grade_for(32.99)[0] === 'F', 'grade boundaries');
    $p = ['compulsory_subjects' => '["Bangla (বাংলা)"]'];
    $s = ['optional_subject' => 'Physics,Chemistry', 'fourth_subject' => 'Biology'];
    $check(takes_subject($s, 'Bangla (বাংলা)', $p) && takes_subject($s, 'Physics (পদার্থ বিজ্ঞান)', $p) && takes_subject($s, 'Biology', $p) && !takes_subject($s, 'Logic', $p), 'subject choice');
    echo "grading: all checks passed\n";
}
