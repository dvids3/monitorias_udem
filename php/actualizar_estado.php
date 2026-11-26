<?php
require_once __DIR__ . '/security.php';
require_role(['monitor'], true);
require_post();
require_csrf();
require_once __DIR__ . '/conexion.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = filter_var($_POST["id_postulacion"] ?? null, FILTER_VALIDATE_INT);
    $nuevoEstado = $_POST["estado"] ?? '';
    if (!$id || !in_array($nuevoEstado, ['Pendiente', 'Aprobado', 'Rechazado'], true)) json_response(['success' => false, 'message' => 'Datos no válidos.'], 400);

    $sql = "UPDATE postulaciones SET estado = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $nuevoEstado, $id);

    if ($stmt->execute()) {
        json_response(["success" => true]);
    } else {
        json_response(["success" => false, "message" => "Error al actualizar"], 500);
    }
}
?>
