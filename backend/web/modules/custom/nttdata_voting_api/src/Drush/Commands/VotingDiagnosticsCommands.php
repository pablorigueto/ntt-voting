<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Drush\Commands;

use Drupal\nttdata_voting_api\Diagnostics\DiagnosticItem;
use Drupal\nttdata_voting_api\Diagnostics\DiagnosticsReportProviderInterface;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;

/**
 * Exposes operational voting diagnostics through Drush.
 */
final class VotingDiagnosticsCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * Constructs the command file.
   */
  public function __construct(
    private readonly DiagnosticsReportProviderInterface $reportProvider,
  ) {
    parent::__construct();
  }

  /**
   * Reports integrity constraints, content totals, and API metrics.
   */
  #[CLI\Command(
    name: 'nttdata-voting:diagnostics',
    aliases: ['nttdata:diagnostics'],
  )]
  #[CLI\Usage(
    name: 'drush nttdata-voting:diagnostics',
    description: 'Inspect voting integrity and bounded API telemetry.',
  )]
  public function report(): void {
    $rows = array_map(
      static fn (DiagnosticItem $item): array => [
        $item->check,
        $item->value,
        $item->status(),
      ],
      $this->reportProvider->report(),
    );

    $this->io()->table(['Check', 'Value', 'Status'], $rows);
  }

}
