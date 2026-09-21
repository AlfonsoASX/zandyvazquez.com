<?php
/**
 * admin/users.php
 * Usuarios del panel (sin BD)
 *
 * IMPORTANTE:
 * - Usa password_hash() para guardar contraseñas.
 * - Para generar un hash rápido:
 *   php -r "echo password_hash('TuPassword', PASSWORD_DEFAULT), PHP_EOL;"
 */

declare(strict_types=1);

return [
  // Usuario 1 (ejemplo)
  'admin' => [
    'username' => 'zandyvazquez',
    // Cambia este hash por uno tuyo
    'password_hash' => '$2y$12$KRjMOIpwE00BmdlDpL0HGuSUf81aqDCeWAcv9sXmy9RS2E0nfjs3m',
    'role' => 'admin',
    'is_enabled' => true,
  ],

  // Agrega más usuarios aquí si quieres
  // 'gabriela' => [
  //   'username' => 'gabriela',
  //   'password_hash' => '...hash...',
  //   'role' => 'editor',
  //   'is_enabled' => true,
  // ],
];
