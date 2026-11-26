<?php
require_once __DIR__ . '/security.php';
require_role(['monitor'], true);
require_post();
require_csrf();
rate_limit_action('cv_analysis', 10, 20, 3600);
header('Content-Type: application/json; charset=utf-8');
require 'conexion.php'; // ← Asegúrate de tener acceso a la BD para leer la materia
$api_key = getenv('OPENAI_API_KEY') ?: '';
if ($api_key === '') json_response(["ok" => false, "error" => "El servicio de IA no está configurado."], 503);

// === Leer datos enviados desde el fetch ===
$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) json_response(["ok" => false, "error" => "Solicitud no válida."], 400);
$id_postulacion = $data['id_postulacion'] ?? 0;

// ⚠️ Validación
if (!filter_var($id_postulacion, FILTER_VALIDATE_INT) || $id_postulacion <= 0) {
  json_response(["ok" => false, "error" => "ID de postulación no válido."], 400);
  exit;
}

// === Obtener la materia asociada a la postulación ===
$sql = "
  SELECT c.titulo, p.documento
  FROM postulaciones p
  INNER JOIN convocatorias c ON p.id_convocatoria = c.id
  WHERE p.id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_postulacion);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

$materia = $row['titulo'] ?? null;

if (!$materia) {
  json_response(["ok" => false, "error" => "No se encontró la postulación."], 404);
  exit;
}

// === Leer el PDF ===
require '../vendor/autoload.php';
use Smalot\PdfParser\Parser;

$directorioPermitido = realpath(__DIR__ . '/../uploads/postulaciones');
$rutaPDF = $directorioPermitido ? realpath($directorioPermitido . DIRECTORY_SEPARATOR . basename($row['documento'])) : false;
if (!$rutaPDF || !$directorioPermitido || strpos($rutaPDF, $directorioPermitido . DIRECTORY_SEPARATOR) !== 0 || !is_file($rutaPDF) || (new finfo(FILEINFO_MIME_TYPE))->file($rutaPDF) !== 'application/pdf') {
  json_response(["ok" => false, "error" => "El documento de la postulación no está disponible."], 404);
}

try {
  $parser = new Parser();
  $pdf = $parser->parseFile($rutaPDF);
  $texto = $pdf->getText();
} catch (Exception $e) {
  json_response(["ok" => false, "error" => "No se pudo leer el PDF."], 400);
  exit;
}

if (strlen(trim($texto)) < 50) {
  json_response(["ok" => false, "error" => "El PDF parece estar vacío o ilegible."], 400);
  exit;
}
if (strlen($texto) > 30000) $texto = substr($texto, 0, 30000);

// === PROMPT (ajustado para incluir la materia) ===
$prompt = "
Eres un **evaluador académico especializado** que analiza hojas de vida de aspirantes a monitorías universitarias.

Evalúa si el siguiente candidato es **apto para ser monitor en la materia \"$materia\"**.

Debes analizar su hoja de vida en función de:
- Conocimientos técnicos y académicos relacionados con $materia.
- Experiencia docente o asistencial relevante.
- Habilidades blandas que lo ayuden a enseñar esa materia.
- Motivación y compromiso académico con el área.
- Redacción, claridad y estructura general del texto.

Sé objetivo, estricto y penaliza:
- Falta de experiencia en $materia.
- Falta de claridad o generalidades sin soporte.
- Escasez de logros académicos o poca vinculación con la temática.

Devuelve un JSON con este formato:

{
  \"compatibilidad\": número del 0 al 100,
  \"nivel\": \"Excelente\", \"Bueno\", \"Regular\" o \"Insuficiente\",
  \"fortalezas\": \"(breve texto)\",
  \"debilidades\": \"(breve texto)\",
  \"recomendacion\": \"(si recomendarías o no al candidato para la materia $materia)\"
}

Texto del CV:
$texto
";

$url = 'https://api.openai.com/v1/chat/completions';
$ch = curl_init($url);

$payload = json_encode([
  "model" => "gpt-4o-mini",
  "messages" => [
    ["role" => "system", "content" => "Eres un experto académico en selección de monitores universitarios."],
    ["role" => "user", "content" => $prompt]
  ],
  "temperature" => 0.3
]);

curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_CONNECTTIMEOUT => 10,
  CURLOPT_TIMEOUT => 60,
  CURLOPT_HTTPHEADER => [
    "Content-Type: application/json",
    "Authorization: Bearer $api_key"
  ],
  CURLOPT_POSTFIELDS => $payload
]);

$response = curl_exec($ch);
$httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error || $httpStatus < 200 || $httpStatus >= 300) {
  json_response(["ok" => false, "error" => "No se pudo completar el análisis con IA."], 502);
  exit;
}

$resultado = json_decode($response, true);
$mensajeIA = $resultado['choices'][0]['message']['content'] ?? null;

if (!$mensajeIA) {
  json_response(["ok" => false, "error" => "Respuesta vacía de la IA."], 502);
  exit;
}

// 🧹 Limpiar el JSON generado por la IA
$mensajeIA = trim($mensajeIA);
$mensajeIA = preg_replace('/^```json\s*/', '', $mensajeIA);
$mensajeIA = preg_replace('/```$/', '', $mensajeIA);
$mensajeIA = trim($mensajeIA);

$parsed = json_decode($mensajeIA, true);

// ✅ Respuesta final
if ($parsed && isset($parsed['compatibilidad'])) {
  json_response([
    "ok" => true,
    "materia" => $materia,
    "compatibilidad" => $parsed['compatibilidad'],
    "nivel" => $parsed['nivel'],
    "fortalezas" => $parsed['fortalezas'],
    "debilidades" => $parsed['debilidades'],
    "recomendacion" => $parsed['recomendacion']
  ]);
} else {
  json_response(["ok" => false, "error" => "Respuesta IA no válida."], 502);
}
?>
