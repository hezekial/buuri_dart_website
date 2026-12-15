<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_method('POST');
start_captain_session();
require_csrf_token();
$captain = current_captain();

$name = isset($_POST['tournament_name']) && is_string($_POST['tournament_name']) ? trim($_POST['tournament_name']) : '';
$date = isset($_POST['tournament_date']) && is_string($_POST['tournament_date']) ? $_POST['tournament_date'] : '';
$notes = isset($_POST['notes']) && is_string($_POST['notes']) ? trim($_POST['notes']) : '';
$dateValue = DateTime::createFromFormat('!Y-m-d', $date);
if ($name === '' || strlen($name) > 160 || !$dateValue || $dateValue->format('Y-m-d') !== $date || strlen($notes) > 1000) {
    json_response(['error' => 'Enter a tournament name, a valid event date and notes no longer than 1,000 characters.'], 400);
}

if (!isset($_FILES['result_file']) || !is_array($_FILES['result_file'])) {
    json_response(['error' => 'Choose a results file to upload.'], 400);
}
$file = $_FILES['result_file'];
if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'The file exceeds the server upload limit.',
        UPLOAD_ERR_FORM_SIZE => 'The file exceeds the allowed size.',
        UPLOAD_ERR_PARTIAL => 'The file upload was incomplete. Try again.',
        UPLOAD_ERR_NO_FILE => 'Choose a results file to upload.',
    ];
    json_response(['error' => $uploadErrors[$file['error']] ?? 'The file could not be uploaded.'], 400);
}
if ((int) $file['size'] < 1 || (int) $file['size'] > 10 * 1024 * 1024) {
    json_response(['error' => 'The results file must be no larger than 10 MB.'], 400);
}

$originalName = basename(str_replace('\\', '/', (string) $file['name']));
$originalName = preg_replace('/[\x00-\x1F\x7F]/', '', $originalName) ?? '';
if ($originalName === '' || strlen($originalName) > 255) {
    json_response(['error' => 'The file name is invalid or too long.'], 400);
}

$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$allowedMimeTypes = [
    'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    'pdf' => ['application/pdf'],
];
if (!isset($allowedMimeTypes[$extension]) || !in_array($mime, $allowedMimeTypes[$extension], true)) {
    json_response(['error' => 'Use a valid CSV, XLSX or PDF results file.'], 400);
}

$directory = private_upload_directory();
$storedName = bin2hex(random_bytes(32)) . '.' . $extension;
$destination = $directory . DIRECTORY_SEPARATOR . $storedName;
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    error_log('Buuri dashboard could not move an uploaded results file.');
    json_response(['error' => 'The file could not be stored. Contact the site administrator.'], 500);
}

try {
    $statement = database()->prepare(
        'INSERT INTO submissions
            (captain_id, club_id, tournament_name, tournament_date, stored_filename, original_filename, mime_type, file_size, notes, status)
         VALUES
            (:captain_id, :club_id, :tournament_name, :tournament_date, :stored_filename, :original_filename, :mime_type, :file_size, :notes, "received")'
    );
    $statement->execute([
        'captain_id' => $captain['id'],
        'club_id' => $captain['club_id'],
        'tournament_name' => $name,
        'tournament_date' => $date,
        'stored_filename' => $storedName,
        'original_filename' => $originalName,
        'mime_type' => $mime,
        'file_size' => (int) $file['size'],
        'notes' => $notes === '' ? null : $notes,
    ]);
} catch (PDOException $error) {
    if (is_file($destination)) {
        unlink($destination);
    }
    error_log('Buuri dashboard could not save a result submission: ' . $error->getMessage());
    json_response(['error' => 'The result could not be recorded. Contact the site administrator.'], 503);
}

json_response(['message' => 'Results received.'], 201);
