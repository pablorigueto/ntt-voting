<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

/**
 * Decodes refresh-token envelopes issued by the configured OAuth server.
 */
interface OAuthRefreshTokenPayloadDecoderInterface {

  /**
   * Decodes a valid envelope or returns NULL without disclosing the reason.
   */
  public function decode(string $encrypted_refresh_token): ?OAuthRefreshTokenPayload;

}
