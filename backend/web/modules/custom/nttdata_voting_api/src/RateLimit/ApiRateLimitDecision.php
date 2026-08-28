<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\RateLimit;

/**
 * Represents one atomic Flood consumption decision.
 */
final readonly class ApiRateLimitDecision {

  /**
   * Constructs a normalized rate-limit decision.
   */
  public function __construct(
    public bool $allowed,
    public int $windowSeconds,
  ) {}

}
