<?php

declare(strict_types=1);

const FORBIDDEN_PATH_PATTERNS = [
  '#(^|/)tmp/#',
  '#(^|/)backend/web/modules/custom/.+\.module$#',
  '#(^|/)\.env(?:\..+)?$#',
  '#\.(?:key|p12|pfx|pem)$#i',
];

const FORBIDDEN_CONTENT_PATTERNS = [
  '#[A-Z]:\\\\Users\\\\[^\\\\\s]+#i' => 'Windows personal path',
  '#-----BEGIN (?:EC |OPENSSH |RSA )?PRIVATE KEY-----#' => 'private key',
  '#\bBearer\s+[A-Za-z0-9._~+/=-]{40,}#' => 'literal bearer token',
];

const TEXT_EXTENSIONS = [
  'css', 'dist', 'editorconfig', 'example', 'gitignore', 'html', 'inc', 'install',
  'js', 'json', 'lock', 'md', 'mjs', 'module', 'php', 'sh', 'ts', 'tsx', 'txt',
  'xml', 'yaml', 'yml',
];

const ALLOWED_DATABASE_FILES = [
  'database/.gitkeep',
  'database/nttdata-voting-demo.sql.gz',
  'database/verify-import.sh',
];

$project_root = dirname(__DIR__);
$issues = auditDelivery($project_root);

if ($issues === []) {
  fwrite(STDOUT, "Delivery hygiene checks passed.\n");
  exit(0);
}

fwrite(STDERR, "Delivery hygiene checks failed:\n");
foreach ($issues as $issue) {
  fwrite(STDERR, sprintf("- %s\n", $issue));
}

exit(1);

/**
 * @return list<string>
 */
function auditDelivery(string $project_root): array {
  $issues = [];

  foreach (deliveryFiles($project_root) as $relative_path) {
    $database_issue = unexpectedDatabaseArtifact($relative_path);
    if ($database_issue !== NULL) {
      $issues[] = $database_issue;
      continue;
    }

    $path_issue = forbiddenPathIssue($relative_path);
    if ($path_issue !== NULL) {
      $issues[] = $path_issue;
      continue;
    }

    $issues = [
      ...$issues,
      ...forbiddenContentIssues($project_root, $relative_path),
    ];
  }

  sort($issues);

  return $issues;
}

function unexpectedDatabaseArtifact(string $relative_path): ?string {
  $normalized_path = str_replace('\\', '/', $relative_path);
  if (!str_starts_with($normalized_path, 'database/')) {
    return NULL;
  }

  if (in_array($normalized_path, ALLOWED_DATABASE_FILES, TRUE)) {
    return NULL;
  }

  return sprintf('Unexpected database delivery artifact: %s', $normalized_path);
}

/**
 * @return list<string>
 */
function deliveryFiles(string $project_root): array {
  $command = sprintf(
    'git -C %s ls-files --cached --others --exclude-standard -z',
    escapeshellarg($project_root),
  );
  $output = shell_exec($command);
  if ($output === NULL) {
    throw new RuntimeException('Unable to enumerate delivery files with Git.');
  }

  $files = array_values(array_filter(
    explode("\0", $output),
    static function (string $relative_path) use ($project_root): bool {
      if ($relative_path === '') {
        return FALSE;
      }

      $absolute_path = $project_root . DIRECTORY_SEPARATOR . str_replace(
        '/',
        DIRECTORY_SEPARATOR,
        $relative_path,
      );

      return is_file($absolute_path);
    },
  ));
  sort($files);

  return $files;
}

function forbiddenPathIssue(string $relative_path): ?string {
  $normalized_path = str_replace('\\', '/', $relative_path);
  $basename = basename($normalized_path);
  if ($basename === '.env.example' || (
    str_starts_with($basename, '.env.')
    && str_ends_with($basename, '.example')
  )) {
    return NULL;
  }

  foreach (FORBIDDEN_PATH_PATTERNS as $pattern) {
    if (preg_match($pattern, $normalized_path) === 1) {
      return sprintf('Forbidden delivery path: %s', $normalized_path);
    }
  }

  return NULL;
}

/**
 * @return list<string>
 */
function forbiddenContentIssues(
  string $project_root,
  string $relative_path,
): array {
  if (!isTextFile($relative_path)) {
    return [];
  }

  $absolute_path = $project_root . DIRECTORY_SEPARATOR . $relative_path;
  $content = file_get_contents($absolute_path);
  if ($content === FALSE) {
    return [sprintf('Unable to inspect delivery file: %s', $relative_path)];
  }

  $issues = [];
  foreach (FORBIDDEN_CONTENT_PATTERNS as $pattern => $description) {
    if (preg_match($pattern, $content) === 1) {
      $issues[] = sprintf('%s found in %s', $description, $relative_path);
    }
  }

  return $issues;
}

function isTextFile(string $relative_path): bool {
  $basename = basename($relative_path);
  if (in_array($basename, ['Dockerfile', 'LICENSE'], TRUE)) {
    return TRUE;
  }

  $extension = strtolower(pathinfo($relative_path, PATHINFO_EXTENSION));

  return in_array($extension, TEXT_EXTENSIONS, TRUE);
}
