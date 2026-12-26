<?php
/** Fees: charge a class or one student, record payments, print receipts. Money is received at the office, not online. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/papers.php';
const PAY_METHODS = ['Cash', 'Bank', 'bKash', 'Nagad', 'Rocket'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action'); $id = (int)post('id');
    if ($act === 'charge') {
        $amt = post('amount'); $roll = post('roll'); [$p, $y] = array_pad(explode('|', post('class')), 2, '');
        $ids = $roll !== '' ? q('SELECT id FROM students WHERE roll = ?', [$roll])->fetchAll(PDO::FETCH_COLUMN) : q('SELECT id FROM students WHERE program_id = ? AND year = ?', [$p, $y])->fetchAll(PDO::FETCH_COLUMN);
        $err = post('title') === '' || !is_numeric($amt) || $amt <= 0 || $amt > 1000000 || !valid_date(post('due')) ? 'Enter a title, an amount and a due date.' : (!$ids ? 'No student matches that class or roll.' : (count($ids) > 1 && $roll !== '' ? 'More than one student has that roll. Correct their records first.' : ''));
        if (!$err) {
            db()->beginTransaction(); $n = 0;
            foreach ($ids as $s) $n += q('INSERT IGNORE INTO fees (student_id, title, amount, due_date) VALUES (?,?,?,?)', [$s, post('title', 150), round((float)$amt, 2), post('due')])->rowCount();
            audit('fee charged', post('title') . " x $n"); db()->commit();
            flash("Fee added for $n student" . ($n === 1 ? '' : 's') . '.' . ($n < count($ids) ? ' ' . (count($ids) - $n) . ' already had it.' : ''));
        } else flash($err, 'error');
    } elseif ($act === 'pay') {
        $m = post('method'); $d = post('paid_at');
        if (!in_array($m, PAY_METHODS, true) || !valid_date($d) || $d > date('Y-m-d')) flash('Choose a method and a date that is not in the future.', 'error');
        elseif (q('UPDATE fees SET paid_at = ?, method = ?, reference = ?, received_by = ? WHERE id = ? AND paid_at IS NULL', [$d, $m, post('reference', 80), $user['id'], $id])->rowCount()) { audit('payment recorded', "receipt $id"); flash('Payment recorded.'); go("admin/fees?receipt=$id"); }
    } elseif ($act === 'undo') { if (q("UPDATE fees SET paid_at = NULL, method = '', reference = '', received_by = NULL WHERE id = ? AND paid_at IS NOT NULL", [$id])->rowCount()) { audit('payment cancelled', "receipt $id"); flash('Payment cancelled. The fee is unpaid again.'); } }
    elseif ($act === 'delete') { if (q('DELETE FROM fees WHERE id = ? AND paid_at IS NULL', [$id])->rowCount()) { audit('fee deleted', "fee $id"); flash('Fee deleted.'); } else flash('A paid fee cannot be deleted.', 'error'); }
    go('admin/fees' . (post('back') !== '' ? '?q=' . urlencode(post('back')) : ''));
}
if ($r = q('SELECT * FROM fees WHERE id = ?', [(int)get('receipt')])->fetch()) {
    $s = q('SELECT * FROM students WHERE id = ?', [$r['student_id']])->fetch(); $q = h(urlencode($s['roll'] ?? ''));
    portal_open($r['paid_at'] ? 'Receipt' : 'Record payment', 'fees', '', "<a class=\"p-btn is-plain\" href=\"?q=$q\">Back</a>" . ($r['paid_at'] ? '<button class="p-btn" type="button" data-print>Print</button>' : ''));
    if ($r['paid_at']) { receipt($s, $r); echo '<form class="no-print" method="post" data-confirm="Cancel this payment? The fee becomes unpaid again."><input type="hidden" name="action" value="undo"><input type="hidden" name="id" value="' . $r['id'] . '"><button class="p-btn is-danger is-small" type="submit">Cancel this payment</button></form>'; }
    else { ?><form class="p-card p-form p-narrow" method="post"><h2 style="margin:0"><?= h($r['title']) ?>, ৳<?= number_format((float)$r['amount'], 2) ?></h2><p style="margin:0"><?= h($s['name']) ?>, roll <?= h($s['roll']) ?></p><input type="hidden" name="action" value="pay"><input type="hidden" name="id" value="<?= $r['id'] ?>"><div class="p-row"><?= field('Paid by', 'method', array_combine(PAY_METHODS, PAY_METHODS)) ?><?= field('Date', 'paid_at', 'date', date('Y-m-d'), 'required max="' . date('Y-m-d') . '"') ?></div><?= field('Transaction or slip number', 'reference', 'text', '', 'maxlength="80"') ?><button class="p-btn" type="submit">Record payment</button></form><?php }
    portal_close(); exit;
}
[$show, $find] = [get('show'), get('q')]; $w = ['1']; $p = [];
if ($show === 'unpaid') $w[] = 'f.paid_at IS NULL'; elseif ($show === 'overdue') $w[] = 'f.paid_at IS NULL AND f.due_date < CURDATE()'; elseif ($show === 'paid') $w[] = 'f.paid_at IS NOT NULL';
if ($find !== '') { $w[] = '(s.roll = ? OR s.name LIKE ? OR f.title LIKE ?)'; $l = '%' . addcslashes($find, '%_\\') . '%'; array_push($p, $find, $l, $l); }
$sql = ' FROM fees f JOIN students s ON s.id = f.student_id WHERE ' . implode(' AND ', $w);
$rows = q('SELECT f.*, s.name, s.roll' . $sql . ' ORDER BY f.paid_at IS NOT NULL, f.due_date, LENGTH(s.roll), s.roll LIMIT ' . (get('csv') ? 20000 : 300), $p)->fetchAll();
if (get('csv')) csv_out('fees', ['Receipt', 'Roll', 'Name', 'Fee', 'Amount', 'Due', 'Paid', 'Method', 'Reference'], array_map(fn($r) => [$r['id'], $r['roll'], $r['name'], $r['title'], $r['amount'], $r['due_date'], $r['paid_at'], $r['method'], $r['reference']], $rows));
$sum = q('SELECT COALESCE(SUM(IF(f.paid_at IS NULL, f.amount, 0)),0) owed, COALESCE(SUM(IF(f.paid_at IS NULL AND f.due_date < CURDATE(), f.amount, 0)),0) late, COALESCE(SUM(IF(f.paid_at IS NOT NULL, f.amount, 0)),0) paid' . $sql, $p)->fetch();
portal_open('Fees', 'fees', 'Add fees and record payments taken at the office.'); ?>
<div class="p-stats"><div class="p-stat"><b>৳<?= number_format((float)$sum['paid']) ?></b><span>Received</span></div><div class="p-stat"><b>৳<?= number_format((float)$sum['owed']) ?></b><span>Unpaid</span></div><div class="p-stat"><b>৳<?= number_format((float)$sum['late']) ?></b><span>Overdue</span></div></div>
<details class="p-card"><summary class="p-link">Add a fee</summary><form class="p-form" method="post" style="margin-top:16px"><input type="hidden" name="action" value="charge"><div class="p-row"><?= field('What for', 'title', 'text', '', 'required maxlength="150" placeholder="January tuition"') ?><?= field('Amount (৳)', 'amount', 'number', '', 'required min="1" max="1000000" step="0.01"') ?><?= field('Due date', 'due', 'date', '', 'required') ?></div><div class="p-row"><?= field('Whole class', 'class', year_options()) ?><?= field('Or one student, by roll', 'roll', 'text', '', 'maxlength="50"', 'Fill this in to charge only one student.') ?></div><button class="p-btn" type="submit">Add fee</button></form></details>
<div class="p-card"><form class="p-filter" method="get"><?= field('Show', 'show', ['' => 'All', 'unpaid' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid'], $show, 'data-autosubmit') ?><?= field('Roll, name or fee', 'q', 'search', $find) ?><button class="p-btn is-plain" type="submit">Search</button><button class="p-btn is-plain" type="submit" name="csv" value="1">Download CSV</button></form>
<?php if (!$rows) echo empty_note('No fees to show.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Student</th><th>Fee</th><th class="num">Amount</th><th>Due</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= h($r['name']) ?><small>Roll <?= h($r['roll']) ?></small></td><td><?= h($r['title']) ?></td><td class="num"><?= number_format((float)$r['amount'], 2) ?></td><td><?= fdate($r['due_date']) ?></td><td><?= $r['paid_at'] ? badge('Paid ' . fdate($r['paid_at']), 'ok') : ($r['due_date'] < date('Y-m-d') ? badge('Overdue', 'bad') : badge('Unpaid', 'warn')) ?></td><td class="num"><a class="p-btn is-small <?= $r['paid_at'] ? 'is-plain' : '' ?>" href="?receipt=<?= $r['id'] ?>"><?= $r['paid_at'] ? 'Receipt' : 'Record payment' ?></a> <?= $r['paid_at'] ? '' : delete_button((int)$r['id'], 'this fee') ?></td></tr><?php endforeach; ?></tbody></table></div><?php if (count($rows) === 300) echo empty_note('Showing the first 300. Search or download the CSV for the rest.'); } ?></div>
<?php portal_close();
