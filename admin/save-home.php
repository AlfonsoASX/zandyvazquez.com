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
$backupDir = $root . '/content/backups';

// Lee el JSON actual (para no perder claves no editadas desde el panel)
$current = read_json($homePath);

// Toma sólo las secciones que edita el panel actual
$incoming = [
  'portada' => $_POST['portada'] ?? [],
  'about' => [
    'benefits' => $_POST['about']['benefits'] ?? [],
  ],
  'community' => $_POST['community'] ?? [],
  'programs' => $_POST['programs'] ?? [],
];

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

// Portada
if (!isset($merged['portada']) || !is_array($merged['portada'])) $merged['portada'] = [];
$merged['portada'] = array_replace_recursive($merged['portada'], $incoming['portada']);

// About.benefits
if (!isset($merged['about']) || !is_array($merged['about'])) $merged['about'] = [];
if (!isset($merged['about']['benefits']) || !is_array($merged['about']['benefits'])) $merged['about']['benefits'] = [];
$merged['about']['benefits'] = $incoming['about']['benefits'];

// Community
if (!isset($merged['community']) || !is_array($merged['community'])) $merged['community'] = [];
$merged['community'] = array_replace_recursive($merged['community'], $incoming['community']);

// Programs
if (!isset($merged['programs']) || !is_array($merged['programs'])) $merged['programs'] = [];
$merged['programs'] = array_replace_recursive($merged['programs'], $incoming['programs']);

// Asegura backup dir
if (!is_dir($backupDir)) {
  @mkdir($backupDir, 0775, true);
}

// Backup del archivo actual ANTES de guardar
if (is_file($homePath)) {
  $ts = date('Ymd-His');
  $backupPath = $backupDir . '/home-' . $ts . '.json';
  @copy($homePath, $backupPath);
}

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
