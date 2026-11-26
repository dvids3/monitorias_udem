<?php
require_once __DIR__ . '/security.php';
require_role(['monitor']);
require_once __DIR__ . '/conexion.php';

// Obtener convocatorias existentes
$convocatorias = $conn->query("SELECT * FROM convocatorias ORDER BY fecha_creacion DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Convocatorias - Profesor</title>
  <link rel="stylesheet" href="../estilo/convocatorias_profesor.css">
  <link rel="stylesheet" href="../estilo/sidebar.css">
  <link rel="stylesheet" href="../estilo/header.css">
  <link rel="stylesheet" href="../estilo/cambia_fondo.css">
  <script src="../script/convocatorias_profesor.js" defer></script>
  <script src="../script/sidebar.js" defer></script>
  <script src="../script/header.js" defer></script>
  <script src="../script/cambiar_fondo.js" defer></script>
</head>
<body>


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

<!-- 🎙️ ASISTENTE DE VOZ + IA -->
<section class="asistente-voz">
  <h3>🎙️ Asistente IA por voz</h3>
  <canvas id="bg-puntos"></canvas>
  <p>Puedes hacer clic en el micrófono y dicta la convocatoria (puedes mencionar nombre, descripción, fecha límite).</p>
  <p>o</p>
  <p>Escribirla manualmente</p>
  <button type="button" id="btn-asistente">🎤 Empezar a dictar</button>
  <div id="voz-estado">Esperando…</div>
</section>

<button id="btn-arriba" title="Volver arriba">↑</button>

<header class="header">
  <h1>📢 Convocatorias - Profesor</h1>
  <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo-udem">
</header>

<main>
  <!-- ===== CREAR CONVOCATORIA ===== -->
  <section class="formulario-convocatoria">
    <h2>Crear nueva convocatoria</h2>
    <form id="form-convocatoria" method="POST">
      <?= csrf_field() ?>
      <label for="titulo">Título</label>
      <input type="text" id="titulo" name="titulo" required>

      <label for="descripcion">Descripción</label>
      <textarea id="descripcion" name="descripcion" required></textarea>

      <label for="fecha">Fecha límite</label>
      <input type="date" id="fecha" name="fecha" required>

      <button type="submit">Publicar convocatoria</button>
    </form>
  </section>

  <!-- ===== LISTA DE CONVOCATORIAS ===== -->
  <section class="lista-convocatorias">
  <h2>Convocatorias creadas</h2>
  <ul id="lista-convocatorias">
    <?php if ($convocatorias->num_rows > 0): ?>
      <?php while ($c = $convocatorias->fetch_assoc()): ?>
        <li data-id="<?= (int)$c['id'] ?>">
          <h3><?= htmlspecialchars($c['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
          <p><?= htmlspecialchars($c['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
          <p><strong>Fecha límite:</strong> <?= htmlspecialchars($c['fecha_limite'], ENT_QUOTES, 'UTF-8') ?></p>
          <div class="acciones">
            <button class="editar" onclick="editarConvocatoria(<?= $c['id'] ?>)">✏️ Editar</button>
            <button class="eliminar" onclick="eliminarConvocatoria(<?= $c['id'] ?>)">🗑️ Eliminar</button>
          </div>
        </li>
      <?php endwhile; ?>
    <?php else: ?>
      <p>No hay convocatorias creadas todavía.</p>
    <?php endif; ?>
  </ul>
</section>

<!-- ✅ Toast fuera del bucle -->
<div id="toast" class="toast"></div>
</main>
</body>
</html>
