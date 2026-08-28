<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Observability;

/**
 * Captures the bounded measurements of one API request.
 */
final readonly class ApiRequestMetric {

  /**
   * Constructs the metric.
   */
  public function __construct(
    public string $requestId,
    public string $route,
    public int $statusCode,
    public float $durationMilliseconds,
  ) {}

}
