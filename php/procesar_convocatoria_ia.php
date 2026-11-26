<?php
require_once __DIR__ . '/security.php';
require_role(['monitor'], true);
require_post();
require_csrf();
rate_limit_action('voice_convocation', 5, 30, 3600);
header('Content-Type: application/json; charset=utf-8');

// === Recibir texto del cliente ===
$input = json_decode(file_get_contents("php://input"), true);
if (!is_array($input)) json_response(["ok" => false, "error" => "Solicitud no válida."], 400);

if (!isset($input['texto']) || !is_string($input['texto']) || empty(trim($input['texto']))) {
  echo json_encode(["ok" => false, "error" => "No se recibió texto válido."]);
  exit;
}
if (strlen($input['texto']) > 12000) json_response(["ok" => false, "error" => "El dictado es demasiado largo."], 413);

$texto = trim($input['texto']);

// === CONFIGURACIÓN DE API ===
$apiKey = getenv('OPENAI_API_KEY') ?: '';
$apiKeyConfigured = $apiKey !== '';
if (!$apiKeyConfigured) json_response(["ok" => false, "error" => "El servicio de IA no está configurado."], 503);
$model = 'gpt-4o-mini'; // Rápido y preciso

// === Prompt optimizado ===
$messages = [
  [
    "role" => "system",
    "content" => "Eres un asistente que analiza un dictado en español sobre una convocatoria universitaria
y devuelve ÚNICAMENTE un JSON válido con los siguientes campos exactos nota: (el profe puede tardar un poco en hablar, no cierres tan rapido):
{
  \"nombre\": \"Nombre corto de la convocatoria\",
  \"descripcion\": \"Descripción completa y formal de la convocatoria\",
  \"fecha_limite\": \"YYYY-MM-DD\"
}
Si no se menciona una fecha, deja \"fecha_limite\" vacío (\"\")."
  ],
  [
    "role" => "user",
    "content" => "Texto dictado por el profesor: $texto"
  ]
];

$data = [
  "model" => $model,
  "messages" => $messages,
  "temperature" => 0.4,
  "max_tokens" => 250
];

// === Llamada a la API de OpenAI ===
$ch = curl_init("https://api.openai.com/v1/chat/completions");
curl_setopt_array($ch, [
  CURLOPT_HTTPHEADER => [
    "Content-Type: application/json",
    "Authorization: " . "Bearer " . $apiKey
  ],
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_CONNECTTIMEOUT => 10,
  CURLOPT_TIMEOUT => 45,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => json_encode($data)
]);

$response = curl_exec($ch);
$httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
  curl_close($ch);
  json_response(["ok" => false, "error" => "Error de conexión con IA."], 502);
}
curl_close($ch);
if ($httpStatus < 200 || $httpStatus >= 300) json_response(["ok" => false, "error" => "No se pudo procesar el dictado."], 502);

// === Procesar respuesta de la API ===
$result = json_decode($response, true);
$content = $result['choices'][0]['message']['content'] ?? '';

if (!$content) {
  echo json_encode(["ok" => false, "error" => "No se recibió respuesta de la API."]);
  exit;
}

// Intentar decodificar JSON directamente
$parsed = json_decode($content, true);

// Si la IA devolvió texto adicional, intentar extraer el JSON válido
if (!$parsed && preg_match('/\{.*\}/s', $content, $match)) {
  $parsed = json_decode($match[0], true);
}

// Validar estructura
if (
  !$parsed ||
  !isset($parsed['nombre']) ||
  !isset($parsed['descripcion']) ||
  !isset($parsed['fecha_limite'])
) {
  echo json_encode([
    "ok" => false,
    "error" => "Formato inesperado en la respuesta."
  ]);
  exit;
}

// === Respuesta final al cliente ===
echo json_encode([
  "ok" => true,
  "nombre" => $parsed['nombre'],
  "descripcion" => $parsed['descripcion'],
  "fecha_limite" => $parsed['fecha_limite']
]);
?>
