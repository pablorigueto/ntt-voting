<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Drush\Commands;

use Drupal\nttdata_voting_api\OAuth\OAuthClientProvisionerInterface;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;

/**
 * Provides repeatable OAuth setup commands for the voting API.
 */
final class VotingOAuthCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * Constructs the command file.
   */
  public function __construct(
    private readonly OAuthClientProvisionerInterface $provisioner,
  ) {
    parent::__construct();
  }

  /**
   * Creates or reconciles the public Next.js OAuth client.
   */
  #[CLI\Command(
    name: 'nttdata-voting:oauth-setup',
    aliases: ['nttdata:oauth-setup'],
  )]
  #[CLI\Usage(
    name: 'drush nttdata-voting:oauth-setup',
    description: 'Provision the public PKCE client from Drupal configuration.',
  )]
  public function setup(): void {
    $consumer = $this->provisioner->provision();
    $logger = $this->logger();
    if ($logger === NULL) {
      return;
    }

    $logger->notice(
      'OAuth client {client_id} is ready with PKCE enabled.',
      ['client_id' => $consumer->getClientId()],
    );
  }

}
