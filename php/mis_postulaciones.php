<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
include("conexion.php");

// Eliminar una postulación si se envía el formulario
if (isset($_POST['eliminar_id'])) {
    require_csrf();
    $id = intval($_POST['eliminar_id']);
    $lookup = $conn->prepare("SELECT documento FROM postulaciones WHERE id = ? AND usuario_email = ? AND estado <> 'Aprobado' LIMIT 1");
    $lookup->bind_param('is', $id, $_SESSION['usuario_email']);
    $lookup->execute();
    $owned = $lookup->get_result()->fetch_assoc();
    $lookup->close();
    if (!$owned) { http_response_code(403); exit('No se puede quitar esta postulación.'); }
    $sql = "DELETE FROM postulaciones WHERE id = ? AND usuario_email = ? AND estado <> 'Aprobado'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $id, $_SESSION['usuario_email']);
    $stmt->execute();
    $deleted = $stmt->affected_rows === 1;
    $stmt->close();
    if ($deleted) {
        $directory = realpath(__DIR__ . '/../uploads/postulaciones');
        $file = $directory ? realpath($directory . DIRECTORY_SEPARATOR . basename($owned['documento'])) : false;
        if ($file && strpos($file, $directory . DIRECTORY_SEPARATOR) === 0 && is_file($file)) @unlink($file);
    }

    // Redirige con un parámetro temporal
    header("Location: mis_postulaciones.php?toast=ok");
    exit;
}

// Traer todas las postulaciones
$sql = "SELECT p.id, p.id_convocatoria, p.nombre, p.carrera, p.documento, p.estado, p.fecha, p.usuario_email, c.titulo
        FROM postulaciones p
        LEFT JOIN convocatorias c ON p.id_convocatoria = c.id
        WHERE p.usuario_email = ?
        ORDER BY p.id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $_SESSION['usuario_email']);
$stmt->execute();
$result = $stmt->get_result();

// Separar por estado
$aprobadas = [];
$rechazadas = [];
$pendientes = [];

if ($result && $result->num_rows > 0) {
    while ($fila = $result->fetch_assoc()) {
        switch ($fila['estado']) {
            case 'Aprobado': $aprobadas[] = $fila; break;
            case 'Rechazado': $rechazadas[] = $fila; break;
            case 'Pendiente': $pendientes[] = $fila; break;
        }
    }
}

if (isset($conn) && $conn instanceof mysqli) $conn->close();

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mis Postulaciones</title>
<link rel="stylesheet" href="../estilo/mis_postulaciones.css">
<link rel="stylesheet" href="../estilo/sidebar.css">
<link rel="stylesheet" href="../estilo/header.css">
<script src="../script/cambiar_fondo.js" defer></script>
  <link rel="stylesheet" href="../estilo/cambia_fondo.css">
</head>
<body>

  <button id="btn-arriba" title="Volver arriba">↑</button>


  <div class="glass-radio-group">
    <input type="radio" name="fondo" id="fondo1" checked />
    <label for="fondo1">Imagen</label>

    <input type="radio" name="fondo" id="fondo2" />
    <label for="fondo2">Video</label>

    <input type="radio" name="fondo" id="fondo3" />
    <label for="fondo3">En vivo</label>

    <div class="glass-glider"></div>
  </div>

  <!-- Contenedor del fondo -->
  <div id="background-container">
    <img id="bg-image" src="../imagenes/fondo.png" alt="Fondo" />
    <video id="bg-video" src="../videos/videofondo-web.mp4" muted loop></video>
  <iframe
    id="bg-live"
    src="https://www.youtube.com/embed/8vZZMvqBNHQ?autoplay=1&mute=1&controls=0&showinfo=0&loop=1&playlist=8vZZMvqBNHQ&modestbranding=1"
    frameborder="0"
    allow="autoplay; encrypted-media"
    allowfullscreen
  ></iframe>
  </div>

<header class="header">
    <h1>Mis Postulaciones 📋</h1>
    <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo">
</header>

<main class="contenedor">
    <section class="lista-postulaciones">
        <h2>Listado de Postulaciones</h2>

        <div class="columna-unica">
    <!-- SECCIÓN APROBADAS -->
            <div class="seccion-postulaciones">
                <h3>Aprobadas ✅</h3>
                <div class="carrusel coverflow" id="carrusel-aprobadas">
                    <?php foreach($aprobadas as $fila): ?>
                    <div class="postulacion-card">
                        <h4><?= htmlspecialchars($fila['titulo'] ?? 'Convocatoria desconocida') ?></h4>
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($fila['nombre']) ?></p>
                        <p><strong>Carrera:</strong> <?= htmlspecialchars($fila['carrera']) ?></p>
                        <p><strong>Fecha:</strong> <?= htmlspecialchars($fila['fecha']) ?></p>
                        <p><strong>Documento:</strong> 
                            <a href="descargar_cv.php?id=<?= (int)$fila['id'] ?>" target="_blank" rel="noopener noreferrer">Ver PDF</a>
                        </p>

                        <!-- ✅ Solo aparece si está Aprobado -->
                        <!-- ✅ Solo aparece si está Aprobado -->
                        <?php if ($fila['estado'] === 'Aprobado'): ?>
                        <form action="crear_asesoria.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_convocatoria" value="<?= htmlspecialchars($fila['id_convocatoria']) ?>">
                            <input type="hidden" name="usuario_email" value="<?= htmlspecialchars($fila['usuario_email'] ?? ($_SESSION['usuario_email'] ?? '')) ?>">
                            <input type="hidden" name="nombre_materia" value="<?= htmlspecialchars($fila['nombre']) ?>">
                            <button type="submit" class="btn-asesorias">📘 Ir a mis asesorías</button>
                        </form>
                        <?php endif; ?>


                        <!-- Botón eliminar postulación -->
                        <form method="POST" class="form-eliminar">
                            <?= csrf_field() ?>
                            <input type="hidden" name="eliminar_id" value="<?= (int)$fila['id'] ?>">
                            <button type="button" class="btn-quitar" onclick="abrirConfirmacion(this)">
                                ❌ Quitar postulación
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>

                    <button class="btn-prev" onclick="moverCarrusel('aprobadas', -1)">&#10094;</button>
                    <button class="btn-next" onclick="moverCarrusel('aprobadas', 1)">&#10095;</button>
                </div>
            </div>


            <!-- SECCIÓN RECHAZADAS -->
            <div class="seccion-postulaciones">
                <h3>Rechazadas ❌</h3>
                <div class="carrusel coverflow" id="carrusel-rechazadas">
                    <?php foreach($rechazadas as $fila): ?>
                    <div class="postulacion-card">
                        <h4><?= htmlspecialchars($fila['titulo'] ?? 'Convocatoria desconocida') ?></h4>
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($fila['nombre']) ?></p>
                        <p><strong>Carrera:</strong> <?= htmlspecialchars($fila['carrera']) ?></p>
                        <p><strong>Fecha:</strong> <?= htmlspecialchars($fila['fecha']) ?></p>
                        <p><strong>Documento:</strong> <a href="descargar_cv.php?id=<?= (int)$fila['id'] ?>" target="_blank" rel="noopener noreferrer">Ver PDF</a></p>
                    <form method="POST" class="form-eliminar">
                        <?= csrf_field() ?>
                        <input type="hidden" name="eliminar_id" value="<?= (int)$fila['id'] ?>">
                        <button type="button" class="btn-quitar" onclick="abrirConfirmacion(this)">❌ Quitar postulación</button>
                    </form>

                    </div>
                    <?php endforeach; ?>
                    <button class="btn-prev" onclick="moverCarrusel('rechazadas', -1)">&#10094;</button>
                    <button class="btn-next" onclick="moverCarrusel('rechazadas', 1)">&#10095;</button>
                </div>
            </div>

            <!-- SECCIÓN PENDIENTES -->
            <div class="seccion-postulaciones">
                <h3>Pendientes ⏳</h3>
                <div class="carrusel coverflow" id="carrusel-pendientes">
                    <?php foreach($pendientes as $fila): ?>
                    <div class="postulacion-card">
                        <h4><?= htmlspecialchars($fila['titulo'] ?? 'Convocatoria desconocida') ?></h4>
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($fila['nombre']) ?></p>
                        <p><strong>Carrera:</strong> <?= htmlspecialchars($fila['carrera']) ?></p>
                        <p><strong>Fecha:</strong> <?= htmlspecialchars($fila['fecha']) ?></p>
                        <p><strong>Documento:</strong> <a href="descargar_cv.php?id=<?= (int)$fila['id'] ?>" target="_blank" rel="noopener noreferrer">Ver PDF</a></p>
                    <form method="POST" class="form-eliminar">
                        <?= csrf_field() ?>
                        <input type="hidden" name="eliminar_id" value="<?= (int)$fila['id'] ?>">
                        <button type="button" class="btn-quitar" onclick="abrirConfirmacion(this)">❌ Quitar postulación</button>
                    </form>

                    </div>
                    <?php endforeach; ?>
                    <button class="btn-prev" onclick="moverCarrusel('pendientes', -1)">&#10094;</button>
                    <button class="btn-next" onclick="moverCarrusel('pendientes', 1)">&#10095;</button>
                </div>
            </div>
        </div> 
    </section>
</main>

<!-- Modal de confirmación -->
<div class="modal-confirmacion" id="modalConfirmacion">
  <div class="modal-contenido">
    <h3>¿Seguro que deseas eliminar esta postulación?</h3>
    <div class="modal-botones">
      <button id="cancelarEliminar" class="btn-cancelar">Cancelar</button>
      <button id="confirmarEliminar" class="btn-confirmar">Eliminar</button>
    </div>
  </div>
</div>

<?php if (isset($_GET['toast']) && $_GET['toast'] === 'ok'): ?>
<script>
  window.addEventListener('DOMContentLoaded', () => {
    mostrarToast('ok', '🗑️ Postulación eliminada correctamente');
    // Limpia la URL después de mostrarlo
    window.history.replaceState({}, document.title, 'mis_postulaciones.php');
  });
</script>
<?php endif; ?>

<script src="../script/sidebar.js" defer></script>
<script src="../script/mis_postulaciones.js" defer></script>
<script src="../script/header.js" defer></script>
</body>
</html>
