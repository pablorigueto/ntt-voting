<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Http;

/**
 * Defines the explicit HTTP surfaces owned by the voting API module.
 */
final class ApiEndpointBoundary {

  private const OAUTH_SESSION_REVOCATION_PATH = '/oauth/nttdata/revoke-session';

  /**
   * Determines whether a path belongs to the browser-facing voting API.
   */
  public function isVotingApi(string $path): bool {
    return $path === '/api/v1' || str_starts_with($path, '/api/v1/');
  }

  /**
   * Determines whether a path belongs to a protected JSON API surface.
   */
  public function isProtectedJsonApi(string $path): bool {
    return $this->isVotingApi($path)
      || $path === self::OAUTH_SESSION_REVOCATION_PATH;
  }

}
