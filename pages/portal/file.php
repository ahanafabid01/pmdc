<?php
/**
 * Private files, after a permission check.
 *   ?reg=<ref>&doc=photo|certificate|birth_cert   admin
 *   ?student=<id>                                 photo: admin, teacher, or that student
 *   ?material=<id>  ?submission=<id>              the class, the teacher, admin
 */
require_once __DIR__ . '/../../includes/session_check.php';
$path = $name = null;
$str  = fn(string $k) => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
$me   = $user['role'] === 'student' ? q('SELECT * FROM students WHERE id = ?', [$user['student_id']])->fetch() : null;

if ($str('reg') && $user['role'] === 'admin') {
    $col = ['photo' => 'photo_path', 'certificate' => 'certificate_path', 'birth_cert' => 'birth_cert_path'][$str('doc')] ?? null;
    if ($col) $path = q("SELECT $col FROM registrations WHERE ref_number = ?", [$str('reg')])->fetchColumn();
} elseif ($str('student') && ($user['role'] !== 'student' || $user['student_id'] === $str('student'))) {
    $path = q('SELECT photo_url FROM students WHERE id = ?', [$str('student')])->fetchColumn();
} elseif ($str('material')) {
    $m = q('SELECT * FROM materials WHERE id = ?', [(int)$str('material')])->fetch();
    if ($m && ($user['role'] === 'admin' || (int)$m['teacher_user_id'] === (int)$user['id']
        || ($me && $me['program_id'] === $m['program_id'] && $me['year'] === $m['year'] && in_array($m['section'], ['', $me['section']], true)))) [$path, $name] = [$m['file_path'], $m['file_name']];
} elseif ($str('submission')) {
    $s = q('SELECT s.*, m.teacher_user_id FROM submissions s JOIN materials m ON m.id = s.material_id WHERE s.id = ?', [(int)$str('submission')])->fetch();
    if ($s && ($user['role'] === 'admin' || (int)$s['teacher_user_id'] === (int)$user['id'] || ($me && $me['id'] === $s['student_id']))) [$path, $name] = [$s['file_path'], $s['file_name']];
}

$full = $path ? realpath(APP_ROOT . '/' . $path) : false;
$root = realpath(APP_ROOT . '/uploads') . DIRECTORY_SEPARATOR;
if (!$full || !str_starts_with($full, $root) || !is_file($full)) { http_response_code(404); exit('File not found.'); }
$mime = mime_content_type($full);
if (!isset(DOC_TYPES[$mime])) $mime = 'application/octet-stream';
$inline = str_starts_with($mime, 'image/') || $mime === 'application/pdf';
$name   = preg_replace('/[^\w.\- ()\p{L}\p{M}]/u', '_', $name ?: basename($full));
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'");
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($name));
readfile($full);
