<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Diagnostics;

/**
 * Builds operational voting diagnostics independently from Drush.
 */
interface DiagnosticsReportProviderInterface {

  /**
   * Builds the current report.
   *
   * @return list<\Drupal\nttdata_voting_api\Diagnostics\DiagnosticItem>
   *   Ordered diagnostic items.
   */
  public function report(): array;

}
