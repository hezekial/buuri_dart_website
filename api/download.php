<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_method('GET');
start_captain_session();
$captain = current_captain();
$id = $_GET['id'] ?? '';
if (!is_string($id) || !ctype_digit($id)) {
    json_response(['error' => 'The requested result was not found.'], 404);
}

try {
    $statement = database()->prepare(
        'SELECT stored_filename, original_filename, mime_type, file_size
         FROM submissions
         WHERE id = :id AND captain_id = :captain_id
         LIMIT 1'
    );
    $statement->execute(['id' => $id, 'captain_id' => $captain['id']]);
    $submission = $statement->fetch();
} catch (PDOException $error) {
    error_log('Buuri dashboard file lookup failed: ' . $error->getMessage());
    json_response(['error' => 'The requested file is temporarily unavailable.'], 503);
}

if (!$submission || !preg_match('/\A[a-f0-9]{64}\.(csv|xlsx|pdf)\z/', $submission['stored_filename'])) {
    json_response(['error' => 'The requested result was not found.'], 404);
}
$directory = private_upload_directory();
$path = $directory . DIRECTORY_SEPARATOR . $submission['stored_filename'];
if (!is_file($path) || !is_readable($path)) {
    error_log('Buuri dashboard submission file is missing or unreadable.');
    json_response(['error' => 'The requested file is temporarily unavailable.'], 503);
}

$fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $submission['original_filename']) ?: 'results';
header('Content-Type: ' . $submission['mime_type']);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: attachment; filename="' . $fallbackName . '"; filename*=UTF-8\'\'' . rawurlencode($submission['original_filename']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
