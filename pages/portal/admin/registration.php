<?php
/** Admissions: review applications, enrol approved applicants, open and close the form. */
require_once __DIR__ . '/../../../includes/session_check.php';
require_once __DIR__ . '/../../../includes/registration-data.php';
require_once __DIR__ . '/../shell.php';
$type = get('type') === 'degree' ? 'degree' : 'hsc';
$slug = $type === 'degree' ? 'registration-degree' : 'registration';
$label = $type === 'degree' ? 'Degree applications' : 'HSC applications';
$tone = ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'bad'];
$ref = get('ref'); $r = $ref ? reg_get($ref) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action');
    if ($act === 'settings') {
        $v = ['status' => post('status') === 'open' ? 'open' : 'closed', 'session' => post('session'), 'fee' => (float)post('fee'), 'open_date' => post('open_date'), 'close_date' => post('close_date'), 'bkash' => post('bkash'), 'nagad' => post('nagad'), 'rocket' => post('rocket')];
        $err = !preg_match('/^(20\d\d)-(20\d\d)$/', $v['session'], $m) || (int)$m[2] !== (int)$m[1] + 1 ? 'Write the session like 2026-2027.' : '';
        foreach (['open_date', 'close_date'] as $k) if ($v[$k] !== '' && !valid_date($v[$k])) $err = 'Check the dates.';
        foreach (['bkash', 'nagad', 'rocket'] as $k) if ($v[$k] !== '' && !preg_match('/^01[3-9]\d{8}\d?$/', $v[$k])) $err = 'Payment numbers must be 11 digits, starting with 01.';
        if ($v['status'] === 'open' && $v['bkash'] . $v['nagad'] . $v['rocket'] === '') $err = 'Add at least one payment number before opening admission.';
        if (!$err) { reg_settings_save($type, $v); audit('admission settings changed', "$type {$v['status']}"); }
        flash($err ?: 'Admission settings saved.', $err ? 'error' : 'ok'); go("admin/$slug?settings=1");
    }
    if (!$r) go("admin/$slug");
    if ($act === 'note') { q('UPDATE registrations SET admin_note = ? WHERE id = ?', [post('note', 2000), $r['id']]); flash('Note saved.'); }
    elseif ($act === 'reject' && $r['status'] === 'pending') {
        if (post('reason') === '') flash('Write a reason. The applicant will see it.', 'error');
        else { q("UPDATE registrations SET status = 'rejected', rejection_reason = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?", [post('reason', 1000), $user['name'], $r['id']]); audit('application rejected', $ref); flash('Application rejected.'); }
    } elseif ($act === 'approve') {
        $roll = post('roll', 20);
        if ($roll !== '' && (!preg_match('/^\d{3,12}$/', $roll) || q('SELECT 1 FROM students WHERE roll = ?', [$roll])->fetch())) { flash('That roll is already used or is not a number.', 'error'); go("admin/$slug?ref=" . urlencode($ref)); }
        db()->beginTransaction();
        // Only one click wins, even if two people approve at once
        if (q("UPDATE registrations SET status = 'approved', reviewed_at = NOW(), reviewed_by = ? WHERE id = ? AND status = 'pending'", [$user['name'], $r['id']])->rowCount()) {
            [$sid, $roll] = reg_enroll($r, strtoupper(post('section', 10)) ?: 'A', $roll);
            $pw = create_login($roll, 'student', $r['personal_data']['full_name_en'], $sid);
            audit('application approved', "$ref, roll $roll");
            db()->commit();
            $_SESSION['slips'] = [[$r['personal_data']['full_name_en'], $roll, $pw]];
            flash("Approved and enrolled with roll $roll.");
            go('admin/accounts?slips=1');
        }
        db()->rollBack();
    }
    go("admin/$slug?ref=" . urlencode($ref));
}
if ($r) {
    $p = $r['personal_data']; $a = $r['academic_data'];
    portal_open($p['full_name_en'] ?? $ref, $slug, "$ref, sent " . fdate($r['submitted_at'], 'j M Y, g:i A') . '.', '<a class="p-btn is-plain" href="' . BASE_URL . "/admin/$slug\">Back to list</a><button class=\"p-btn is-plain\" type=\"button\" data-print>Print</button>"); ?>
    <div class="p-grid"><section class="p-card"><h2>Decision <?= badge(ucfirst($r['status']), $tone[$r['status']]) ?></h2>
    <?php if ($r['status'] === 'pending'): ?>
        <form class="p-form" method="post" data-confirm="Approve and enrol this applicant?"><input type="hidden" name="action" value="approve"><div class="p-row"><?= field('Section', 'section', 'text', 'A', 'maxlength="10"') ?><?= field('Class roll', 'roll', 'text', '', 'inputmode="numeric" maxlength="12" placeholder="Automatic"') ?></div><button class="p-btn" type="submit">Approve and enrol</button></form><hr style="border:0;border-top:1px solid #dfe2ea;margin:18px 0">
        <form class="p-form" method="post"><input type="hidden" name="action" value="reject"><?= field('Reason for rejecting', 'reason', 'text', '', 'required maxlength="1000"', 'The applicant sees this when she checks her status.') ?><button class="p-btn is-danger" type="submit">Reject</button></form>
    <?php else: ?><p>By <?= h($r['reviewed_by']) ?>, <?= fdate($r['reviewed_at'], 'j M Y, g:i A') ?>.</p><?php if ($r['rejection_reason']): ?><p class="p-text"><?= h($r['rejection_reason']) ?></p><?php endif; endif; ?></section>
    <section class="p-card"><h2>Payment to check</h2><dl class="p-facts"><div><dt>Method</dt><dd><?= h($r['payment_method']) ?></dd></div><div><dt>Transaction ID</dt><dd><?= h($r['transaction_id']) ?></dd></div><div><dt>Amount</dt><dd>৳<?= number_format((float)$r['amount_paid'], 2) ?></dd></div><div><dt>Date</dt><dd><?= fdate($r['payment_date']) ?></dd></div></dl>
        <h2>Documents</h2><ul class="p-list"><?php foreach (['photo' => 'photo_path', 'certificate' => 'certificate_path', 'birth_cert' => 'birth_cert_path'] as $k => $c): ?><li><?php if ($r[$c]): ?><a href="<?= BASE_URL ?>/file?reg=<?= h(urlencode($ref)) ?>&amp;doc=<?= $k ?>" target="_blank" rel="noopener"><?= ['photo' => 'Photo', 'certificate' => 'Certificate or marksheet', 'birth_cert' => 'Birth certificate'][$k] ?></a><?php else: ?><?= ucfirst(str_replace('_', ' ', $k)) ?> not provided<?php endif; ?></li><?php endforeach; ?></ul></section></div>
    <?php foreach (reg_fields($type) as $part => $fs): $d = $part === 'personal' ? $p : $a; ?><section class="p-card"><h2><?= ucfirst($part) ?></h2><dl class="p-facts" style="margin:0"><?php foreach ($fs as $k => [$l]): ?><div><dt><?= h($l) ?></dt><dd><?= h(($d[$k] ?? '') ?: '—') ?></dd></div><?php endforeach; if ($part === 'academic' && $type === 'hsc'): ?><div><dt>Electives</dt><dd><?= h(implode(', ', array_map('subject_en', (array)($a['optional_subjects'] ?? []))) ?: '—') ?></dd></div><div><dt>4th subject</dt><dd><?= h(subject_en((string)($a['fourth_subject'] ?? '')) ?: '—') ?></dd></div><?php endif; ?></dl></section><?php endforeach; ?>
    <form class="p-card p-form no-print" method="post"><input type="hidden" name="action" value="note"><?= field('Office note', 'note', 'textarea', (string)$r['admin_note'], 'maxlength="2000"', 'Only administrators see this.') ?><button class="p-btn is-plain" type="submit">Save note</button></form>
    <?php portal_close(); exit;
}
if (get('settings')) {
    $s = reg_settings_get()[$type]; $now = reg_get_status($type)['state'];
    portal_open("Admission settings", $slug, $type === 'hsc' ? 'For the HSC form.' : 'For the degree form.', '<a class="p-btn is-plain" href="' . BASE_URL . "/admin/$slug\">Back to applications</a>"); ?>
    <form class="p-card p-form p-narrow" method="post"><h2 style="margin:0">Right now the form is <?= ['open' => badge('Open', 'ok'), 'closed' => badge('Closed', 'bad'), 'not_open_yet' => badge('Opening soon', 'warn')][$now] ?></h2><input type="hidden" name="action" value="settings">
        <div class="p-row"><?= field('Admission', 'status', ['closed' => 'Closed', 'open' => 'Open, within the dates below'], $s['status']) ?><?= field('Session', 'session', 'text', $s['session'], 'required pattern="20\d\d-20\d\d"') ?><?= field('Fee (৳)', 'fee', 'number', (string)$s['fee'], 'required min="0" step="1"') ?></div>
        <div class="p-row"><?= field('Opens on', 'open_date', 'date', $s['open_date']) ?><?= field('Closes on', 'close_date', 'date', $s['close_date']) ?></div>
        <div class="p-row"><?php foreach (['bkash' => 'bKash number', 'nagad' => 'Nagad number', 'rocket' => 'Rocket number'] as $k => $l) echo field($l, $k, 'tel', str_contains((string)$s[$k], 'X') ? '' : (string)$s[$k], 'maxlength="12" placeholder="01"'); ?></div><p class="p-empty" style="padding:0">Only the numbers you fill in are shown to applicants.</p><button class="p-btn" type="submit">Save</button></form>
    <?php portal_close(); exit;
}
$st = isset($tone[get('status')]) ? get('status') : ''; $find = get('q'); $ses = get('session');
$w = ['program_type = ?']; $par = [$type];
if ($ses !== '') { $w[] = 'session = ?'; $par[] = $ses; }
if ($find !== '') { $like = '%' . addcslashes($find, '%_\\') . '%'; $w[] = "(ref_number LIKE ? OR transaction_id LIKE ? OR JSON_VALUE(personal_data, '$.full_name_en') LIKE ? OR JSON_VALUE(personal_data, '$.guardian_phone') LIKE ?)"; array_push($par, $like, $like, $like, $like); }
$count = q('SELECT status, COUNT(*) FROM registrations WHERE ' . implode(' AND ', $w) . ' GROUP BY status', $par)->fetchAll(PDO::FETCH_KEY_PAIR);
if ($st) { $w[] = 'status = ?'; $par[] = $st; }
$rows = q('SELECT * FROM registrations WHERE ' . implode(' AND ', $w) . " ORDER BY status = 'pending' DESC, id DESC LIMIT " . (get('csv') ? 10000 : 300), $par)->fetchAll();
foreach ($rows as &$x) { $x['p'] = json_decode($x['personal_data'], true); $x['a'] = json_decode($x['academic_data'], true); $x['want'] = $x['a']['desired_group'] ?? $x['a']['desired_program'] ?? ''; $x['gpa'] = $x['a']['ssc_gpa'] ?? $x['a']['hsc_gpa'] ?? ''; } unset($x);
if (get('csv')) csv_out($slug, ['Reference', 'Name', 'Programme', 'GPA', 'Guardian phone', 'Email', 'Paid by', 'Transaction', 'Amount', 'Status', 'Sent'], array_map(fn($x) => [$x['ref_number'], $x['p']['full_name_en'] ?? '', $x['want'], $x['gpa'], $x['p']['guardian_phone'] ?? '', $x['p']['email'] ?? '', $x['payment_method'], $x['transaction_id'], $x['amount_paid'], $x['status'], $x['submitted_at']], $rows));
$sessions = q('SELECT DISTINCT session FROM registrations WHERE program_type = ? ORDER BY session DESC', [$type])->fetchAll(PDO::FETCH_COLUMN);
portal_open($label, $slug, 'Approving an application enrols the student and creates her login.', '<a class="p-btn is-plain" href="' . BASE_URL . "/admin/$slug?settings=1\">Admission settings</a>"); ?>
<div class="p-stats"><?php foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $l): ?><a class="p-stat" href="?status=<?= $k ?>"><b><?= $count[$k] ?? 0 ?></b><span><?= $l ?></span></a><?php endforeach; ?></div>
<div class="p-card"><form class="p-filter" method="get"><?= field('Status', 'status', ['' => 'All', 'pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'], $st, 'data-autosubmit') ?><?= field('Session', 'session', ['' => 'All sessions'] + array_combine($sessions, $sessions), $ses, 'data-autosubmit') ?><?= field('Name, reference, phone or transaction', 'q', 'search', $find) ?><button class="p-btn is-plain" type="submit">Search</button><button class="p-btn is-plain" type="submit" name="csv" value="1">Download CSV</button></form>
<?php if (!$rows) echo empty_note('No applications to show.'); else { ?><div class="p-scroll"><table class="p-table"><thead><tr><th>Applicant</th><th>Wants</th><th class="num">GPA</th><th>Payment</th><th>Sent</th><th>Status</th></tr></thead><tbody><?php foreach ($rows as $x): ?><tr><td><a class="p-link" href="?ref=<?= h(urlencode($x['ref_number'])) ?>"><?= h($x['p']['full_name_en'] ?? '—') ?></a><small><?= h($x['ref_number']) ?></small></td><td><?= h($x['want']) ?></td><td class="num"><?= h($x['gpa']) ?></td><td><?= h($x['payment_method']) ?><small><?= h($x['transaction_id']) ?></small></td><td><?= fdate($x['submitted_at']) ?></td><td><?= badge(ucfirst($x['status']), $tone[$x['status']]) ?></td></tr><?php endforeach; ?></tbody></table></div><?php } ?></div>
<?php portal_close();
