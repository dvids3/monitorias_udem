<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante'], true);
require_post();
require_csrf();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) json_response(['ok' => false, 'error' => 'Solicitud no válida.'], 400);

$nombre = is_string($data['nombre'] ?? null) ? trim($data['nombre']) : '';
$programa = is_string($data['programa'] ?? null) ? trim($data['programa']) : '';
$texto = is_string($data['texto'] ?? null) ? trim($data['texto']) : '';
$idConvocatoria = filter_var($data['id_convocatoria'] ?? null, FILTER_VALIDATE_INT);
$usuarioEmail = $_SESSION['usuario_email'];
if ($nombre === '' || $programa === '' || $texto === '' || strlen($nombre) > 160 || strlen($programa) > 160 || strlen($texto) > 20000 || !$idConvocatoria) {
    json_response(['ok' => false, 'error' => 'Datos del CV no válidos.'], 400);
}

$stmt = $conn->prepare('SELECT id FROM convocatorias WHERE id = ? AND fecha_limite >= CURDATE() LIMIT 1');
$stmt->bind_param('i', $idConvocatoria);
$stmt->execute();
$available = $stmt->get_result()->num_rows === 1;
$stmt->close();
if (!$available) json_response(['ok' => false, 'error' => 'La convocatoria no está disponible.'], 404);

$stmt = $conn->prepare('SELECT id FROM postulaciones WHERE id_convocatoria = ? AND usuario_email = ? LIMIT 1');
$stmt->bind_param('is', $idConvocatoria, $usuarioEmail);
$stmt->execute();
$alreadyApplied = $stmt->get_result()->num_rows > 0;
$stmt->close();
if ($alreadyApplied) json_response(['ok' => false, 'error' => 'Ya tienes una postulación para esta convocatoria.'], 409);

try {
    $pdf = new Dompdf\Dompdf();
    $pdf->loadHtml('<!doctype html><html lang="es"><meta charset="utf-8"><body><h1>Hoja de vida</h1>' . nl2br(htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</body></html>');
    $pdf->setPaper('A4', 'portrait');
    $pdf->render();
} catch (Throwable $e) {
    error_log('CV PDF generation failed: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'No se pudo generar el PDF.'], 500);
}

$directory = __DIR__ . '/../uploads/postulaciones';
if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) json_response(['ok' => false, 'error' => 'No se pudo guardar el documento.'], 500);
$filename = bin2hex(random_bytes(16)) . '_CV.pdf';
$absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;
if (file_put_contents($absolutePath, $pdf->output(), LOCK_EX) === false) json_response(['ok' => false, 'error' => 'No se pudo guardar el documento.'], 500);
chmod($absolutePath, 0640);
$relativePath = '../uploads/postulaciones/' . $filename;

$stmt = $conn->prepare("INSERT INTO postulaciones (id_convocatoria, usuario_email, nombre, carrera, documento, estado, fecha) VALUES (?, ?, ?, ?, ?, 'Pendiente', NOW())");
$stmt->bind_param('issss', $idConvocatoria, $usuarioEmail, $nombre, $programa, $relativePath);
$saved = $stmt->execute();
$stmt->close();
$conn->close();
if (!$saved) {
    @unlink($absolutePath);
    json_response(['ok' => false, 'error' => 'No se pudo registrar la postulación.'], 500);
}
json_response(['ok' => true, 'mensaje' => 'Postulación registrada correctamente.']);
