<?php
require_once __DIR__ . '/security.php';
require_role(['monitor']);
require_post();
require_csrf();
include("conexion.php");

if (isset($_POST['id'])) {
    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    if (!$id || $id <= 0) { http_response_code(400); exit('ID no válido.'); }

    $check = $conn->prepare("SELECT (SELECT COUNT(*) FROM postulaciones WHERE id_convocatoria = ?) + (SELECT COUNT(*) FROM informes WHERE id_convocatoria = ?) AS dependencias");
    $check->bind_param('ii', $id, $id);
    $check->execute();
    $hasRecords = (int)$check->get_result()->fetch_assoc()['dependencias'] > 0;
    $check->close();
    if ($hasRecords) { http_response_code(409); exit('No se puede eliminar: la convocatoria tiene postulaciones o informes asociados.'); }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("DELETE FROM asesorias WHERE id_convocatoria = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("DELETE FROM convocatorias WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('Convocatoria no encontrada.');
        $stmt->close();
        $conn->commit();
        echo "Convocatoria eliminada correctamente";
    } catch (Throwable $e) {
        $conn->rollback();
        http_response_code(500);
        echo "No se pudo eliminar la convocatoria.";
    }
} else {
    http_response_code(400);
    echo 'Falta el ID de la convocatoria.';
}
$conn->close();
?>
