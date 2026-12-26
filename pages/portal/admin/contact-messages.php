<?php
/** Messages from the website contact form. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../shell.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id');
    if (post('action') === 'delete') { q('DELETE FROM contact_messages WHERE id = ?', [$id]); flash('Message deleted.'); }
    if (post('action') === 'read') q('UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?', [$id]);
    go('admin/contact-messages');
}
$rows = q('SELECT * FROM contact_messages ORDER BY is_read, id DESC LIMIT 200')->fetchAll();
portal_open('Messages', 'contact-messages', 'Sent from the contact page.');
if (!$rows) echo '<div class="p-card">' . empty_note('No messages.') . '</div>';
foreach ($rows as $r): ?>
<article class="p-card"><h2><?= h($r['subject']) ?> <?= $r['is_read'] ? '' : badge('New', 'info') ?></h2><p><strong><?= h($r['name']) ?></strong>, <a class="p-link" href="mailto:<?= h($r['email']) ?>?subject=<?= h(rawurlencode('Re: ' . $r['subject'])) ?>"><?= h($r['email']) ?></a><?= $r['phone'] ? ', <a class="p-link" href="tel:' . h($r['phone']) . '">' . h($r['phone']) . '</a>' : '' ?>, <?= fdate($r['created_at'], 'j M Y, g:i A') ?></p><p class="p-text"><?= h($r['message']) ?></p>
<form method="post" class="p-inline"><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="p-btn is-plain is-small" type="submit"><?= $r['is_read'] ? 'Mark as new' : 'Mark as read' ?></button></form> <?= delete_button((int)$r['id'], 'this message') ?></article>
<?php endforeach; portal_close();
