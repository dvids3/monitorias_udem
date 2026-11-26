<?php
require_once __DIR__ . '/security.php';
require_role(['monitor'], true);
require_post();
require_csrf();
include("conexion.php");
header("Content-Type: application/json");

$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

if (!$email) {
  echo json_encode(["ok" => false, "msg" => "Email vacío"]);
  exit;
}

// Datos principales
$stmt = $conn->prepare("SELECT nombre, email FROM usuarios WHERE email = ? AND rol = 'monitor' LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
  echo json_encode(["ok" => false]);
  exit;
}
$user = $res->fetch_assoc();

// Totales
$stmt = $conn->prepare("SELECT COALESCE(SUM(horas), 0) AS total FROM horas WHERE usuario_email = ?");
$stmt->bind_param('s', $email); $stmt->execute();
$horas = $stmt->get_result()->fetch_assoc()['total'] ?? 0; $stmt->close();
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM informes WHERE usuario_email = ?");
$stmt->bind_param('s', $email); $stmt->execute();
$informes = $stmt->get_result()->fetch_assoc()['total'] ?? 0; $stmt->close();
$stmt = $conn->prepare("SELECT mensaje FROM alertas WHERE usuario_email = ? ORDER BY fecha DESC LIMIT 1");
$stmt->bind_param('s', $email); $stmt->execute();
$alerta = $stmt->get_result()->fetch_assoc()['mensaje'] ?? null; $stmt->close();

echo json_encode([
  "ok" => true,
  "nombre" => $user['nombre'],
  "email" => $user['email'],
  "horas" => $horas,
  "informes" => $informes,
  "ultima_alerta" => $alerta
]);
?>
