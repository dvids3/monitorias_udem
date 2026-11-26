<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['monitor']);
include("conexion.php");

// Verificar sesión

if (!isset($_GET['id'])) {
    header("Location: alertas_y_control.php");
    exit();
}

$id = intval($_GET['id']);

// Consultar informe específico
$stmt = $conn->prepare("SELECT usuario_email, titulo, contenido, horas, fecha_subida, imagenes FROM informes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$informe = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$informe) {
    echo "<p>Informe no encontrado.</p>";
    exit();
}

// 📸 Leer imágenes separadas por comas (no JSON)
$imagenes = [];
if (!empty($informe['imagenes'])) {
    $imagenes = explode(",", $informe['imagenes']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Informe completo - <?= htmlspecialchars($informe['titulo']) ?></title>
<link rel="stylesheet" href="../estilo/materia.css">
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

        <div class="acciones-informe" style="text-align:center; margin-top:30px;">
        <a href="alertas_y_control.php" class="btn-volver">⬅️ Volver al panel</a>
    </div>

<header class="header">
  <h1>📋 <?= htmlspecialchars($informe['titulo']) ?></h1>
  <p><strong>Autor: </strong> <?= htmlspecialchars($informe['usuario_email']) ?></p>
</header>

<section class="detalle-informe">
  <p><strong>Fecha: </strong> <?= date("d/m/Y", strtotime($informe['fecha_subida'])) ?></p>
  <p><strong>Horas trabajadas: </strong> <?= htmlspecialchars($informe['horas']) ?>h</p>

  <h3>Contenido del informe:</h3>
  <p><?= nl2br(htmlspecialchars($informe['contenido'])) ?></p>

  <?php if (!empty($imagenes)): ?>
      <h3>Imágenes adjuntas:</h3>
      <div class="imagenes-grandes">
          <?php foreach ($imagenes as $img): 
              $img = trim($img);
              if (!empty($img)): ?>
                  <img src="descargar_imagen_informe.php?id=<?= (int)$id ?>&amp;img=<?= rawurlencode($img) ?>" alt="Imagen del informe">
              <?php endif;
          endforeach; ?>
      </div>
  <?php else: ?>
      <p>No hay imágenes adjuntas.</p>
  <?php endif; ?>
</section>
</body>
</html>
