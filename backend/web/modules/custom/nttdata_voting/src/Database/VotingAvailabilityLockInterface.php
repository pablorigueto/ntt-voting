<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

/**
 * Coordinates an in-flight vote with global availability changes.
 */
interface VotingAvailabilityLockInterface {

  /**
   * Locks and reads the authoritative config row in the caller transaction.
   */
  public function isEnabledForVote(): bool;

}
