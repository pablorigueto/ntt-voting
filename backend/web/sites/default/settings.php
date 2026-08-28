<?php

declare(strict_types=1);

/**
 * @file
 * Reproducible environment-aware settings for the technical assessment.
 */

$databases['default']['default'] = [
  'database' => 'drupal11',
  'username' => 'drupal11',
  'password' => 'drupal11',
  'prefix' => '',
  'host' => 'database',
  'port' => '3306',
  'isolation_level' => 'READ COMMITTED',
  'driver' => 'mysql',
  'namespace' => 'Drupal\\mysql\\Driver\\Database\\mysql',
  'autoload' => 'core/modules/mysql/src/Driver/Database/mysql/',
];

$database_url = getenv('DRUPAL_DATABASE_URL');
if (is_string($database_url) && $database_url !== '') {
  $databases['default']['default'] = Drupal\Core\Database\Database::convertDbUrlToConnectionInfo(
    $database_url,
    $app_root,
  );
}

$hash_salt = getenv('DRUPAL_HASH_SALT');
$settings['hash_salt'] = is_string($hash_salt) && strlen($hash_salt) >= 32
  ? $hash_salt
  : 'nttdata-voting-local-only-hash-salt-change-in-deployments';
$settings['config_sync_directory'] = dirname(__DIR__, 4) . '/config/sync';

$trusted_hosts = [
  'nttdata-voting.lndo.site',
  'appserver',
  'localhost',
  '127.0.0.1',
];
$additional_trusted_hosts = getenv('DRUPAL_TRUSTED_HOSTS');
if (is_string($additional_trusted_hosts) && $additional_trusted_hosts !== '') {
  foreach (explode(',', $additional_trusted_hosts) as $trusted_host) {
    $trusted_host = trim($trusted_host);
    if ($trusted_host === '') {
      continue;
    }
    if (!preg_match('/^[a-z0-9.-]+$/i', $trusted_host)) {
      throw new RuntimeException('DRUPAL_TRUSTED_HOSTS contains an invalid hostname.');
    }
    $trusted_hosts[] = $trusted_host;
  }
}
$settings['trusted_host_patterns'] = array_map(
  static fn (string $trusted_host): string => '^' . preg_quote($trusted_host, '/') . '$',
  array_values(array_unique($trusted_hosts)),
);

$settings['file_scan_ignore_directories'] = [
  'node_modules',
  'bower_components',
];
