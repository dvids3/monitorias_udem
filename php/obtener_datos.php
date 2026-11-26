<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante'], true);
include("conexion.php");
header("Content-Type: application/json");

$id_convocatoria = isset($_GET['id']) ? intval($_GET['id']) : 0;
$usuario = $_SESSION['usuario_email'];

// Total de horas
$sql_horas = "SELECT SUM(horas) AS total_horas FROM informes WHERE usuario_email = ? AND id_convocatoria = ?";
$stmt1 = $conn->prepare($sql_horas);
$stmt1->bind_param("si", $usuario, $id_convocatoria);
$stmt1->execute();
$total_horas = $stmt1->get_result()->fetch_assoc()['total_horas'] ?? 0;

// Informes entregados
$sql_informes = "SELECT COUNT(*) AS total_informes FROM informes WHERE usuario_email = ? AND id_convocatoria = ?";
$stmt2 = $conn->prepare($sql_informes);
$stmt2->bind_param("si", $usuario, $id_convocatoria);
$stmt2->execute();
$total_informes = $stmt2->get_result()->fetch_assoc()['total_informes'] ?? 0;


// Alertas
$sql_alertas = "SELECT mensaje, fecha FROM alertas WHERE usuario_email = ? ORDER BY fecha DESC";
$stmt3 = $conn->prepare($sql_alertas);
$stmt3->bind_param("s", $usuario);
$stmt3->execute();
$result3 = $stmt3->get_result();

$alertas = [];
while ($row = $result3->fetch_assoc()) {
    $alertas[] = $row;
}

json_response([
    "horas" => $total_horas,
    "informes" => $total_informes,
    "alertas" => $alertas
]);
?>
