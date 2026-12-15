<?php
declare(strict_types=1);

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function load_app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $configuredPath = getenv('BUURI_CONFIG_PATH');
    if ($configuredPath !== false && $configuredPath !== '') {
        $candidates = [$configuredPath];
    } else {
        $candidates = [];
        $home = getenv('HOME');
        if ($home === false || $home === '') {
            $home = $_SERVER['HOME'] ?? '';
        }
        if (is_string($home) && $home !== '') {
            $candidates[] = rtrim($home, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'buuri-config.php';
        }

        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        if (is_string($documentRoot) && $documentRoot !== '') {
            $candidates[] = dirname($documentRoot) . DIRECTORY_SEPARATOR . 'buuri-config.php';
        }
        $candidates[] = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'buuri-config.php';
    }

    $path = null;
    foreach (array_unique($candidates) as $candidate) {
        $resolvedPath = realpath($candidate);
        if ($resolvedPath === false || !is_file($resolvedPath) || !is_readable($resolvedPath)) {
            continue;
        }
        if (is_inside_document_root($resolvedPath)) {
            error_log('Buuri dashboard configuration must be stored outside the public document root.');
            continue;
        }
        $path = $resolvedPath;
        break;
    }

    if ($path === null) {
        json_response(['error' => 'The dashboard has not been configured on this host.'], 503);
    }

    $loaded = require $path;
    if (!is_array($loaded) || empty($loaded['dsn']) || !array_key_exists('db_user', $loaded) || !array_key_exists('db_password', $loaded) || empty($loaded['upload_dir'])) {
        json_response(['error' => 'The dashboard server configuration is incomplete.'], 503);
    }

    $config = $loaded;
    return $config;
}

function is_inside_document_root(string $path): bool
{
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($documentRoot === false) {
        return false;
    }

    $root = rtrim(str_replace('\\', '/', $documentRoot), '/');
    $file = str_replace('\\', '/', $path);
    return $file === $root || strpos($file, $root . '/') === 0;
}

function database(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = load_app_config();
    try {
        $connection = new PDO($config['dsn'], (string) $config['db_user'], (string) $config['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $error) {
        error_log('Buuri dashboard database connection failed: ' . $error->getMessage());
        json_response(['error' => 'The dashboard database is temporarily unavailable.'], 503);
    }

    return $connection;
}

function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        json_response(['error' => 'This request method is not allowed.'], 405);
    }
}

function start_captain_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '7200');
    session_name('buuri_captain');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
}

function current_captain(): array
{
    if (empty($_SESSION['captain_id']) || empty($_SESSION['csrf_token'])) {
        json_response(['error' => 'Please sign in to continue.'], 401);
    }

    return [
        'id' => (int) $_SESSION['captain_id'],
        'full_name' => (string) $_SESSION['full_name'],
        'club_id' => (int) $_SESSION['club_id'],
        'club_name' => (string) $_SESSION['club_name'],
        'csrf_token' => (string) $_SESSION['csrf_token'],
    ];
}

function require_csrf_token(): void
{
    $captain = current_captain();
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals($captain['csrf_token'], $token)) {
        json_response(['error' => 'Your session expired or could not be verified. Sign in again.'], 403);
    }
}

function read_json_body(): array
{
    $body = file_get_contents('php://input');
    $data = json_decode($body === false ? '' : $body, true);
    if (!is_array($data)) {
        json_response(['error' => 'The request body must be valid JSON.'], 400);
    }
    return $data;
}

function private_upload_directory(): string
{
    $configured = (string) load_app_config()['upload_dir'];
    $directory = realpath($configured);
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($directory === false || !is_dir($directory) || !is_writable($directory)) {
        error_log('Buuri dashboard upload directory is missing or not writable.');
        json_response(['error' => 'Private file storage is not available. Contact the site administrator.'], 503);
    }

    if ($documentRoot !== false) {
        $root = rtrim(str_replace('\\', '/', $documentRoot), '/') . '/';
        $path = rtrim(str_replace('\\', '/', $directory), '/') . '/';
        if (stripos($path, $root) === 0) {
            error_log('Buuri dashboard upload directory must be outside the public document root.');
            json_response(['error' => 'Private file storage is not configured safely. Contact the site administrator.'], 503);
        }
    }

    return $directory;
}
