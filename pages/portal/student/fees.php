<?php
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/papers.php';
$s = current_student();
$rows = q('SELECT * FROM fees WHERE student_id = ? ORDER BY paid_at IS NOT NULL, due_date', [$s['id']])->fetchAll();
if (($r = array_column($rows, null, 'id')[(int)get('receipt')] ?? null) && $r['paid_at']) { portal_open('Receipt', 'fees', '', '<a class="p-btn is-plain" href="' . BASE_URL . '/student/fees">Back</a><button class="p-btn" type="button" data-print>Print</button>'); receipt($s, $r); portal_close(); exit; }
$owed = array_sum(array_map(fn($r) => $r['paid_at'] ? 0 : (float)$r['amount'], $rows));
portal_open('Fees', 'fees', 'Pay at the college accounts office. Your receipt appears here once the payment is recorded.'); ?>
<div class="p-stats"><div class="p-stat"><b>৳<?= number_format($owed) ?></b><span>To pay</span></div><div class="p-stat"><b>৳<?= number_format(array_sum(array_column($rows, 'amount')) - $owed) ?></b><span>Paid</span></div></div>
<div class="p-card"><?php if (!$rows) echo empty_note('No fees have been added to your account.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Fee</th><th class="num">Amount</th><th>Due</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= h($r['title']) ?></td><td class="num">৳<?= number_format((float)$r['amount'], 2) ?></td><td><?= fdate($r['due_date']) ?></td><td><?= $r['paid_at'] ? badge('Paid ' . fdate($r['paid_at']), 'ok') . ' <a class="p-link" href="?receipt=' . $r['id'] . '">Receipt</a>' : ($r['due_date'] < date('Y-m-d') ? badge('Overdue', 'bad') : badge('Unpaid', 'warn')) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php } ?></div>
<?php portal_close();
