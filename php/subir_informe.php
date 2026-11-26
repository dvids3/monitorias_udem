<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
require_post();
require_csrf();
include("conexion.php"); // Ajusta la ruta según tu estructura

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["archivo"])) {
    $usuario = $_SESSION['usuario_email'];
    $titulo = trim($_POST['titulo'] ?? '');
    $archivo = $_FILES['archivo'];
    if ($titulo === '' || strlen($titulo) > 180) { http_response_code(400); exit('Título no válido.'); }
    try { validate_upload($archivo, ['application/pdf'], 10 * 1024 * 1024); }
    catch (RuntimeException $e) { http_response_code(400); exit('El informe debe ser un PDF válido de máximo 10 MB.'); }

    // Asegurar que exista la carpeta
    if (!file_exists("../informes")) {
        mkdir("../informes", 0750, true);
    }

    // Nombre único
    $nombreArchivo = bin2hex(random_bytes(16)) . '.pdf';
    $rutaDestino = "../informes/" . $nombreArchivo;

    if (move_uploaded_file($archivo["tmp_name"], $rutaDestino)) {
        $sql = "INSERT INTO informes (usuario_email, titulo, archivo) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $usuario, $titulo, $nombreArchivo);
        $stmt->execute();

        echo "✅ Informe subido correctamente.";
    } else {
        echo "❌ Error al subir el archivo.";
    }
}
?>
