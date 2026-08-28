<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Observability;

/**
 * Defines the bounded, sharded API metrics storage schema.
 */
final class ApiMetricsStorageSchema {

  public const TABLE = 'nttdata_voting_api_metric';

  /**
   * Gets the Drupal Schema API table definition.
   *
   * @return array<string, mixed>
   *   The table schema.
   */
  public static function definition(): array {
    return [
      'description' => 'Bounded sharded counters for voting API diagnostics.',
      'fields' => [
        'route' => [
          'description' => 'Bounded Drupal route name.',
          'type' => 'varchar',
          'length' => 191,
          'not null' => TRUE,
        ],
        'status_code' => [
          'description' => 'HTTP response status.',
          'type' => 'int',
          'unsigned' => TRUE,
          'not null' => TRUE,
        ],
        'shard' => [
          'description' => 'Deterministic contention-reduction shard.',
          'type' => 'int',
          'size' => 'tiny',
          'unsigned' => TRUE,
          'not null' => TRUE,
        ],
        'request_count' => [
          'description' => 'Requests aggregated by this shard.',
          'type' => 'int',
          'size' => 'big',
          'unsigned' => TRUE,
          'not null' => TRUE,
          'default' => 0,
        ],
        'total_duration_microseconds' => [
          'description' => 'Accumulated application duration in microseconds.',
          'type' => 'int',
          'size' => 'big',
          'unsigned' => TRUE,
          'not null' => TRUE,
          'default' => 0,
        ],
        'max_duration_microseconds' => [
          'description' => 'Highest application duration in microseconds.',
          'type' => 'int',
          'size' => 'big',
          'unsigned' => TRUE,
          'not null' => TRUE,
          'default' => 0,
        ],
        'last_request_id' => [
          'description' => 'Last request correlation identifier in this shard.',
          'type' => 'varchar',
          'length' => 128,
          'not null' => TRUE,
        ],
        'updated_microseconds' => [
          'description' => 'Last update as a Unix timestamp in microseconds.',
          'type' => 'int',
          'size' => 'big',
          'unsigned' => TRUE,
          'not null' => TRUE,
        ],
      ],
      'primary key' => ['route', 'status_code', 'shard'],
      'indexes' => [
        'nttdata_api_metric_updated' => ['updated_microseconds'],
      ],
    ];
  }

}
