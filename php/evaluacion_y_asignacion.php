<?php
require_once __DIR__ . '/security.php';
require_role(['monitor']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') require_csrf();
include('conexion.php'); // conexión con la base de datos

// --- Si se actualiza el estado de una postulación ---
if (isset($_POST['id']) && isset($_POST['estado'])) {
  $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
  $estado = $_POST['estado'];
  if (!$id || !in_array($estado, ['Pendiente', 'Aprobado', 'Rechazado'], true)) {
    http_response_code(400);
    exit('Datos no válidos.');
  }

  $sql = "UPDATE postulaciones SET estado = ? WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("si", $estado, $id);
  $stmt->execute();
  $stmt->close();
}

// --- Obtener todas las postulaciones ---
$resultado = $conn->query("
  SELECT p.*, c.titulo
  FROM postulaciones p
  LEFT JOIN convocatorias c ON p.id_convocatoria = c.id
  ORDER BY p.id DESC
");
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Evaluación y Asignación - Profesor</title>
  <link rel="stylesheet" href="../estilo/evaluacion_y_asignacion.css">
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

  <!-- ====== HEADER ====== -->
  <header class="header">
    <h1>Evaluación y Asignación</h1>
    <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo">
  </header>

  <main class="contenedor">
    <section class="lista-postulaciones">
      <h2>Listado de Postulaciones</h2>

      <?php if ($resultado && $resultado->num_rows > 0): ?>
        <?php while ($fila = $resultado->fetch_assoc()): ?>
          <div class="postulacion-card">
            <p><strong>Se postula a:</strong> <?= htmlspecialchars($fila['titulo']) ?></p>
            <p><strong>Nombre:</strong> <?= htmlspecialchars($fila['nombre']) ?></p>
            <p><strong>Carrera:</strong> <?= htmlspecialchars($fila['carrera']) ?></p>
            <p><strong>Documento:</strong> 
              <a href="descargar_cv.php?id=<?= (int)$fila['id'] ?>" target="_blank" rel="noopener noreferrer">Ver PDF</a>
            </p>
            <p><strong>Estado actual:</strong> <?= htmlspecialchars($fila['estado']) ?></p>
            
            <!-- Botón para análisis con IA -->
            <div class="analisis-ia">
            <button type="button" onclick="analizarCVIA(<?= (int)$fila['id'] ?>)">
                🔍 Analizar con IA
            </button>
            <div id="resultado-ia-<?= (int)$fila['id'] ?>" class="resultado-ia"></div>
            </div>


          <!-- Formulario para cambiar el estado -->
          <form class="sub" onsubmit="actualizarEstado(event, <?= (int)$fila['id'] ?>)">
            <?= csrf_field() ?>
            <label for="estado_<?= (int)$fila['id'] ?>">Actualizar estado:</label>
            <select name="estado" id="estado_<?= (int)$fila['id'] ?>">
                <option value="Pendiente" <?= $fila['estado'] == 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                <option value="Aprobado" <?= $fila['estado'] == 'Aprobado' ? 'selected' : '' ?>>Aprobado</option>
                <option value="Rechazado" <?= $fila['estado'] == 'Rechazado' ? 'selected' : '' ?>>Rechazado</option>
            </select>
            <button type="submit">Guardar</button>
            <span id="mensaje-<?= (int)$fila['id'] ?>" class="mensaje"></span>
          </form>

          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <p>No hay postulaciones registradas.</p>
      <?php endif; ?>

    </section>
  </main>

  <?php
  if (isset($conn) && $conn instanceof mysqli) {
      $conn->close();
  }
  ?>

  <link rel="stylesheet" href="../estilo/sidebar.css">
  <script src="../script/sidebar.js"defer></script>
  <script src="../script/evaluacion_y_asignacion.js"defer></script>
  <script src="../script/header.js" defer></script>
</body>
</html>
