<?php
// admin/home-editor.php — Editor visual de la landing
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_helpers.php';

require_login();

$path = dirname(__DIR__) . '/content/home.json';
$data = read_json($path);

// Estilos base (alineados al sitio)
$brand = [
  'bg' => '#0f172a',
  'accent' => '#ec4899',
  'soft' => '#f8fafc',
];

$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Editor de Landing — Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../css/styles.css" rel="stylesheet">
  <style>
    :root{
      --brand-bg: <?= $brand['bg'] ?>;
      --brand-accent: <?= $brand['accent'] ?>;
      --brand-soft: <?= $brand['soft'] ?>;
    }
    body{ background: var(--brand-soft); }
    .editor-header{
      background: linear-gradient(180deg, var(--brand-bg), #020617);
      color:#fff;
      padding:24px;
    }
    .editor-header h1{ margin:0; font-size:1.4rem; }
    .editor-card{ border-radius:18px; border:none; }
    .editor-card .card-header{ background:#fff; border-bottom:1px solid #e5e7eb; }
    .editor-card h5{ margin:0; }
    .form-control, .form-select, textarea{
      border-radius:14px;
    }
    .btn-brand{
      background: var(--brand-accent);
      border:none;
      border-radius:14px;
      color:#fff;
    }
    .btn-brand:hover{ filter:brightness(.95); }
    .section-label{ font-weight:600; }
  </style>
</head>
<body>

<header class="editor-header d-flex align-items-center justify-content-between">
  <h1>Editor de contenido — Landing</h1>
  <div class="d-flex gap-2">
    <a href="index.php" class="btn btn-outline-light">← Volver</a>
    <button form="homeForm" class="btn btn-brand">Guardar cambios</button>
  </div>
</header>

<div class="container py-4">

<form id="homeForm" method="post" action="save-home.php" novalidate>
<input type="hidden" name="csrf" value="<?= e($csrf) ?>">

<!-- ================= PORTADA ================= -->
<div class="card editor-card mb-4">
  <div class="card-header"><h5>Portada</h5></div>
  <div class="card-body row g-3">

    <div class="col-12">
      <label class="form-label section-label">Título principal (H1)</label>
      <input type="text" class="form-control" name="portada[h1]" value="<?= e($data['portada']['h1'] ?? '') ?>">
    </div>

    <div class="col-12">
      <label class="form-label section-label">Descripción</label>
      <textarea class="form-control" rows="3" name="portada[p]"><?= e($data['portada']['p'] ?? '') ?></textarea>
    </div>

    <div class="col-md-6">
      <label class="form-label">Texto CTA</label>
      <input type="text" class="form-control" name="portada[cta][text]" value="<?= e($data['portada']['cta']['text'] ?? '') ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label">URL CTA</label>
      <input type="url" class="form-control" name="portada[cta][url]" value="<?= e($data['portada']['cta']['url'] ?? '') ?>">
    </div>

    <div class="col-12">
      <label class="form-label">Nota inferior</label>
      <input type="text" class="form-control" name="portada[note]" value="<?= e($data['portada']['note'] ?? '') ?>">
    </div>

  </div>
</div>

<!-- ================= BENEFICIOS ================= -->
<div class="card editor-card mb-4">
  <div class="card-header"><h5>Beneficios</h5></div>
  <div class="card-body">

    <?php foreach (($data['about']['benefits'] ?? []) as $i => $b): ?>
      <div class="border rounded p-3 mb-3">
        <div class="mb-2">
          <label class="form-label">Título</label>
          <input type="text" class="form-control" name="about[benefits][<?= $i ?>][title]" value="<?= e($b['title']) ?>">
        </div>
        <div>
          <label class="form-label">Texto</label>
          <textarea class="form-control" rows="2" name="about[benefits][<?= $i ?>][text]"><?= e($b['text']) ?></textarea>
        </div>
      </div>
    <?php endforeach; ?>

  </div>
</div>

<!-- ================= COMUNIDAD ================= -->
<div class="card editor-card mb-4">
  <div class="card-header"><h5>Comunidad</h5></div>
  <div class="card-body row g-3">

    <div class="col-md-4">
      <label class="form-label">Meta del contador</label>
      <input type="number" class="form-control" name="community[counter][target]" value="<?= e($data['community']['counter']['target'] ?? 0) ?>">
    </div>

    <?php foreach (($data['community']['leads_html'] ?? []) as $i => $txt): ?>
      <div class="col-12">
        <label class="form-label">Texto <?= $i + 1 ?></label>
        <textarea class="form-control" rows="2" name="community[leads_html][<?= $i ?>]"><?= e($txt) ?></textarea>
      </div>
    <?php endforeach; ?>

  </div>
</div>

<!-- ================= PROGRAMAS ================= -->
<div class="card editor-card mb-4">
  <div class="card-header"><h5>Programas</h5></div>
  <div class="card-body">

    <?php foreach (($data['programs']['items'] ?? []) as $i => $p): ?>
      <div class="border rounded p-3 mb-4">
        <h6 class="mb-3">Programa <?= $i + 1 ?></h6>

        <div class="mb-2">
          <label class="form-label">Título</label>
          <input type="text" class="form-control" name="programs[items][<?= $i ?>][title_html]" value="<?= e($p['title_html']) ?>">
        </div>

        <div class="mb-2">
          <label class="form-label">Subtítulo</label>
          <input type="text" class="form-control" name="programs[items][<?= $i ?>][subtitle]" value="<?= e($p['subtitle']) ?>">
        </div>

        <?php foreach (($p['bullets'] ?? []) as $j => $li): ?>
          <div class="mb-2">
            <label class="form-label">Bullet <?= $j + 1 ?></label>
            <input type="text" class="form-control" name="programs[items][<?= $i ?>][bullets][<?= $j ?>]" value="<?= e($li) ?>">
          </div>
        <?php endforeach; ?>

      </div>
    <?php endforeach; ?>

  </div>
</div>

</form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
