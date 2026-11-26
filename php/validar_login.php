<?php
require_once __DIR__ . '/security.php';
app_session_start();
require_post();
require_csrf();
rate_limit_action('login_attempts', 2, 15, 900);
require_once "conexion.php";

$usuario = strtolower(input_string($_POST, 'usuario', 254) ?? '');
$password = input_string($_POST, 'password', 1024, false);
if (!filter_var($usuario, FILTER_VALIDATE_EMAIL) || $password === null || $password === '') {
    $_SESSION['error'] = 'Credenciales no válidas.';
    header('Location: login.php');
    exit();
}

$stmt = $conn->prepare("SELECT id, email, password FROM usuarios WHERE email = ?");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // Verificar contraseña
    if (password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($_SESSION['error'], $_SESSION['_csrf']);
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario_email'] = $user['email'];

// Detectar tipo de usuario por dominio del correo
if (substr(strtolower($user['email']), -strlen('@soyudemedellin.edu.co')) === '@soyudemedellin.edu.co') {
    // Es estudiante
    $_SESSION['rol'] = 'estudiante';
    header("Location: mis_asesorias.php");
    exit();
} elseif (substr(strtolower($user['email']), -strlen('@udemedellin.edu.co')) === '@udemedellin.edu.co') {
    // Es profesor/monitor
    $_SESSION['rol'] = 'monitor';
    header("Location: alertas_y_control.php");
    exit();
} else {
    // Dominio no reconocido
    $_SESSION = [];
    $_SESSION['error'] = "Credenciales no válidas.";
    header("Location: login.php");
    exit();
}


    } else {
        $_SESSION['error'] = "Credenciales no válidas.";
        header("Location: login.php");
        exit();
    }
} else {
    $_SESSION['error'] = "Credenciales no válidas.";
    header("Location: login.php");
    exit();
}

$stmt->close();
$conn->close();
?>
