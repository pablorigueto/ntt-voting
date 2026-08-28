<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

/**
 * Reports only the records created by an idempotent demo seed execution.
 */
final readonly class DemoContentSeedResult {

  /**
   * Constructs the result.
   */
  public function __construct(
    public int $usersCreated,
    public int $questionsCreated,
    public int $optionsCreated,
  ) {}

  /**
   * Returns the total number of new records.
   */
  public function totalCreated(): int {
    return $this->usersCreated
      + $this->questionsCreated
      + $this->optionsCreated;
  }

}
