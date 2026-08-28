<?php

declare(strict_types=1);

$customModulesPath = dirname(__DIR__) . '/web/modules/custom';

if (!is_dir($customModulesPath)) {
  fwrite(STDOUT, "No custom modules directory exists yet.\n");
  exit(0);
}

$files = new RecursiveIteratorIterator(
  new RecursiveDirectoryIterator($customModulesPath, FilesystemIterator::SKIP_DOTS),
);

foreach ($files as $file) {
  if ($file->getExtension() !== 'module') {
    continue;
  }

  fwrite(STDERR, sprintf("Forbidden .module file found: %s\n", $file->getPathname()));
  exit(1);
}

fwrite(STDOUT, "No .module files found in custom modules.\n");

