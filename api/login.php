<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_method('POST');

$data = read_json_body();
$username = isset($data['username']) && is_string($data['username']) ? trim($data['username']) : '';
$password = isset($data['password']) && is_string($data['password']) ? $data['password'] : '';
if ($username === '' || $password === '' || strlen($username) > 80 || strlen($password) > 1024) {
    json_response(['error' => 'Enter your username and password.'], 400);
}

try {
    $statement = database()->prepare(
        'SELECT c.id, c.full_name, c.password_hash, c.club_id, cl.name AS club_name
         FROM captains c
         INNER JOIN clubs cl ON cl.id = c.club_id
         WHERE c.username = :username AND c.is_active = 1 AND cl.is_active = 1
         LIMIT 1'
    );
    $statement->execute(['username' => $username]);
    $captain = $statement->fetch();
} catch (PDOException $error) {
    error_log('Buuri dashboard login query failed: ' . $error->getMessage());
    json_response(['error' => 'Sign-in is temporarily unavailable.'], 503);
}

if (!$captain || !password_verify($password, $captain['password_hash'])) {
    json_response(['error' => 'The username or password was not recognised.'], 401);
}

start_captain_session();
session_regenerate_id(true);
$_SESSION['captain_id'] = (int) $captain['id'];
$_SESSION['full_name'] = (string) $captain['full_name'];
$_SESSION['club_id'] = (int) $captain['club_id'];
$_SESSION['club_name'] = (string) $captain['club_name'];
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$_SESSION['last_activity'] = time();

json_response([
    'full_name' => $_SESSION['full_name'],
    'club_name' => $_SESSION['club_name'],
    'csrf_token' => $_SESSION['csrf_token'],
]);
