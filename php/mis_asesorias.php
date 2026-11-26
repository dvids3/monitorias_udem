<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
require_once "conexion.php";
$usuario_email = $_SESSION['usuario_email'];

$result = $conn->prepare("SELECT * FROM asesorias WHERE usuario_email = ?");
$result->bind_param("s", $usuario_email);
$result->execute();
$asesorias = $result->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Mis Asesorías</title>
  <link rel="stylesheet" href="../estilo/mis_asesorias.css">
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
        <h1>Mis Asesorias 📋</h1>
        <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo">
    </header>
    
  <section class="contenedor-asesorias">
    <?php if ($asesorias->num_rows > 0): ?>
      <?php while ($a = $asesorias->fetch_assoc()): ?>
        <?php
            $estilos = ['estilo1', 'estilo2', 'estilo3', 'estilo4', 'estilo5'];
            $estilo_aleatorio = $estilos[array_rand($estilos)];
            ?>
            <div class="card-asesoria <?= $estilo_aleatorio ?>">
          <h2><?= htmlspecialchars($a['nombre_materia']) ?></h2>
          <a href="materia.php?id=<?= urlencode($a['id']) ?>" class="btn-entrar">Entrar</a></div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>No tienes asesorías aún.</p>
    <?php endif; ?>
  </section>
<script src="../script/sidebar.js" defer></script>
<script src="../script/mis_asesorias.js" defer></script>
<script src="../script/header.js" defer></script>
</body>
</html>
