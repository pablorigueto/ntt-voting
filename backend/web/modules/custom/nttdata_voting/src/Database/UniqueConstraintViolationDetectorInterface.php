<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

/**
 * Detects database uniqueness violations through exception wrappers.
 */
interface UniqueConstraintViolationDetectorInterface {

  /**
   * Determines whether an exception was caused by a unique constraint.
   */
  public function isViolation(\Throwable $exception): bool;

}
