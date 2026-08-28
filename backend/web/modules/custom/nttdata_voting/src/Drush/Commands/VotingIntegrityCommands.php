<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Drush\Commands;

use Drupal\nttdata_voting\Database\VotingIntegrityManagerInterface;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;

/**
 * Provides explicit database integrity reconciliation for deployments.
 */
final class VotingIntegrityCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * Constructs the command file.
   */
  public function __construct(
    private readonly VotingIntegrityManagerInterface $integrityManager,
  ) {
    parent::__construct();
  }

  /**
   * Creates and verifies the physical voting constraints.
   */
  #[CLI\Command(
    name: 'nttdata-voting:ensure-integrity',
    aliases: ['nttdata:ensure-integrity'],
  )]
  #[CLI\Usage(
    name: 'drush nttdata-voting:ensure-integrity',
    description: 'Reconcile physical foreign keys for voting data.',
  )]
  public function ensure(): void {
    $this->integrityManager->ensure();
    if (!$this->integrityManager->isEnforced()) {
      throw new \RuntimeException('Voting database constraints are not active.');
    }

    $this->io()->success('Voting database constraints are active.');
  }

}
