<?php
require_once __DIR__ . '/security.php';
require_role(['monitor']);
require_post();
require_csrf();
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $correo = input_string($_POST, 'correo_monitor', 254) ?? '';
  $mensaje = input_string($_POST, 'mensaje', 2000) ?? '';

  if (empty($correo) || empty($mensaje)) {
    echo "❌ Debes escribir un mensaje.";
    exit();
  }
  if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($mensaje) > 2000) {
    http_response_code(400);
    exit('Datos de alerta no válidos.');
  }

  $sql = "INSERT INTO alertas (usuario_email, mensaje) SELECT email, ? FROM usuarios WHERE email = ? AND rol = 'monitor' LIMIT 1";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ss", $mensaje, $correo);

  if ($stmt->execute() && $stmt->affected_rows === 1) {
    echo "✅ Alerta enviada correctamente.";
  } else {
    echo "❌ Error al enviar la alerta.";
  }
}
?>
