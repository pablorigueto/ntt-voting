<?php

declare(strict_types=1);

$nttdata_test_database_url = getenv('SIMPLETEST_DB');
if (!is_string($nttdata_test_database_url)) {
  throw new RuntimeException(
    'SIMPLETEST_DB must be provided by scripts/run-isolated-tests.sh.',
  );
}
$nttdata_test_database_parts = parse_url($nttdata_test_database_url);
$nttdata_test_database_name = is_array($nttdata_test_database_parts)
  ? rawurldecode(ltrim((string) ($nttdata_test_database_parts['path'] ?? ''), '/'))
  : '';
$nttdata_test_database_user = is_array($nttdata_test_database_parts)
  ? rawurldecode((string) ($nttdata_test_database_parts['user'] ?? ''))
  : '';
$nttdata_test_database_scheme = is_array($nttdata_test_database_parts)
  ? strtolower((string) ($nttdata_test_database_parts['scheme'] ?? ''))
  : '';
$nttdata_database_matches = [];
$nttdata_user_matches = [];
if (
  $nttdata_test_database_scheme !== 'mysql'
  || preg_match(
    '/^nttdata_test_([a-f0-9]{16})$/',
    $nttdata_test_database_name,
    $nttdata_database_matches,
  ) !== 1
  || preg_match(
    '/^ntt_t_([a-f0-9]{16})$/',
    $nttdata_test_database_user,
    $nttdata_user_matches,
  ) !== 1
  || $nttdata_database_matches[1] !== $nttdata_user_matches[1]
) {
  throw new RuntimeException(
    'PHPUnit must use an isolated NTT DATA test database and user.',
  );
}

$nttdata_core_ignore = __DIR__ . '/../web/core/.deprecation-ignore.txt';
$nttdata_project_ignore = __DIR__ . '/../.deprecation-ignore.txt';

$nttdata_core_patterns = file_get_contents($nttdata_core_ignore);
$nttdata_project_patterns = file_get_contents($nttdata_project_ignore);
if ($nttdata_core_patterns === FALSE || $nttdata_project_patterns === FALSE) {
  throw new RuntimeException('Unable to load the deprecation ignore files.');
}

$nttdata_patterns = $nttdata_core_patterns . PHP_EOL . $nttdata_project_patterns;
$nttdata_ignore_path = sprintf(
  '%s/nttdata-deprecations-%s.txt',
  sys_get_temp_dir(),
  hash('sha256', $nttdata_patterns),
);
if (!is_file($nttdata_ignore_path)) {
  $nttdata_written = file_put_contents(
    $nttdata_ignore_path,
    $nttdata_patterns,
    LOCK_EX,
  );
  if ($nttdata_written === FALSE) {
    throw new RuntimeException('Unable to prepare the deprecation ignore file.');
  }
}

putenv(sprintf(
  'SYMFONY_DEPRECATIONS_HELPER=ignoreFile=%s',
  $nttdata_ignore_path,
));

require __DIR__ . '/../web/core/tests/bootstrap.php';
