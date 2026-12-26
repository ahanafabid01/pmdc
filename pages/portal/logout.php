<?php
require_once __DIR__ . '/../../includes/config.php';
start_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'secure' => IS_HTTPS, 'httponly' => true, 'samesite' => 'Lax']);
}
header('Location: ' . BASE_URL . '/login', true, 303);
