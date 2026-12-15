<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_method('GET');
start_captain_session();
$captain = current_captain();
json_response([
    'full_name' => $captain['full_name'],
    'club_name' => $captain['club_name'],
    'csrf_token' => $captain['csrf_token'],
]);
