<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/papers.php';
$s = current_student();
$prog = q('SELECT * FROM academics_programs WHERE id = ?', [$s['program_id']])->fetch() ?: [];
$rows = array_filter(routine_rows("r.program_id = ? AND r.year = ? AND r.section IN ('', ?)", [$s['program_id'], $s['year'], (string)$s['section']]), fn($r) => takes_subject($s, $r['subject'], $prog));
portal_open('Class routine', 'routine', 'Only the subjects you take are shown.', '<button class="p-btn is-plain" type="button" data-print>Print</button>');
$rows ? routine_view($rows) : print('<div class="p-card">' . empty_note('The routine for your class has not been published yet.') . '</div>');
portal_close();
