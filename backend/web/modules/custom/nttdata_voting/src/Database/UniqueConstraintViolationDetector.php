<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

use Drupal\Core\Database\IntegrityConstraintViolationException;

/**
 * Traverses Drupal storage wrappers to find integrity violations.
 */
final readonly class UniqueConstraintViolationDetector implements UniqueConstraintViolationDetectorInterface {

  /**
   * {@inheritdoc}
   */
  public function isViolation(\Throwable $exception): bool {
    $current = $exception;
    do {
      if ($current instanceof IntegrityConstraintViolationException) {
        return TRUE;
      }

      $current = $current->getPrevious();
    } while ($current !== NULL);

    return FALSE;
  }

}
