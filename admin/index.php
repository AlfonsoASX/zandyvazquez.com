<?php
// admin/index.php — Dashboard con estética del sitio
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_helpers.php';

require_login();

$homePath = dirname(__DIR__) . '/content/home.json';
$lastModified = is_file($homePath) ? date('Y-m-d H:i:s', filemtime($homePath)) : 'No encontrado';

// Colores base tomados del sitio (ajusta si tu CSS define otros)
$brand = [
  'bg' => '#0f172a',        // dark navy
  'accent' => '#ec4899',   // pink CTA
  'soft' => '#f8fafc',     // light bg
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Admin — Coaching Center</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../css/styles.css" rel="stylesheet">
  <style>
    :root{
      --brand-bg: <?= $brand['bg'] ?>;
      --brand-accent: <?= $brand['accent'] ?>;
      --brand-soft: <?= $brand['soft'] ?>;
    }
    body{ background:var(--brand-soft); }
    .admin-shell{ min-height:100vh; }
    .admin-sidebar{
      background:linear-gradient(180deg, var(--brand-bg), #020617);
      color:#fff;
      width:280px;
    }
    .admin-logo{ max-width:160px; }
    .nav-link{ color:#cbd5f5; border-radius:10px; }
    .nav-link:hover, .nav-link.active{ background:rgba(236,72,153,.15); color:#fff; }
    .card{ border-radius:18px; border:none; }
    .card h5{ font-weight:600; }
    .btn-brand{ background:var(--brand-accent); border:none; }
    .btn-brand:hover{ filter:brightness(.95); }
    .badge-soft{ background:rgba(236,72,153,.12); color:var(--brand-accent); }
  </style>
</head>
<body>

<div class="admin-shell d-flex">

  <!-- Sidebar -->
  <aside class="admin-sidebar p-4 d-flex flex-column">
    <div class="mb-4 text-center">
      <img src="../assets/logo2.png" alt="Coaching Center" class="admin-logo mb-2">
      <div class="small opacity-75">Panel de administración</div>
    </div>

    <nav class="nav flex-column gap-2">
      <a class="nav-link active" href="index.php">
        <i class="fa-solid fa-gauge-high me-2"></i> Dashboard
      </a>
      <a class="nav-link" href="home-editor.php">
        <i class="fa-solid fa-pen-to-square me-2"></i> Editar landing
      </a>
      <a class="nav-link" href="media.php">
        <i class="fa-solid fa-photo-film me-2"></i> Media manager
      </a>
    </nav>

    <div class="mt-auto pt-4">
      <a href="logout.php" class="btn btn-outline-light w-100">Salir</a>
    </div>
  </aside>

  <!-- Main -->
  <main class="flex-fill p-4 p-lg-5">

    <header class="mb-4">
      <h1 class="h3 mb-1">Bienvenida, <?= e($_SESSION['user']['username'] ?? 'Admin') ?></h1>
      <p class="text-muted mb-0">Gestiona el contenido del sitio sin tocar código.</p>
    </header>

    <div class="row g-4">

      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <span class="badge badge-soft mb-2">Landing</span>
            <h5 class="card-title">Contenido principal</h5>
            <p class="card-text text-muted">
              Edita textos, testimonios, sucursales, programas e imágenes de la landing.
            </p>
            <p class="small text-muted">Última modificación: <?= e($lastModified) ?></p>
            <a href="home-editor.php" class="btn btn-brand">Editar landing</a>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <span class="badge badge-soft mb-2">Archivos</span>
            <h5 class="card-title">Media manager</h5>
            <p class="card-text text-muted">
              Sube imágenes y videos y copia sus URLs para usarlos en el contenido.
            </p>
            <a href="media.php" class="btn btn-outline-secondary">Gestionar archivos</a>
          </div>
        </div>
      </div>

      <div class="col-12">
        <div class="card shadow-sm">
          <div class="card-body">
            <h6 class="card-title">Estado del sistema</h6>
            <ul class="small text-muted mb-0">
              <li>Contenido: <code>/content/home.json</code></li>
              <li>Backups automáticos: <code>/content/backups/</code></li>
              <li>Uploads: <code>/uploads/</code></li>
              <li>Usuario activo: <?= e($_SESSION['user']['username'] ?? 'admin') ?></li>
            </ul>
          </div>
        </div>
      </div>

    </div>
  </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
</body>
</html>