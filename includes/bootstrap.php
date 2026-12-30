<?php
declare(strict_types=1);

/**
 * Initialisation sécurisée de l'application (sessions, CSRF, JSON helpers).
 */

define('APP_ROOT', dirname(__DIR__));
define('DB_PATH', APP_ROOT . '/data/boulangerie.sqlite');
define('UPLOAD_DIR', APP_ROOT . '/assets/images/uploads');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        ini_set('display_errors', '0');
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('MAISON_DOREE_SID');
    session_start();
}

function sendSecurityHeaders(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function jsonResponse(array $payload, int $status = 200): never
{
    sendSecurityHeaders();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $bodyToken = $_POST['csrf_token'] ?? '';
    $candidate = $headerToken !== '' ? $headerToken : (string)$bodyToken;

    if (!is_string($sessionToken) || $sessionToken === '' || $candidate === '' || !hash_equals($sessionToken, $candidate)) {
        jsonResponse(['ok' => false, 'error' => 'Jeton de sécurité CSRF invalide ou expiré. Rechargez la page.'], 403);
    }
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function requireAdmin(): array
{
    if (!isAdminLoggedIn()) {
        jsonResponse(['ok' => false, 'error' => 'Authentification requise.'], 401);
    }
    return [
        'id' => (int)$_SESSION['admin_id'],
        'username' => (string)$_SESSION['admin_username'],
    ];
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function slugify(string $text): string
{
    $text = trim($text);
    $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    if (is_string($trans) && $trans !== '') {
        $text = $trans;
    }
    $text = strtolower($text);
    $text = (string)preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? $text : 'element-' . bin2hex(random_bytes(3));
}

function sanitizeImagePath(string $path): string
{
    $path = trim(str_replace('\\', '/', $path));
    if ($path === '') {
        return '';
    }
    // Autoriser uniquement les chemins locaux relatifs dans assets/images/ ou URLs https explicites
    if (preg_match('#^assets/images/[a-zA-Z0-9/_-]+\.(webp|jpg|jpeg|png)$#i', $path)) {
        return $path;
    }
    if (filter_var($path, FILTER_VALIDATE_URL) && str_starts_with($path, 'https://')) {
        return $path;
    }
    return '';
}

function formatPrice(float $amount, string $symbol = '€'): string
{
    return number_format($amount, 2, ',', ' ') . ' ' . $symbol;
}
