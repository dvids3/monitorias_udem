<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
require_once __DIR__ . '/conexion.php';

// Verificar sesión

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header("Location: materia.php");
    exit();
}

$usuario = $_SESSION['usuario_email'];

// Conexión a la base de datos
// Consultar el informe específico
$stmt = $conn->prepare("SELECT id, titulo, contenido, horas, fecha_subida, imagenes FROM informes WHERE id = ? AND usuario_email = ?");
$stmt->bind_param("is", $id, $usuario);
$stmt->execute();
$result = $stmt->get_result();
$informe = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$informe) {
    echo "<p>Informe no encontrado o no autorizado.</p>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Informe completo - <?= htmlspecialchars($informe['titulo']) ?></title>
  <link rel="stylesheet" href="../estilo/materia.css">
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
    <h1>📋 <?= htmlspecialchars($informe['titulo']) ?></h1>
  </header>

  <section class="detalle-informe">
    <p><strong>Fecha:</strong> <?= date("d/m/Y", strtotime($informe['fecha_subida'])) ?></p>
    <p><strong>Horas trabajadas:</strong> <?= htmlspecialchars((string)$informe['horas'], ENT_QUOTES, 'UTF-8') ?>h</p>

    <h3>Contenido del informe:</h3>
    <p><?= nl2br(htmlspecialchars($informe['contenido'])) ?></p>

    <?php if (!empty($informe['imagenes'])): ?>
      <h3>Imágenes:</h3>
      <div class="imagenes-grandes">
        <?php 
        $imagenes = explode(',', $informe['imagenes']);
        foreach ($imagenes as $img):
          $img = trim($img);
          if (!empty($img)): ?>
            <img src="descargar_imagen_informe.php?id=<?= (int)$informe['id'] ?>&amp;img=<?= rawurlencode($img) ?>" alt="Imagen del informe">
          <?php endif;
        endforeach;
        ?>
      </div>
    <?php endif; ?>
  </section>

  <div class="acciones-informe" style="text-align:center; margin-top:30px;">
    <a href="materia.php" class="btn-volver">⬅️ Volver al panel</a>
  </div>

</body>
</html>
