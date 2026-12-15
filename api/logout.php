<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_method('POST');
start_captain_session();
require_csrf_token();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}
session_destroy();
json_response(['message' => 'Signed out.']);
