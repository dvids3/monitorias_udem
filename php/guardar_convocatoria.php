<?php
require_once __DIR__ . '/security.php';
require_role(['monitor']);
require_post();
require_csrf();
require_once __DIR__ . '/conexion.php';

$titulo = input_string($_POST, 'titulo', 180) ?? '';
$descripcion = input_string($_POST, 'descripcion', 10000) ?? '';
$fecha = input_string($_POST, 'fecha', 10) ?? '';
if ($titulo === '' || $descripcion === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || $fecha < date('Y-m-d')) {
    http_response_code(400);
    exit('Datos de convocatoria no válidos.');
}

$stmt = $conn->prepare('INSERT INTO convocatorias (titulo, descripcion, fecha_limite, fecha_creacion) VALUES (?, ?, ?, NOW())');
$stmt->bind_param('sss', $titulo, $descripcion, $fecha);
if (!$stmt->execute()) {
    error_log('Failed to save convocatoria: ' . $stmt->error);
    http_response_code(500);
    exit('No se pudo guardar la convocatoria.');
}
echo 'Convocatoria publicada correctamente.';
