<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
require_post();
require_csrf();
require_once __DIR__ . '/conexion.php';

$usuario = $_SESSION['usuario_email'];
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) { http_response_code(400); exit('ID de informe no válido.'); }

$stmt = $conn->prepare('SELECT horas, fecha_subida, imagenes FROM informes WHERE id = ? AND usuario_email = ? LIMIT 1');
$stmt->bind_param('is', $id, $usuario);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$report) { http_response_code(404); exit('Informe no encontrado.'); }

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('DELETE FROM informes WHERE id = ? AND usuario_email = ?');
    $stmt->bind_param('is', $id, $usuario);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Report deletion failed.');
    $stmt->close();

    $stmt = $conn->prepare('DELETE FROM horas WHERE usuario_email = ? AND horas = ? AND DATE(fecha_registro) = DATE(?) ORDER BY fecha_registro DESC LIMIT 1');
    $stmt->bind_param('sis', $usuario, $report['horas'], $report['fecha_subida']);
    if (!$stmt->execute()) throw new RuntimeException('Hours reconciliation failed.');
    $stmt->close();
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Report deletion failed: ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo eliminar el informe.');
}
$conn->close();

$directory = realpath(__DIR__ . '/../uploads');
if ($directory && !empty($report['imagenes'])) {
    foreach (array_map('trim', explode(',', $report['imagenes'])) as $image) {
        if (!preg_match('/^(?:[a-f0-9]{32}|img_[a-zA-Z0-9_-]{1,40})\.(jpg|jpeg|png|webp)$/', $image)) continue;
        $file = realpath($directory . DIRECTORY_SEPARATOR . $image);
        if ($file && strpos($file, $directory . DIRECTORY_SEPARATOR) === 0 && is_file($file)) @unlink($file);
    }
}
echo 'Informe eliminado correctamente.';
