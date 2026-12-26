<?php
/** Sign in. POST {username, password, portal} */
require_once __DIR__ . '/../../../includes/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);
$in       = json_decode(file_get_contents('php://input'), true) ?: [];
$username = mb_strtolower(trim((string)($in['username'] ?? '')));
$password = (string)($in['password'] ?? '');
$portal   = (string)($in['portal'] ?? '');
if ($username === '' || $password === '') json_error('Enter your login ID and password.');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
q('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 15 MINUTE');
$n = q('SELECT COALESCE(SUM(username = ? AND ip = ?),0) mine, COALESCE(SUM(ip = ?),0) ip_total, COALESCE(SUM(username = ?),0) name_total FROM login_attempts', [$username, $ip, $ip, $username])->fetch();
// Generous per-IP limit: a whole computer lab can share one address
if ($n['mine'] >= 5 || $n['ip_total'] >= 60 || $n['name_total'] >= 25) json_error('Too many failed attempts. Please wait 15 minutes and try again.', 429);

$u  = q('SELECT * FROM users WHERE username = ?', [mb_substr($username, 0, 190)])->fetch();
// Always verify a hash so response time does not reveal which logins exist
$ok = password_verify($password, $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
if (!$ok || !$u || !$u['is_active'] || $u['role'] !== $portal) {
    q('INSERT INTO login_attempts (username, ip) VALUES (?,?)', [mb_substr($username, 0, 190), $ip]);
    json_error('The login ID or password is not correct for this portal.', 401);
}

start_session();
session_regenerate_id(true);
$_SESSION = ['user_id' => $u['id'], 'role' => $u['role'], 'username' => $u['username'], 'name' => $u['name'], 'pv' => $u['password_version'], 'seen' => time()];
q('DELETE FROM login_attempts WHERE username = ? AND ip = ?', [$username, $ip]);
q('UPDATE users SET last_login = NOW() WHERE id = ?', [$u['id']]);
if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
audit('login');
json_out(['success' => true, 'redirect' => BASE_URL . '/' . ($u['must_change_password'] ? 'account' : $u['role'])]);
