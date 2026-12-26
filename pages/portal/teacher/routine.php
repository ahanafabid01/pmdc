<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$rows = routine_rows('r.teacher_user_id = ?', [$user['id']]);
portal_open('My routine', 'routine', 'Your classes for the week.', '<button class="p-btn is-plain" type="button" data-print>Print</button>');
$rows ? routine_view($rows, true) : print('<div class="p-card">' . empty_note('No classes are scheduled for you yet.') . '</div>');
portal_close();
