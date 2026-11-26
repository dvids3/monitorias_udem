<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante', 'monitor']);
require_once __DIR__ . '/conexion.php';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$name = basename((string)($_GET['img'] ?? ''));
if (!$id || !preg_match('/^(?:[a-f0-9]{32}|img_[a-zA-Z0-9_-]{1,40})\.(jpg|jpeg|png|webp)$/', $name)) { http_response_code(400); exit('Imagen no válida.'); }
$stmt = $conn->prepare('SELECT usuario_email, imagenes FROM informes WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id); $stmt->execute(); $report = $stmt->get_result()->fetch_assoc(); $stmt->close(); $conn->close();
if (!$report || ($_SESSION['rol'] === 'estudiante' && $report['usuario_email'] !== $_SESSION['usuario_email']) || !in_array($name, array_map('trim', explode(',', (string)$report['imagenes'])), true)) { http_response_code(404); exit('Imagen no encontrada.'); }
$directory = realpath(__DIR__ . '/../uploads');
$file = $directory ? realpath($directory . DIRECTORY_SEPARATOR . $name) : false;
if (!$directory || !$file || strpos($file, $directory . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) { http_response_code(404); exit('Imagen no disponible.'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { http_response_code(404); exit('Imagen no disponible.'); }
header('Content-Type: ' . $mime); header('Content-Length: ' . filesize($file)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
readfile($file);
