<?php
require_once __DIR__ . '/security.php';
require_role(['monitor']);
require_post();
require_csrf();
include("conexion.php");

if (isset($_POST['id'], $_POST['titulo'], $_POST['descripcion'], $_POST['fecha'])) {
    $id = intval($_POST['id']);
    $titulo = input_string($_POST, 'titulo', 180) ?? '';
    $descripcion = input_string($_POST, 'descripcion', 10000) ?? '';
    $fecha = input_string($_POST, 'fecha', 10) ?? '';

    if ($titulo === '' || $descripcion === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        http_response_code(400);
        exit('Datos de convocatoria no válidos.');
    }
    $stmt = $conn->prepare("UPDATE convocatorias SET titulo=?, descripcion=?, fecha_limite=? WHERE id=?");
    $stmt->bind_param("sssi", $titulo, $descripcion, $fecha, $id);
    if ($stmt->execute()) {
        echo "Convocatoria actualizada correctamente";
    } else {
        http_response_code(500);
        echo "Error al actualizar la convocatoria";
    }
    $stmt->close();
}
$conn->close();
?>
