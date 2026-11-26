<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
require_post();
require_csrf();
include("conexion.php");

$usuario = $_SESSION['usuario_email'];

// Validar datos del formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titulo = input_string($_POST, 'titulo', 180) ?? '';
    $contenido = input_string($_POST, 'contenido', 20000) ?? '';
    $horas = filter_var($_POST['horas'] ?? null, FILTER_VALIDATE_INT);
    $fecha_subida = date("Y-m-d H:i:s");

    // Verificar campos requeridos
    if ($titulo === '' || $contenido === '' || !$horas || $horas > 8 || strlen($titulo) > 180 || strlen($contenido) > 20000) {
        http_response_code(400);
        exit("Datos del informe no válidos.");
    }

    $id_convocatoria = filter_var($_POST['id_convocatoria'] ?? null, FILTER_VALIDATE_INT);
    if (!$id_convocatoria || $id_convocatoria <= 0) { http_response_code(400); exit('Convocatoria no válida.'); }
    $check = $conn->prepare("SELECT id FROM asesorias WHERE id_convocatoria = ? AND usuario_email = ? LIMIT 1");
    $check->bind_param('is', $id_convocatoria, $usuario);
    $check->execute();
    $allowed = $check->get_result()->num_rows > 0;
    $check->close();
    if (!$allowed) { http_response_code(403); exit('No tienes esta asesoría asignada.'); }

    // Procesar imágenes (si las hay)
    $imagenes_guardadas = [];
    $directorio_subida = __DIR__ . '/../uploads/';

    if (!file_exists($directorio_subida)) {
        mkdir($directorio_subida, 0750, true);
    }

    if (!empty($_FILES['imagenes']['name'][0])) {
        if (count($_FILES['imagenes']['name']) > 5) { http_response_code(400); exit('Máximo cinco imágenes por informe.'); }
        foreach ($_FILES['imagenes']['name'] as $key => $original) {
            $file = ['name' => $original, 'type' => $_FILES['imagenes']['type'][$key] ?? '', 'tmp_name' => $_FILES['imagenes']['tmp_name'][$key] ?? '', 'error' => $_FILES['imagenes']['error'][$key] ?? UPLOAD_ERR_NO_FILE, 'size' => $_FILES['imagenes']['size'][$key] ?? 0];
            try { validate_upload($file, ['image/jpeg', 'image/png', 'image/webp'], 5 * 1024 * 1024); }
            catch (RuntimeException $e) {
                foreach ($imagenes_guardadas as $archivoGuardado) @unlink($directorio_subida . $archivoGuardado);
                http_response_code(400);
                exit('Archivo de imagen no valido.');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
            $nombre_final = bin2hex(random_bytes(16)) . '.' . $extension;
            $ruta_final = $directorio_subida . $nombre_final;
            if (!move_uploaded_file($file['tmp_name'], $ruta_final)) {
                foreach ($imagenes_guardadas as $archivoGuardado) @unlink($directorio_subida . $archivoGuardado);
                http_response_code(500);
                exit('No se pudo guardar una imagen adjunta.');
            }
            $imagenes_guardadas[] = $nombre_final;
        }
    }

    // Convertir lista de imágenes a texto para guardar en BD
    $imagenes_str = implode(",", $imagenes_guardadas);

    // Insertar en la base de datos
    $id_convocatoria = intval($_POST['id_convocatoria']); // ✅ lo traemos del formulario
    if (!$id_convocatoria || !$allowed) { http_response_code(403); exit('No tienes esta asesoría asignada.'); }
    $stmt = $conn->prepare("INSERT INTO informes (usuario_email, id_convocatoria, titulo, contenido, horas, fecha_subida, imagenes) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sississ", $usuario, $id_convocatoria, $titulo, $contenido, $horas, $fecha_subida, $imagenes_str);


    $conn->begin_transaction();
    if ($stmt->execute()) {
             // 🔹 NUEVO: registrar horas acumuladas
        $stmt_horas = $conn->prepare("INSERT INTO horas (usuario_email, horas, fecha_registro) VALUES (?, ?, ?)");
        $stmt_horas->bind_param("sis", $usuario, $horas, $fecha_subida);
        if (!$stmt_horas->execute()) {
            $conn->rollback();
            foreach ($imagenes_guardadas as $archivoGuardado) @unlink($directorio_subida . $archivoGuardado);
            http_response_code(500);
            exit('No se pudo registrar el total de horas.');
        }
        $stmt_horas->close();
        $conn->commit();

        header("Location: materia.php?exito=1");
        exit();
    } else {
        $conn->rollback();
        error_log('Failed to save report: ' . $stmt->error);
        foreach ($imagenes_guardadas as $archivoGuardado) @unlink($directorio_subida . $archivoGuardado);
        header("Location: materia.php?id=" . (int)$id_convocatoria . "&error=1");
        exit();

    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: materia.php");
    exit();
}
?>
