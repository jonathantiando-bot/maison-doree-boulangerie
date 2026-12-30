<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';

sendSecurityHeaders();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = (string)($_GET['action'] ?? 'me');
$pdo = getDb();

if ($method === 'GET' && $action === 'me') {
    $settings = getAllSettings($pdo);
    jsonResponse([
        'ok' => true,
        'authenticated' => isAdminLoggedIn(),
        'user' => isAdminLoggedIn() ? [
            'id' => (int)$_SESSION['admin_id'],
            'username' => (string)$_SESSION['admin_username'],
            'display_name' => (string)($_SESSION['admin_display_name'] ?? $_SESSION['admin_username']),
        ] : null,
        'csrf_token' => getCsrfToken(),
        'is_demo_mode' => ($settings['is_demo_mode'] ?? '0') === '1',
        'brand_name' => $settings['brand_name'] ?? 'Maison Dorée',
        'brand_monogram' => $settings['brand_monogram'] ?? 'MD',
    ]);
}

if ($method === 'POST' && $action === 'login') {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $now = time();
    $windowStart = $now - 900; // 15 minutes

    // Nettoyage des anciennes tentatives
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$windowStart]);

    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at >= ?');
    $stmtCount->execute([$ip, $windowStart]);
    $attempts = (int)$stmtCount->fetchColumn();

    if ($attempts >= 5) {
        jsonResponse([
            'ok' => false,
            'error' => 'Trop de tentatives infructueuses. Veuillez patienter 15 minutes avant de réessayer.',
        ], 429);
    }

    $input = getJsonInput();
    if (!$input) {
        $input = $_POST;
    }

    $username = trim((string)($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($username === '' || $password === '') {
        jsonResponse(['ok' => false, 'error' => 'Veuillez saisir votre identifiant et votre mot de passe.'], 422);
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash, display_name FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
        $pdo->prepare('INSERT INTO login_attempts (ip_address, attempted_at) VALUES (?, ?)')->execute([$ip, $now]);
        jsonResponse(['ok' => false, 'error' => 'Identifiant ou mot de passe incorrect.'], 401);
    }

    // Succès : purge tentatives + régénération ID session
    $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ?')->execute([$ip]);
    if (PHP_SAPI !== 'cli') {
        session_regenerate_id(true);
    }
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_username'] = (string)$admin['username'];
    $_SESSION['admin_display_name'] = (string)$admin['display_name'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    jsonResponse([
        'ok' => true,
        'user' => [
            'id' => (int)$admin['id'],
            'username' => (string)$admin['username'],
            'display_name' => (string)$admin['display_name'],
        ],
        'csrf_token' => $_SESSION['csrf_token'],
    ]);
}

if ($method === 'POST' && $action === 'logout') {
    verifyCsrf();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
    jsonResponse(['ok' => true]);
}

if ($method === 'POST' && $action === 'password') {
    $admin = requireAdmin();
    verifyCsrf();
    $input = getJsonInput();
    $current = (string)($input['current_password'] ?? '');
    $newPass = (string)($input['new_password'] ?? '');
    $confirm = (string)($input['confirm_password'] ?? '');

    if (strlen($newPass) < 8) {
        jsonResponse(['ok' => false, 'error' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.'], 422);
    }
    if ($newPass !== $confirm) {
        jsonResponse(['ok' => false, 'error' => 'La confirmation du mot de passe ne correspond pas.'], 422);
    }

    $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $stmt->execute([$admin['id']]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current, (string)$row['password_hash'])) {
        jsonResponse(['ok' => false, 'error' => 'Le mot de passe actuel est incorrect.'], 401);
    }

    $upd = $pdo->prepare('UPDATE admins SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
    $upd->execute([password_hash($newPass, PASSWORD_BCRYPT), $admin['id']]);

    jsonResponse(['ok' => true, 'message' => 'Mot de passe mis à jour avec succès.']);
}

jsonResponse(['ok' => false, 'error' => 'Action non reconnue.'], 404);
