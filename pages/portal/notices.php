<?php
/** Notices for teachers and students (same page, different audience). */
require_once __DIR__ . '/../../includes/session_check.php';
require_once __DIR__ . '/shell.php';
portal_open('Notices', 'notices', 'From the college office.');
$n = notices_for($user['role']);
if (!$n) echo '<div class="p-card">' . empty_note('No notices yet.') . '</div>';
foreach ($n as $x): ?>
<article class="p-card" id="n<?= $x['id'] ?>"><h2><?= h($x['title']) ?></h2><p class="p-text"><?= h($x['body']) ?></p><small><?= fdate($x['date'], 'j F Y') ?><?= $x['audience'] !== 'public' ? ' ' . badge($x['audience'] === 'students' ? 'For students' : 'For teachers', 'info') : '' ?></small><?php if ($x['audience'] === 'public'): ?> <a class="p-link" href="<?= BASE_URL ?>/announcement/<?= $x['id'] ?>">Open notice</a><?php endif; ?></article>
<?php endforeach; portal_close();
