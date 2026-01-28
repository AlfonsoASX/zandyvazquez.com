<?php
// admin/media.php — Media manager (listar + subir + copiar URL)
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_helpers.php';

require_login();

$root = dirname(__DIR__);
$imgDirRel = 'uploads/images';
$vidDirRel = 'uploads/videos';
$imgDirAbs = $root . '/' . $imgDirRel;
$vidDirAbs = $root . '/' . $vidDirRel;

if (!is_dir($imgDirAbs)) @mkdir($imgDirAbs, 0775, true);
if (!is_dir($vidDirAbs)) @mkdir($vidDirAbs, 0775, true);

$tab = (string)($_GET['tab'] ?? 'images');
$tab = in_array($tab, ['images','videos'], true) ? $tab : 'images';

function list_files(string $dirAbs, string $dirRel, array $exts): array {
  if (!is_dir($dirAbs)) return [];
  $out = [];
  $it = new DirectoryIterator($dirAbs);
  foreach ($it as $f) {
    if ($f->isDot() || !$f->isFile()) continue;
    $ext = strtolower(pathinfo($f->getFilename(), PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true)) continue;
    $rel = $dirRel . '/' . $f->getFilename();
    $out[] = [
      'name' => $f->getFilename(),
      'rel' => $rel,
      'size' => $f->getSize(),
      'mtime' => $f->getMTime(),
      'ext' => $ext,
    ];
  }
  usort($out, fn($a,$b) => $b['mtime'] <=> $a['mtime']);
  return $out;
}

$images = list_files($imgDirAbs, $imgDirRel, ['jpg','jpeg','png','webp']);
$videos = list_files($vidDirAbs, $vidDirRel, ['mp4','mov']);

$csrf = csrf_token();

// Estilo del panel
$brand = [
  'bg' => '#0f172a',
  'accent' => '#ec4899',
  'soft' => '#f8fafc',
];

$flashError = flash_get('error');
$flashSuccess = flash_get('success');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Media manager — Admin</title>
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
    .shell{ min-height:100vh; }
    .sidebar{
      background:linear-gradient(180deg, var(--brand-bg), #020617);
      color:#fff; width:280px;
    }
    .nav-link{ color:#cbd5f5; border-radius:10px; }
    .nav-link:hover, .nav-link.active{ background:rgba(236,72,153,.15); color:#fff; }
    .logo{ max-width:160px; }
    .card{ border-radius:18px; border:none; }
    .btn-brand{ background:var(--brand-accent); border:none; border-radius:14px; color:#fff; }
    .btn-brand:hover{ filter:brightness(.95); }
    .pill{ background:rgba(236,72,153,.12); color:var(--brand-accent); border:1px solid rgba(236,72,153,.25); border-radius:999px; padding:6px 10px; font-size:12px; }
    .grid{ display:grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap:14px; }
    .thumb{ border-radius:16px; overflow:hidden; background:#fff; border:1px solid #e5e7eb; }
    .thumb img{ width:100%; height:150px; object-fit:cover; display:block; }
    .thumb .meta{ padding:10px; }
    .mono{ font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; font-size:12px; }
    .toast-wrap{ position:fixed; right:18px; bottom:18px; z-index:1080; }
  </style>
</head>
<body>

<div class="shell d-flex">

  <aside class="sidebar p-4 d-flex flex-column">
    <div class="mb-4 text-center">
      <img src="../assets/logo2.png" alt="Coaching Center" class="logo mb-2">
      <div class="small opacity-75">Panel de administración</div>
    </div>

    <nav class="nav flex-column gap-2">
      <a class="nav-link" href="index.php"><i class="fa-solid fa-gauge-high me-2"></i> Dashboard</a>
      <a class="nav-link" href="home-editor.php"><i class="fa-solid fa-pen-to-square me-2"></i> Editar landing</a>
      <a class="nav-link active" href="media.php"><i class="fa-solid fa-photo-film me-2"></i> Media manager</a>
    </nav>

    <div class="mt-auto pt-4">
      <a href="logout.php" class="btn btn-outline-light w-100">Salir</a>
    </div>
  </aside>

  <main class="flex-fill p-4 p-lg-5">

    <header class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
      <div>
        <div class="text-muted small">Archivos</div>
        <h1 class="h4 mb-0">Media manager</h1>
      </div>
      <div class="d-flex gap-2">
        <a href="../index.php" target="_blank" rel="noopener" class="btn btn-outline-secondary">Ver sitio</a>
        <a href="home-editor.php" class="btn btn-brand">Ir al editor</a>
      </div>
    </header>

    <?php if ($flashError): ?>
      <div class="alert alert-danger"><?= nl2br(e($flashError)) ?></div>
    <?php endif; ?>
    <?php if ($flashSuccess): ?>
      <div class="alert alert-success"><?= nl2br(e($flashSuccess)) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
          <div class="d-flex gap-2 align-items-center">
            <span class="pill">Subir archivo</span>
            <div class="text-muted small">Imágenes (JPG/PNG/WebP) · Videos (MP4/MOV)</div>
          </div>
          <div class="text-muted small">Se guardan en <code>/uploads/</code></div>
        </div>

        <div class="row g-3 mt-2">
          <div class="col-md-6">
            <label class="form-label">Tipo</label>
            <select id="kind" class="form-select">
              <option value="image" <?= $tab==='images'?'selected':'' ?>>Imagen</option>
              <option value="video" <?= $tab==='videos'?'selected':'' ?>>Video</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Archivo</label>
            <input id="file" type="file" class="form-control" accept="image/*,video/mp4,video/quicktime">
          </div>
          <div class="col-12 d-flex gap-2">
            <button id="btnUpload" class="btn btn-brand" type="button"><i class="fa-solid fa-upload me-2"></i>Subir</button>
            <div id="uploadStatus" class="text-muted small align-self-center"></div>
          </div>

          <div class="col-12">
            <label class="form-label">URL (lista para pegar)</label>
            <input id="outUrl" type="text" class="form-control mono" readonly placeholder="Aquí aparecerá la URL del archivo subido">
            <div class="text-muted small mt-2">Tip: pega esta ruta en el JSON (o en el editor cuando agreguemos botones de subida por sección).</div>
          </div>
        </div>

      </div>
    </div>


    <div class="d-flex gap-2 mb-3">
      <a class="btn <?= $tab==='images' ? 'btn-brand' : 'btn-outline-secondary' ?>" href="media.php?tab=images"><i class="fa-regular fa-image me-2"></i>Imágenes (<?= count($images) ?>)</a>
      <a class="btn <?= $tab==='videos' ? 'btn-brand' : 'btn-outline-secondary' ?>" href="media.php?tab=videos"><i class="fa-solid fa-video me-2"></i>Videos (<?= count($videos) ?>)</a>
    </div>


    <?php if ($tab === 'images'): ?>
      <div class="grid">
        <?php foreach ($images as $it): ?>
          <div class="thumb">
            <img src="../<?= e($it['rel']) ?>" alt="<?= e($it['name']) ?>" loading="lazy">
            <div class="meta">
              <div class="d-flex align-items-center justify-content-between">
                <div class="fw-semibold text-truncate" title="<?= e($it['name']) ?>"><?= e($it['name']) ?></div>
              </div>
              <div class="text-muted small"><?= e(date('Y-m-d H:i', $it['mtime'])) ?> · <?= e(human_bytes((int)$it['size'])) ?></div>
              <div class="mt-2">
                <button class="btn btn-sm btn-outline-secondary w-100" type="button" data-copy="../<?= e($it['rel']) ?>"><i class="fa-regular fa-copy me-2"></i>Copiar URL</button>
              </div>
              <div class="mono text-muted mt-2" style="word-break:break-all;">../<?= e($it['rel']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($videos as $it): ?>
          <div class="thumb">
            <div style="height:150px; display:flex; align-items:center; justify-content:center; background:#0b1220; color:#fff;">
              <div class="text-center">
                <i class="fa-solid fa-video fa-2x mb-2" style="color:<?= e($brand['accent']) ?>"></i>
                <div class="small">Video</div>
              </div>
            </div>
            <div class="meta">
              <div class="fw-semibold text-truncate" title="<?= e($it['name']) ?>"><?= e($it['name']) ?></div>
              <div class="text-muted small"><?= e(date('Y-m-d H:i', $it['mtime'])) ?> · <?= e(human_bytes((int)$it['size'])) ?></div>
              <div class="mt-2 d-flex gap-2">
                <a class="btn btn-sm btn-outline-secondary flex-fill" href="../<?= e($it['rel']) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-play me-2"></i>Abrir</a>
                <button class="btn btn-sm btn-outline-secondary flex-fill" type="button" data-copy="../<?= e($it['rel']) ?>"><i class="fa-regular fa-copy me-2"></i>Copiar</button>
              </div>
              <div class="mono text-muted mt-2" style="word-break:break-all;">../<?= e($it['rel']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>


    <div class="toast-wrap">
      <div id="toast" class="toast align-items-center text-bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body" id="toastBody">Listo</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>
    </div>


  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const csrf = <?= json_encode($csrf) ?>;
  const kindSel = document.getElementById('kind');
  const fileInp = document.getElementById('file');
  const btn = document.getElementById('btnUpload');
  const outUrl = document.getElementById('outUrl');
  const status = document.getElementById('uploadStatus');

  const toastEl = document.getElementById('toast');
  const toastBody = document.getElementById('toastBody');
  const toast = new bootstrap.Toast(toastEl, { delay: 1800 });
  const showToast = (msg) => { toastBody.textContent = msg; toast.show(); };

  // Copiar
  document.querySelectorAll('[data-copy]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const v = btn.getAttribute('data-copy');
      try {
        await navigator.clipboard.writeText(v);
        showToast('URL copiada');
      } catch (e) {
        // fallback
        const t = document.createElement('textarea');
        t.value = v;
        document.body.appendChild(t);
        t.select();
        document.execCommand('copy');
        t.remove();
        showToast('URL copiada');
      }
    });
  });

  // Subida
  btn.addEventListener('click', async () => {
    const file = fileInp.files?.[0];
    const kind = kindSel.value;

    if (!file) {
      showToast('Selecciona un archivo');
      return;
    }

    status.textContent = 'Subiendo…';
    btn.disabled = true;

    const fd = new FormData();
    fd.append('csrf', csrf);
    fd.append('kind', kind);
    fd.append('file', file);

    try {
      const res = await fetch('upload.php', { method: 'POST', body: fd });
      const json = await res.json();

      if (!json.ok) {
        throw new Error(json.error || 'Error desconocido');
      }

      outUrl.value = json.url;
      showToast('Subido correctamente');

      // recarga a la pestaña correspondiente para listar el nuevo archivo
      const tab = (kind === 'video') ? 'videos' : 'images';
      window.location.href = `media.php?tab=${tab}`;

    } catch (e) {
      showToast('Error al subir');
      status.textContent = String(e.message || e);
    } finally {
      btn.disabled = false;
      status.textContent = '';
    }
  });
</script>
</body>
</html>
