<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\RateLimit;

use Symfony\Component\HttpFoundation\Request;

/**
 * Consumes the configured API request budget for one stable identifier.
 */
interface ApiRateLimiterInterface {

  /**
   * Marks requests rejected by this limiter for write-free observability.
   */
  public const RATE_LIMITED_ATTRIBUTE = '_nttdata_voting_api_rate_limited';

  /**
   * Consumes one request from the matching read or write policy.
   */
  public function consume(
    Request $request,
    string $identifier,
  ): ApiRateLimitDecision;

}
