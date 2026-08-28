<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;

/**
 * Revokes the OAuth tokens that belong to one authenticated BFF session.
 */
interface OAuthSessionRevokerInterface {

  /**
   * Revokes the current access token and its explicitly supplied refresh token.
   *
   * A refresh token that does not belong to the current user and client is
   * deliberately ignored so callers cannot use this operation for discovery.
   */
  public function revoke(
    TokenAuthUserInterface $account,
    string $refresh_token,
  ): void;

}
