<?php
require_once __DIR__ . '/security.php';
require_role(['estudiante'], true);
require_post();
require_csrf();
rate_limit_action('cv_generation', 15, 10, 3600);
header('Content-Type: application/json; charset=utf-8');

// 🔐 Coloca tu API Key aquí
$apiKey = getenv('OPENAI_API_KEY') ?: '';
if ($apiKey === '') json_response(['error' => 'El servicio de IA no está configurado.'], 503);

// Leer datos recibidos
$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) json_response(['error' => 'Solicitud no válida.'], 400);

$nombre = $data['nombre'] ?? '';
$telefono = $data['telefono']??'';
$programa = $data['programa'] ?? '';
$habilidades = $data['habilidades'] ?? '';
$experiencia = $data['experiencia'] ?? '';
$logros = $data['logros'] ?? '';
foreach (['nombre' => $nombre, 'programa' => $programa, 'habilidades' => $habilidades, 'experiencia' => $experiencia, 'logros' => $logros] as $value) {
    if (!is_string($value) || strlen($value) > 4000) json_response(['error' => 'Algún campo es inválido o demasiado largo.'], 400);
}
if (trim($nombre) === '' || trim($programa) === '') json_response(['error' => 'Nombre y programa son obligatorios.'], 400);
if (!is_string($telefono) || !preg_match('/^[0-9+()\s-]{7,25}$/', $telefono)) json_response(['error' => 'Teléfono no válido.'], 400);

$prompt = "
Genera una hoja de vida profesional y clara para un estudiante universitario colombiano (estudia en la UdeMedellin).
Usa lenguaje formal y formato de texto estructurado, sin tablas.
Datos del estudiante:
- Nombre: $nombre
- Telefono: $telefono
- Programa académico: $programa
- Habilidades: $habilidades
- Experiencia: $experiencia
- Logros: $logros

Estructura solicitada:
1. Información personal como; nombre, telefono y dirreccion
2. Perfil profesional (breve descripción del estudiante)
3. Formación académica
4. Experiencia o proyectos relevantes
5. Habilidades y competencias
6. Logros y reconocimientos
7. Recomendación final breve (en tono positivo)
";

// Llamada real a OpenAI
$ch = curl_init("https://api.openai.com/v1/chat/completions");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_TIMEOUT, 45);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $apiKey"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    "model" => "gpt-4o-mini",   // puedes cambiar a gpt-4o si lo tienes habilitado
    "messages" => [
        ["role" => "system", "content" => "Eres un asistente experto en redacción de hojas de vida universitarias."],
        ["role" => "user", "content" => $prompt]
    ],
    "temperature" => 0.7
]));

$response = curl_exec($ch);
$httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErrno = curl_errno($ch);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false || $httpStatus < 200 || $httpStatus >= 300) {
    $apiError = json_decode((string)$response, true);
    $apiErrorType = $apiError['error']['type'] ?? '';
    $apiErrorCode = $apiError['error']['code'] ?? '';
    $apiErrorType = preg_replace('/[^a-zA-Z0-9_.-]/', '', substr((string)$apiErrorType, 0, 80));
    $apiErrorCode = preg_replace('/[^a-zA-Z0-9_.-]/', '', substr((string)$apiErrorCode, 0, 80));
    $curlError = preg_replace('/[\r\n]+/', ' ', substr((string)$curlError, 0, 300));
    error_log('OpenAI CV request failed; http_status=' . $httpStatus
        . '; curl_errno=' . $curlErrno
        . '; curl_error=' . $curlError
        . '; api_error_type=' . $apiErrorType
        . '; api_error_code=' . $apiErrorCode);
    json_response(["error" => "No se pudo conectar con el servicio de IA."], 502);
}

$result = json_decode($response, true);
$texto = $result["choices"][0]["message"]["content"] ?? "No se pudo generar la hoja de vida.";

json_response(["cv" => $texto]);
?>
