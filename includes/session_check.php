<?php
/** Portal guard. The folder the script lives in decides the required role, so no URL trick can bypass it. */
require_once __DIR__ . '/config.php';
$__dir  = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
$user   = preg_match('#/pages/portal/(admin|teacher|student)/#', $__dir, $__m) ? require_role($__m[1]) : require_role();
