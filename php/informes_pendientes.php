<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['monitor']);
include("conexion.php");


// Solo informes pendientes
$sql = "SELECT i.id, i.titulo, i.usuario_email, i.fecha_subida, i.contenido, i.imagenes
        FROM informes i
        ORDER BY i.fecha_subida DESC";
$pendientes = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Informes Pendientes</title>
  <link rel="stylesheet" href="../estilo/alertas_y_control.css">
  <link rel="stylesheet" href="../estilo/sidebar.css">
  <link rel="stylesheet" href="../estilo/header.css">  
  <script src="../script/sidebar.js"defer></script>
  <script src="../script/header.js" defer></script>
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
        <h1>  Informes 📋</h1>
        <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo">
    </header>

  <main class="sos">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Materia</th>
          <th>Estudiante</th>
          <th>Fecha</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($i = $pendientes->fetch_assoc()): ?>
        <tr>
                <td><?= (int)$i['id'] ?></td>
          <td><?= htmlspecialchars($i['titulo']) ?></td>
          <td><?= htmlspecialchars($i['usuario_email']) ?></td>
                <td><?= htmlspecialchars($i['fecha_subida'], ENT_QUOTES, 'UTF-8') ?></td>
          <td>
            <a href="ver_informe_profesor.php?id=<?= (int)$i['id'] ?>" class="btn ver">👀 Revisar</a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </main>

    <div class="acciones-informe" style="text-align:center; margin-top:30px;">
        <a href="alertas_y_control.php" class="btn-volver">⬅️ Volver al panel</a>
    </div>
</body>
</html>
