<?php
// admin/login.php — Login con estética del sitio
require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/_auth.php';

// Si ya hay sesión, manda al dashboard
if (is_logged_in()) {
  header('Location: index.php');
  exit;
}

// Colores base (mismos que admin/index.php)
$brand = [
  'bg' => '#0f172a',
  'accent' => '#ec4899',
  'soft' => '#f8fafc',
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $csrf = $_POST['csrf'] ?? '';
  if (!csrf_verify($csrf)) {
    $error = 'Sesión caducada. Recarga e intenta de nuevo.';
  } else {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
      $error = 'Escribe usuario y contraseña.';
    } else {
      $ok = auth_attempt($username, $password);
      if ($ok) {
        header('Location: index.php');
        exit;
      }
      $error = 'Credenciales inválidas.';
    }
  }
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Acceso — Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../css/styles.css" rel="stylesheet">
  <style>
    :root{
      --brand-bg: <?= $brand['bg'] ?>;
      --brand-accent: <?= $brand['accent'] ?>;
      --brand-soft: <?= $brand['soft'] ?>;
    }
    body{
      min-height:100vh;
      background:
        radial-gradient(1200px 700px at 15% 20%, rgba(236,72,153,.18), transparent 60%),
        radial-gradient(900px 500px at 85% 10%, rgba(59,130,246,.14), transparent 55%),
        linear-gradient(180deg, #020617, var(--brand-bg));
      color:#fff;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:24px;
    }
    .login-card{
      width:min(980px, 100%);
      border-radius:22px;
      overflow:hidden;
      box-shadow: 0 20px 60px rgba(0,0,0,.45);
      background: rgba(255,255,255,.04);
      border: 1px solid rgba(255,255,255,.10);
      backdrop-filter: blur(10px);
    }
    .left{
      background: linear-gradient(180deg, rgba(236,72,153,.10), rgba(255,255,255,.02));
      padding:40px;
    }
    .right{
      background: rgba(2,6,23,.55);
      padding:40px;
    }
    .logo{ max-width:180px; }
    .kicker{ color: rgba(255,255,255,.75); }
    .title{ font-weight:700; letter-spacing:.2px; }
    .pill{
      display:inline-flex;
      gap:8px;
      align-items:center;
      padding:6px 10px;
      border-radius:999px;
      background: rgba(236,72,153,.14);
      border: 1px solid rgba(236,72,153,.25);
      color:#fff;
      font-size: 12px;
    }
    .form-control{
      border-radius:14px;
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.12);
      color:#fff;
      padding:12px 14px;
    }
    .form-control:focus{
      box-shadow: 0 0 0 .2rem rgba(236,72,153,.20);
      border-color: rgba(236,72,153,.45);
      background: rgba(255,255,255,.08);
      color:#fff;
    }
    .form-label{ color: rgba(255,255,255,.85); }
    .btn-brand{
      background: var(--brand-accent);
      border:none;
      border-radius:14px;
      padding:12px 14px;
      font-weight:600;
    }
    .btn-brand:hover{ filter: brightness(.95); }
    .muted{ color: rgba(255,255,255,.70); }
    .hint{ font-size: 13px; }
    .alert{
      border-radius:14px;
      border: 1px solid rgba(255,255,255,.14);
      background: rgba(255,255,255,.06);
      color:#fff;
    }
    .divider{ height:1px; background: rgba(255,255,255,.10); }
  </style>
</head>
<body>

<div class="login-card">
  <div class="row g-0">

    <!-- Lado visual -->
    <div class="col-lg-6 left d-flex flex-column justify-content-between">
      <div>
        <img src="../assets/logo2.png" alt="Coaching Center" class="logo mb-3">
        <div class="pill mb-3">
          <span>Panel</span>
          <span class="opacity-75">•</span>
          <span class="opacity-75">Contenido editable</span>
        </div>

        <h1 class="title h3 mb-2">Accede para actualizar la landing</h1>
        <p class="kicker mb-0">
          Cambia textos, programas, sucursales, testimonios e imágenes sin tocar código.
        </p>
      </div>

      <div class="pt-4">
        <div class="divider mb-3"></div>
        <div class="muted hint">
          Tip: si algo sale mal, el sistema guarda backups automáticos del JSON.
        </div>
      </div>
    </div>

    <!-- Formulario -->
    <div class="col-lg-6 right">

      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="muted small">Administración</div>
          <div class="h5 mb-0">Iniciar sesión</div>
        </div>
        <a class="btn btn-sm btn-outline-light" href="../index.php" target="_blank" rel="noopener">Ver sitio</a>
      </div>

      <?php if ($error): ?>
        <div class="alert mb-3"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" autocomplete="off" novalidate>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <div class="mb-3">
          <label class="form-label" for="username">Usuario</label>
          <input class="form-control" id="username" name="username" type="text" placeholder="admin" required>
        </div>

        <div class="mb-3">
          <label class="form-label" for="password">Contraseña</label>
          <input class="form-control" id="password" name="password" type="password" placeholder="••••••••" required>
        </div>

        <button class="btn btn-brand w-100" type="submit">Entrar</button>

        <div class="mt-3 muted hint">
          Si olvidaste el acceso, se restablece editando <code class="text-white">/admin/users.php</code>.
        </div>
      </form>

    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
