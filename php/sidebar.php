<?php
require_once __DIR__ . '/security.php';
app_session_start();

// Verificar que el usuario haya iniciado sesión
if (!isset($_SESSION['usuario_email'])) {
    header("Location: login.php"); // Apunta a login.php
    exit();
}

// Obtener el correo y determinar perfil
$email = strtolower($_SESSION['usuario_email']);
$isEstudiante = strpos($email, '@soyudemedellin.edu.co') !== false;
$isProfesor   = strpos($email, '@udemedellin.edu.co') !== false;
?>

<aside class="sidebar oculto" id="sidebar">
    <div class="sidebar-header">
        <img src="../imagenes/zorro.png" alt="Logo Universidad de Medellín" class="sidebar-logo">
    </div>

    <nav class="sidebar-nav">
        <ul>
            <?php if ($isEstudiante): ?>
                <li><a href="mis_asesorias.php">📢 <P>Mis asesorias</P></a></li>
                <li><a href="convocatorias_estudiante.php">📢 Convocatorias Estudiante</a></li>
                <li><a href="mis_postulaciones.php">📝 Mis postulaciones</a></li>
            <?php elseif ($isProfesor): ?>
                <li><a href="alertas_y_control.php">📊 Alertas y Control</a></li>
                <li><a href="convocatorias_profesor.php">🧑‍🏫 Convocatorias Profesor</a></li>
                <li><a href="evaluacion_y_asignacion.php">📋 Evaluación y Asignación</a></li>
            <?php else: ?>
                <li><em>Perfil no reconocido</em></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <button id="logout-btn">🚪 Cerrar sesión</button>
    </div>
</aside>

<!-- Botón burbuja flotante -->
<div class="toggle-sidebar" id="toggle-sidebar">
    ☰
</div>
