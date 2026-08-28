<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

/**
 * Identifiers authenticated by the encrypted OAuth refresh-token envelope.
 */
final readonly class OAuthRefreshTokenPayload {

  /**
   * Constructs the payload.
   */
  public function __construct(
    public string $refreshTokenId,
    public string $accessTokenId,
    public string $userId,
    public string $clientId,
    public int $expiresAt,
  ) {}

}
