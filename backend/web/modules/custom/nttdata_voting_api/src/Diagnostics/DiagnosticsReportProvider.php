<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Diagnostics;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\nttdata_voting_api\Observability\ApiMetricsCollectorInterface;

/**
 * Builds persistence, configuration, and telemetry diagnostics.
 */
final readonly class DiagnosticsReportProvider implements DiagnosticsReportProviderInterface {

  /**
   * Constructs the provider.
   */
  public function __construct(
    private ConfigFactoryInterface $configFactory,
    private EntityTypeManagerInterface $entityTypeManager,
    private Connection $database,
    private ApiMetricsCollectorInterface $metricsCollector,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function report(): array {
    $metrics = $this->metricsCollector->snapshot();

    return [
      $this->health(
        'Global voting',
        (bool) $this->configFactory->get('nttdata_voting.settings')->get('enabled'),
      ),
      $this->info('Active questions', $this->entityCount('nttdata_question', ['active' => 1])),
      $this->info('Recorded votes', $this->entityCount('nttdata_vote')),
      $this->indexHealth('Unique question/voter', 'nttdata_vote__question_voter'),
      $this->indexHealth('Unique voter/idempotency', 'nttdata_vote__voter_idempotency'),
      $this->indexHealth('Question/option aggregation', 'nttdata_vote__question_option'),
      $this->info('Measured API requests', $metrics->totalRequests),
      $this->info('HTTP 2xx / 4xx / 5xx', sprintf(
        '%d / %d / %d',
        $metrics->countStatusClass(2),
        $metrics->countStatusClass(4),
        $metrics->countStatusClass(5),
      )),
      $this->info('Average / max duration', sprintf(
        '%.2f ms / %.2f ms',
        $metrics->averageDurationMilliseconds(),
        $metrics->maxDurationMilliseconds,
      )),
      $this->info('Last request ID', $metrics->lastRequestId ?? 'none'),
    ];
  }

  /**
   * Counts entities without applying access checks.
   *
   * @param string $entity_type_id
   *   Entity type to count.
   * @param array<string, int|string> $conditions
   *   Exact entity query conditions.
   */
  private function entityCount(string $entity_type_id, array $conditions = []): int {
    $query = $this->entityTypeManager
      ->getStorage($entity_type_id)
      ->getQuery()
      ->accessCheck(FALSE);
    foreach ($conditions as $field => $value) {
      $query->condition($field, $value);
    }

    return (int) $query->count()->execute();
  }

  /**
   * Builds a schema index health item.
   */
  private function indexHealth(string $check, string $index): DiagnosticItem {
    return $this->health(
      $check,
      $this->database->schema()->indexExists('nttdata_vote', $index),
    );
  }

  /**
   * Builds a boolean health item.
   */
  private function health(string $check, bool $healthy): DiagnosticItem {
    return new DiagnosticItem($check, $healthy ? 'enabled/present' : 'disabled/missing', $healthy);
  }

  /**
   * Builds an informational item from a scalar value.
   */
  private function info(string $check, int|string $value): DiagnosticItem {
    return new DiagnosticItem($check, (string) $value);
  }

}
