<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
include("conexion.php");

$usuario = $_SESSION['usuario_email'];

// Obtener todas las convocatorias que sigan activas
$sql = "SELECT * FROM convocatorias ORDER BY fecha_creacion DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Convocatorias - Estudiante</title>
  <link rel="stylesheet" href="../estilo/convocatorias_estudiante.css">
  <link rel="stylesheet" href="../estilo/sidebar.css">
  <link rel="stylesheet" href="../estilo/header.css">
  <script src="../script/sidebar.js" defer></script>
  <script src="../script/header.js" defer></script>
  <script src="../script/cambiar_fondo.js" defer></script>
  <link rel="stylesheet" href="../estilo/cambia_fondo.css">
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

  <button id="btn-arriba" title="Volver arriba">↑</button>

  <!-- ===== HEADER ===== -->
  <header class="header">
    <h1>📢 Convocatorias - Estudiante</h1>
    <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo-udem">
  </header>

  <main>
    <section class="lista-convocatorias">
      <h2>Convocatorias abiertas</h2>
      <ul>
        <?php if ($result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <li>
              <h3><?= htmlspecialchars($row['titulo']) ?></h3>
              <p><?= htmlspecialchars($row['descripcion']) ?></p>
              <p><strong>Fecha límite:</strong> <?= htmlspecialchars($row['fecha_limite']) ?></p>
              <a href="aplicacion_de_estudiantes.php?id=<?= (int)$row['id'] ?>">
                <button>📝 Aplicar</button>
              </a>
            </li>
          <?php endwhile; ?>
        <?php else: ?>
          <p>No hay convocatorias disponibles en este momento.</p>
        <?php endif; ?>
      </ul>
    </section>
  </main>

  <div id="toast" class="toast"></div>

  <script>
  const btnArriba = document.getElementById("btn-arriba");

  window.addEventListener("scroll", () => {
    if (window.scrollY > 250) {
      btnArriba.classList.add("mostrar");
    } else {
      btnArriba.classList.remove("mostrar");
    }
  });

  btnArriba.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
</script>
</body>
</html>
