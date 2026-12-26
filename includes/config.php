<?php
/**
 * Core bootstrap: settings, database, security helpers.
 * Site-specific values live in includes/config.local.php (copy config.local.example.php).
 */
date_default_timezone_set('Asia/Dhaka');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$__local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
$__get   = fn(string $k, $default) => $__local[$k] ?? (getenv("PMDC_$k") !== false ? getenv("PMDC_$k") : $default);

define('APP_ROOT', dirname(__DIR__));
define('DB_HOST', $__get('DB_HOST', 'localhost'));
define('DB_PORT', (int)$__get('DB_PORT', 3306));
define('DB_USER', $__get('DB_USER', 'root'));
define('DB_PASS', $__get('DB_PASS', ''));
define('DB_NAME', $__get('DB_NAME', 'pmdc'));

/* ── BASE_URL: works in a subfolder (localhost/pmdc) and at a domain root ── */
define('IS_HTTPS', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $__get('BEHIND_HTTPS_PROXY', false));
(function () use ($__get) {
    $url = $__get('BASE_URL', '');
    if (!$url) {
        $host   = preg_replace('/[^a-zA-Z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $file   = str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $rel    = substr($file, strlen(str_replace('\\', '/', APP_ROOT)));   // e.g. /pages/about.php
        $base   = $rel !== '' && str_ends_with($script, $rel) ? substr($script, 0, -strlen($rel)) : '';
        $url    = (IS_HTTPS ? 'https' : 'http') . '://' . $host . $base;
    }
    define('BASE_URL', rtrim($url, '/'));
})();

/* ── Security headers ── */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // Inline handlers are used across the site, so scripts keep 'unsafe-inline'; everything else is locked down.
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; "
        . "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: blob: https:; "
        . "frame-src 'self' https://www.google.com https://maps.google.com; connect-src 'self'; object-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    if (IS_HTTPS) header('Strict-Transport-Security: max-age=31536000');
}

/* ── Database (one shared connection per request) ── */
function db(): PDO {
    static $pdo = null;
    return $pdo ??= new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
}
/** Run a prepared statement. */
function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/* ── Output helpers ── */
function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
/* ── Language: the website is Bangla unless the visitor picked English; the portals are English ── */
function lang(): string {
    static $l = null;
    $self = $_SERVER['SCRIPT_NAME'] ?? '';
    return $l ??= (str_contains($self, '/portal/') && !str_ends_with($self, 'portal-login.php')) || ($_COOKIE['lang'] ?? '') === 'en' ? 'en' : 'bn';
}
function t(string $bn, string $en): string { return lang() === 'bn' ? $bn : $en; }
const SUBJECTS_BN = ['Bangla' => 'বাংলা', 'English' => 'ইংরেজি', 'ICT' => 'আইসিটি', 'Physics' => 'পদার্থবিজ্ঞান', 'Chemistry' => 'রসায়ন', 'Mathematics' => 'গণিত', 'Higher Mathematics' => 'উচ্চতর গণিত', 'Biology' => 'জীববিজ্ঞান', 'Botany' => 'উদ্ভিদবিজ্ঞান', 'Zoology' => 'প্রাণিবিজ্ঞান',
    'Civics & Good Governance' => 'পৌরনীতি ও সুশাসন', 'Civics' => 'পৌরনীতি', 'Political Science' => 'রাষ্ট্রবিজ্ঞান', 'Economics' => 'অর্থনীতি', 'Logic' => 'যুক্তিবিদ্যা', 'Philosophy' => 'দর্শন', 'History' => 'ইতিহাস', 'Geography' => 'ভূগোল', 'Social Work' => 'সমাজকর্ম', 'Islamic Studies' => 'ইসলাম শিক্ষা',
    'Accounting' => 'হিসাববিজ্ঞান', 'Management' => 'ব্যবস্থাপনা', 'Marketing' => 'মার্কেটিং', 'Business Organization & Management' => 'ব্যবসায় সংগঠন ও ব্যবস্থাপনা', 'Marketing / Production Management' => 'মার্কেটিং / উৎপাদন ব্যবস্থাপনা', 'Science' => 'বিজ্ঞান', 'Humanities' => 'মানবিক', 'Business Studies' => 'ব্যবসায় শিক্ষা'];
/** One side of "Physics (পদার্থ বিজ্ঞান)", or the Bangla name of a plain subject. */
function t_pair(string $s): string { return preg_match('/^(.*?)\s*\((.*)\)$/u', trim($s), $m) ? t($m[2], $m[1]) : t(SUBJECTS_BN[$s] ?? $s, $s); }
/** Digits, months and days in the visitor's language. */
function num($v): string { return lang() === 'bn' ? strtr((string)$v, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']) : (string)$v; }
function ldate(?string $d, string $fmt = 'j F Y'): string {
    if (!$d) return '';
    $s = date($fmt, strtotime($d));
    return lang() === 'en' ? $s : num(strtr($s, ['January' => 'জানুয়ারি', 'February' => 'ফেব্রুয়ারি', 'March' => 'মার্চ', 'April' => 'এপ্রিল', 'May' => 'মে', 'June' => 'জুন', 'July' => 'জুলাই', 'August' => 'আগস্ট', 'September' => 'সেপ্টেম্বর', 'October' => 'অক্টোবর', 'November' => 'নভেম্বর', 'December' => 'ডিসেম্বর',
        'Saturday' => 'শনিবার', 'Sunday' => 'রবিবার', 'Monday' => 'সোমবার', 'Tuesday' => 'মঙ্গলবার', 'Wednesday' => 'বুধবার', 'Thursday' => 'বৃহস্পতিবার', 'Friday' => 'শুক্রবার', 'Sat' => 'শনি', 'Sun' => 'রবি', 'Mon' => 'সোম', 'Tue' => 'মঙ্গল', 'Wed' => 'বুধ', 'Thu' => 'বৃহস্পতি', 'Fri' => 'শুক্র']));
}
/** "9:00 AM", or "সকাল ৯:০০". */
function ltime(string $time): string {
    $at = strtotime($time); $h = (int)date('G', $at);
    return t(($h < 12 ? 'সকাল ' : ($h < 15 ? 'দুপুর ' : ($h < 18 ? 'বিকাল ' : 'সন্ধ্যা '))) . num(date('g:i', $at)), date('g:i A', $at));
}
/** Cache-friendly asset URL: changes only when the file does. */
function asset(string $path): string {
    return BASE_URL . '/' . $path . '?v=' . (@filemtime(APP_ROOT . '/' . $path) ?: 1);
}
function wants_json(): bool {
    return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}
function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
/** Error in the shape every front-end script understands. */
function json_error(string $msg, int $code = 400): never {
    json_out(['ok' => false, 'success' => false, 'msg' => $msg, 'message' => $msg, 'error' => $msg], $code);
}

/* ── Never show internals to visitors; log them instead ── */
if (PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $e) {
        error_log((string)$e);
        if (wants_json()) json_error('Something went wrong on the server. Please try again.', 500);
        http_response_code(500);
        echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Temporarily unavailable</title>'
           . '<body style="font-family:system-ui;max-width:34rem;margin:15vh auto;padding:0 1.5rem;color:#1b2d57"><h1>The site is temporarily unavailable</h1>'
           . '<p>Please try again in a few minutes. If this continues, contact the college office.</p></body>';
    });
    // CSRF: browsers always send Origin (or Referer) on state-changing requests; it must be this site.
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD', 'OPTIONS'], true)) {
        $from = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
        $port = parse_url($from, PHP_URL_PORT);
        if (parse_url($from, PHP_URL_HOST) . ($port ? ":$port" : '') !== ($_SERVER['HTTP_HOST'] ?? '')) {
            json_error('Request blocked: it did not come from this website.', 403);
        }
    }
}

/* ── Sessions ── */
const SESSION_IDLE_SECONDS = 7200;
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_name('pmdc_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => IS_HTTPS, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
/** The signed-in user row, or null. Re-checked every request so a disabled account loses access at once. */
function current_user(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    start_session();
    if (empty($_SESSION['user_id'])) return $user = null;
    if (time() - ($_SESSION['seen'] ?? 0) > SESSION_IDLE_SECONDS) { $_SESSION = []; return $user = null; }
    $_SESSION['seen'] = time();
    $row = q('SELECT id, username, role, name, student_id, staff_id, must_change_password, password_version FROM users WHERE id = ? AND is_active = 1', [$_SESSION['user_id']])->fetch();
    // Changing a password signs out every other session
    if (!$row || (int)$row['password_version'] !== (int)($_SESSION['pv'] ?? -1)) { $_SESSION = []; return $user = null; }
    return $user = $row;
}
function require_role(string ...$roles): array {
    header('Cache-Control: no-store, private');
    $u = current_user();
    if (!$u) {
        if (wants_json()) json_error('Your session has ended. Please sign in again.', 401);
        header('Location: ' . BASE_URL . '/login');
        exit;
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        if (wants_json()) json_error('You do not have permission to do that.', 403);
        header('Location: ' . BASE_URL . '/' . $u['role']);
        exit;
    }
    if ($u['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'account.php') {
        if (wants_json()) json_error('Please change your temporary password first.', 403);
        header('Location: ' . BASE_URL . '/account');
        exit;
    }
    return $u;
}
function audit(string $action, string $detail = ''): void {
    q('INSERT INTO audit_log (user_id, action, detail, ip) VALUES (?,?,?,?)',
        [$_SESSION['user_id'] ?? null, $action, mb_substr($detail, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '']);
}
/** Readable temporary password, about 57 bits of entropy (no look-alike characters). */
function temp_password(): string {
    $a = 'abcdefghjkmnpqrstuvwxyz23456789';
    for ($p = '', $i = 0; $i < 12; $i++) $p .= ($i && $i % 4 === 0 ? '-' : '') . $a[random_int(0, strlen($a) - 1)];
    return $p;
}

/* ── Site settings (Admin → Settings) ── */
function setting(string $key): string {
    static $s = null;
    $s ??= array_column(q('SELECT setting_key, setting_value FROM site_settings')->fetchAll(), 'setting_value', 'setting_key');
    return $s[$key] ?? '';
}

/* ── Uploads ── */
const DOC_TYPES = [
    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
];
/**
 * Validate and store one uploaded file under uploads/$dir with a random name.
 * The extension comes from the detected content type, never from the visitor.
 * Returns the relative path, or null when no file was sent. Throws UploadError on a bad file.
 */
class UploadError extends RuntimeException {}
function save_upload(?array $file, string $dir, array $exts, int $maxMb = 5): ?string {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new UploadError('The upload did not finish. Please try again.');
    if ($file['size'] > $maxMb * 1048576) throw new UploadError("Files must be smaller than {$maxMb} MB.");
    $ext = DOC_TYPES[mime_content_type($file['tmp_name'])] ?? '';
    if (!in_array($ext, $exts, true)) throw new UploadError('File type not allowed. Use: ' . strtoupper(implode(', ', $exts)) . '.');
    $rel = 'uploads/' . trim($dir, '/') . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
    if (!is_dir(dirname(APP_ROOT . '/' . $rel))) mkdir(dirname(APP_ROOT . '/' . $rel), 0755, true);
    if (!move_uploaded_file($file['tmp_name'], APP_ROOT . '/' . $rel)) throw new UploadError('The file could not be saved.');
    return $rel;
}

$pdo = PHP_SAPI === 'cli' ? null : db();
