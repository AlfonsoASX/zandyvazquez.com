<?php
// admin/media.php — Media manager + reemplazo de URIs en home.json (SIN borrar archivos)
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_helpers.php';
require_login();

$homePath = dirname(__DIR__) . '/content/home.json';

/**
 * Recorre el JSON y regresa todos los paths que parecen imágenes.
 * Devuelve: [ ['ptr'=>'/a/b/0/c', 'key'=>'c', 'value'=>'assets/x.png', 'type'=>'image'], ... ]
 */
function collect_media_refs($node, $ptr = '') {
  $out = [];

  $isImage = function($s) {
    if (!is_string($s)) return false;
    $s2 = strtolower($s);
    return (bool)preg_match('/\.(png|jpe?g|webp|gif|svg)(\?.*)?$/', $s2);
  };

  if (is_array($node)) {
    foreach ($node as $k => $v) {
      $nextPtr = $ptr . '/' . str_replace(['~','/'], ['~0','~1'], (string)$k);
      if (is_array($v)) {
        $out = array_merge($out, collect_media_refs($v, $nextPtr));
      } else {
        if ($isImage($v)) {
          $out[] = [
            'ptr' => $nextPtr,
            'key' => (string)$k,
            'value' => (string)$v,
            'type' => 'image'
          ];
        }
      }
    }
  }

  return $out;
}

function json_pointer_set(array &$data, string $ptr, $value): bool {
  if ($ptr === '' || $ptr === '/') return false;
  $parts = explode('/', ltrim($ptr, '/'));
  $cur =& $data;
  foreach ($parts as $i => $raw) {
    $key = str_replace(['~1','~0'], ['/','~'], $raw);
    $last = ($i === count($parts) - 1);

    if ($last) {
      if (is_array($cur)) {
        $cur[$key] = $value;
        return true;
      }
      return false;
    }

    if (!is_array($cur) || !array_key_exists($key, $cur) || !is_array($cur[$key])) {
      // No creamos estructura nueva (para no inventar claves)
      return false;
    }
    $cur =& $cur[$key];
  }
  return false;
}

function normalize_rel_path(string $p): string {
  $p = trim($p);
  $p = preg_replace('/^\.\.\//', '', $p);
  $p = preg_replace('/^\//', '', $p);
  return $p;
}

function upload_image_to_uploads(string $field = 'file'): array {
  if (!isset($_FILES[$field]) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
    return [false, 'No se recibió archivo'];
  }

  $f = $_FILES[$field];
  if (($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
    return [false, 'Error al subir archivo'];
  }

  // Límite razonable (ajústalo si quieres)
  $max = 12 * 1024 * 1024;
  if (($f['size'] ?? 0) > $max) return [false, 'El archivo pesa demasiado'];

  $ext = strtolower(pathinfo($f['name'] ?? 'file', PATHINFO_EXTENSION));
  $allowed = ['png','jpg','jpeg','webp','gif','svg'];
  if (!in_array($ext, $allowed, true)) return [false, 'Formato no permitido'];

  // Validación MIME básica
  $mime = @mime_content_type($f['tmp_name']);
  if ($ext !== 'svg') {
    if (!$mime || strpos($mime, 'image/') !== 0) return [false, 'El archivo no parece imagen'];
  }

  $dir = dirname(__DIR__) . '/uploads/media';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);

  $base = preg_replace('/[^a-zA-Z0-9\-_\.]+/', '-', pathinfo($f['name'], PATHINFO_FILENAME));
  $base = trim($base, '-');
  if ($base === '') $base = 'img';

  $stamp = date('Ymd_His');
  $rand = bin2hex(random_bytes(3));
  $name = $base . '_' . $stamp . '_' . $rand . '.' . $ext;

  $destAbs = $dir . '/' . $name;
  if (!move_uploaded_file($f['tmp_name'], $destAbs)) {
    return [false, 'No se pudo guardar el archivo'];
  }

  $rel = 'uploads/media/' . $name;
  return [true, $rel];
}

// ====== API: reemplazar imagen en JSON (AJAX) ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'replace') {
  header('Content-Type: application/json; charset=utf-8');

  if (!csrf_verify($_POST['csrf'] ?? '')) {
    echo json_encode(['ok' => false, 'error' => 'CSRF inválido']);
    exit;
  }

  $ptr = (string)($_POST['ptr'] ?? '');
  if ($ptr === '' || $ptr[0] !== '/') {
    echo json_encode(['ok' => false, 'error' => 'PTR inválido']);
    exit;
  }

  [$ok, $result] = upload_image_to_uploads('file');
  if (!$ok) {
    echo json_encode(['ok' => false, 'error' => $result]);
    exit;
  }

  $newPath = normalize_rel_path($result);

  $data = read_json($homePath);
  $oldValue = null;

  // Obtener valor actual (para devolverlo). No borramos nada.
  $parts = explode('/', ltrim($ptr,'/'));
  $cur = $data;
  foreach ($parts as $i => $raw) {
    $key = str_replace(['~1','~0'], ['/','~'], $raw);
    if (!is_array($cur) || !array_key_exists($key, $cur)) { $cur = null; break; }
    if ($i === count($parts)-1) { $oldValue = $cur[$key]; }
    $cur = $cur[$key];
  }

  $changed = json_pointer_set($data, $ptr, $newPath);
  if (!$changed) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo actualizar el JSON (ruta no existe o no es editable).']);
    exit;
  }

  // Backup + save
  backup_json($homePath);
  write_json($homePath, $data);

  echo json_encode(['ok' => true, 'ptr' => $ptr, 'old' => $oldValue, 'value' => $newPath]);
  exit;
}

// ====== Page render ======
$data = read_json($homePath);
$refs = collect_media_refs($data);
$csrf = csrf_token();

$brand = [
  'bg' => '#0f172a',
  'accent' => '#ec4899',
  'soft' => '#f8fafc',
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Media — Landing</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../css/styles.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    :root{
      --brand-bg: <?= $brand['bg'] ?>;
      --brand-accent: <?= $brand['accent'] ?>;
      --brand-soft: <?= $brand['soft'] ?>;
    }
    body{ background: var(--brand-soft); }
    .topbar{ background: linear-gradient(180deg, var(--brand-bg), #020617); color:#fff; padding:22px 24px; }
    .topbar h1{ font-size:1.15rem; margin:0; font-weight:800; }
    .btn-brand{ background:var(--brand-accent); border:none; border-radius:14px; color:#fff; font-weight:700; }
    .btn-brand:hover{ filter:brightness(.95); }

    .card-soft{ border:0; border-radius:18px; box-shadow: 0 10px 26px rgba(2,6,23,.06); }
    .thumb{ width:96px; height:72px; object-fit:cover; border-radius:12px; border:1px solid #e5e7eb; background:#fff; }
    .mono{ font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; font-size:12px; }
    .muted{ color:#6b7280; }

    .upload-zone{ border:2px dashed #e5e7eb; border-radius:14px; padding:14px; text-align:center; cursor:pointer; background:#fafafa; user-select:none; }
    .upload-zone:hover{ border-color:var(--brand-accent); }

    .table td{ vertical-align: middle; }
  </style>
</head>
<body>

<header class="topbar d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div class="d-flex align-items-center gap-3">
    <img src="../assets/logo2.png" alt="Logo" style="height:38px">
    <div>
      <h1>Media</h1>
      <div class="small opacity-75">Sube archivos y reemplaza URIs del JSON (sin borrar nada).</div>
    </div>
  </div>
  <div class="d-flex gap-2">
    <a href="index.php" class="btn btn-outline-light"><i class="fa-solid fa-gauge-high me-2"></i>Dashboard</a>
    <a href="home-editor.php" class="btn btn-outline-light"><i class="fa-solid fa-pen-to-square me-2"></i>Editor</a>
    <a href="../index.php" target="_blank" rel="noopener" class="btn btn-outline-light"><i class="fa-solid fa-up-right-from-square me-2"></i>Ver sitio</a>
  </div>
</header>

<div class="container py-4">

  <div class="card card-soft mb-4">
    <div class="card-body">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <div class="fw-semibold">Subida rápida</div>
          <div class="muted">Esto solo sube el archivo y te da la ruta. No toca el JSON.</div>
        </div>
        <button class="btn btn-brand" id="btnQuickUpload"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Subir archivo</button>
      </div>

      <div class="mt-3" id="quickResult" style="display:none;">
        <div class="alert alert-success rounded-4 mb-0">
          <div class="fw-semibold">Archivo subido</div>
          <div class="mono" id="quickPath"></div>
        </div>
      </div>

      <input type="file" id="quickFile" hidden>
    </div>
  </div>

  <div class="card card-soft">
    <div class="card-body">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
          <div class="fw-semibold">Imágenes referenciadas en home.json</div>
          <div class="muted">Reemplazar = subir archivo nuevo + actualizar el URI en el JSON. El archivo viejo NO se borra.</div>
        </div>
        <div class="d-flex gap-2">
          <input class="form-control" style="max-width:320px" id="search" placeholder="Buscar (logo, casos, prog...)" />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table align-middle" id="mediaTable">
          <thead>
            <tr>
              <th style="width:120px">Preview</th>
              <th>JSON path</th>
              <th>URI actual</th>
              <th style="width:220px">Acción</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($refs as $r):
            $uri = normalize_rel_path($r['value']);
            $full = '../' . $uri;
          ?>
            <tr data-row>
              <td><img class="thumb" src="<?= e($full) ?>" alt="thumb"></td>
              <td class="mono text-nowrap"><span class="badge text-bg-light"><?= e($r['ptr']) ?></span></td>
              <td class="mono" style="max-width:520px; word-break:break-all;">
                <?= e($uri) ?>
              </td>
              <td>
                <button class="btn btn-outline-secondary btn-sm" type="button" data-copy="<?= e($uri) ?>"><i class="fa-regular fa-copy me-1"></i>Copiar</button>
                <button class="btn btn-brand btn-sm" type="button" data-replace data-ptr="<?= e($r['ptr']) ?>"><i class="fa-solid fa-rotate me-1"></i>Reemplazar</button>
                <div class="small muted mt-1" data-status></div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if (!$refs): ?>
        <div class="alert alert-warning rounded-4 mb-0">No encontré imágenes en el JSON con extensiones típicas (png/jpg/webp/gif/svg).</div>
      <?php endif; ?>
    </div>
  </div>

</div>

<input type="file" id="replaceFile" hidden accept="image/*">

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrf = <?= json_encode($csrf) ?>;

// ===== Quick upload (usa upload.php existente) =====
const btnQuickUpload = document.getElementById('btnQuickUpload');
const quickFile = document.getElementById('quickFile');
const quickResult = document.getElementById('quickResult');
const quickPath = document.getElementById('quickPath');

btnQuickUpload?.addEventListener('click', ()=>{ quickFile.value=''; quickFile.click(); });
quickFile?.addEventListener('change', async ()=>{
  const f = quickFile.files && quickFile.files[0];
  if(!f) return;
  const fd = new FormData();
  fd.append('csrf', csrf);
  fd.append('kind', 'image');
  fd.append('file', f);
  try{
    const res = await fetch('upload.php', { method:'POST', body: fd });
    const j = await res.json();
    if(!j.ok) throw new Error(j.error || 'Error al subir');
    const p = String(j.path || j.url || '').replace(/^\.\.\//,'');
    quickPath.textContent = p;
    quickResult.style.display = '';
  }catch(e){
    alert(e.message || 'Error');
  }
});

// ===== Replace: upload + update JSON =====
const replaceFile = document.getElementById('replaceFile');
let currentPtr = null;
let currentRow = null;

document.querySelectorAll('[data-replace]').forEach(btn => {
  btn.addEventListener('click', ()=>{
    currentPtr = btn.getAttribute('data-ptr');
    currentRow = btn.closest('tr');
    replaceFile.value='';
    replaceFile.click();
  });
});

replaceFile.addEventListener('change', async ()=>{
  const f = replaceFile.files && replaceFile.files[0];
  if(!f || !currentPtr || !currentRow) return;

  const status = currentRow.querySelector('[data-status]');
  status.textContent = 'Subiendo y reemplazando…';

  const fd = new FormData();
  fd.append('action','replace');
  fd.append('csrf', csrf);
  fd.append('ptr', currentPtr);
  fd.append('file', f);

  try{
    const res = await fetch('media.php', { method:'POST', body: fd });
    const j = await res.json();
    if(!j.ok) throw new Error(j.error || 'Error');

    // Actualiza UI (sin recargar)
    const newRel = String(j.value || '').replace(/^\.\.\//,'');
    const img = currentRow.querySelector('img.thumb');
    const uriCell = currentRow.querySelector('td:nth-child(3)');
    if (img) img.src = '../' + newRel;
    if (uriCell) uriCell.textContent = newRel;

    status.textContent = 'Reemplazado ✔';
    setTimeout(()=>{ status.textContent=''; }, 2200);
  }catch(e){
    status.textContent = '';
    alert(e.message || 'Error');
  }finally{
    replaceFile.value='';
    currentPtr = null;
    currentRow = null;
  }
});

// ===== Copy helper =====
document.querySelectorAll('[data-copy]').forEach(btn => {
  btn.addEventListener('click', async ()=>{
    const val = btn.getAttribute('data-copy') || '';
    try{
      await navigator.clipboard.writeText(val);
      btn.textContent = 'Copiado';
      setTimeout(()=>btn.innerHTML = '<i class="fa-regular fa-copy me-1"></i>Copiar', 1200);
    }catch(e){
      prompt('Copia manualmente:', val);
    }
  });
});

// ===== Search filter =====
const search = document.getElementById('search');
search?.addEventListener('input', ()=>{
  const q = (search.value || '').toLowerCase().trim();
  document.querySelectorAll('#mediaTable tbody tr[data-row]').forEach(tr => {
    const txt = tr.innerText.toLowerCase();
    tr.style.display = (!q || txt.includes(q)) ? '' : 'none';
  });
});
</script>
</body>
</html>
