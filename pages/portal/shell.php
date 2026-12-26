<?php
/**
 * Shared portal frame (sidebar + top bar) for admin, teacher and student pages.
 * Existing pages:  <?php portal_nav('students'); ?>   inside their own <body>
 * New pages:       portal_open('Fees', 'fees');  …content…  portal_close();
 */
const PORTAL_NAV = [
    'admin' => [
        'Overview'   => [['', 'Dashboard', 'fa-th-large']],
        'People'     => [['students', 'Students', 'fa-user-graduate'], ['staff', 'Teachers & staff', 'fa-chalkboard-teacher'], ['assign-teachers', 'Assign teachers', 'fa-tasks'], ['accounts', 'Login accounts', 'fa-key']],
        'Admissions' => [['registration', 'HSC applications', 'fa-file-alt'], ['registration-degree', 'Degree applications', 'fa-university']],
        'Academics'  => [['academics', 'Programmes', 'fa-book-open'], ['routine', 'Class routine', 'fa-clock'], ['attendance', 'Attendance', 'fa-clipboard-check'], ['leave', 'Leave requests', 'fa-calendar-minus'], ['exams', 'Exams', 'fa-pen-alt'], ['results', 'Results', 'fa-graduation-cap'], ['calendar', 'Academic calendar', 'fa-calendar-alt']],
        'Office'     => [['fees', 'Fees', 'fa-receipt'], ['announcement', 'Notices', 'fa-bullhorn'], ['contact-messages', 'Messages', 'fa-envelope'], ['gallery', 'Gallery', 'fa-images'], ['settings', 'Settings', 'fa-cog']],
    ],
    'teacher' => [
        'Teaching' => [['', 'Dashboard', 'fa-th-large'], ['routine', 'My routine', 'fa-clock'], ['attendance', 'Attendance', 'fa-clipboard-check'], ['materials', 'Materials & assignments', 'fa-folder-open'], ['grades', 'Marks entry', 'fa-graduation-cap'], ['notices', 'Notices', 'fa-bullhorn']],
    ],
    'student' => [
        'My studies' => [['', 'Dashboard', 'fa-th-large'], ['routine', 'Class routine', 'fa-clock'], ['materials', 'Materials & assignments', 'fa-folder-open'], ['attendance', 'Attendance', 'fa-clipboard-check'], ['exams', 'Exams & results', 'fa-graduation-cap']],
        'My account' => [['fees', 'Fees', 'fa-receipt'], ['leave', 'Leave application', 'fa-calendar-minus'], ['notices', 'Notices', 'fa-bullhorn'], ['profile', 'Profile', 'fa-id-card']],
    ],
];
const ROLE_LABELS = ['admin' => 'Administration', 'teacher' => 'Teacher portal', 'student' => 'Student portal'];

function name_initials(string $name): string {
    $w = preg_split('/\s+/u', trim($name)) ?: [''];
    return mb_strtoupper(mb_substr($w[0], 0, 1) . (count($w) > 1 ? mb_substr(end($w), 0, 1) : ''));
}

function portal_nav(string $active): void {
    $u = current_user();
    $role = $u['role'];
    $base = BASE_URL . '/' . $role;
    ?>
    <link rel="stylesheet" href="<?= asset('styles/papers.css') ?>">
    <link rel="stylesheet" href="<?= asset('pages/portal/css/portal.css') ?>">
    <a class="skip-link" href="#portalContent">Skip to content</a>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <aside class="sidebar" id="sidebar">
        <div class="ps-brand">
            <img src="<?= asset('images/flower.svg') ?>" alt="" width="32" height="32">
            <span><strong>Phulpur Mohila</strong><small><?= h(ROLE_LABELS[$role]) ?></small></span>
            <button class="ps-close" id="closeSidebar" type="button" aria-label="Close menu"><i class="fas fa-times"></i></button>
        </div>
        <nav class="ps-nav" aria-label="Portal">
            <?php foreach (PORTAL_NAV[$role] as $group => $items): ?>
                <p class="ps-group"><?= h($group) ?></p>
                <?php foreach ($items as [$slug, $label, $icon]): $on = $slug === $active; ?>
                    <a href="<?= $base . ($slug ? "/$slug" : '') ?>" class="ps-link<?= $on ? ' is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>><i class="fas <?= $icon ?>" aria-hidden="true"></i><span><?= h($label) ?></span></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <a class="ps-link ps-site" href="<?= BASE_URL ?>/"><i class="fas fa-external-link-alt" aria-hidden="true"></i><span>College website</span></a>
    </aside>
    <?php
}

function portal_topbar(string $title): void {
    $u = current_user(); ?>
    <header class="top-header pt-bar">
        <button class="menu-toggle pt-menu" id="menuToggle" type="button" aria-label="Open menu"><i class="fas fa-bars"></i></button>
        <span class="pt-title"><?= h($title) ?></span>
        <div class="pt-right">
            <a class="pt-user" href="<?= BASE_URL ?>/account" title="My account and password">
                <span class="pt-avatar" id="sidebarAvatar"><?= h(name_initials($u['name'])) ?></span>
                <span class="pt-name"><?= h($u['name']) ?></span>
            </a>
            <form method="post" action="<?= BASE_URL ?>/logout"><button class="pt-logout" type="submit"><i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>Sign out</span></button></form>
        </div>
    </header>
    <span id="portalContent" tabindex="-1"></span>
    <script src="<?= asset('pages/portal/js/shell.js') ?>" defer></script>
    <?php
}

function portal_open(string $title, string $active, string $intro = '', string $actions = ''): void {
    $u = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= h($title) ?> | PMDC <?= h(ROLE_LABELS[$u['role']]) ?></title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600&family=Tiro+Bangla&display=swap" rel="stylesheet">
    <link rel="icon" href="<?= asset('images/flower.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="portal-page">
<?php portal_nav($active); ?>
<main class="main-content">
<?php portal_topbar($title); ?>
<div class="p-content">
    <div class="p-head"><div><h1><?= h($title) ?></h1><?php if ($intro): ?><p><?= h($intro) ?></p><?php endif; ?></div><div class="p-actions"><?= $actions ?></div></div>
    <?php foreach (take_flash() as [$type, $msg]): ?><div class="p-alert is-<?= $type ?>" role="status"><?= h($msg) ?></div><?php endforeach;
}

function portal_close(): void { ?>
</div></main>
</body></html><?php
}

/* ── One-time messages after a redirect ── */
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function go(string $path): never { header('Location: ' . BASE_URL . '/' . ltrim($path, '/'), true, 303); exit; }

/* ── Small form/table helpers ── */
function post(string $k, int $max = 255): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function valid_date(string $d): bool { $x = DateTime::createFromFormat('!Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function valid_time(string $t): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t); }
function options(array $opts, string $selected = '', ?string $blank = null): string {
    $o = $blank === null ? '' : '<option value="">' . h($blank) . '</option>';
    foreach ($opts as $v => $l) $o .= '<option value="' . h($v) . '"' . ((string)$v === $selected ? ' selected' : '') . '>' . h($l) . '</option>';
    return $o;
}
/** Labelled input. $type: any input type, 'textarea', or an array of options for a select. */
function field(string $label, string $name, string|array $type = 'text', string $value = '', string $attrs = '', string $hint = ''): string {
    $id = "f_$name";
    $c = is_array($type) ? "<select id=\"$id\" name=\"$name\" $attrs>" . options($type, $value) . '</select>'
       : ($type === 'textarea' ? "<textarea id=\"$id\" name=\"$name\" rows=\"4\" $attrs>" . h($value) . '</textarea>'
       : "<input id=\"$id\" type=\"$type\" name=\"$name\" value=\"" . h($value) . "\" $attrs>");
    return "<div class=\"p-field\"><label for=\"$id\">" . h($label) . "</label>$c" . ($hint ? '<small>' . h($hint) . '</small>' : '') . '</div>';
}
function delete_button(int $id, string $what, string $action = 'delete'): string {
    return '<form method="post" class="p-inline" data-confirm="Delete ' . h($what) . '? This cannot be undone."><input type="hidden" name="action" value="' . h($action) . '"><input type="hidden" name="id" value="' . $id . '"><button class="p-btn is-danger is-small" type="submit">Delete</button></form>';
}
function empty_note(string $msg): string { return '<p class="p-empty">' . h($msg) . '</p>'; }
function badge(string $text, string $tone = ''): string { return '<span class="p-badge ' . ($tone ? "is-$tone" : '') . '">' . h($text) . '</span>'; }
function fdate(?string $d, string $f = 'j M Y'): string { return $d ? date($f, strtotime($d)) : '—'; }

/* ── College vocabulary ── */
const YEARS = ['xi' => 'HSC 1st Year (XI)', 'xii' => 'HSC 2nd Year (XII)', '1st' => 'Degree 1st Year', '2nd' => 'Degree 2nd Year', '3rd' => 'Degree 3rd Year'];
const DAYS  = [6 => 'Saturday', 0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday'];
function programs(): array {
    static $p = null;
    return $p ??= array_column(q("SELECT id, CONCAT(IF(type='hsc','HSC ','Degree '), name) label FROM academics_programs ORDER BY type, name")->fetchAll(), 'label', 'id');
}
/** Does this year belong to this programme? */
function year_fits(string $program, string $year): bool {
    return isset(YEARS[$year], programs()[$program]) && str_starts_with($program, 'hsc') === in_array($year, ['xi', 'xii'], true);
}
/** "Physics (পদার্থ বিজ্ঞান)" → "Physics" */
function subject_en(string $s): string { return trim(preg_replace('/\s*\(.*?\)\s*/u', '', $s)); }
function current_student(): array {
    $s = q('SELECT * FROM students WHERE id = ?', [current_user()['student_id']])->fetch();
    if (!$s) { http_response_code(409); exit('Your login is not linked to a student record. Please contact the college office.'); }
    return $s;
}
/** Notices this role may read. */
function notices_for(string $role, int $limit = 50): array {
    $aud = ['public', $role . 's'];
    return q('SELECT id, title, body, date, audience, category_label FROM pmdc_announcements WHERE published = 1 AND date <= CURDATE() AND audience IN (?,?) ORDER BY date DESC, id DESC LIMIT ' . $limit, $aud)->fetchAll();
}

/* ── Classes, routine and teaching ── */
/** "hsc-science|xi|A" → label */
function class_label(string $program, string $year, string $section = ''): string {
    return (programs()[$program] ?? $program) . ', ' . (YEARS[$year] ?? 'Left college') . ($section !== '' ? ", Section $section" : '');
}
/** Every class that has students, keyed "program|year|section". Limited to a teacher's programmes when $teacher is given. */
function class_options(?int $teacher = null): array {
    $rows = q("SELECT DISTINCT program_id, year, UPPER(COALESCE(NULLIF(section,''),'A')) section FROM students WHERE program_id <> ''"
        . ($teacher ? ' AND program_id IN (SELECT program_id FROM teacher_assignments WHERE user_id = ?)' : '') . ' ORDER BY program_id, year, section', $teacher ? [$teacher] : [])->fetchAll();
    $o = [];
    foreach ($rows as $r) if (year_fits($r['program_id'], $r['year'])) $o["{$r['program_id']}|{$r['year']}|{$r['section']}"] = class_label($r['program_id'], $r['year'], $r['section']);
    return $o;
}
/** Programme + year pairs, whether or not students exist yet. */
function year_options(): array {
    $o = [];
    foreach (programs() as $id => $l) foreach (YEARS as $y => $yl) if (year_fits($id, $y)) $o["$id|$y"] = "$l, $yl";
    return $o;
}
function assignments_of(int $uid): array {
    return q('SELECT id, program_id, subject_name, paper FROM teacher_assignments WHERE user_id = ? ORDER BY program_id, subject_name, paper', [$uid])->fetchAll();
}
function paper_label(array $a): string { return subject_en($a['subject_name']) . ($a['paper'] !== '' ? " ({$a['paper']} paper)" : ''); }

/** Weekly routine. $rows from class_routine with teacher_name. */
function routine_view(array $rows, bool $showClass = false, ?callable $action = null): void {
    $by = [];
    foreach ($rows as $r) $by[(int)$r['day']][] = $r;
    echo '<div class="rt" tabindex="0" role="region" aria-label="Weekly class routine">';
    foreach (DAYS as $d => $label) {
        echo '<section class="rt-day' . ((int)date('w') === $d ? ' is-today' : '') . '"><h3>' . t(['Saturday' => 'শনিবার', 'Sunday' => 'রবিবার', 'Monday' => 'সোমবার', 'Tuesday' => 'মঙ্গলবার', 'Wednesday' => 'বুধবার', 'Thursday' => 'বৃহস্পতিবার'][$label], $label) . '</h3>';
        foreach ($by[$d] ?? [] as $r) {
            echo '<div class="rt-item"><time>' . num(date('g:i', strtotime($r['start_time']))) . t(' থেকে ', ' to ') . num(date('g:i', strtotime($r['end_time']))) . t('', date(' A', strtotime($r['end_time']))) . '</time><strong>' . h(t_pair($r['subject'])) . '</strong><small>'
               . h(implode(', ', array_filter([$showClass ? class_label($r['program_id'], $r['year'], $r['section']) : ($r['section'] ? t('শাখা ', 'Section ') . $r['section'] : ''), $showClass ? '' : ($r['teacher_name'] ?? ''), $r['room'] ? t('কক্ষ ', 'Room ') . num($r['room']) : '']))) . '</small>'
               . ($action ? $action($r) : '') . '</div>';
        }
        if (empty($by[$d])) echo '<div class="rt-none">' . t('ক্লাস নেই', 'No classes') . '</div>';
        echo '</section>';
    }
    echo '</div>';
}
function routine_rows(string $where, array $params): array {
    return q("SELECT r.*, u.name teacher_name FROM class_routine r LEFT JOIN users u ON u.id = r.teacher_user_id WHERE $where ORDER BY r.start_time", $params)->fetchAll();
}
/** Attendance totals for one student: [present, total, percent|null] */
function attendance_of(string $studentId, string $from = '2000-01-01', string $to = '2100-01-01'): array {
    $r = q("SELECT COALESCE(SUM(a.status='present'),0) p, COUNT(*) t FROM attendance_statuses a JOIN attendance_records ar ON ar.id = a.record_id WHERE a.student_id = ? AND ar.att_date BETWEEN ? AND ?", [$studentId, $from, $to])->fetch();
    return [(int)$r['p'], (int)$r['t'], $r['t'] ? round(100 * $r['p'] / $r['t'], 1) : null];
}
function percent_bar(?float $p): string {
    return $p === null ? '<span class="p-badge">No record</span>' : '<span class="p-bar' . ($p < 75 ? ' is-low' : '') . '"><i style="width:' . $p . '%"></i></span><small>' . $p . '%</small>';
}
/** Download rows as a spreadsheet-safe CSV. */
function csv_out(string $name, array $head, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.\-]/', '-', $name) . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, $head, escape: '');
    // A leading = + - @ would run as a formula in Excel
    foreach ($rows as $r) fputcsv($f, array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) && !is_numeric($v) ? "'$v" : $v, $r), escape: '');
    exit;
}
/** Create a login with a one-time password, which is returned once and never stored. */
function create_login(string $username, string $role, string $name, ?string $studentId = null, ?int $staffId = null): string {
    $pw = temp_password();
    q('INSERT INTO users (username, password_hash, role, name, student_id, staff_id, must_change_password) VALUES (?,?,?,?,?,?,1)', [mb_strtolower($username), password_hash($pw, PASSWORD_DEFAULT), $role, $name, $studentId, $staffId]);
    return $pw;
}
