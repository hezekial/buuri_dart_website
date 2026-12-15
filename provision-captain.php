<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$siteRoot = getenv('BUURI_SITE_ROOT');
if ($siteRoot === false || $siteRoot === '') {
    $siteRoot = __DIR__ . DIRECTORY_SEPARATOR . 'public_html';
    if (!is_file($siteRoot . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'common.php')) {
        $siteRoot = __DIR__;
    }
}
$sharedApi = rtrim($siteRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'common.php';
if (!is_file($sharedApi)) {
    fwrite(STDERR, "Cannot find the website API. Set BUURI_SITE_ROOT to the website document root.\n");
    exit(1);
}
require_once $sharedApi;

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);
    return trim($value === false ? '' : $value);
}

$clubName = prompt('Club name: ');
$location = prompt('Club location: ');
$fullName = prompt('Captain full name: ');
$username = prompt('Captain username: ');
$password = prompt('Captain password (12+ characters): ');

if ($clubName === '' || strlen($clubName) > 160 || $location === '' || strlen($location) > 160 ||
    $fullName === '' || strlen($fullName) > 160 || !preg_match('/\A[a-zA-Z0-9._-]{3,80}\z/', $username) ||
    strlen($password) < 12 || strlen($password) > 1024) {
    fwrite(STDERR, "Invalid values. Use names up to 160 characters, a username with 3-80 letters/numbers/._-, and a password of 12+ characters.\n");
    exit(1);
}

try {
    $pdo = database();
    $pdo->beginTransaction();
    $club = $pdo->prepare('INSERT INTO clubs (name, location) VALUES (:name, :location)');
    $club->execute(['name' => $clubName, 'location' => $location]);
    $clubId = (int) $pdo->lastInsertId();

    $captain = $pdo->prepare(
        'INSERT INTO captains (club_id, username, full_name, password_hash)
         VALUES (:club_id, :username, :full_name, :password_hash)'
    );
    $captain->execute([
        'club_id' => $clubId,
        'username' => $username,
        'full_name' => $fullName,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $pdo->commit();
    fwrite(STDOUT, "Created club and captain account for {$clubName}.\n");
} catch (PDOException $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Buuri dashboard captain provisioning failed: ' . $error->getMessage());
    fwrite(STDERR, "Provisioning failed. Check database setup and ensure the username is unique.\n");
    exit(1);
}
