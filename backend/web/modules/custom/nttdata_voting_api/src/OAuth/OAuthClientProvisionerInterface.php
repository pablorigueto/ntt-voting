<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

use Drupal\consumers\Entity\ConsumerInterface;

/**
 * Creates or reconciles the first-party OAuth client.
 */
interface OAuthClientProvisionerInterface {

  /**
   * Creates or updates the configured public PKCE client.
   */
  public function provision(): ConsumerInterface;

}
