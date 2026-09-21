<?php
// admin/_helpers.php — Helpers del panel (sin BD)

declare(strict_types=1);

/**
 * Escape HTML
 */
function e($v): string {
  return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Flash messages (success/error)
 */
function flash_set(string $key, string $msg): void {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
  }
  $_SESSION['flash'][$key] = $msg;
}

function flash_get(string $key): string {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
  }
  $v = (string)($_SESSION['flash'][$key] ?? '');
  if (isset($_SESSION['flash'][$key])) {
    unset($_SESSION['flash'][$key]);
  }
  return $v;
}

/**
 * CSRF
 */
function csrf_token(): string {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
  }
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return (string)$_SESSION['csrf'];
}

function csrf_verify(string $token): bool {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
  }
  $real = (string)($_SESSION['csrf'] ?? '');
  if ($real === '' || $token === '') return false;
  return hash_equals($real, $token);
}

/**
 * Usuarios (sin BD)
 */
function load_users(): array {
  $file = __DIR__ . '/users.php';
  if (!is_file($file)) return [];
  $users = require $file;
  return is_array($users) ? $users : [];
}

/**
 * JSON read/write
 */
function read_json(string $path): array {
  if (!is_file($path)) {
    return [];
  }
  $raw = file_get_contents($path);
  $data = json_decode($raw ?: '', true);
  return is_array($data) ? $data : [];
}

function write_json(string $path, array $data): bool {
  $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  if ($json === false) return false;

  // Escritura atómica
  $dir = dirname($path);
  if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
  }

  $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
  $ok = file_put_contents($tmp, $json . "\n", LOCK_EX);
  if ($ok === false) return false;

  return @rename($tmp, $path);
}

function backup_json(string $path): ?string {
  if (!is_file($path)) return null;

  $dir = dirname($path) . '/backups';
  if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
  }

  $name = pathinfo($path, PATHINFO_FILENAME);
  $ts = date('Ymd-His');
  $backupPath = $dir . '/' . $name . '-' . $ts . '.json';

  return @copy($path, $backupPath) ? $backupPath : null;
}

/**
 * Deep trim (limpia strings en arrays anidados)
 */
function deep_trim($v) {
  if (is_array($v)) {
    $out = [];
    foreach ($v as $k => $vv) {
      $out[$k] = deep_trim($vv);
    }
    return $out;
  }
  if (is_string($v)) {
    // normaliza saltos de línea
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    return trim($v);
  }
  return $v;
}

/**
 * URL valida
 */
function is_valid_url(string $url): bool {
  if ($url === '') return true;
  if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
  $p = parse_url($url);
  $scheme = strtolower((string)($p['scheme'] ?? ''));
  return in_array($scheme, ['http','https'], true);
}

/**
 * Slugify para nombres de archivo
 */
function slugify(string $s): string {
  $s = trim($s);
  if ($s === '') return '';

  // translitera
  if (function_exists('iconv')) {
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($t !== false) $s = $t;
  }

  $s = strtolower($s);
  $s = preg_replace('/[^a-z0-9]+/i', '-', $s) ?? $s;
  $s = trim($s, '-');
  $s = preg_replace('/-+/', '-', $s) ?? $s;

  // evita nombres peligrosos
  $deny = ['con','prn','aux','nul','com1','com2','com3','com4','com5','com6','com7','com8','com9','lpt1','lpt2','lpt3','lpt4','lpt5','lpt6','lpt7','lpt8','lpt9'];
  if (in_array($s, $deny, true)) $s = $s . '-file';

  return $s;
}

/**
 * Bytes a formato humano
 */
function human_bytes(int $bytes): string {
  $units = ['B','KB','MB','GB','TB'];
  $i = 0;
  $n = (float)$bytes;
  while ($n >= 1024 && $i < count($units) - 1) {
    $n /= 1024;
    $i++;
  }
  if ($i === 0) return (string)$bytes . ' ' . $units[$i];
  return number_format($n, 1) . ' ' . $units[$i];
}
