<?php
declare(strict_types=1);

function fail_page(string $message, int $code = 503): never {
    http_response_code($code);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="da"><meta charset="utf-8"><title>Slægtsbogen</title><h1>Slægtsbogen</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p></html>';
    exit;
}
$config = require __DIR__ . '/config.php';
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($config['behind_https_proxy'] ?? false);
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
if (($config['require_https'] ?? true) && !$https) fail_page('HTTPS er påkrævet. Åbn appen med https://.', 403);
if (!is_string($config['password_hash'] ?? null) || !is_string($config['password'] ?? null) ||
    ($config['password_hash'] === '' && strlen($config['password']) < 16)) {
    fail_page('Installationen mangler en adgangskode. Redigér den private config.php efter installationsvejledningen.');
}
if (!extension_loaded('pdo_sqlite')) fail_page('PHP-udvidelsen pdo_sqlite skal aktiveres på webserveren.');

$dbDirectory = realpath(dirname($config['database']));
$docroot = realpath($_SERVER['DOCUMENT_ROOT'] ?? __DIR__ . '/public');
if ($dbDirectory === false || $docroot === false ||
    $dbDirectory === $docroot || str_starts_with($dbDirectory . DIRECTORY_SEPARATOR, $docroot . DIRECTORY_SEPARATOR) ||
    __DIR__ === $docroot || str_starts_with(__DIR__ . DIRECTORY_SEPARATOR, $docroot . DIRECTORY_SEPARATOR)) {
    fail_page('Af sikkerhedsgrunde skal config.php og data-mappen ligge uden for den offentlige dokumentrod. Se README.md.');
}
if (is_link($config['database'])) fail_page('Databasefilen må ikke være et symbolsk link.');
try {
    umask(0077);
    $db = new PDO('sqlite:' . $config['database'], null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('CREATE TABLE IF NOT EXISTS tree (id INTEGER PRIMARY KEY CHECK(id=1), revision INTEGER NOT NULL, payload TEXT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS login_attempts (ip TEXT PRIMARY KEY, attempts INTEGER NOT NULL, started INTEGER NOT NULL)');
    // Version 2 migration is additive. Existing tree and revision are preserved.
    $db->exec('CREATE TABLE IF NOT EXISTS tree_history (revision INTEGER PRIMARY KEY, saved_at TEXT NOT NULL, payload TEXT NOT NULL)');
    $db->exec("CREATE TRIGGER IF NOT EXISTS tree_history_before_update BEFORE UPDATE OF payload ON tree BEGIN INSERT OR IGNORE INTO tree_history(revision,saved_at,payload) VALUES(OLD.revision,datetime('now'),OLD.payload); DELETE FROM tree_history WHERE revision NOT IN (SELECT revision FROM tree_history ORDER BY revision DESC LIMIT 50); END");
    $db->exec('CREATE TABLE IF NOT EXISTS media_files (id TEXT PRIMARY KEY, filename TEXT NOT NULL, mime TEXT NOT NULL, size INTEGER NOT NULL, content BLOB NOT NULL, created TEXT NOT NULL)');
    $initial = json_encode(['demo'=>false,'people'=>[],'sources'=>[],'root'=>''], JSON_THROW_ON_ERROR);
    $stmt = $db->prepare('INSERT OR IGNORE INTO tree(id,revision,payload) VALUES(1,0,?)');
    $stmt->execute([$initial]);
} catch (Throwable $e) {
    error_log('Slægtsbogen database: ' . $e->getMessage());
    fail_page('Databasen kunne ikke åbnes. Kontrollér skriverettigheder til den private data-mappe.');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('SLAEGTSBOGEN_SESSION');
$cookiePath = rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/') . '/';
session_set_cookie_params(['lifetime'=>0,'path'=>$cookiePath,'secure'=>$https,'httponly'=>true,'samesite'=>'Strict']);
session_start();
if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > 7200) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if (!empty($_SESSION['authenticated'])) $_SESSION['last_activity'] = time();

function csrf_valid(?string $token): bool {
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}
function authenticated(): bool { return !empty($_SESSION['authenticated']); }
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
