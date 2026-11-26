<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
require_post();
require_csrf();
require_once __DIR__ . '/conexion.php';

$fecha = input_string($_POST, 'fecha', 10) ?? '';
$horas = filter_var($_POST['horas'] ?? null, FILTER_VALIDATE_INT);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !$horas || $horas > 24) {
    http_response_code(400);
    exit('Fecha u horas no válidas.');
}

$stmt = $conn->prepare('INSERT INTO horas (usuario_email, fecha, horas) VALUES (?, ?, ?)');
if (!$stmt) {
    error_log('Failed to prepare hour registration: ' . $conn->error);
    http_response_code(500);
    exit('No se pudieron registrar las horas.');
}
$stmt->bind_param('ssi', $_SESSION['usuario_email'], $fecha, $horas);
if (!$stmt->execute()) {
    error_log('Failed to register hours: ' . $stmt->error);
    http_response_code(500);
    exit('No se pudieron registrar las horas.');
}
echo 'Horas registradas correctamente.';
