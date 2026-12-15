<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_method('GET');

try {
    $clubs = database()->query('SELECT name, location FROM clubs WHERE is_active = 1 ORDER BY name')->fetchAll();
} catch (PDOException $error) {
    error_log('Buuri dashboard club directory query failed: ' . $error->getMessage());
    json_response(['error' => 'The club directory is temporarily unavailable.'], 503);
}

json_response($clubs);
