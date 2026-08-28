<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Drush\Commands;

use Drupal\nttdata_voting\Application\DemoContentSeederInterface;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;

/**
 * Provides repeatable local demonstration data commands.
 */
final class VotingDemoCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * Constructs the command file.
   */
  public function __construct(
    private readonly DemoContentSeederInterface $seeder,
  ) {
    parent::__construct();
  }

  /**
   * Creates the local voter, questions, and options when they are missing.
   */
  #[CLI\Command(
    name: 'nttdata-voting:seed-demo',
    aliases: ['nttdata:seed-demo'],
  )]
  #[CLI\Usage(
    name: 'drush nttdata-voting:seed-demo',
    description: 'Create the idempotent local demonstration dataset.',
  )]
  public function seed(): void {
    $result = $this->seeder->seed();
    $this->io()->success(sprintf(
      'Demo data is ready: %d user, %d questions, and %d options created.',
      $result->usersCreated,
      $result->questionsCreated,
      $result->optionsCreated,
    ));
  }

}
