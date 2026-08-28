<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Observability;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Database\Connection;

/**
 * Stores bounded metrics in contention-reducing atomic database shards.
 */
final readonly class ApiMetricsCollector implements ApiMetricsCollectorInterface {

  private const SHARD_COUNT = 16;

  private const MICROSECONDS_PER_MILLISECOND = 1_000;

  private const MICROSECONDS_PER_SECOND = 1_000_000;

  /**
   * Constructs the collector.
   */
  public function __construct(
    private Connection $database,
    private TimeInterface $time,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function record(ApiRequestMetric $metric): void {
    $duration = $this->durationMicroseconds($metric);
    $updated = $this->currentMicroseconds();

    $this->database->merge(ApiMetricsStorageSchema::TABLE)
      ->insertFields([
        'request_count' => 1,
        'total_duration_microseconds' => $duration,
        'max_duration_microseconds' => $duration,
        'last_request_id' => $metric->requestId,
        'updated_microseconds' => $updated,
      ])
      ->keys([
        'route' => $metric->route,
        'status_code' => $metric->statusCode,
        'shard' => $this->shard($metric->requestId),
      ])
      ->updateFields([
        'last_request_id' => $metric->requestId,
        'updated_microseconds' => $updated,
      ])
      ->expression('request_count', '[request_count] + 1')
      ->expression(
        'total_duration_microseconds',
        '[total_duration_microseconds] + :duration',
        [':duration' => $duration],
      )
      ->expression(
        'max_duration_microseconds',
        'CASE WHEN [max_duration_microseconds] > :duration'
        . ' THEN [max_duration_microseconds] ELSE :duration END',
        [':duration' => $duration],
      )
      ->execute();
  }

  /**
   * {@inheritdoc}
   */
  public function snapshot(): ApiMetricsSnapshot {
    if (!$this->database->schema()->tableExists(ApiMetricsStorageSchema::TABLE)) {
      return ApiMetricsSnapshot::empty();
    }

    $result = $this->database->select(ApiMetricsStorageSchema::TABLE, 'metric')
      ->fields('metric')
      ->execute();
    if ($result === NULL) {
      throw new \RuntimeException('Unable to read API metrics.');
    }

    $aggregate = $this->emptyAggregate();
    while ($row = $result->fetchAssoc()) {
      $aggregate = $this->aggregateRow($aggregate, $row);
    }
    if ($aggregate['total_requests'] === 0) {
      return ApiMetricsSnapshot::empty();
    }

    return $this->createSnapshot($aggregate);
  }

  /**
   * Creates the mutable scalar aggregate used while reading shards.
   *
   * @return array<string, mixed>
   *   The empty aggregate.
   */
  private function emptyAggregate(): array {
    return [
      'total_requests' => 0,
      'total_duration' => 0,
      'max_duration' => 0,
      'status_counts' => [],
      'route_counts' => [],
      'last_request_id' => NULL,
      'last_status_code' => NULL,
      'updated' => 0,
    ];
  }

  /**
   * Adds one persisted shard to the aggregate.
   *
   * @param array<string, mixed> $aggregate
   *   The current aggregate.
   * @param array<string, mixed> $row
   *   One persisted shard.
   *
   * @return array<string, mixed>
   *   The updated aggregate.
   */
  private function aggregateRow(array $aggregate, array $row): array {
    $count = max(0, (int) ($row['request_count'] ?? 0));
    $status = (int) ($row['status_code'] ?? 0);
    $route = (string) ($row['route'] ?? '');
    $updated = max(0, (int) ($row['updated_microseconds'] ?? 0));

    $aggregate['total_requests'] += $count;
    $aggregate['total_duration'] += max(
      0,
      (int) ($row['total_duration_microseconds'] ?? 0),
    );
    $aggregate['max_duration'] = max(
      $aggregate['max_duration'],
      (int) ($row['max_duration_microseconds'] ?? 0),
    );
    $aggregate['status_counts'][$status] =
      ($aggregate['status_counts'][$status] ?? 0) + $count;
    $aggregate['route_counts'][$route] =
      ($aggregate['route_counts'][$route] ?? 0) + $count;

    return $this->withLatestRequest($aggregate, $row, $updated, $status);
  }

  /**
   * Updates the latest-request fields when a newer shard is found.
   *
   * @param array<string, mixed> $aggregate
   *   The current aggregate.
   * @param array<string, mixed> $row
   *   One persisted shard.
   * @param int $updated
   *   The shard update timestamp in microseconds.
   * @param int $status
   *   The shard HTTP status code.
   *
   * @return array<string, mixed>
   *   The aggregate with latest-request data.
   */
  private function withLatestRequest(
    array $aggregate,
    array $row,
    int $updated,
    int $status,
  ): array {
    if ($updated <= $aggregate['updated']) {
      return $aggregate;
    }

    $aggregate['last_request_id'] = (string) $row['last_request_id'];
    $aggregate['last_status_code'] = $status;
    $aggregate['updated'] = $updated;

    return $aggregate;
  }

  /**
   * Creates the immutable public snapshot from an aggregate.
   *
   * @param array<string, mixed> $aggregate
   *   The completed aggregate.
   */
  private function createSnapshot(array $aggregate): ApiMetricsSnapshot {
    return new ApiMetricsSnapshot(
      $aggregate['total_requests'],
      $aggregate['total_duration'] / self::MICROSECONDS_PER_MILLISECOND,
      $aggregate['max_duration'] / self::MICROSECONDS_PER_MILLISECOND,
      $aggregate['status_counts'],
      $aggregate['route_counts'],
      $aggregate['last_request_id'],
      $aggregate['last_status_code'],
      intdiv($aggregate['updated'], self::MICROSECONDS_PER_SECOND),
    );
  }

  /**
   * Converts a request duration into a safe integer unit.
   */
  private function durationMicroseconds(ApiRequestMetric $metric): int {
    return max(
      0,
      (int) round(
        $metric->durationMilliseconds * self::MICROSECONDS_PER_MILLISECOND,
      ),
    );
  }

  /**
   * Gets a high-precision integer timestamp.
   */
  private function currentMicroseconds(): int {
    return (int) round(
      $this->time->getCurrentMicroTime() * self::MICROSECONDS_PER_SECOND,
    );
  }

  /**
   * Maps a request deterministically across a fixed number of counter rows.
   */
  private function shard(string $request_id): int {
    $hash = hash('sha256', $request_id, TRUE);

    return ord($hash[0]) % self::SHARD_COUNT;
  }

}
