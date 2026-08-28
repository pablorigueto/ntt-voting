<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Observability;

/**
 * Stores bounded aggregate metrics for voting API diagnostics.
 */
interface ApiMetricsCollectorInterface {

  /**
   * Records one completed API request.
   */
  public function record(ApiRequestMetric $metric): void;

  /**
   * Gets the current aggregate snapshot.
   */
  public function snapshot(): ApiMetricsSnapshot;

}
