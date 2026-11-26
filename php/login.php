<?php
require_once __DIR__ . '/security.php';
app_session_start();
if(isset($_SESSION['error'])){
    echo '<div class="toast">' . htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8') . '</div>';
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Monitorías Académicas</title>
  <link rel="stylesheet" href="../estilo/login.css">
</head>
<body>
  <div class="login-wrapper">


    <video autoplay muted loop id="video-fondo">
        <source src="../videos/videofondo-web.mp4" type="video/mp4">
        Tu navegador no soporta videos HTML5.
    </video>

    <div class="login-container">
      <h2>Ingreso al Sistema</h2>
      <form action="validar_login.php" method="POST">
        <?= csrf_field() ?>
        <label for="usuario">Usuario</label>
        <input type="text" id="usuario" name="usuario" required placeholder="Correo o código institucional">

        <label for="password">Contraseña</label>
        <div class="password-wrapper">
          <input type="password" id="password" name="password" required placeholder="Contraseña">
          <button type="button" class="toggle-password" onclick="togglePassword()">👁️</button>
        </div>

        <button type="submit">Iniciar sesión</button>
      </form>
    </div>
  </div>
  <script src="../script/login.js"></script>
</body>
</html>
