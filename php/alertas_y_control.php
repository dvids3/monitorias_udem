<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_once __DIR__ . '/security.php';
require_role(['monitor']);
include("conexion.php");
include("header.php");


$totalMonitores = $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE rol='monitor'")->fetch_assoc()['total'] ?? 0;
$totalAlertas = $conn->query("SELECT COUNT(*) AS total FROM alertas")->fetch_assoc()['total'] ?? 0;
$totalInformesPend = $conn->query("SELECT COUNT(*) AS total FROM informes")->fetch_assoc()['total'] ?? 0;
$sql = "
  SELECT 
      u.nombre, 
      u.email,
      COALESCE(SUM(h.horas), 0) AS horas,
      (
        SELECT COUNT(*) 
        FROM informes i2 
        WHERE i2.usuario_email = u.email
      ) AS informes,
      (
        SELECT mensaje 
        FROM alertas a 
        WHERE a.usuario_email = u.email 
        ORDER BY a.fecha DESC 
        LIMIT 1
      ) AS ultima_alerta
  FROM usuarios u
  LEFT JOIN horas h 
    ON h.usuario_email = u.email
  WHERE u.rol = 'monitor'
  GROUP BY u.email
";
$monitores = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Alertas y Control</title>
  <link rel="stylesheet" href="../estilo/alertas_y_control.css">
  <link rel="stylesheet" href="../estilo/sidebar.css">
  <link rel="stylesheet" href="../estilo/header.css">
  <link rel="stylesheet" href="../estilo/cambia_fondo.css">
  <script src="../script/alertas_y_control.js" defer></script>
  <script src="../script/sidebar.js" defer></script>
  <script src="../script/header.js" defer></script>
  <script src="../script/cambiar_fondo.js" defer></script>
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
    <h1>📢 Alertas y Control</h1>
    <img src="../imagenes/logo_udem.png" alt="Logo UdeMedellín" class="logo">
  </header>


  <section class="resumen">
    <div class="card total">
      <h3>👨‍🎓 Total Monitores</h3>
      <p><?= (int)$totalMonitores ?></p>
    </div>
    <div class="card alertas">
      <h3>⚠️ Alertas Activas</h3>
      <p><?= (int)$totalAlertas ?></p>
    </div>

    <div class="card informes" onclick="location.href='informes_pendientes.php';" style="cursor:pointer;">
      <h3>📄 Informes Pendientes</h3>
      <p><?= (int)$totalInformesPend ?></p>
    </div>
  </section>


  <section class="notificaciones">
    <h2>🔔 Alertas Recientes</h2>
    <div class="alertas-grid">
      <?php
      $alertas = $conn->query("SELECT usuario_email, mensaje, fecha FROM alertas ORDER BY fecha DESC LIMIT 5");
      while ($a = $alertas->fetch_assoc()) {
        echo "<div class='alerta info'><h4>" . htmlspecialchars($a['usuario_email'], ENT_QUOTES, 'UTF-8') . "</h4><p>" . htmlspecialchars($a['mensaje'], ENT_QUOTES, 'UTF-8') . "<br><small>" . htmlspecialchars($a['fecha'], ENT_QUOTES, 'UTF-8') . "</small></p></div>";
      }
      ?>
    </div>
  </section>

  <main class="tabla">
    <h2>👨‍🏫 Estado de Monitores</h2>
    <table>
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Horas</th>
          <th>Informes</th>
          <th>Última alerta</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($m = $monitores->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($m['nombre']) ?></td>
            <td><?= htmlspecialchars($m['horas']) ?> h</td>
            <td><?= htmlspecialchars($m['informes']) ?></td>
            <td><?= $m['ultima_alerta'] ? htmlspecialchars($m['ultima_alerta'], ENT_QUOTES, 'UTF-8') : 'Sin alertas' ?></td>
            <td>
              <button class="btn ver" data-alert-email="<?= htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') ?>" data-monitor-name="<?= htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8') ?>">📢 Enviar</button>
              <button class="btn ver" data-profile-email="<?= htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') ?>">👀 Ver</button>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </main>

  <div id="modal-alerta" class="modal">
    <div class="modal-contenido">
      <span class="cerrar" onclick="cerrarModalAlerta()">&times;</span>
      <h2>📩 Enviar Alerta</h2>
      <form id="form-alerta">
        <?= csrf_field() ?>
        <input type="hidden" id="correo-monitor" name="correo_monitor">
        <p>Para: <strong id="nombre-monitor-display"></strong></p>
        <label for="mensaje">Mensaje:</label>
        <textarea id="mensaje" name="mensaje" required></textarea>
        <button type="submit">Enviar 🔔</button>
      </form>
    </div>
  </div>

  <aside id="panel-perfil" class="panel">
    <div class="panel-contenido" id="contenido-perfil">
      <span class="cerrar" onclick="cerrarPerfil()">&times;</span>
      <div class="perfil-header">
        <img src="../imagenes/avatar.png" alt="Foto estudiante" class="avatar">
        <h2 id="nombre-estudiante">Perfil</h2>
      </div>
      <div id="detalle-perfil-body"></div>
    </div>
  </aside>

</body>
</html>
