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

    // Actualizar estado en postulaciones
    $sql = "UPDATE postulaciones SET estado = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $nuevoEstado, $id);
    if (!$stmt->execute()) {
        error_log('Failed to update application status: ' . $stmt->error);
        json_response(["success" => false, "message" => "No se pudo actualizar la postulación."], 500);
    }

    // --- Crear asesoría automáticamente si se aprueba ---
    if ($nuevoEstado === "Aprobado") {
        // ✅ Traer datos reales desde postulaciones y convocatorias
        $query = "
            SELECT 
                p.id_convocatoria, 
                p.nombre AS nombre_estudiante, 
                p.usuario_email, 
                c.titulo AS nombre_materia
            FROM postulaciones p
            JOIN convocatorias c ON p.id_convocatoria = c.id
            WHERE p.id = ?
        ";

        $stmt2 = $conn->prepare($query);
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $resultado = $stmt2->get_result();

        if ($row = $resultado->fetch_assoc()) {
            $id_convocatoria = $row['id_convocatoria'];
            $usuario_email   = $row['usuario_email'];
            $nombre_materia  = $row['nombre_materia'];

            $fecha = date("Y-m-d");
            $hora = date("H:i");
            $estado_asesoria = "Pendiente";
            $estilo = "estilo1";

            $check = $conn->prepare("SELECT id FROM asesorias WHERE id_convocatoria = ? AND usuario_email = ? LIMIT 1");
            $check->bind_param('is', $id_convocatoria, $usuario_email);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();
            if (!$exists) $insert = $conn->prepare("
                INSERT INTO asesorias (id_convocatoria, usuario_email, nombre_materia, fecha, hora, estado, estilo)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            if (!$exists) {
            $insert->bind_param(
                "issssss",
                $id_convocatoria,
                $usuario_email,
                $nombre_materia,
                $fecha,
                $hora,
                $estado_asesoria,
                $estilo
            );
            $insert->execute();
            $insert->close();
            }
        }

        $stmt2->close();
    }

    $stmt->close();
    json_response(["success" => true, "message" => "Postulación actualizada."]);
}
?>
