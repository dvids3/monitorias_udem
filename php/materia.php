<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['estudiante']);

// 🔒 Verificar sesión activa

require_once "conexion.php";

$usuario = $_SESSION['usuario_email'];

// ✅ Obtener el id_convocatoria desde la URL
$id_convocatoria = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_convocatoria <= 0) {
    echo "<p>Error: No se ha especificado una materia o asesoría válida.</p>";
    exit();
}
$assignment = $conn->prepare("SELECT id FROM asesorias WHERE usuario_email = ? AND id_convocatoria = ? LIMIT 1");
$assignment->bind_param('si', $usuario, $id_convocatoria);
$assignment->execute();
$hasAssignment = $assignment->get_result()->num_rows === 1;
$assignment->close();
if (!$hasAssignment) { http_response_code(403); exit('No tienes esta asesoría asignada.'); }

// 📊 Obtener resumen de horas e informes solo de esa materia
$query_resumen = "
    SELECT 
        COALESCE(SUM(horas), 0) AS total_horas, 
        COUNT(*) AS total_informes 
    FROM informes 
    WHERE usuario_email = ?
    AND id_convocatoria = ?
";
$stmt_resumen = $conn->prepare($query_resumen);
$stmt_resumen->bind_param('si', $usuario, $id_convocatoria);
$stmt_resumen->execute();
$result = $stmt_resumen->get_result();
$row = $result ? $result->fetch_assoc() : ['total_horas' => 0, 'total_informes' => 0];

$horas_cumplidas = $row['total_horas'] ?? 0;
$informes_entregados = $row['total_informes'] ?? 0;

// 📋 Obtener informes específicos de la materia
$query_informes = "
    SELECT id, titulo, contenido, horas, fecha_subida, imagenes 
    FROM informes 
    WHERE usuario_email = ?
    AND id_convocatoria = ?
    ORDER BY fecha_subida DESC
";
$stmt_informes = $conn->prepare($query_informes);
$stmt_informes->bind_param('si', $usuario, $id_convocatoria);
$stmt_informes->execute();
$informes = $stmt_informes->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel del Monitor</title>

  <!-- Estilos -->
  <link rel="stylesheet" href="../estilo/materia.css">
  <link rel="stylesheet" href="../estilo/sidebar.css">
  <link rel="stylesheet" href="../estilo/header.css">
  <link rel="stylesheet" href="../estilo/cambia_fondo.css">

  <!-- Scripts -->
  <script src="../script/sidebar.js" defer></script>
  <script src="../script/header.js" defer></script>
  <script src="../script/materia.js" defer></script>
  <script src="../script/cambiar_fondo.js" defer></script>
</head>
<body>

<div id="notificacion" class="notificacion"></div>

<!-- Botón subir -->
<button id="btn-arriba" title="Volver arriba">↑</button>

<!-- Selector de fondo -->
<div class="glass-radio-group">
  <input type="radio" name="fondo" id="fondo1" checked />
  <label for="fondo1">Imagen</label>

  <input type="radio" name="fondo" id="fondo2" />
  <label for="fondo2">Video</label>

  <input type="radio" name="fondo" id="fondo3" />
  <label for="fondo3">En vivo</label>

  <div class="glass-glider"></div>
</div>

<!-- Fondos -->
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

<div class="volver-container">
  <a href="mis_asesorias.php" class="btn-volver">⬅️ Volver a mis asesorías</a>
</div>

<!-- Mensajes -->
<?php if (isset($_GET['exito'])): ?>
  <div class="mensaje-exito">✅ Informe guardado correctamente</div>
<?php elseif (isset($_GET['error'])): ?>
  <div class="mensaje-error">❌ Ocurrió un error al guardar el informe</div>
<?php endif; ?>

<!-- Header -->
<header class="header">
  <h1>🎓 Panel del Monitor — Materia #<?= htmlspecialchars($id_convocatoria) ?></h1>
  <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo">
</header>

<!-- Resumen -->
<section class="resumen">
  <div class="card total" data-target="#horas-section">
    <h3>Horas Cumplidas</h3>
    <p id="horas-cumplidas"><?= htmlspecialchars($horas_cumplidas) ?>h</p>
  </div>
  <div class="card informes" data-target="#informes-section">
    <h3>Informes Entregados</h3>
    <p id="informes-entregados"><?= htmlspecialchars($informes_entregados) ?></p>
  </div>
  <div class="card alertas" data-target="#alertas-section">
    <h3>Alertas Recibidas</h3>
    <p id="alertas-recibidas">0</p>
  </div>
</section>

<!-- Formulario -->
<section class="formulario" id="horas-section">
  <h2>📄 Crear Reporte / Informe</h2>
  <form id="form-informe" enctype="multipart/form-data" method="POST" action="../php/procesar_informe.php">
    <?= csrf_field() ?>
    <input type="hidden" name="id_convocatoria" value="<?= $id_convocatoria ?>">
    <input type="hidden" name="tipo-actividad" value="informe">

    <label for="titulo">Título del informe:</label>
    <input type="text" id="titulo" name="titulo" required>

    <label for="contenido">Escribe tu informe:</label>
    <textarea id="contenido" name="contenido" rows="8" placeholder="Describe lo que hiciste..." required></textarea>

    <label for="horas">Horas trabajadas:</label>
    <input type="number" id="horas" name="horas" min="1" max="8" required>

    <label for="imagenes">Adjuntar imágenes (opcional):</label>
    <input type="file" id="imagenes" name="imagenes[]" accept="image/*" multiple>

    <button type="submit">💾 Guardar</button>
  </form>
</section>

<!-- Informes -->
<section class="mis-informes" id="informes-section">
  <h2>🗂️ Mis Informes Enviados</h2>

  <?php if ($informes && $informes->num_rows > 0): ?>
    <?php while ($info = $informes->fetch_assoc()): ?>
      <div class="informe-card">
        <h3><?= htmlspecialchars($info['titulo']) ?></h3>
        <p><strong>Fecha:</strong> <?= date("d/m/Y", strtotime($info['fecha_subida'])) ?></p>
        <p><strong>Horas:</strong> <?= htmlspecialchars($info['horas']) ?>h</p>
        <p><strong>Resumen:</strong> <?= nl2br(htmlspecialchars(substr($info['contenido'], 0, 120))) ?></p>
        <?php if (!empty($info['imagenes'])): ?>
          <?php $imagenes = explode(',', $info['imagenes']); ?>
          <?php $img = trim($imagenes[0]); ?>
          <?php if (!empty($img)): ?>
            <div class="imagenes-informe">
              <img src="descargar_imagen_informe.php?id=<?= (int)$info['id'] ?>&amp;img=<?= rawurlencode($img) ?>" alt="Vista previa" class="miniatura">
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p style="text-align:center;">Aún no has enviado informes en esta materia.</p>
  <?php endif; ?>
</section>

<!-- Alertas -->
<section class="alertas" id="alertas-section">
  <h2>🔔 Mis Alertas</h2>
  <div id="lista-alertas"></div>
</section>
<script>
  const idConvocatoria = <?= json_encode($id_convocatoria) ?>;
</script>
</body>
</html>
