<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
$s = current_student();
$group = function (string $title, array $f) use (&$s) { echo '<section class="p-card"><h2>' . $title . '</h2><dl class="p-facts" style="margin:0">'; foreach ($f as $l => $k) echo '<div><dt>' . $l . '</dt><dd>' . h($s[$k] ?: '—') . '</dd></div>'; echo '</dl></section>'; };
$s['class'] = class_label($s['program_id'], $s['year'], (string)$s['section']); $s['born'] = fdate($s['dob'], 'j F Y');
portal_open('Profile', 'profile', 'To correct anything here, contact the college office.');
if ($s['photo_url']): ?><p><img class="p-photo" src="<?= BASE_URL ?>/file?student=<?= h(urlencode($s['id'])) ?>" alt="Your photo"></p><?php endif;
$group('Academic', ['Name' => 'name', 'Class' => 'class', 'Class roll' => 'roll', 'Registration no.' => 'regno', 'Session' => 'session', 'Chosen subjects' => 'optional_subject', '4th subject' => 'fourth_subject', 'Previous institution' => 'institution']);
$group('Personal', ['Date of birth' => 'born', 'Blood group' => 'blood_group', 'Religion' => 'religion', 'Phone' => 'phone', 'Email' => 'email', 'Present address' => 'present_addr', 'Permanent address' => 'permanent_addr']);
$group('Family', ["Father's name" => 'father_name', "Father's phone" => 'father_phone', "Mother's name" => 'mother_name', "Mother's phone" => 'mother_phone', 'Guardian' => 'guardian_name', "Guardian's phone" => 'guardian_phone']);
portal_close();
