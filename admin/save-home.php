<?php
// admin/save-home.php — Valida, crea backup y guarda /content/home.json
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_helpers.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo 'Method Not Allowed';
  exit;
}

if (!csrf_verify($_POST['csrf'] ?? '')) {
  flash_set('error', 'Sesión caducada. Recarga e intenta de nuevo.');
  header('Location: home-editor.php');
  exit;
}

$root = dirname(__DIR__);
$homePath = $root . '/content/home.json';

// Lee el JSON actual (para no perder claves no editadas desde el panel)
$current = read_json($homePath);

if (isset($_POST['payload_json'])) {
  header('Content-Type: application/json; charset=utf-8');

  try {
    $payload = json_decode((string)$_POST['payload_json'], true, 512, JSON_THROW_ON_ERROR);
  } catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'JSON inválido: ' . $e->getMessage()]);
    exit;
  }

  if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'El payload no es un objeto JSON válido.']);
    exit;
  }

  backup_json($homePath);
  $ok = write_json($homePath, deep_trim($payload));

  if (!$ok) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el archivo. Revisa permisos en /content/.']);
    exit;
  }

  echo json_encode(['ok' => true, 'message' => 'Cambios guardados correctamente.']);
  exit;
}

// Toma las secciones editables sin destruir claves no presentes en el formulario.
$editableSections = [
  'site',
  'whatsapp',
  'assets',
  'ui',
  'intro_hero',
  'portada',
  'about',
  'social_proof',
  'community',
  'locations',
  'programs',
  'scripts',
];

$incoming = [];
foreach ($editableSections as $section) {
  if (isset($_POST[$section]) && is_array($_POST[$section])) {
    $incoming[$section] = $_POST[$section];
  }
}

// Normaliza/limpia (evita inyecciones y basura)
// Nota: permitimos texto libre; el render en index.php ya sanitiza HTML donde corresponde.
$incoming = deep_trim($incoming);

// Reglas mínimas de validación
$errors = [];

// Portada
if (empty($incoming['portada']['h1'])) $errors[] = 'Portada: falta el título (H1).';
if (empty($incoming['portada']['cta']['text'])) $errors[] = 'Portada: falta el texto del botón CTA.';
if (!empty($incoming['portada']['cta']['url']) && !is_valid_url($incoming['portada']['cta']['url'])) {
  $errors[] = 'Portada: la URL del CTA no es válida.';
}

// Beneficios (si vienen)
if (!empty($incoming['about']['benefits']) && is_array($incoming['about']['benefits'])) {
  foreach ($incoming['about']['benefits'] as $i => $b) {
    if (empty($b['title']) || empty($b['text'])) {
      $errors[] = 'Beneficios: revisa el bloque #' . ($i + 1) . ' (título y texto son obligatorios).';
    }
  }
}

// Comunidad
if (isset($incoming['community']['counter']['target']) && $incoming['community']['counter']['target'] !== '') {
  $t = (int)$incoming['community']['counter']['target'];
  if ($t < 0) $errors[] = 'Comunidad: la meta del contador debe ser >= 0.';
}

// Programas: valida títulos
if (!empty($incoming['programs']['items']) && is_array($incoming['programs']['items'])) {
  foreach ($incoming['programs']['items'] as $i => $p) {
    if (empty($p['title_html'])) $errors[] = 'Programas: falta el título en el programa #' . ($i + 1) . '.';
    if (!empty($p['cta']['url']) && !is_valid_url($p['cta']['url'])) {
      $errors[] = 'Programas: URL inválida en el programa #' . ($i + 1) . '.';
    }
  }
}

if ($errors) {
  flash_set('error', implode("\n", $errors));
  header('Location: home-editor.php');
  exit;
}

// Merge sin destruir el resto del JSON
$merged = $current;
foreach ($incoming as $section => $values) {
  if (!isset($merged[$section]) || !is_array($merged[$section])) {
    $merged[$section] = [];
  }
  $merged[$section] = array_replace_recursive($merged[$section], $values);
}

backup_json($homePath);

// Guarda JSON pretty
$ok = write_json($homePath, $merged);

if (!$ok) {
  flash_set('error', 'No se pudo guardar el archivo. Revisa permisos en /content/.');
  header('Location: home-editor.php');
  exit;
}

flash_set('success', 'Cambios guardados correctamente.');
header('Location: home-editor.php');
exit;
