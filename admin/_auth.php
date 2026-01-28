<?php
// admin/_auth.php — Sesión y autenticación del panel

declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

// Inicia sesión con cookies seguras
if (session_status() !== PHP_SESSION_ACTIVE) {
  // Ajustes recomendados
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');

  $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/'
      . trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin')), '/'),
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
  ]);

  session_start();
}

function is_logged_in(): bool {
  return !empty($_SESSION['user']) && is_array($_SESSION['user']);
}

function require_login(): void {
  if (!is_logged_in()) {
    header('Location: login.php');
    exit;
  }

  // Defensa ligera contra secuestro de sesión
  $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

  if (!isset($_SESSION['fingerprint'])) {
    $_SESSION['fingerprint'] = hash('sha256', $ua . '|' . $ip);
  } else {
    $fp = hash('sha256', $ua . '|' . $ip);
    if (!hash_equals($_SESSION['fingerprint'], $fp)) {
      // Si cambia radicalmente, cortamos
      $_SESSION = [];
      session_destroy();
      header('Location: login.php');
      exit;
    }
  }

  // Expiración por inactividad
  $ttl = 60 * 60 * 6; // 6 horas
  $now = time();
  if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = $now;
  } elseif (($now - (int)$_SESSION['last_activity']) > $ttl) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
  }
  $_SESSION['last_activity'] = $now;
}

function auth_attempt(string $username, string $password): bool {
  $username = trim($username);
  if ($username === '' || $password === '') return false;

  $users = load_users();

  // Búsqueda case-sensitive por key o por username
  $u = $users[$username] ?? null;
  if (!$u) {
    foreach ($users as $row) {
      if (($row['username'] ?? '') === $username) {
        $u = $row;
        break;
      }
    }
  }

  if (!$u || empty($u['is_enabled'])) return false;

  $hash = (string)($u['password_hash'] ?? '');
  if ($hash === '') return false;

  if (!password_verify($password, $hash)) return false;

  // Rehash automático si el algoritmo/costo cambió
  if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
    // Intento de rehash; si falla, seguimos igual (no bloquea)
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    if ($newHash) {
      // No re-escribimos users.php automáticamente (evita permisos y riesgos)
      // Solo se deja listo para que lo actualices manualmente.
      $_SESSION['rehash_suggested'] = [
        'username' => $u['username'] ?? $username,
        'new_hash' => $newHash,
      ];
    }
  }

  // Éxito: guarda sesión
  $_SESSION['user'] = [
    'username' => (string)($u['username'] ?? $username),
    'role' => (string)($u['role'] ?? 'admin'),
  ];

  // Regenera ID de sesión
  session_regenerate_id(true);

  return true;
}
