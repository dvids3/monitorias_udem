<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
require_post();
require_csrf();
require_once "conexion.php";

$usuario_email = $_SESSION['usuario_email'] ?? null;
$id_convocatoria = $_POST['id_convocatoria'] ?? null;

if (!$usuario_email || !$id_convocatoria) {
    echo "<script>alert('❌ No se pudo crear la asesoría. Faltan datos.'); window.location.href='mis_postulaciones.php';</script>";
    exit();
}

// Obtener el título de la convocatoria (nombre de la materia)
$sql = "SELECT c.titulo FROM convocatorias c INNER JOIN postulaciones p ON p.id_convocatoria = c.id WHERE c.id = ? AND p.usuario_email = ? AND p.estado = 'Aprobado' LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $id_convocatoria, $usuario_email);
$stmt->execute();
$resultado = $stmt->get_result();
$convocatoria = $resultado->fetch_assoc();
$stmt->close();

if (!$convocatoria) {
    echo "<script>alert('❌ Convocatoria no encontrada.'); window.location.href='mis_postulaciones.php';</script>";
    exit();
}

$nombre_materia = $convocatoria['titulo']; // correcto

// Verificar si ya existe una asesoría para ese usuario y convocatoria
$check = $conn->prepare("SELECT id FROM asesorias WHERE usuario_email = ? AND id_convocatoria = ?");
$check->bind_param("si", $usuario_email, $id_convocatoria);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    // Crear asesoría correctamente
    $fecha = date("Y-m-d");
    $hora = date("H:i");
    $estado = "Pendiente";
    $estilo = "estilo1";

    $insert = $conn->prepare("INSERT INTO asesorias (id_convocatoria, usuario_email, nombre_materia, fecha, hora, estado, estilo)
                              VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insert->bind_param("issssss", $id_convocatoria, $usuario_email, $nombre_materia, $fecha, $hora, $estado, $estilo);
    $insert->execute();
    $insert->close();
}

$check->close();
$conn->close();

header("Location: mis_asesorias.php");
exit();
?>
