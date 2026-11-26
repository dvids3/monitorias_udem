<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['estudiante']);
$usuario_email = $_SESSION['usuario_email'] ?? null; // obtenemos el correo del usuario logueado
include("conexion.php");

$id_convocatoria = isset($_GET['id']) ? intval($_GET['id']) : 0;
$convocatoria = null;

if ($id_convocatoria > 0) {
    $sql = "SELECT titulo, descripcion, fecha_limite FROM convocatorias WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_convocatoria);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $convocatoria = $resultado->fetch_assoc();
    }
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['documento'])) {
    require_csrf();
    $nombre = input_string($_POST, 'nombre', 160) ?? '';
    $carrera = input_string($_POST, 'carrera', 160) ?? '';
    $id_convocatoria = filter_var($_POST['id_convocatoria'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $documento = $_FILES['documento'];
    if ($nombre === '' || $carrera === '' || $id_convocatoria <= 0) { http_response_code(400); exit('Datos de postulación no válidos.'); }
    $check = $conn->prepare("SELECT id FROM convocatorias WHERE id = ? AND fecha_limite >= CURDATE() LIMIT 1");
    $check->bind_param('i', $id_convocatoria);
    $check->execute();
    $available = $check->get_result()->num_rows === 1;
    $check->close();
    if (!$available) { http_response_code(404); exit('La convocatoria no está disponible.'); }
    $check = $conn->prepare("SELECT id FROM postulaciones WHERE id_convocatoria = ? AND usuario_email = ? LIMIT 1");
    $check->bind_param('is', $id_convocatoria, $usuario_email);
    $check->execute();
    $alreadyApplied = $check->get_result()->num_rows > 0;
    $check->close();
    if ($alreadyApplied) { http_response_code(409); exit('Ya tienes una postulación para esta convocatoria.'); }

    try {
    validate_upload($documento, ['application/pdf'], 10 * 1024 * 1024);
    } catch (RuntimeException $e) {
        http_response_code(400);
        exit('El CV debe ser un PDF válido de máximo 10 MB.');
    }
    $nombreArchivo = bin2hex(random_bytes(16)) . '.pdf';
    $rutaTemporal = $documento['tmp_name'];
    $rutaFinal = "../uploads/postulaciones/" . $nombreArchivo;

    if (!is_dir("../uploads/postulaciones")) {
        mkdir("../uploads/postulaciones", 0750, true);
    }

    if (move_uploaded_file($rutaTemporal, $rutaFinal)) {
        chmod($rutaFinal, 0640);
    $sql = "INSERT INTO postulaciones (id_convocatoria, nombre, carrera, documento, usuario_email, estado, fecha) 
            VALUES (?, ?, ?, ?, ?, 'Pendiente', NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $id_convocatoria, $nombre, $carrera, $rutaFinal, $usuario_email);


      if ($stmt->execute()) {
          echo "<script>alert('✅ Postulación enviada correctamente');</script>";
      } else {
          @unlink($rutaFinal);
          echo "<script>alert('❌ Error al guardar en la base de datos');</script>";
      }

      $stmt->close();
  } else {
      echo "<script>alert('❌ Error al subir el archivo PDF');</script>";
  }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Aplicación de Estudiantes</title>
  <link rel="stylesheet" href="../estilo/aplicacion_de_estudiantes.css">
  <link rel="stylesheet" href="../estilo/header.css">
  <link rel="stylesheet" href="../estilo/header.css">
  <link rel="stylesheet" href="../estilo/cambia_fondo.css">
  <link rel="stylesheet" href="../estilo/sidebar.css">
  <script src="../script/cambiar_fondo.js" defer></script>
  <script src="../script/sidebar.js" defer></script>
  <script src="../script/aplicacion_de_estudiantes.js" defer></script>
  <script src="../script/header.js" defer></script>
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

  <div id="toast" class="toast"></div>
  <button id="btn-arriba" title="Volver arriba">↑</button>

  <header class="header">
    <h1>Aplicación de Estudiantes 📝</h1>
    <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo">
  </header>

  <main class="contenedor">
    <!-- ===== INFORMACIÓN DE LA CONVOCATORIA ===== -->
    <section class="info-convocatoria">
      <?php if ($convocatoria): ?>
        <h2><?= htmlspecialchars($convocatoria['titulo']) ?></h2>
        <p><strong>Descripción:</strong> <?= htmlspecialchars($convocatoria['descripcion']) ?></p>
        <p><strong>Fecha límite:</strong> <?= htmlspecialchars($convocatoria['fecha_limite']) ?></p>
      <?php else: ?>
        <h2>Convocatoria no encontrada</h2>
        <p>No se encontró información para esta convocatoria.</p>
      <?php endif; ?>
    </section>

    <!-- ===== OPCIONES DE CREACIÓN DE CV ===== -->
    <section class="opciones-cv">
      <h2>Elige cómo deseas registrar tu hoja de vida</h2>
      <div class="botones-opciones">
        <button type="button" class="btn-opcion" onclick="mostrarSubir()">📤 Subir mi hoja</button>
        <button type="button" class="btn-opcion" onclick="mostrarIA()">🤖 Crear hoja con IA</button>
      </div>
    </section>

    <!-- ===== SECCIÓN SUBIR PDF ===== -->
    <section id="subir-cv" class="seccion-oculta formulario">
      <h3>Formulario de Aplicación</h3>
      <form id="form-subir" action="aplicacion_de_estudiantes.php?id=<?= $id_convocatoria ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id_convocatoria" value="<?= $id_convocatoria ?>">

        <label for="nombre">Nombre completo:</label>
        <input type="text" id="nombre" name="nombre" required>

        <label for="carrera">Carrera que estudia:</label>
        <input type="text" id="carrera" name="carrera" required>

        <label for="documento">Adjuntar hoja de vida (PDF):</label>
        <input type="file" id="documento" name="documento" accept=".pdf" required>

        <button type="submit" class="btn-ia">📤 Enviar aplicación</button>
      </form>
    </section>

    <!-- ===== SECCIÓN IA ===== -->
    <section id="ia-cv" class="seccion-oculta form-ia">
      <h2>Generar Hoja con IA</h2>

      <label>Nombre completo:</label>
      <input type="text" id="nombre_ia" required>

      <label>Telefono</label>
      <input type="tel" id="telefono" required>

      <label>Programa académico:</label>
      <input type="text" id="programa" required>

      <label>Habilidades:</label>
      <textarea id="habilidades" rows="3" placeholder="Ej: liderazgo, comunicación, Python..."></textarea>

      <label>Experiencia o proyectos relevantes:</label>
      <textarea id="experiencia" rows="3" placeholder="Ej: prácticas, investigación..."></textarea>

      <label>Logros y reconocimientos:</label>
      <textarea id="logros" rows="3"  placeholder="Ej: proyectos, títulos..."></textarea>

      <button type="button" class="btn-ia" onclick="generarCV()">✨ Generar hoja con IA</button>

      <div id="resultado-ia"></div>
    </section>

    <!-- ===== ESTADO APLICACIÓN ===== -->
    <section class="estado-aplicacion">
      <h3>Estado de tu aplicación</h3>
      <div class="estado-card pendiente">
        <p><strong>Convocatoria:</strong> <?= $convocatoria ? htmlspecialchars($convocatoria['titulo']) : 'N/A' ?></p>
        <p><strong>Estado:</strong> Pendiente de revisión</p>
      </div>
    </section>
  </main>

<!-- ===== OVERLAY DE CARGA IA ===== -->
<!-- Importar el script del nuevo componente Lottie -->
  <script
    src="https://unpkg.com/@lottiefiles/dotlottie-wc@0.8.5/dist/dotlottie-wc.js" type="module">
  </script>
  <div id="ia-loading" class="ia-loading-overlay">
      <div class="ia-loading-content">
      <dotlottie-wc
      src="https://lottie.host/bcac398f-f96f-47ba-a64d-55718640d6da/oxH0hXWtGw.lottie"
      style="width: 300px;height: 300px"
      autoplay
      loop
    ></dotlottie-wc>
      <p>✨ Generando tu hoja de vida con IA...</p>
    </div>
  </div>

  <!-- === OVERLAY DE CARGA AL SUBIR HOJA === -->
  <!-- === Overlay de carga para subida de hoja === -->
  <div id="upload-loading" class="upload-loading-overlay">
    <div class="upload-loading-content">
      <script 
        src="https://unpkg.com/@lottiefiles/dotlottie-wc@0.8.5/dist/dotlottie-wc.js" 
        type="module">
      </script>
      <dotlottie-wc 
        src="https://lottie.host/8680a370-9c15-4cfb-9fd7-9e7ccfa5ecac/gQQ6iWED8t.lottie"
        style="width: 300px; height: 300px"
        autoplay
        loop>
      </dotlottie-wc>
      <p>📤 Subiendo tu hoja de vida...</p>
    </div>
  </div>

<!-- Modal de Confirmación para Subir CV -->
<div id="confirm-modal" class="confirm-modal">
  <div class="confirm-content">
    <h3>¿Deseas subir tu hoja de vida?</h3>
    <p>Puedes enviarla con los datos actuales o editarla antes de enviarla.</p>
    <div class="confirm-buttons">
      <button id="confirm-subir" class="btn-confirm subir">📤 Subir ahora</button>
      <button id="confirm-editar" class="btn-confirm editar">✏️ Editar antes</button>
    </div>
  </div>
</div>


</body>
</html>
