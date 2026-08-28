<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

/**
 * Resolves front-channel logout destinations from trusted OAuth settings.
 */
interface OAuthLogoutDestinationResolverInterface {

  /**
   * Resolves an exact allowlisted destination or returns the safe default.
   */
  public function resolve(?string $requested_destination): string;

}
