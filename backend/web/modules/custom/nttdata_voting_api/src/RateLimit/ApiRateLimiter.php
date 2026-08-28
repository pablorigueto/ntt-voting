<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\RateLimit;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Flood\FloodInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Applies configured API policies through Drupal Flood storage.
 */
final readonly class ApiRateLimiter implements ApiRateLimiterInterface {

  /**
   * Constructs the shared API rate limiter.
   */
  public function __construct(
    private FloodInterface $flood,
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function consume(
    Request $request,
    string $identifier,
  ): ApiRateLimitDecision {
    $policy = $this->policy($request);
    $name = sprintf('nttdata_voting_api.%s', $policy['type']);
    $allowed = $this->flood->isAllowed(
      $name,
      $policy['threshold'],
      $policy['window'],
      $identifier,
    );
    if ($allowed) {
      $this->flood->register($name, $policy['window'], $identifier);
    }

    return new ApiRateLimitDecision($allowed, $policy['window']);
  }

  /**
   * Gets the configured policy for the request type.
   *
   * @return array{type: string, threshold: int, window: int}
   *   Normalized rate-limit policy.
   */
  private function policy(Request $request): array {
    $write_methods = [
      Request::METHOD_POST,
      Request::METHOD_PUT,
      Request::METHOD_PATCH,
      Request::METHOD_DELETE,
    ];
    $type = in_array($request->getMethod(), $write_methods, TRUE)
      ? 'write'
      : 'read';
    $config = $this->configFactory->get('nttdata_voting_api.settings');

    return [
      'type' => $type,
      'threshold' => max(1, (int) $config->get("rate_limit.$type.threshold")),
      'window' => max(1, (int) $config->get("rate_limit.$type.window")),
    ];
  }

}
