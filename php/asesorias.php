<?php
require_once __DIR__ . '/security.php';
require_role(['monitor']);
require_post();
require_csrf();
require_once __DIR__ . '/conexion.php';

$id = filter_var($_POST['id_convocatoria'] ?? null, FILTER_VALIDATE_INT);
$email = filter_var(input_string($_POST, 'usuario_email', 254) ?? '', FILTER_VALIDATE_EMAIL);
$date = input_string($_POST, 'fecha', 10) ?? date('Y-m-d');
$time = input_string($_POST, 'hora', 8) ?? '10:00:00';
$style = input_string($_POST, 'estilo', 20) ?? 'default';
if (!$id || !$email || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time) || !in_array($style, ['default', 'estilo1', 'estilo2', 'estilo3', 'estilo4', 'estilo5'], true)) {
    http_response_code(400);
    exit('Datos de asignación no válidos.');
}

$check = $conn->prepare("SELECT id FROM postulaciones WHERE id_convocatoria = ? AND usuario_email = ? AND estado = 'Aprobado' LIMIT 1");
$check->bind_param('is', $id, $email);
$check->execute();
$approved = $check->get_result()->num_rows === 1;
$check->close();
if (!$approved) { http_response_code(403); exit('Solo se puede asignar una postulación aprobada.'); }

$check = $conn->prepare('SELECT id FROM asesorias WHERE id_convocatoria = ? AND usuario_email = ? LIMIT 1');
$check->bind_param('is', $id, $email);
$check->execute();
$exists = $check->get_result()->num_rows > 0;
$check->close();
if ($exists) { http_response_code(409); exit('La asesoría ya está asignada.'); }

$stmt = $conn->prepare("INSERT INTO asesorias (id_convocatoria, usuario_email, nombre_materia, fecha, hora, estado, estilo) SELECT c.id, ?, c.titulo, ?, ?, 'aprobado', ? FROM convocatorias c WHERE c.id = ?");
$stmt->bind_param('ssssi', $email, $date, $time, $style, $id);
if (!$stmt->execute() || $stmt->affected_rows !== 1) {
    error_log('Failed to create advisory: ' . $stmt->error);
    http_response_code(500);
    exit('No se pudo asignar la asesoría.');
}
echo 'Asesoría asignada correctamente.';
