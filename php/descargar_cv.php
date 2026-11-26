<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante', 'monitor']);
require_once __DIR__ . '/conexion.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) { http_response_code(400); exit('Documento no válido.'); }

$sql = "SELECT documento, usuario_email FROM postulaciones WHERE id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$record || ($_SESSION['rol'] === 'estudiante' && $record['usuario_email'] !== $_SESSION['usuario_email'])) {
    http_response_code(404);
    exit('Documento no encontrado.');
}

$directory = realpath(__DIR__ . '/../uploads/postulaciones');
$file = $directory ? realpath($directory . DIRECTORY_SEPARATOR . basename($record['documento'])) : false;
if (!$directory || !$file || strpos($file, $directory . DIRECTORY_SEPARATOR) !== 0 || !is_file($file) || (new finfo(FILEINFO_MIME_TYPE))->file($file) !== 'application/pdf') {
    http_response_code(404);
    exit('Documento no disponible.');
}

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="hoja-de-vida-' . (int)$id . '.pdf"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($file);
