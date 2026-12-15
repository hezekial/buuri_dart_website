<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_method('GET');
start_captain_session();
$captain = current_captain();

try {
    $statement = database()->prepare(
        "SELECT id, tournament_name, DATE_FORMAT(tournament_date, '%Y-%m-%d') AS tournament_date,
                original_filename, status
         FROM submissions
         WHERE captain_id = :captain_id
         ORDER BY created_at DESC, id DESC"
    );
    $statement->execute(['captain_id' => $captain['id']]);
    json_response($statement->fetchAll());
} catch (PDOException $error) {
    error_log('Buuri dashboard submission history query failed: ' . $error->getMessage());
    json_response(['error' => 'Submission history is temporarily unavailable.'], 503);
}
