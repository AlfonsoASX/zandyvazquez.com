<?php
// admin/upload.php — Subida segura de archivos (imagen/video) y respuesta JSON
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_helpers.php';

require_login();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
  exit;
}

if (!csrf_verify($_POST['csrf'] ?? '')) {
  http_response_code(403);
  echo json_encode(['ok' => false, 'error' => 'CSRF inválido']);
  exit;
}

if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Falta el archivo (file)']);
  exit;
}

$f = $_FILES['file'];
if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Error de subida: ' . (int)$f['error']]);
  exit;
}

$kind = (string)($_POST['kind'] ?? 'image'); // image | video
$kind = in_array($kind, ['image','video'], true) ? $kind : 'image';

// Límites
$maxBytes = ($kind === 'video') ? 80 * 1024 * 1024 : 8 * 1024 * 1024; // 80MB video, 8MB imagen
if (($f['size'] ?? 0) > $maxBytes) {
  http_response_code(413);
  echo json_encode(['ok' => false, 'error' => 'Archivo demasiado grande']);
  exit;
}

// Detecta MIME real
$mime = mime_content_type($f['tmp_name']);

$allowedImages = [
  'image/jpeg' => 'jpg',
  'image/png'  => 'png',
  'image/webp' => 'webp',
];
$allowedVideos = [
  'video/mp4' => 'mp4',
  'video/quicktime' => 'mov', // opcional
];

$allowed = ($kind === 'video') ? $allowedVideos : $allowedImages;
if (!isset($allowed[$mime])) {
  http_response_code(415);
  echo json_encode(['ok' => false, 'error' => 'Tipo de archivo no permitido: ' . $mime]);
  exit;
}

$ext = $allowed[$mime];

// Directorio destino
$root = dirname(__DIR__);
$dirRel = ($kind === 'video') ? '/uploads/videos' : '/uploads/images';
$dirAbs = $root . $dirRel;

if (!is_dir($dirAbs)) {
  @mkdir($dirAbs, 0775, true);
}

if (!is_writable($dirAbs)) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'No hay permisos de escritura en ' . $dirRel]);
  exit;
}

// Nombre seguro
$slug = slugify(pathinfo((string)$f['name'], PATHINFO_FILENAME));
if ($slug === '') $slug = 'file';

$ts = date('Ymd-His');
$rand = bin2hex(random_bytes(4));
$filename = $slug . '-' . $ts . '-' . $rand . '.' . $ext;

$targetAbs = $dirAbs . '/' . $filename;
$targetRel = ltrim($dirRel . '/' . $filename, '/');

if (!move_uploaded_file($f['tmp_name'], $targetAbs)) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'No se pudo mover el archivo']);
  exit;
}

// Respuesta
echo json_encode([
  'ok' => true,
  'kind' => $kind,
  'mime' => $mime,
  'path' => $targetRel,
  'url'  => '../' . $targetRel
]);
