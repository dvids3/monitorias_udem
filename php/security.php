<?php
/** Shared session, authorization, CSRF and upload helpers. */
function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    app_session_start();
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function require_csrf(): void
{
    app_session_start();
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
    if (is_string($provided) && $provided !== '') {
        if (hash_equals(csrf_token(), $provided)) return;
        http_response_code(403);
        exit('Token de seguridad no válido.');
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    $originHost = $origin !== '' ? strtolower((string)parse_url($origin, PHP_URL_HOST)) : '';
    $originPort = $origin !== '' ? (int)(parse_url($origin, PHP_URL_PORT) ?: 0) : 0;
    $originScheme = $origin !== '' ? strtolower((string)parse_url($origin, PHP_URL_SCHEME)) : '';
    $requestUrl = 'http://' . (string)($_SERVER['HTTP_HOST'] ?? '');
    $requestHost = strtolower((string)parse_url($requestUrl, PHP_URL_HOST));
    $requestPort = (int)(parse_url($requestUrl, PHP_URL_PORT) ?: 0);
    $requestScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $expectedPort = $requestPort ?: ($requestScheme === 'https' ? 443 : 80);
    $receivedPort = $originPort ?: ($originScheme === 'https' ? 443 : 80);
    if (!$originHost || !$originScheme || $originHost !== $requestHost || $originScheme !== $requestScheme || $receivedPort !== $expectedPort) {
        http_response_code(403);
        exit('Solicitud no válida. Recarga la página e inténtalo de nuevo.');
    }
}

function require_role(array $roles = [], bool $json = false): void
{
    app_session_start();
    if (empty($_SESSION['usuario_id']) || empty($_SESSION['usuario_email'])) {
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Sesión no válida.']);
            exit;
        }
        header('Location: login.php');
        exit;
    }

    if ($roles && !in_array($_SESSION['rol'] ?? '', $roles, true)) {
        if ($json) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'No tienes permiso para esta acción.']);
            exit;
        }
        http_response_code(403);
        exit('No tienes permiso para acceder a esta página.');
    }
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Método no permitido.');
    }
}

function input_string(array $source, string $key, int $maxLength = 10000, bool $trim = true): ?string
{
    $value = $source[$key] ?? null;
    if (!is_string($value) || strlen($value) > $maxLength) return null;
    return $trim ? trim($value) : $value;
}

function rate_limit_action(string $action, int $minimumInterval = 8, int $maximum = 20, int $period = 3600): void
{
    app_session_start();
    $now = time();
    $events = array_values(array_filter($_SESSION['_limits'][$action] ?? [], static fn($time) => is_int($time) && $time > $now - $period));
    if (count($events) >= $maximum || (!empty($events) && $now - end($events) < $minimumInterval)) {
        http_response_code(429);
        header('Retry-After: ' . $minimumInterval);
        exit('Demasiadas solicitudes. Espera un momento e inténtalo de nuevo.');
    }
    $events[] = $now;
    $_SESSION['_limits'][$action] = $events;
}

function validate_upload(array $file, array $mimeTypes, int $maxBytes): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('El archivo no se pudo recibir correctamente.');
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        throw new RuntimeException('El archivo supera el tamaño permitido.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, $mimeTypes, true)) {
        throw new RuntimeException('El tipo de archivo no está permitido.');
    }
    return $mime;
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
