<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Derives exact frontend logout destinations from OAuth redirect URIs.
 */
final readonly class OAuthLogoutDestinationResolver implements OAuthLogoutDestinationResolverInterface {

  private const CALLBACK_PATH = '/api/auth/callback/drupal';

  /**
   * Constructs the resolver.
   */
  public function __construct(
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function resolve(?string $requested_destination): string {
    $allowed_destinations = $this->allowedDestinations();
    if ($requested_destination !== NULL && in_array(
      $requested_destination,
      $allowed_destinations,
      TRUE,
    )) {
      return $requested_destination;
    }

    return $allowed_destinations[0];
  }

  /**
   * Gets exact login URLs derived from configured first-party callbacks.
   *
   * @return non-empty-list<string>
   *   Trusted frontend login URLs.
   */
  private function allowedDestinations(): array {
    $redirect_uris = $this->configFactory
      ->get('nttdata_voting_api.settings')
      ->get('oauth.redirect_uris');
    if (!is_array($redirect_uris)) {
      throw new \LogicException('At least one frontend OAuth callback is required.');
    }

    $destinations = [];
    foreach ($redirect_uris as $redirect_uri) {
      if (!is_string($redirect_uri)) {
        continue;
      }

      $destination = $this->deriveDestination($redirect_uri);
      if ($destination !== NULL) {
        $destinations[] = $destination;
      }
    }

    $destinations = array_values(array_unique($destinations));
    if ($destinations === []) {
      throw new \LogicException('At least one frontend OAuth callback is required.');
    }

    return $destinations;
  }

  /**
   * Derives an origin-local login URL from one exact OAuth callback.
   */
  private function deriveDestination(string $redirect_uri): ?string {
    $parts = parse_url($redirect_uri);
    if (!is_array($parts)) {
      return NULL;
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
      return NULL;
    }
    if (isset($parts['query']) || isset($parts['fragment'])) {
      return NULL;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    $path = (string) ($parts['path'] ?? '');
    if (!in_array($scheme, ['http', 'https'], TRUE)) {
      return NULL;
    }
    if ($host === '' || $path !== self::CALLBACK_PATH) {
      return NULL;
    }

    $port = isset($parts['port']) ? ':' . $parts['port'] : '';

    return sprintf('%s://%s%s/login', $scheme, $host, $port);
  }

}
