<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Observability;

/**
 * Provides an immutable view of bounded API metrics.
 */
final readonly class ApiMetricsSnapshot {

  /**
   * Constructs the snapshot.
   *
   * @param int $totalRequests
   *   Total measured requests.
   * @param float $totalDurationMilliseconds
   *   Sum of measured request durations.
   * @param float $maxDurationMilliseconds
   *   Highest measured request duration.
   * @param array<int, int> $statusCounts
   *   Request totals keyed by HTTP status.
   * @param array<string, int> $routeCounts
   *   Request totals keyed by route name.
   * @param string|null $lastRequestId
   *   Last measured request identifier.
   * @param int|null $lastStatusCode
   *   Last measured HTTP status.
   * @param int|null $updatedAt
   *   Last update Unix timestamp.
   */
  public function __construct(
    public int $totalRequests,
    public float $totalDurationMilliseconds,
    public float $maxDurationMilliseconds,
    public array $statusCounts,
    public array $routeCounts,
    public ?string $lastRequestId,
    public ?int $lastStatusCode,
    public ?int $updatedAt,
  ) {}

  /**
   * Creates an empty snapshot.
   */
  public static function empty(): self {
    return new self(0, 0.0, 0.0, [], [], NULL, NULL, NULL);
  }

  /**
   * Gets the average measured application duration.
   */
  public function averageDurationMilliseconds(): float {
    if ($this->totalRequests === 0) {
      return 0.0;
    }

    return round($this->totalDurationMilliseconds / $this->totalRequests, 2);
  }

  /**
   * Counts responses in one HTTP status class.
   */
  public function countStatusClass(int $status_class): int {
    $count = 0;
    foreach ($this->statusCounts as $status => $status_count) {
      if (intdiv((int) $status, 100) === $status_class) {
        $count += $status_count;
      }
    }

    return $count;
  }

}
